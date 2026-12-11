<?php

/**
 * Initialise la base et crée le premier administrateur.
 *
 *   php seed.php          crée les tables si besoin, les rôles, puis l'administrateur
 *   php seed.php --demo   charge les données de démonstration (seed.sql, base vide),
 *                         qui contiennent déjà un administrateur de test
 *
 * L'administrateur est demandé au clavier. Pour un lancement sans saisie :
 *   ADMIN_NOM="..." ADMIN_EMAIL="..." ADMIN_MDP="..." php seed.php
 *
 * Le formulaire d'inscription ne crée que des comptes « Utilisateur » :
 * ce script est le seul moyen d'obtenir le premier administrateur.
 */

declare(strict_types=1);

use app\models\UserModel;

if (php_sapi_name() !== 'cli') {
	http_response_code(404);
	exit;
}

$ds = DIRECTORY_SEPARATOR;
require __DIR__ . '/vendor/autoload.php';
require __DIR__ . '/app/models/UserModel.php';

$fichierConfig = __DIR__ . '/app/config/config.php';
if (!file_exists($fichierConfig)) {
	fwrite(STDERR, "Fichier app/config/config.php introuvable : copiez config_sample.php.\n");
	exit(1);
}
$config = require $fichierConfig;
$demo = in_array('--demo', $argv, true);

$db = new PDO('sqlite:' . $config['database']['file_path']);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA foreign_keys = ON');

// 1. Tables
$tableExiste = $db->query("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'User'")->fetchColumn();
if ($tableExiste === false) {
	$db->exec(file_get_contents(__DIR__ . '/schema.sql'));
	echo "Tables créées à partir de schema.sql.\n";
}
$db->exec('CREATE UNIQUE INDEX IF NOT EXISTS user_email_unique ON "User" (email)');

// Tables ajoutées après les premières bases (AuditLog, OrderStatusHistory, PasswordReset, EmailVerification) : créées ici si besoin.
// C'est la partie de schema.sql qui suit le repère « === AuditLog », écrite en IF NOT EXISTS.
$manquantes = [];
foreach (['AuditLog', 'OrderStatusHistory', 'PasswordReset', 'EmailVerification'] as $table) {
	$existe = $db->query("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = '$table'")->fetchColumn();
	if ($existe === false) {
		$manquantes[] = $table;
	}
}
if ($manquantes !== []) {
	$schema = file_get_contents(__DIR__ . '/schema.sql');
	$db->exec(substr($schema, strpos($schema, '-- === AuditLog')));
	echo 'Table(s) créée(s) : ' . implode(', ', $manquantes) . ".\n";
}

// Le lien Customer.user_id (compte = client) n'existe plus : le client se choisit à la commande
$colonnes = $db->query('PRAGMA table_info("Customer")')->fetchAll(PDO::FETCH_COLUMN, 1);
if (in_array('user_id', $colonnes, true)) {
	$db->exec('DROP INDEX IF EXISTS uq_customer_user');
	$db->exec('ALTER TABLE "Customer" DROP COLUMN user_id');
	echo "Colonne Customer.user_id supprimée.\n";
}

// Colonne Product.stock, ajoutée après les premières bases
$colonnes = $db->query('PRAGMA table_info("Product")')->fetchAll(PDO::FETCH_COLUMN, 1);
if (!in_array('stock', $colonnes, true)) {
	$db->exec('ALTER TABLE "Product" ADD COLUMN stock INTEGER CHECK (stock IS NULL OR stock >= 0)');
	echo "Colonne Product.stock ajoutée.\n";
}
// Colonne "User".email_verified_at (vérification de l'adresse, niveau 3).
// Les comptes qui existaient avant sont considérés comme vérifiés : ils ont été créés avant
// l'envoi des liens, et les bloquer d'un coup couperait l'accès à tous les comptes existants.
$colonnes = array_column($db->query('PRAGMA table_info("User")')->fetchAll(PDO::FETCH_ASSOC), 'name');
if (!in_array('email_verified_at', $colonnes, true)) {
	$db->exec('ALTER TABLE "User" ADD COLUMN email_verified_at TEXT DEFAULT NULL');
	$db->exec("UPDATE \"User\" SET email_verified_at = datetime('now')");
	echo "Colonne User.email_verified_at ajoutée (comptes existants marqués vérifiés).\n";
}

// 2. Rôles, et données de démonstration si demandées
$baseVide = (int) $db->query('SELECT count(*) FROM "Role"')->fetchColumn() === 0;
if ($demo && $baseVide) {
	$db->exec(file_get_contents(__DIR__ . '/seed.sql'));
	echo "Données de démonstration chargées à partir de seed.sql.\n";
} elseif ($demo) {
	echo "La base contient déjà des données : seed.sql n'a pas été rechargé.\n";
} elseif ($baseVide) {
	$db->exec("INSERT INTO \"Role\" (libelle) VALUES ('Utilisateur'), ('Gestionnaire'), ('Administrateur')");
	echo "Rôles créés.\n";
}

// 3. Premier administrateur
$users = new UserModel($db);
$idAdmin = $users->idRole('Administrateur');
if ($idAdmin === null) {
	fwrite(STDERR, "Le rôle « Administrateur » est absent de la base.\n");
	exit(1);
}

$stmt = $db->prepare('SELECT email FROM "User" WHERE id_role = ? AND deleted_at IS NULL');
$stmt->execute([$idAdmin]);
$existant = $stmt->fetchColumn();
if ($existant !== false) {
	echo "Un administrateur existe déjà ($existant) : rien à faire.\n";
	exit(0);
}

/** Lit une valeur dans l'environnement, sinon au clavier (sans écho pour un mot de passe). */
function demander(string $variable, string $question, bool $secret = false): string
{
	$valeur = getenv($variable);
	if ($valeur !== false) {
		return $valeur;
	}
	$masquer = $secret && stream_isatty(STDIN) && DIRECTORY_SEPARATOR === '/';
	echo $question . ' : ';
	if ($masquer) {
		shell_exec('stty -echo');
	}
	$valeur = fgets(STDIN);
	if ($masquer) {
		shell_exec('stty echo');
		echo "\n";
	}
	if ($valeur === false) {
		fwrite(STDERR, "\nSaisie interrompue.\n");
		exit(1);
	}
	return rtrim($valeur, "\r\n");
}

echo "Création du premier administrateur.\n";
$nom = demander('ADMIN_NOM', 'Nom');
$email = demander('ADMIN_EMAIL', 'E-mail');
$motDePasse = demander('ADMIN_MDP', 'Mot de passe (8 caractères minimum)', true);
if (getenv('ADMIN_MDP') === false && demander('ADMIN_MDP', 'Confirmation', true) !== $motDePasse) {
	fwrite(STDERR, "Les deux mots de passe ne sont pas identiques.\n");
	exit(1);
}

$erreurs = UserModel::valider($nom, $email, $motDePasse);
if ($erreurs === [] && $users->emailExiste($email)) {
	$erreurs['email'] = 'Cette adresse e-mail est déjà utilisée.';
}
if ($erreurs !== []) {
	fwrite(STDERR, implode("\n", $erreurs) . "\n");
	exit(1);
}

// Premier administrateur créé au clavier par la personne qui installe : adresse considérée comme vérifiée
$users->marquerVerifie($users->creer($nom, $email, $motDePasse, $idAdmin));
echo 'Administrateur créé : ' . UserModel::normaliserEmail($email) . "\n";
