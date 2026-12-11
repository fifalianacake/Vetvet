<?php

/**
 * Tests de sécurité de la partie 1 (niveau 3, étape 5).
 *
 *   php tests/SecuriteTest.php
 *
 * Reprend une à une les lignes du tableau de l'étape 5, puis d'autres tests (CSRF, droits, blocage,
 * journal sans données sensibles). Base SQLite et fichier d'e-mails jetables : base.db et
 * app/log/mails.log ne sont pas touchés.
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

/** @return array{0:int,1:string,2:string,3:array<string,string>} statut, corps, Location, en-têtes */
$envoyer = function (string $methode, string $chemin, array $champs = []) use ($url, $cookies): array {
	$ch = curl_init($url . $chemin);
	$entetes = [];
	curl_setopt_array($ch, [
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_FOLLOWLOCATION => false,
		CURLOPT_COOKIEJAR      => $cookies,
		CURLOPT_COOKIEFILE     => $cookies,
		CURLOPT_HEADERFUNCTION => function ($ch, $ligne) use (&$entetes) {
			if (str_contains($ligne, ':')) {
				[$nom, $valeur] = explode(':', $ligne, 2);
				$entetes[strtolower(trim($nom))] = trim($valeur);
			}
			return strlen($ligne);
		},
	]);
	if ($methode === 'POST') {
		curl_setopt($ch, CURLOPT_POST, true);
		curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($champs));
	}
	$corps = (string) curl_exec($ch);
	$statut = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
	curl_close($ch);
	return [$statut, $corps, $entetes['location'] ?? '', $entetes];
};
// Comme un navigateur : on affiche la page du formulaire ($page) pour y prendre le jeton CSRF, puis on envoie
$poster = function (string $page, string $chemin, array $champs = []) use ($envoyer): array {
	[, $html] = $envoyer('GET', $page);
	if (preg_match('/name="_jeton" value="([0-9a-f]+)"/', $html, $m)) {
		$champs['_jeton'] = $m[1];
	}
	return $envoyer('POST', $chemin, $champs);
};
$nouvelleSession = function () use ($cookies): void {
	file_put_contents($cookies, '');
};
$connexion = fn(string $email, string $mdp) => $poster('/login', '/login', ['email' => $email, 'mot_de_passe' => $mdp])[0];
$demander = fn(string $email) => $poster('/mot-de-passe-oublie', '/mot-de-passe-oublie', ['email' => $email]);
$messageFlash = function () use ($envoyer): string {
	[, $html] = $envoyer('GET', '/login');
	return preg_match('/<p class="message message-succes"[^>]*>(.*?)<\/p>/s', $html, $m)
		? trim(preg_replace('/\s+/', ' ', strip_tags($m[1]))) : '';
};
$nbMails = function (string $email) use ($mails): int {
	return preg_match_all('/^À : ' . preg_quote($email, '/') . '$/m', (string) file_get_contents($mails));
};
$dernierLien = function (string $email) use ($mails): ?string {
	$blocs = array_filter(
		preg_split('/^={20} /m', (string) file_get_contents($mails), -1, PREG_SPLIT_NO_EMPTY),
		fn($b) => str_contains($b, "À : $email\n")
	);
	$dernier = end($blocs);
	return $dernier && preg_match('#(/reinitialiser/[0-9a-f]{64})#', $dernier, $m) ? $m[1] : null;
};
$statutCommande = fn(int $id) => (string) $db->query('SELECT statut FROM "Order" WHERE id = ' . $id)->fetchColumn();
$historique = fn(int $id) => (int) $db->query('SELECT count(*) FROM "OrderStatusHistory" WHERE order_id = ' . $id)->fetchColumn();

$echecs = 0;
$verifier = function (bool $ok, string $description) use (&$echecs): void {
	echo ($ok ? "  OK    " : "  ÉCHEC ") . $description . "\n";
	if (!$ok) {
		$echecs++;
	}
};

// ---------- Tableau de l'étape 5 ----------

echo "1. Jeton de réinitialisation expiré\n";
$demander('accueil1@vetvet.mg');
$lien = (string) $dernierLien('accueil1@vetvet.mg');
$db->exec('UPDATE "PasswordReset" SET expires_at = \'2000-01-01 00:00:00\' WHERE user_id = 4');
[$s, $html] = $envoyer('GET', $lien);
$verifier($s === 400 && str_contains($html, 'expiré'), 'page « Lien invalide » (400) : « expiré, a déjà servi ou a été remplacé »');
$verifier(str_contains($html, 'href="/mot-de-passe-oublie"'), 'la page propose de demander un nouveau lien');
[$s] = $poster('/mot-de-passe-oublie', $lien, ['mot_de_passe' => 'pirate123', 'confirmation' => 'pirate123']);
$verifier($s === 400 && $connexion('accueil1@vetvet.mg', 'user123') === 303, 'l\'envoi du formulaire est refusé aussi : le mot de passe n\'a pas changé');
$poster('/profil', '/logout');

