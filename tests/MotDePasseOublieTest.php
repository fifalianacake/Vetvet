<?php

/**
 * Test du mot de passe oublié et de la réinitialisation par l'administrateur.
 *
 *   php tests/MotDePasseOublieTest.php
 *
 * Base SQLite jetable (schema.sql + seed.sql) et fichier d'e-mails jetable : base.db et
 * app/log/mails.log ne sont pas touchés. Le serveur PHP intégré est lancé dessus, puis le test
 * envoie de vraies requêtes HTTP et lit les liens dans les e-mails simulés.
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

$demander = fn(string $email) => $poster('/mot-de-passe-oublie', '/mot-de-passe-oublie', ['email' => $email]);

/** Message flash affiché sur /login après une redirection. */
$messageFlash = function () use ($envoyer): string {
	[, $html] = $envoyer('GET', '/login');
	return preg_match('/<p class="message message-succes"[^>]*>(.*?)<\/p>/s', $html, $m)
		? trim(preg_replace('/\s+/', ' ', strip_tags($m[1])))
		: '';
};

/** @return list<array{a:string,texte:string}> */
$lireMails = function () use ($mails): array {
	$liste = [];
	foreach (preg_split('/^={20} /m', (string) file_get_contents($mails), -1, PREG_SPLIT_NO_EMPTY) as $bloc) {
		if (preg_match('/^À : (.+)$/m', $bloc, $m)) {
			$liste[] = ['a' => trim($m[1]), 'texte' => $bloc];
		}
	}
	return $liste;
};
$mailsPour = fn(string $email) => array_values(array_filter($lireMails(), fn($m) => $m['a'] === $email));
$dernierLien = function (string $email) use ($mailsPour): ?string {
	$liste = $mailsPour($email);
	$dernier = end($liste);
	return $dernier && preg_match('#/reinitialiser/([0-9a-f]{64})#', $dernier['texte'], $m) ? $m[1] : null;
};

$echecs = 0;
$verifier = function (bool $ok, string $description) use (&$echecs): void {
	echo ($ok ? "  OK    " : "  ÉCHEC ") . $description . "\n";
	if (!$ok) {
		$echecs++;
	}
};

// ---------- Scénario ----------

echo "Demande de réinitialisation\n";
$verifier($envoyer('GET', '/mot-de-passe-oublie')[0] === 200, 'la page /mot-de-passe-oublie s\'affiche');
[, $html] = $envoyer('GET', '/login');
$verifier(str_contains($html, 'href="/mot-de-passe-oublie"'), 'la page de connexion propose « Mot de passe oublié ? »');

[$s1, , $loc1] = $demander('accueil1@vetvet.mg');
$msgExiste = $messageFlash();
[$s2, , $loc2] = $demander('personne@inconnu.mg');
$msgInconnu = $messageFlash();
$verifier($s1 === 303 && $s2 === 303 && $loc1 === $loc2, 'même statut et même redirection, que le compte existe ou non');
$verifier($msgExiste !== '' && $msgExiste === $msgInconnu, 'même message affiché, que le compte existe ou non');
$verifier(count($mailsPour('accueil1@vetvet.mg')) === 1, 'un e-mail (simulé) est envoyé au compte existant');
$verifier($mailsPour('personne@inconnu.mg') === [], 'aucun e-mail pour une adresse inconnue');
$verifier($demander('pas-une-adresse')[0] === 422, 'une adresse mal formée est refusée (422)');

echo "Jeton stocké\n";
$jeton = $dernierLien('accueil1@vetvet.mg');
$ligne = $db->query('SELECT r.* FROM "PasswordReset" r JOIN "User" u ON u.id = r.user_id WHERE u.email = \'accueil1@vetvet.mg\'')->fetch(PDO::FETCH_ASSOC);
$verifier($jeton !== null && strlen($jeton) === 64, 'le lien contient un jeton aléatoire de 64 caractères hexadécimaux');
$verifier($ligne !== false && $ligne['token_hash'] === hash('sha256', (string) $jeton), 'la base stocke l\'empreinte SHA-256 du jeton');
$verifier((int) $db->query('SELECT count(*) FROM "PasswordReset" WHERE token_hash = ' . $db->quote((string) $jeton))->fetchColumn() === 0, 'le jeton en clair n\'est pas dans la base');
$duree = strtotime($ligne['expires_at'] . ' UTC') - strtotime($ligne['created_at'] . ' UTC');
$verifier($duree === 30 * 60, 'date d\'expiration : 30 minutes après la demande');

echo "Nouveau mot de passe\n";
$lien = '/reinitialiser/' . $jeton;
$verifier($envoyer('GET', $lien)[0] === 200, 'le lien affiche le formulaire');
$verifier($envoyer('GET', '/reinitialiser/' . str_repeat('ab', 32))[0] === 400, 'un jeton inventé est refusé (400)');
$verifier($poster($lien, $lien, ['mot_de_passe' => 'nouveau123', 'confirmation' => 'autre1234'])[0] === 422, 'confirmation différente : refusée (422)');
$verifier($envoyer('GET', $lien)[0] === 200, 'après une erreur de saisie, le lien reste valable');
[$s, , $loc] = $poster($lien, $lien, ['mot_de_passe' => 'nouveau123', 'confirmation' => 'nouveau123']);
$verifier($s === 303 && str_ends_with($loc, '/login'), 'mot de passe enregistré, retour à la connexion');

