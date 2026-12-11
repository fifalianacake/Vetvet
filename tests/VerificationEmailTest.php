<?php

/**
 * Test de la vérification de l'adresse e-mail (inscription, accès limité, renvoi, changement d'adresse).
 *
 *   php tests/VerificationEmailTest.php
 *
 * Base SQLite et fichier d'e-mails jetables : base.db et app/log/mails.log ne sont pas touchés.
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

/** @return array{0:int,1:string,2:string} statut, corps, en-tête Location */
$envoyer = function (string $methode, string $chemin, array $champs = []) use ($url, $cookies): array {
	$ch = curl_init($url . $chemin);
	$location = '';
	curl_setopt_array($ch, [
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_FOLLOWLOCATION => false,
		CURLOPT_COOKIEJAR      => $cookies,
		CURLOPT_COOKIEFILE     => $cookies,
		CURLOPT_HEADERFUNCTION => function ($ch, $ligne) use (&$location) {
			if (stripos($ligne, 'Location:') === 0) {
				$location = trim(substr($ligne, 9));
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
	return [$statut, $corps, $location];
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
$deconnexion = fn() => $poster('/profil', '/logout');
$confirmer = fn(string $lien) => $poster($lien, $lien);

/** @return list<array{a:string,sujet:string,texte:string}> */
$mailsPour = function (string $email) use ($mails): array {
	$liste = [];
	foreach (preg_split('/^={20} /m', (string) file_get_contents($mails), -1, PREG_SPLIT_NO_EMPTY) as $bloc) {
		if (preg_match('/^À : (.+)$/m', $bloc, $a) && trim($a[1]) === $email) {
			preg_match('/^Sujet : (.+)$/m', $bloc, $s);
			$liste[] = ['a' => $email, 'sujet' => trim($s[1] ?? ''), 'texte' => $bloc];
		}
	}
	return $liste;
};
$dernierLien = function (string $email) use ($mailsPour): ?string {
	$liste = $mailsPour($email);
	$dernier = end($liste);
	return $dernier && preg_match('#/verification/([0-9a-f]{64})#', $dernier['texte'], $m) ? '/verification/' . $m[1] : null;
};
$compte = function (string $email) use ($db): ?array {
	$stmt = $db->prepare('SELECT id, nom, email, email_verified_at FROM "User" WHERE email = ?');
	$stmt->execute([$email]);
	return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
};

$echecs = 0;
$verifier = function (bool $ok, string $description) use (&$echecs): void {
	echo ($ok ? "  OK    " : "  ÉCHEC ") . $description . "\n";
	if (!$ok) {
		$echecs++;
	}
};

// ---------- Scénario ----------

echo "Champ de suivi\n";
$colonnes = array_column($db->query('PRAGMA table_info("User")')->fetchAll(PDO::FETCH_ASSOC), 'name');
$verifier(in_array('email_verified_at', $colonnes, true), 'la colonne User.email_verified_at existe');
$verifier((int) $db->query('SELECT count(*) FROM "User" WHERE email_verified_at IS NULL')->fetchColumn() === 0, 'les comptes de démonstration sont vérifiés');

echo "Lien envoyé à l'inscription\n";
[$s, , $loc] = $poster('/register', '/register', [
	'nom' => 'Nouvelle Cliente', 'email' => 'cliente@test.mg', 'mot_de_passe' => 'secret123', 'confirmation' => 'secret123',
]);
$verifier($s === 303 && str_ends_with($loc, '/login'), 'inscription réussie');
$nonVerifie = fn(string $email) => ($c = $compte($email)) !== null && $c['email_verified_at'] === null;
$verifier($nonVerifie('cliente@test.mg'), 'le nouveau compte n\'est pas vérifié (email_verified_at NULL)');
$lien1 = $dernierLien('cliente@test.mg');
$verifier($lien1 !== null, 'un lien de vérification est envoyé (simulé) à l\'adresse inscrite');
$jeton1 = substr((string) $lien1, strlen('/verification/'));
$verifier((int) $db->query('SELECT count(*) FROM "EmailVerification" WHERE token_hash = ' . $db->quote(hash('sha256', $jeton1)))->fetchColumn() === 1
	&& (int) $db->query('SELECT count(*) FROM "EmailVerification" WHERE token_hash = ' . $db->quote($jeton1))->fetchColumn() === 0, 'la base stocke l\'empreinte du jeton, pas le jeton');

echo "Accès limité tant que l'adresse n'est pas vérifiée\n";
$verifier($connexion('cliente@test.mg', 'secret123') === 303, 'la connexion est possible');
[$s, $html] = $envoyer('GET', '/');
$verifier($s === 200 && str_contains($html, 'Adresse à vérifier'), 'l\'accueil s\'affiche avec un bandeau « Adresse à vérifier »');
$verifier($envoyer('GET', '/profil')[0] === 200, 'le profil reste accessible');
foreach (['/clients', '/clients/1', '/produits', '/factures', '/factures/new'] as $page) {
	[$s, $html] = $envoyer('GET', $page);
	$verifier($s === 403 && str_contains($html, 'Vérifiez votre adresse'), "$page : 403 avec la consigne de vérifier l'adresse");
}
$verifier($poster('/', '/factures/new', ['client_id' => 1])[0] === 403, 'impossible de passer une commande (POST refusé)');

echo "Renvoi du lien\n";
[$s] = $poster('/profil', '/verification/renvoyer');
$lien2 = $dernierLien('cliente@test.mg');
$verifier($s === 303 && $lien2 !== null && $lien2 !== $lien1, 'un nouveau lien est envoyé');
$verifier($envoyer('GET', (string) $lien1)[0] === 400, 'l\'ancien lien ne fonctionne plus');
$poster('/profil', '/verification/renvoyer'); // 3e lien de l'heure (inscription + 2 renvois)
$avant = count($mailsPour('cliente@test.mg'));
$poster('/profil', '/verification/renvoyer');
$verifier($avant === 3 && count($mailsPour('cliente@test.mg')) === 3, 'au-delà de 3 liens par heure, rien n\'est envoyé');
[, $html] = $envoyer('GET', '/profil');
$verifier(str_contains($html, 'Trop de liens envoyés'), 'un message explique la limite');

echo "Confirmation\n";
$lien3 = (string) $dernierLien('cliente@test.mg');
[$s, $html] = $envoyer('GET', $lien3);
$verifier($s === 200 && str_contains($html, 'Confirmer l'), 'le lien ouvre une page avec un bouton « Confirmer »');
$verifier($nonVerifie('cliente@test.mg'), 'ouvrir le lien (GET) ne vérifie rien tout seul');
[$s, , $loc] = $confirmer($lien3);
$verifier($s === 303 && $compte('cliente@test.mg')['email_verified_at'] !== null, 'le bouton confirme l\'adresse');
$verifier($envoyer('GET', '/clients')[0] === 200 && $envoyer('GET', '/factures/new')[0] === 200, 'toutes les pages sont maintenant accessibles');
$verifier($envoyer('GET', $lien3)[0] === 400, 'le lien ne sert qu\'une fois');
$deconnexion();

echo "Changement d'adresse\n";
$nouvelleSession();
$connexion('voahirana.rasoanaivo@gmail.com', 'user123');
[$s] = $poster('/profil', '/profil', ['nom' => 'Rasoanaivo Voahirana', 'email' => 'voa.nouvelle@test.mg']);
$verifier($s === 303, 'demande de changement d\'adresse');
$verifier($compte('voahirana.rasoanaivo@gmail.com') !== null && $compte('voa.nouvelle@test.mg') === null, 'l\'ancienne adresse reste celle du compte');
[, $html] = $envoyer('GET', '/profil');
$verifier(str_contains($html, 'En attente de confirmation') && str_contains($html, 'voa.nouvelle@test.mg'), 'le profil affiche la nouvelle adresse en attente');
$verifier($envoyer('GET', '/clients')[0] === 200, 'l\'accès n\'est pas réduit pendant l\'attente (l\'ancienne adresse est vérifiée)');
$lienChangement = $dernierLien('voa.nouvelle@test.mg');
$verifier($lienChangement !== null && $mailsPour('voahirana.rasoanaivo@gmail.com') === [], 'le lien est envoyé à la nouvelle adresse seulement');
$deconnexion();
$nouvelleSession();
$verifier($connexion('voa.nouvelle@test.mg', 'user123') === 401, 'avant confirmation : connexion impossible avec la nouvelle adresse');
$nouvelleSession();
$verifier($connexion('voahirana.rasoanaivo@gmail.com', 'user123') === 303, 'avant confirmation : connexion avec l\'ancienne adresse');
$deconnexion();

// Lien ouvert sans être connecté (par exemple sur le téléphone)
$nouvelleSession();
[$s, , $loc] = $confirmer((string) $lienChangement);
$verifier($s === 303 && str_ends_with($loc, '/login'), 'le lien fonctionne sans être connecté');
$verifier($compte('voa.nouvelle@test.mg') !== null && $compte('voahirana.rasoanaivo@gmail.com') === null, 'après confirmation, la nouvelle adresse remplace l\'ancienne');
$avertissement = $mailsPour('voahirana.rasoanaivo@gmail.com');
$verifier(count($avertissement) === 1 && str_contains($avertissement[0]['sujet'], 'a changé'), 'l\'ancienne adresse est prévenue du changement');
$verifier($connexion('voa.nouvelle@test.mg', 'user123') === 303, 'connexion avec la nouvelle adresse');
$deconnexion();

echo "Cas particuliers\n";
$nouvelleSession();
$connexion('accueil1@vetvet.mg', 'user123');
$poster('/profil', '/profil', ['nom' => 'Razafindrakoto Miora', 'email' => 'convoitee@test.mg']);
$lienConvoite = (string) $dernierLien('convoitee@test.mg');
$deconnexion();
$nouvelleSession();
$poster('/register', '/register', ['nom' => 'Autre', 'email' => 'convoitee@test.mg', 'mot_de_passe' => 'secret123', 'confirmation' => 'secret123']);
$nouvelleSession();
$verifier($confirmer($lienConvoite)[0] === 409 && $compte('accueil1@vetvet.mg') !== null, 'adresse prise par un autre compte entre-temps : refus (409), l\'adresse ne change pas');

$nouvelleSession();
$connexion('accueil2@vetvet.mg', 'user123');
$poster('/profil', '/profil', ['nom' => 'Randrianarisoa Fanja', 'email' => 'expire@test.mg']);
$db->exec('UPDATE "EmailVerification" SET expires_at = \'2000-01-01 00:00:00\' WHERE email = \'expire@test.mg\'');
$verifier($envoyer('GET', (string) $dernierLien('expire@test.mg'))[0] === 400, 'un lien expiré est refusé (400)');
$verifier($envoyer('GET', '/verification/' . str_repeat('ab', 32))[0] === 400, 'un jeton inventé est refusé (400)');

echo "Journal\n";
$actions = $db->query('SELECT action FROM "AuditLog"')->fetchAll(PDO::FETCH_COLUMN);
$verifier(in_array('email_verifie', $actions, true) && in_array('email_change', $actions, true), 'vérification et changement d\'adresse sont journalisés');
$journal = implode(' ', $db->query('SELECT coalesce(details, \'\') || coalesce(email, \'\') FROM "AuditLog"')->fetchAll(PDO::FETCH_COLUMN));
$verifier(!preg_match('/[0-9a-f]{64}/', $journal), 'aucun jeton dans le journal');

echo $echecs === 0 ? "\nTous les tests passent.\n" : "\n$echecs test(s) en échec.\n";
exit($echecs === 0 ? 0 : 1);
