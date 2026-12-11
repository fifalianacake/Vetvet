<?php

/**
 * Test de la corbeille : liste, restauration, suppression définitive, droits, journal et données liées.
 *
 *   php tests/CorbeilleTest.php
 *
 * Base SQLite et fichier d'e-mails jetables : base.db et app/log/mails.log ne sont pas touchés.
 * Les éléments de départ (clients et produits sans commande) sont créés directement en base ;
 * la suppression logique, la restauration et la suppression définitive passent par l'application.
 */

declare(strict_types=1);

if (php_sapi_name() !== 'cli') {
	http_response_code(404);
	exit;
}

$racine = dirname(__DIR__);
$base = tempnam(sys_get_temp_dir(), 'vetvet_test_') . '.db';
$mails = tempnam(sys_get_temp_dir(), 'vetvet_mails_');
$cookies = tempnam(sys_get_temp_dir(), 'vetvet_cookies_');

$db = new PDO('sqlite:' . $base);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA foreign_keys = ON');
$db->exec(file_get_contents($racine . '/schema.sql'));
$db->exec(file_get_contents($racine . '/seed.sql'));

$socket = stream_socket_server('tcp://127.0.0.1:0');
$port = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
fclose($socket);
$url = 'http://127.0.0.1:' . $port;

$serveur = proc_open(
	[PHP_BINARY, '-S', '127.0.0.1:' . $port, '-t', $racine . '/public'],
	[1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
	$pipes,
	$racine,
	array_merge(getenv(), ['VETVET_DB' => $base, 'VETVET_MAILS' => $mails])
);
register_shutdown_function(function () use ($serveur, $base, $mails, $cookies): void {
	proc_terminate($serveur);
	proc_close($serveur);
	@unlink($base);
	@unlink($mails);
	@unlink($cookies);
});
for ($i = 0; $i < 50 && @fsockopen('127.0.0.1', $port) === false; $i++) {
	usleep(100000);
}

// ---------- Outils ----------

$envoyer = function (string $methode, string $chemin, array $champs = []) use ($url, $cookies): array {
	$ch = curl_init($url . $chemin);
	curl_setopt_array($ch, [
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_FOLLOWLOCATION => false,
		CURLOPT_COOKIEJAR      => $cookies,
		CURLOPT_COOKIEFILE     => $cookies,
	]);
	if ($methode === 'POST') {
		curl_setopt($ch, CURLOPT_POST, true);
		curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($champs));
	}
	$corps = (string) curl_exec($ch);
	$statut = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
	curl_close($ch);
	return [$statut, $corps];
};
// Comme un navigateur : on affiche la page du formulaire ($page) pour y prendre le jeton CSRF, puis on envoie
$poster = function (string $page, string $chemin, array $champs = []) use ($envoyer): array {
	[, $html] = $envoyer('GET', $page);
	if (preg_match('/name="_jeton" value="([0-9a-f]+)"/', $html, $m)) {
		$champs['_jeton'] = $m[1];
	}
	return $envoyer('POST', $chemin, $champs);
};
$nouvelleSession = fn() => file_put_contents($cookies, '');
$connexion = function (string $email, string $mdp) use ($poster, $nouvelleSession): void {
	$nouvelleSession();
	$poster('/login', '/login', ['email' => $email, 'mot_de_passe' => $mdp]);
};
/** Message flash affiché sur la corbeille (après une redirection). */
$flash = function () use ($envoyer): string {
	[, $html] = $envoyer('GET', '/admin/corbeille');
	preg_match_all('/<p class="message message-[a-z]+"[^>]*>(.*?)<\/p>/s', $html, $m);
	return html_entity_decode(trim(preg_replace('/\s+/', ' ', strip_tags(implode(' ', $m[1])))));
};
$supprime = function (string $table, int $id) use ($db): ?bool {
	$v = $db->query("SELECT deleted_at FROM \"$table\" WHERE id = $id")->fetch(PDO::FETCH_NUM);
	return $v === false ? null : $v[0] !== null; // null : la ligne n'existe plus
};
$audit = fn(string $action) => (int) $db->query('SELECT count(*) FROM "AuditLog" WHERE action = ' . $db->quote($action))->fetchColumn();

$echecs = 0;
$verifier = function (bool $ok, string $description) use (&$echecs): void {
	echo ($ok ? "  OK    " : "  ÉCHEC ") . $description . "\n";
	if (!$ok) {
		$echecs++;
	}
};

// ---------- Données de départ ----------