echo "Usage unique\n";
$verifier($envoyer('GET', $lien)[0] === 400, 'le lien déjà utilisé est refusé (400)');
$verifier($poster('/mot-de-passe-oublie', $lien, ['mot_de_passe' => 'pirate123', 'confirmation' => 'pirate123'])[0] === 400, 'un nouvel envoi du formulaire avec ce lien est refusé (400)');
$verifier($poster('/login', '/login', ['email' => 'accueil1@vetvet.mg', 'mot_de_passe' => 'user123'])[0] === 401, 'l\'ancien mot de passe ne marche plus');
$verifier($poster('/login', '/login', ['email' => 'accueil1@vetvet.mg', 'mot_de_passe' => 'nouveau123'])[0] === 303, 'le nouveau mot de passe marche');
$poster('/profil', '/logout');

$nouvelleSession();
$demander('accueil2@vetvet.mg');
$lienA = '/reinitialiser/' . $dernierLien('accueil2@vetvet.mg');
$demander('accueil2@vetvet.mg');
$lienB = '/reinitialiser/' . $dernierLien('accueil2@vetvet.mg');
$verifier($envoyer('GET', $lienA)[0] === 400, 'une nouvelle demande annule le lien précédent');
$verifier($envoyer('GET', $lienB)[0] === 200, 'seul le lien le plus récent fonctionne');

echo "Limites\n";
$nouvelleSession();
$demander('accueil2@vetvet.mg'); // 3e demande de l'heure pour cette adresse : envoyée
$avant = count($mailsPour('accueil2@vetvet.mg'));
[$s] = $demander('accueil2@vetvet.mg'); // 4e : rien n'est envoyé
$verifier($avant === 3 && count($mailsPour('accueil2@vetvet.mg')) === 3, 'au-delà de 3 demandes par heure pour une adresse, aucun e-mail n\'est envoyé');
$verifier($s === 303 && $messageFlash() === $msgInconnu, 'la limite par adresse ne change pas la réponse (ne révèle rien)');

$nouvelleSession();
$demander('voahirana.rasoanaivo@gmail.com');
$lienExpire = '/reinitialiser/' . $dernierLien('voahirana.rasoanaivo@gmail.com');
$db->exec('UPDATE "PasswordReset" SET expires_at = \'2000-01-01 00:00:00\' WHERE user_id = 7');
$verifier($envoyer('GET', $lienExpire)[0] === 400, 'un lien expiré est refusé (400)');
for ($i = 2; $i <= 5; $i++) {
	$demander("inconnu$i@test.mg");
}
$verifier($demander('inconnu6@test.mg')[0] === 429, 'au-delà de 5 demandes en 15 minutes depuis un navigateur : refusé (429)');

echo "Réinitialisation par l'administrateur\n";
$nouvelleSession();
$poster('/login', '/login', ['email' => 'lalao.vet@vetvet.mg', 'mot_de_passe' => 'gest123']);
$verifier($envoyer('GET', '/admin/comptes')[0] === 403, 'un gestionnaire n\'a pas accès à /admin/comptes (403)');
$verifier($poster('/profil', '/admin/comptes/7/reinitialiser')[0] === 403, 'un gestionnaire ne peut pas envoyer de lien (403)');

$nouvelleSession();
$poster('/login', '/login', ['email' => 'admin@vetvet.mg', 'mot_de_passe' => 'admin123']);
[$s, $html] = $envoyer('GET', '/admin/comptes');
$verifier($s === 200 && str_contains($html, 'voahirana.rasoanaivo@gmail.com'), 'l\'administrateur voit la liste des comptes');
$verifier(!str_contains($html, '$2y$'), 'la liste n\'affiche aucun mot de passe haché');
$avant = count($mailsPour('voahirana.rasoanaivo@gmail.com'));
[$s, , $loc] = $poster('/admin/comptes', '/admin/comptes/7/reinitialiser');
$verifier($s === 303 && str_ends_with($loc, '/admin/comptes'), 'l\'administrateur envoie un lien');
$mailsVoa = $mailsPour('voahirana.rasoanaivo@gmail.com');
$verifier(count($mailsVoa) === $avant + 1 && str_contains(end($mailsVoa)['texte'], 'administrateur'), 'l\'e-mail arrive à l\'utilisateur et dit qu\'il vient d\'un administrateur');
$ligne = $db->query('SELECT * FROM "PasswordReset" WHERE user_id = 7 ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
$verifier((int) $ligne['created_by'] === 1, 'le jeton garde la trace de l\'administrateur (created_by)');
$verifier(strtotime($ligne['expires_at'] . ' UTC') - strtotime($ligne['created_at'] . ' UTC') === 24 * 3600, 'lien envoyé par l\'administrateur : valable 24 heures');
$nouvelleSession();
$verifier($poster('/login', '/login', ['email' => 'voahirana.rasoanaivo@gmail.com', 'mot_de_passe' => 'user123'])[0] === 303, 'le mot de passe actuel reste valable tant que le lien n\'a pas servi');
$poster('/profil', '/logout');
$lienAdmin = '/reinitialiser/' . $dernierLien('voahirana.rasoanaivo@gmail.com');
$poster($lienAdmin, $lienAdmin, ['mot_de_passe' => 'choisi123', 'confirmation' => 'choisi123']);
$verifier($poster('/login', '/login', ['email' => 'voahirana.rasoanaivo@gmail.com', 'mot_de_passe' => 'choisi123'])[0] === 303, 'l\'utilisateur choisit lui-même son nouveau mot de passe avec ce lien');

echo "Données sensibles\n";
$texteMails = (string) file_get_contents($mails);
$verifier(!str_contains($texteMails, 'nouveau123') && !str_contains($texteMails, 'choisi123'), 'aucun mot de passe dans les e-mails');

echo $echecs === 0 ? "\nTous les tests passent.\n" : "\n$echecs test(s) en échec.\n";
exit($echecs === 0 ? 0 : 1);