echo "2. Jeton de réinitialisation déjà utilisé\n";
$nouvelleSession();
$demander('accueil2@vetvet.mg');
$lien = (string) $dernierLien('accueil2@vetvet.mg');
$verifier($poster($lien, $lien, ['mot_de_passe' => 'premier123', 'confirmation' => 'premier123'])[0] === 303, 'première utilisation : mot de passe changé');
$verifier($envoyer('GET', $lien)[0] === 400, 'deuxième ouverture du lien : refusée (400)');
$verifier($poster('/mot-de-passe-oublie', $lien, ['mot_de_passe' => 'second123', 'confirmation' => 'second123'])[0] === 400
	&& $connexion('accueil2@vetvet.mg', 'premier123') === 303, 'deuxième envoi : refusé, le mot de passe reste celui de la première utilisation');
$poster('/profil', '/logout');

echo "3. Demande pour une adresse inconnue\n";
$nouvelleSession();
[$s1, $c1, $l1] = $demander('voahirana.rasoanaivo@gmail.com');
$msgConnue = $messageFlash();
[$s2, $c2, $l2] = $demander('personne@inconnu.mg');
$msgInconnue = $messageFlash();
$verifier($s1 === $s2 && $l1 === $l2 && $c1 === $c2, "même réponse HTTP ($s1 vers $l1, même corps)");
$verifier($msgConnue !== '' && $msgConnue === $msgInconnue, 'même message : « ' . $msgConnue . ' »');
$verifier($nbMails('voahirana.rasoanaivo@gmail.com') === 1 && $nbMails('personne@inconnu.mg') === 0, 'seule l\'adresse connue reçoit un e-mail');

echo "4. Plusieurs demandes rapprochées\n";
$nouvelleSession();
for ($i = 0; $i < 5; $i++) {
	$demander('lalao.vet@vetvet.mg');
}
$verifier($nbMails('lalao.vet@vetvet.mg') === 3, 'par adresse : 5 demandes en une heure, 3 e-mails envoyés seulement');
$verifier($messageFlash() === $msgInconnue, 'par adresse : la limite ne change pas le message (ne révèle pas le compte)');
[$s, $html] = $demander('lalao.vet@vetvet.mg');
$verifier($s === 429 && str_contains($html, 'Trop de demandes'), 'par navigateur : 6e demande en 15 minutes refusée (429, « Trop de demandes »)');

echo "5. Accès au journal avec un compte non administrateur\n";
$nouvelleSession();
$verifier($envoyer('GET', '/admin/journal')[2] !== '' && str_ends_with($envoyer('GET', '/admin/journal')[2], '/login'), 'sans être connecté : renvoi vers /login');
foreach (['accueil1@vetvet.mg' => 'user123', 'lalao.vet@vetvet.mg' => 'gest123'] as $email => $mdp) {
	$nouvelleSession();
	$connexion($email, $mdp);
	[$s, $html] = $envoyer('GET', '/admin/journal?action=login_echec');
	$verifier($s === 403 && str_contains($html, 'Accès refusé') && !str_contains($html, 'Connexion échouée'), "$email : 403 « Accès refusé », aucune ligne du journal affichée");
}
$nouvelleSession();
$connexion('admin@vetvet.mg', 'admin123');
$verifier($envoyer('GET', '/admin/journal')[0] === 200, 'administrateur : le journal s\'affiche (200)');

echo "6. Changement de statut non autorisé par un utilisateur\n";
$nouvelleSession();
$connexion('accueil1@vetvet.mg', 'user123');
$avant = $statutCommande(21);
$histo = $historique(21);
[, $html] = $envoyer('GET', '/factures/21');
$verifier(!str_contains($html, '/factures/21/statut'), 'aucun bouton de changement de statut sur sa propre commande');
[$s] = $poster('/factures/21', '/factures/21/statut', ['statut' => 'cancelled']);
$verifier($s === 403, 'POST forgé /factures/21/statut (sa propre commande) : 403');
$verifier($statutCommande(21) === $avant && $historique(21) === $histo, "statut inchangé (« $avant ») et aucune ligne ajoutée à l'historique");