$db->exec("INSERT INTO \"Customer\" (nom, email) VALUES ('Client Corbeille', 'corbeille@test.mg')");
$idClient = (int) $db->lastInsertId();
$db->exec("INSERT INTO \"Customer\" (nom, email) VALUES ('Client Doublon', 'doublon@test.mg')");
$idDoublon = (int) $db->lastInsertId();
$db->exec("INSERT INTO \"Customer\" (nom, email, deleted_at) VALUES ('Client Ancienne Facture', 'ancienne@test.mg', '2026-11-01 10:00:00')");
$idClientLie = (int) $db->lastInsertId();
// Commande supprimée qui le référence encore : la suppression logique du client était permise
$db->exec("INSERT INTO \"Order\" (customer_id, user_id, \"date\", deleted_at) VALUES ($idClientLie, 1, '2026-10-01', '2026-10-02 09:00:00')");

$categorie = (int) $db->query('SELECT id FROM "Category" ORDER BY id LIMIT 1')->fetchColumn();
$db->exec("INSERT INTO \"Product\" (libelle, pu, category_id, stock) VALUES ('Produit Corbeille', 15000, $categorie, 7)");
$idProduit = (int) $db->lastInsertId();
$db->exec("INSERT INTO \"Product\" (libelle, pu, category_id, stock) VALUES ('Produit Annulé', 9000, $categorie, 3)");
$idProduitLie = (int) $db->lastInsertId();
// Seule commande du produit : annulée. La suppression logique est permise, la suppression définitive non.
$idAnnulee = (int) $db->query("SELECT id FROM \"Order\" WHERE statut = 'cancelled' LIMIT 1")->fetchColumn();
$db->exec("INSERT INTO \"OrderLine\" (order_id, product_id, qty, pu) VALUES ($idAnnulee, $idProduitLie, 1, 9000)");

// ---------- Scénario ----------

echo "Écran de la corbeille\n";
$connexion('admin@vetvet.mg', 'admin123');
[$s, $html] = $envoyer('GET', '/admin/corbeille');
$verifier($s === 200 && str_contains($html, 'Client Ancienne Facture') && !str_contains($html, 'Client Corbeille'), 'la corbeille liste les éléments supprimés, pas les actifs');
$verifier(str_contains($html, 'href="/admin/corbeille"'), 'lien « Corbeille » dans le menu de l\'administrateur');

$poster("/clients/$idClient", "/clients/$idClient/delete");
$poster("/produits/$idProduit", "/produits/$idProduit/delete");
$poster("/produits/$idProduitLie", "/produits/$idProduitLie/delete");
$verifier($supprime('Customer', $idClient) && $supprime('Product', $idProduit) && $supprime('Product', $idProduitLie), 'suppression logique depuis les fiches (deleted_at rempli)');
[, $html] = $envoyer('GET', '/admin/corbeille');
$verifier(str_contains($html, 'Client Corbeille') && str_contains($html, 'Produit Corbeille') && str_contains($html, 'Produit Annulé'), 'les éléments supprimés apparaissent dans la corbeille');
[, $html] = $envoyer('GET', '/clients?nom=Corbeille');
$verifier(!str_contains($html, 'Client Corbeille'), 'et n\'apparaissent plus dans les listes');

echo "Droits\n";
foreach (['lalao.vet@vetvet.mg' => 'gest123', 'accueil1@vetvet.mg' => 'user123'] as $email => $mdp) {
	$connexion($email, $mdp);
	$verifier($envoyer('GET', '/admin/corbeille')[0] === 403, "$email : corbeille refusée (403)");
	$verifier($poster('/profil', "/admin/corbeille/clients/$idClient/restaurer")[0] === 403 && $supprime('Customer', $idClient), "$email : restauration forgée refusée (403)");
	$verifier($poster('/profil', "/admin/corbeille/produits/$idProduit/delete")[0] === 403 && $supprime('Product', $idProduit) === true, "$email : suppression définitive forgée refusée (403)");
}
$connexion('admin@vetvet.mg', 'admin123');
$verifier($envoyer('POST', "/admin/corbeille/produits/$idProduit/delete")[0] === 403 && $supprime('Product', $idProduit) === true, 'administrateur sans jeton CSRF : refusé (403)');

echo "Restauration\n";
$poster('/admin/corbeille', "/admin/corbeille/clients/$idClient/restaurer");
$verifier($supprime('Customer', $idClient) === false, 'client restauré (deleted_at vide)');
$verifier(str_contains($flash(), 'restauré'), 'message de confirmation');
[, $html] = $envoyer('GET', '/clients?nom=Corbeille');
$verifier(str_contains($html, 'Client Corbeille'), 'le client réapparaît dans la liste des clients');
$poster('/admin/corbeille', "/admin/corbeille/produits/$idProduit/restaurer");
$p = $db->query("SELECT deleted_at, pu, stock FROM \"Product\" WHERE id = $idProduit")->fetch(PDO::FETCH_ASSOC);
$verifier($p['deleted_at'] === null && (int) $p['pu'] === 15000 && (int) $p['stock'] === 7, 'produit restauré avec son prix et son stock');
$verifier($poster('/admin/corbeille', "/admin/corbeille/clients/$idClient/restaurer")[0] === 303 && str_contains($flash(), 'pas (ou plus) dans la corbeille'), 'restaurer un élément actif : simple avertissement');

