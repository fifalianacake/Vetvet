<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\CustomerModel;
use app\models\UserModel;
use app\utils\Audit;
use app\utils\Flash;
use flight\Engine;
use PDOException;

class AuthController
{
	private const ERREUR_CONNEXION = 'E-mail ou mot de passe incorrect';

	private const HACHE_FACTICE = '$2y$12$20F/rVYu5KgjEgqCa18kFu7B5sQ/R1hDpWjPW7/.hhojxv/QM64RC';

	protected Engine $app;
	private UserModel $users;

	//inscription
	public function __construct(Engine $app)
	{
		$this->app = $app;
		$this->users = new UserModel($app->db());
	}


	public function showRegister(): void
	{
		$this->redirigerSiConnecte();
		$this->page('auth/register', 'Inscription');
	}

	public function register(): void
	{
		$this->redirigerSiConnecte();

		$data = $this->app->request()->data;
		$nom = trim((string) $data->nom);
		$email = UserModel::normaliserEmail((string) $data->email);
		$motDePasse = (string) $data->mot_de_passe;
		$confirmation = (string) $data->confirmation;

		$erreurs = UserModel::valider($nom, $email, $motDePasse);
		if ($motDePasse !== $confirmation) {
			$erreurs['confirmation'] = 'Les deux mots de passe ne sont pas identiques.';
		}
		if (!isset($erreurs['email']) && $this->users->emailExiste($email)) {
			$erreurs['email'] = 'Cette adresse e-mail est déjà utilisée.';
		}

		if ($erreurs === []) {
			$idRole = $this->users->idRole(UserModel::ROLE_PAR_DEFAUT);
			if ($idRole === null) {
				$this->app->halt(500, 'Inscription indisponible pour le moment.');
			}
			// Le compte et sa fiche client sont créés ensemble : si l'un échoue, rien n'est enregistré
			$db = $this->app->db();
			$db->beginTransaction();
			try {
				$userId = $this->users->creer($nom, $email, $motDePasse, $idRole);
				if ((new CustomerModel($db))->relierOuCreerPourCompte($userId, $nom, $email)) {
					$db->commit();
				} else {
					$db->rollBack();
					$erreurs['email'] = 'Cette adresse e-mail est déjà utilisée.';
				}
			} catch (PDOException $e) {
				$db->rollBack();
				if ($e->getCode() !== '23000') {
					throw $e;
				}
				$erreurs['email'] = 'Cette adresse e-mail est déjà utilisée.';
			}
		}

		if ($erreurs !== []) {
			$this->app->response()->status(422);
			$this->page('auth/register', 'Inscription', [
				'erreurs' => $erreurs,
				'anciens' => ['nom' => $nom, 'email' => $email],
			]);
			return;
		}

		VerificationController::envoyerLien($this->app, $userId, $nom, $email, false);
		Flash::succes('Votre compte est créé. Un lien de vérification a été envoyé à ' . $email . ' : ouvrez-le pour accéder à toutes les pages. Vous pouvez déjà vous connecter.');
		$this->rediriger('/login');
	}

	//conn
	public function showLogin(): void
	{
		$this->redirigerSiConnecte();
		$this->page('auth/login', 'Connexion');
	}

	public function login(): void
	{
		$this->redirigerSiConnecte();

		$data = $this->app->request()->data;
		$email = UserModel::normaliserEmail((string) $data->email);
		$motDePasse = (string) $data->mot_de_passe;

		$attente = $this->secondesDeBlocage();
		if ($attente > 0) {
			$this->echecConnexion($this->messageBlocage($attente), 429, $email);
			return;
		}

		$user = $this->users->trouverActifParEmail($email);
		$valide = password_verify($motDePasse, $user['mot_de_passe'] ?? self::HACHE_FACTICE);

		if ($user === null || !$valide) {
			Audit::enregistrer('login_echec', $user === null ? null : (int) $user['id'], $email);
			$attente = $this->compterEchec();
			if ($attente > 0) {
				Audit::enregistrer('login_blocage', $user === null ? null : (int) $user['id'], $email, 'durée ' . $attente . ' s');
				$this->echecConnexion($this->messageBlocage($attente), 429, $email);
			} else {
				$this->echecConnexion(self::ERREUR_CONNEXION, 401, $email);
			}
			return;
		}

		if (password_needs_rehash($user['mot_de_passe'], PASSWORD_DEFAULT)) {
			$this->users->changerMotDePasse((int) $user['id'], $motDePasse);
		}

		session_regenerate_id(true);
		$_SESSION = ['user_id' => (int) $user['id']];
		$this->rediriger('/');
	}


	public function logout(): void
	{
		self::detruireSession();
		$this->rediriger('/login');
	}

	public static function detruireSession(): void
	{
		$_SESSION = [];
		if (session_status() === PHP_SESSION_ACTIVE) {
			$p = session_get_cookie_params();
			setcookie(session_name(), '', [
				'expires'  => time() - 3600,
				'path'     => $p['path'],
				'domain'   => $p['domain'],
				'secure'   => $p['secure'],
				'httponly' => $p['httponly'],
				'samesite' => $p['samesite'],
			]);
			session_destroy();
		}
	}


	private function secondesDeBlocage(): int
	{
		$jusqua = (int) ($_SESSION['login_bloque_jusqu'] ?? 0);
		if ($jusqua > time()) {
			return $jusqua - time();
		}
		unset($_SESSION['login_bloque_jusqu']);
		return 0;
	}

	private function compterEchec(): int
	{
		$config = $this->app->get('auth');
		$max = (int) ($config['max_echecs'] ?? 5);
		$duree = (int) ($config['duree_blocage'] ?? 120);

		$_SESSION['login_echecs'] = (int) ($_SESSION['login_echecs'] ?? 0) + 1;
		if ($_SESSION['login_echecs'] < $max) {
			return 0;
		}
		$_SESSION['login_echecs'] = 0;
		$_SESSION['login_bloque_jusqu'] = time() + $duree;
		return $duree;
	}

	private function messageBlocage(int $secondes): string
	{
		$minutes = (int) ceil($secondes / 60);
		return 'Trop de tentatives. Réessayez dans ' . $minutes . ' minute' . ($minutes > 1 ? 's' : '') . '.';
	}

	private function echecConnexion(string $message, int $statut, string $email): void
	{
		$this->app->response()->status($statut);
		$this->page('auth/login', 'Connexion', [
			'erreur'  => $message,
			'anciens' => ['email' => $email],
		]);
	}

	//utils
	
	private function page(string $vue, string $titre, array $data = []): void
	{
		$data += ['erreurs' => [], 'anciens' => [], 'erreur' => null];
		$this->app->render($vue, $data, 'contenu');
		$this->app->render('layout', ['titre' => $titre, 'user' => null]);
	}

	private function redirigerSiConnecte(): void
	{
		if (!empty($_SESSION['user_id'])) {
			$this->rediriger('/');
		}
	}

	/** @return never */
	private function rediriger(string $url): void
	{
		$this->app->redirect($url);
		exit;
	}
}
