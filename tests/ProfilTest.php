<?php



declare(strict_types=1);

if (php_sapi_name() !== 'cli') {
	http_response_code(404);
	exit;
}

$racine = dirname(__DIR__);
$base = tempnam(sys_get_temp_dir(), 'vetvet_test_') . '.db';
// E-mails simulés dans un fichier jetable : app/log/mails.log n'est pas touché
$mails = tempnam(sys_get_temp_dir(), 'vetvet_mails_');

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
register_shutdown_function(function () use ($serveur, $base, $mails): void {
	proc_terminate($serveur);
	proc_close($serveur);
	@unlink($base);
	@unlink($mails);
});
for ($i = 0; $i < 50 && @fsockopen('127.0.0.1', $port) === false; $i++) {
	usleep(100000);
}

$cookies = tempnam(sys_get_temp_dir(), 'vetvet_cookies_');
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

// Comme un navigateur : avant chaque POST, on affiche la page du formulaire pour récupérer
// un jeton CSRF (/profil une fois connecté, sinon la page visée : /login, /register)
$requete = function (string $methode, string $chemin, array $champs = []) use ($envoyer): int {
	if ($methode === 'POST') {
		$page = preg_match('#^/(profil|logout)#', $chemin) ? '/profil' : parse_url($chemin, PHP_URL_PATH);
		[, $html] = $envoyer('GET', $page);
		if (preg_match('/name="_jeton" value="([0-9a-f]+)"/', $html, $m)) {
			$champs['_jeton'] = $m[1];
		}
	}
	return $envoyer($methode, $chemin, $champs)[0];
};

$echecs = 0;
$verifier = function (bool $ok, string $description) use (&$echecs): void {
	echo ($ok ? "  OK    " : "  ÉCHEC ") . $description . "\n";
	if (!$ok) {
		$echecs++;
	}
};
$compte = function (string $email) use ($db): ?array {
	$stmt = $db->prepare('SELECT u.nom, u.email, u.id_role, r.libelle AS role FROM "User" u JOIN "Role" r ON r.id = u.id_role WHERE u.email = ?');
	$stmt->execute([$email]);
	return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
};
$idAdmin = (int) $db->query('SELECT id FROM "Role" WHERE libelle = \'Administrateur\'')->fetchColumn();

echo "Profil : le rôle ne peut pas être modifié\n";

$requete('POST', '/register', [
	'nom' => 'Test Profil', 'email' => 'profil@test.mg',
	'mot_de_passe' => 'ancien123', 'confirmation' => 'ancien123',
]);
$verifier($compte('profil@test.mg')['role'] === 'Utilisateur', 'le compte de test est créé avec le rôle Utilisateur');

$verifier($requete('POST', '/login', ['email' => 'profil@test.mg', 'mot_de_passe' => 'ancien123']) === 303, 'connexion');
$verifier($requete('GET', '/profil') === 200, 'la page /profil s\'affiche');

$tentatives = [
	'role'    => ['nom' => 'Pirate', 'email' => 'profil@test.mg', 'role' => 'Administrateur'],
	'id_role' => ['nom' => 'Pirate', 'email' => 'profil@test.mg', 'id_role' => (string) $idAdmin],
];
foreach ($tentatives as $champ => $donnees) {
	$verifier($requete('POST', '/profil', $donnees) === 400, "un champ « $champ » dans la requête est refusé (400)");
	$apres = $compte('profil@test.mg');
	$verifier($apres['role'] === 'Utilisateur', "après « $champ », le rôle est toujours Utilisateur");
	$verifier($apres['nom'] === 'Test Profil', "après « $champ », rien n'est enregistré (nom inchangé)");
}
$verifier($requete('POST', '/profil/mot-de-passe', [
	'ancien_mot_de_passe' => 'ancien123', 'mot_de_passe' => 'nouveau123', 'confirmation' => 'nouveau123',
	'id_role' => (string) $idAdmin,
]) === 400, 'un champ « id_role » est aussi refusé sur le changement de mot de passe');
$verifier($requete('POST', '/profil?role=Administrateur', ['nom' => 'Pirate', 'email' => 'profil@test.mg']) === 400, 'un « role » dans l\'URL est refusé (400)');

echo "Profil : modification du nom et de l'e-mail\n";
$verifier($requete('POST', '/profil', ['nom' => 'Nouveau Nom', 'email' => 'Nouveau@Test.mg']) === 303, 'enregistrement du nom et de l\'e-mail');
$avant = $compte('profil@test.mg');
$verifier($avant !== null && $avant['nom'] === 'Nouveau Nom', 'le nom est enregistré tout de suite');
$verifier($compte('nouveau@test.mg') === null, 'l\'ancienne adresse reste celle du compte jusqu\'à la confirmation');
// Lien de confirmation envoyé (simulé) à la nouvelle adresse, en minuscules
$texteMails = (string) file_get_contents($mails);
$lien = preg_match('#À : nouveau@test\.mg\n.*?/verification/([0-9a-f]{64})#s', $texteMails, $m) ? '/verification/' . $m[1] : null;
$verifier($lien !== null, 'un lien de confirmation est envoyé à la nouvelle adresse');
$verifier($requete('POST', (string) $lien) === 303, 'ouverture du lien et confirmation');
$apres = $compte('nouveau@test.mg');
$verifier($apres !== null && $apres['nom'] === 'Nouveau Nom', 'après confirmation, la nouvelle adresse (en minuscules) remplace l\'ancienne');
$verifier(($apres['role'] ?? null) === 'Utilisateur', 'le rôle n\'a pas bougé');
$verifier($requete('POST', '/profil', ['nom' => 'X', 'email' => 'admin@vetvet.mg']) === 422, 'l\'e-mail d\'un autre compte est refusé (422)');

echo "Profil : changement de mot de passe\n";
$verifier($requete('POST', '/profil/mot-de-passe', [
	'ancien_mot_de_passe' => 'mauvais00', 'mot_de_passe' => 'nouveau123', 'confirmation' => 'nouveau123',
]) === 422, 'ancien mot de passe faux : refusé (422)');
$verifier($requete('POST', '/profil/mot-de-passe', [
	'ancien_mot_de_passe' => 'ancien123', 'mot_de_passe' => 'nouveau123', 'confirmation' => 'autre1234',
]) === 422, 'confirmation différente : refusée (422)');
$verifier($requete('POST', '/profil/mot-de-passe', [
	'ancien_mot_de_passe' => 'ancien123', 'mot_de_passe' => 'nouveau123', 'confirmation' => 'nouveau123',
]) === 303, 'bon ancien mot de passe : changé');

$requete('POST', '/logout');
$verifier($requete('POST', '/login', ['email' => 'nouveau@test.mg', 'mot_de_passe' => 'ancien123']) === 401, 'l\'ancien mot de passe ne marche plus');
$verifier($requete('POST', '/login', ['email' => 'nouveau@test.mg', 'mot_de_passe' => 'nouveau123']) === 303, 'le nouveau mot de passe marche');

@unlink($cookies);
echo $echecs === 0 ? "\nTous les tests passent.\n" : "\n$echecs test(s) en échec.\n";
exit($echecs === 0 ? 0 : 1);