echo "Données liées lors d'une restauration\n";
$poster("/clients/$idDoublon", "/clients/$idDoublon/delete");
$db->exec("INSERT INTO \"Customer\" (nom, email) VALUES ('Nouveau Doublon', 'doublon@test.mg')");
$poster('/admin/corbeille', "/admin/corbeille/clients/$idDoublon/restaurer");
$verifier($supprime('Customer', $idDoublon) === true && str_contains($flash(), 'utilise déjà l’adresse doublon@test.mg'), 'client dont l\'adresse est reprise par un client actif : restauration refusée avec un message');

$db->exec("UPDATE \"Category\" SET deleted_at = '2026-12-01 00:00:00' WHERE id = $categorie");
$poster("/produits/$idProduit", "/produits/$idProduit/delete");
$poster('/admin/corbeille', "/admin/corbeille/produits/$idProduit/restaurer");
$verifier($supprime('Product', $idProduit) === true && str_contains($flash(), 'catégorie'), 'produit dont la catégorie est supprimée : restauration refusée');
$db->exec("UPDATE \"Category\" SET deleted_at = NULL WHERE id = $categorie");

echo "Suppression définitive\n";
$poster('/admin/corbeille', "/admin/corbeille/produits/$idProduit/delete");
$verifier($supprime('Product', $idProduit) === null, 'produit sans commande : supprimé définitivement (ligne effacée)');
$verifier(str_contains($flash(), 'supprimé définitivement'), 'message de confirmation');
$poster("/clients/$idClient", "/clients/$idClient/delete");
$poster('/admin/corbeille', "/admin/corbeille/clients/$idClient/delete");
$verifier($supprime('Customer', $idClient) === null, 'client sans commande : supprimé définitivement');

[, $html] = $envoyer('GET', '/admin/corbeille');
$verifier(!str_contains($html, "/admin/corbeille/produits/$idProduitLie/delete") && str_contains($html, 'Suppression définitive impossible'), 'pas de bouton de suppression définitive pour un élément lié à des commandes');
$poster('/admin/corbeille', "/admin/corbeille/produits/$idProduitLie/delete");
$verifier($supprime('Product', $idProduitLie) === true && str_contains($flash(), '1 ligne de commande'), 'produit présent dans une commande annulée : suppression définitive refusée (POST forgé)');
$poster('/admin/corbeille', "/admin/corbeille/clients/$idClientLie/delete");
$verifier($supprime('Customer', $idClientLie) === true && str_contains($flash(), '1 commande'), 'client dont la seule commande est supprimée : suppression définitive refusée');
$verifier((int) $db->query("SELECT count(*) FROM \"OrderLine\" WHERE product_id = $idProduitLie")->fetchColumn() === 1, 'la facture annulée garde sa ligne');

$actif = (int) $db->query('SELECT id FROM "Customer" WHERE deleted_at IS NULL ORDER BY id LIMIT 1')->fetchColumn();
$poster('/admin/corbeille', "/admin/corbeille/clients/$actif/delete");
$verifier($supprime('Customer', $actif) === false, 'un client actif ne peut pas être supprimé définitivement (seulement depuis la corbeille)');

echo "Journal\n";
$verifier($audit('client_restauration') === 1 && $audit('produit_restauration') === 1, 'les restaurations sont journalisées (une par restauration réussie)');
$verifier($audit('client_suppression_definitive') === 1 && $audit('produit_suppression_definitive') === 1, 'les suppressions définitives sont journalisées (refus non comptés)');
$ligne = $db->query("SELECT user_id, details FROM \"AuditLog\" WHERE action = 'produit_suppression_definitive'")->fetch(PDO::FETCH_ASSOC);
$verifier((int) $ligne['user_id'] === 1 && str_contains($ligne['details'], 'Produit Corbeille'), 'le journal garde l\'auteur et le nom de l\'élément effacé');
[, $html] = $envoyer('GET', '/admin/journal?action=produit_suppression_definitive');
$verifier(str_contains($html, 'Produit supprimé définitivement'), 'visible dans /admin/journal avec un libellé lisible');

echo $echecs === 0 ? "\nTous les tests passent.\n" : "\n$echecs test(s) en échec.\n";
exit($echecs === 0 ? 0 : 1);