$nouvelleSession();
$connexion('lalao.vet@vetvet.mg', 'gest123');
$verifier($statutCommande(1) === 'delivered', 'commande 1 livrée au départ');
$poster('/factures/1', '/factures/1/statut', ['statut' => 'draft']);
[, $html] = $envoyer('GET', '/factures/1');
$verifier($statutCommande(1) === 'delivered' && str_contains($html, 'pas possible'), 'gestionnaire, transition interdite (Livrée → Brouillon) : refusée avec un message');

// ---------- Autres tests ----------

echo "Autres tests\n";
$nouvelleSession();
$connexion('admin@vetvet.mg', 'admin123');
// Action qui réussirait avec un jeton (l'administrateur change un rôle) : sans jeton, elle doit être refusée
$role = fn() => (int) $db->query('SELECT id_role FROM "User" WHERE id = 5')->fetchColumn();
$verifier($envoyer('POST', '/admin/comptes/5/role', ['id_role' => '2'])[0] === 403 && $role() === 1,
	'CSRF : un changement de rôle envoyé sans jeton (même par l\'administrateur) est refusé (403), rien ne change');
$verifier($envoyer('POST', '/admin/comptes/5/role', ['id_role' => '2', '_jeton' => str_repeat('0', 64)])[0] === 403 && $role() === 1,
	'CSRF : avec un jeton inventé, même refus');
$verifier($poster('/admin/comptes', '/admin/comptes/5/role', ['id_role' => '2'])[0] === 303 && $role() === 2,
	'contrôle : avec un vrai jeton, le même changement passe');

$nouvelleSession();
$connexion('accueil1@vetvet.mg', 'user123');
$verifier($envoyer('GET', '/factures/2')[0] === 403, 'un utilisateur qui ouvre la commande d\'un autre (/factures/2) : 403');
$verifier($envoyer('GET', '/admin/comptes')[0] === 403, 'un utilisateur ne peut pas ouvrir /admin/comptes (403)');
$verifier($poster('/profil', '/admin/comptes/4/role', ['id_role' => '3'])[0] === 403
	&& (int) $db->query('SELECT id_role FROM "User" WHERE id = 4')->fetchColumn() === 1, 'un utilisateur ne peut pas se donner le rôle Administrateur (403)');

$nouvelleSession();
for ($i = 0; $i < 4; $i++) {
	$connexion('admin@vetvet.mg', 'mauvais00');
}
[$s, $html] = $poster('/login', '/login', ['email' => 'admin@vetvet.mg', 'mot_de_passe' => 'mauvais00']);
$verifier($s === 429 && str_contains($html, 'Réessayez dans 2 minutes'), 'connexion : 5e échec → blocage de 2 minutes (429)');
$verifier($connexion('admin@vetvet.mg', 'admin123') === 429, 'pendant le blocage, même le bon mot de passe est refusé');

[, , , $entetes] = $envoyer('GET', '/reinitialiser/' . str_repeat('ab', 32));
$verifier(($entetes['referrer-policy'] ?? '') === 'no-referrer' && ($entetes['cache-control'] ?? '') === 'no-store',
	'page de réinitialisation : Referrer-Policy no-referrer et Cache-Control no-store (le jeton ne fuit pas)');

$jetons = $db->query('SELECT token_hash FROM "PasswordReset"')->fetchAll(PDO::FETCH_COLUMN);
$journal = implode("\n", $db->query('SELECT coalesce(email, \'\') || \' \' || coalesce(details, \'\') FROM "AuditLog"')->fetchAll(PDO::FETCH_COLUMN));
$texteMails = (string) file_get_contents($mails);
preg_match_all('#/reinitialiser/([0-9a-f]{64})#', $texteMails, $m);
$fuite = false;
foreach (array_merge($m[1], $jetons) as $j) {
	$fuite = $fuite || str_contains($journal, $j);
}
$verifier(!$fuite && !preg_match('/mauvais00|premier123|user123|admin123|\$2y\$/', $journal), 'journal : ni mot de passe, ni haché, ni jeton');
$verifier(count($m[1]) > 0 && array_intersect($m[1], $jetons) === [], 'base : aucun jeton en clair dans PasswordReset (seulement les empreintes)');

echo $echecs === 0 ? "\nTous les tests passent.\n" : "\n$echecs test(s) en échec.\n";
exit($echecs === 0 ? 0 : 1);
