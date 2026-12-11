<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\PasswordResetModel;
use app\models\UserModel;
use app\utils\Audit;
use app\utils\Flash;
use app\utils\Mail;
use flight\Engine;


class MotDePasseController
{
	public const MESSAGE_ENVOI = 'Si un compte correspond à cette adresse, un lien de réinitialisation vient d\'y être envoyé. Pensez à vérifier vos courriers indésirables.';

	protected Engine $app;
	private UserModel $users;
	private PasswordResetModel $jetons;

	public function __construct(Engine $app)
	{
		$this->app = $app;
		$this->users = new UserModel($app->db());
		$this->jetons = new PasswordResetModel($app->db());
	}

	public function showDemande(): void
	{
		$this->redirigerSiConnecte();
		$this->page('auth/mot-de-passe-oublie', 'Mot de passe oublié');
	}

	public function demande(): void
	{
		$this->redirigerSiConnecte();
		$email = UserModel::normaliserEmail((string) $this->app->request()->data->email);

		if (mb_strlen($email) > 150 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
			$this->app->response()->status(422);
			$this->page('auth/mot-de-passe-oublie', 'Mot de passe oublié', [
				'erreurs' => ['email' => 'Saisissez une adresse e-mail valide.'],
				'anciens' => ['email' => $email],
			]);
			return;
		}

		if (!$this->compterDemandeSession()) {
			$this->app->response()->status(429);
			$this->page('auth/mot-de-passe-oublie', 'Mot de passe oublié', [
				'erreur'  => 'Trop de demandes depuis ce navigateur. Réessayez dans quelques minutes.',
				'anciens' => ['email' => $email],
			]);
			return;
		}

		$config = $this->config();
		$user = $this->users->trouverActifParEmail($email);
		if ($user !== null && $this->jetons->demandesRecentes((int) $user['id'], 3600) < $config['max_par_heure']) {
			self::envoyerLien($this->app, (int) $user['id'], $user['email'], $config['duree'], null);
		}

		Flash::succes(self::MESSAGE_ENVOI);
		$this->rediriger('/login');
	}


	public function showReinitialiser(string $jeton): void
	{
		$this->redirigerSiConnecte();
		$this->proteger();
		if ($this->jetons->trouverValide($jeton) === null) {
			$this->lienInvalide();
			return;
		}
		$this->page('auth/reinitialiser', 'Nouveau mot de passe', ['jeton' => $jeton]);
	}

	public function reinitialiser(string $jeton): void
	{
		$this->redirigerSiConnecte();
		$this->proteger();
		$reset = $this->jetons->trouverValide($jeton);
		if ($reset === null) {
			$this->lienInvalide();
			return;
		}

		$data = $this->app->request()->data;
		$motDePasse = (string) $data->mot_de_passe;
		$erreurs = [];
		$erreurMdp = UserModel::validerMotDePasse($motDePasse);
		if ($erreurMdp !== null) {
			$erreurs['mot_de_passe'] = $erreurMdp;
		}
		if ($motDePasse !== (string) $data->confirmation) {
			$erreurs['confirmation'] = 'Les deux mots de passe ne sont pas identiques.';
		}
		if ($erreurs !== []) {
			$this->app->response()->status(422);
			$this->page('auth/reinitialiser', 'Nouveau mot de passe', ['jeton' => $jeton, 'erreurs' => $erreurs]);
			return;
		}

		$db = $this->app->db();
		$db->beginTransaction();
		if (!$this->jetons->consommer($reset['id'])) {
			$db->rollBack();
			$this->lienInvalide(); 
			return;
		}
		$this->users->changerMotDePasse($reset['user_id'], $motDePasse);
		$db->commit();
		Audit::enregistrer('mdp_reinitialise', $reset['user_id'], $reset['email'], 'par lien de réinitialisation');

		Flash::succes('Votre mot de passe a été changé. Vous pouvez vous connecter.');
		$this->rediriger('/login');
	}


	public static function envoyerLien(Engine $app, int $userId, string $email, int $dureeSecondes, ?int $creePar): void
	{
		$jeton = (new PasswordResetModel($app->db()))->creer($userId, $dureeSecondes, $creePar);
		$base = rtrim((string) ($app->get('url_application') ?: 'http://localhost:8000'), '/');
		$lien = $base . '/reinitialiser/' . $jeton;
		$duree = self::dureeLisible($dureeSecondes);

		$texte = $creePar === null
			? "Bonjour,\n\nVous avez demandé à changer votre mot de passe VetVet. Ouvrez ce lien pour en choisir un nouveau :\n\n$lien\n\nIl est valable $duree et ne sert qu'une fois.\nSi vous n'avez rien demandé, ignorez ce message : votre mot de passe actuel reste valable."
			: "Bonjour,\n\nUn administrateur de VetVet a lancé la réinitialisation de votre mot de passe. Ouvrez ce lien pour en choisir un nouveau :\n\n$lien\n\nIl est valable $duree et ne sert qu'une fois.";
		Mail::envoyer($email, 'VetVet : réinitialisation de votre mot de passe', $texte);
	}

	public static function dureeLisible(int $secondes): string
	{
		if ($secondes % 3600 === 0) {
			$h = intdiv($secondes, 3600);
			return $h . ' heure' . ($h > 1 ? 's' : '');
		}
		$m = (int) ceil($secondes / 60);
		return $m . ' minute' . ($m > 1 ? 's' : '');
	}


	/** @return array{duree:int,duree_admin:int,max_par_heure:int,max_par_session:int} */
	private function config(): array
	{
		$auth = $this->app->get('auth') ?? [];
		return [
			'duree'           => (int) ($auth['reinit_duree'] ?? 30 * 60),
			'duree_admin'     => (int) ($auth['reinit_duree_admin'] ?? 24 * 60 * 60),
			'max_par_heure'   => (int) ($auth['reinit_max_par_heure'] ?? 3),
			'max_par_session' => (int) ($auth['reinit_max_par_session'] ?? 5),
		];
	}

	private function compterDemandeSession(): bool
	{
		$depuis = time() - 15 * 60;
		$demandes = array_filter($_SESSION['reinit_demandes'] ?? [], fn($t) => is_int($t) && $t > $depuis);
		if (count($demandes) >= $this->config()['max_par_session']) {
			$_SESSION['reinit_demandes'] = array_values($demandes);
			return false;
		}
		$demandes[] = time();
		$_SESSION['reinit_demandes'] = array_values($demandes);
		return true;
	}

	private function proteger(): void
	{
		$this->app->response()->header('Referrer-Policy', 'no-referrer');
		$this->app->response()->header('Cache-Control', 'no-store');
	}

	private function lienInvalide(): void
	{
		$this->app->response()->status(400);
		$this->page('auth/lien-invalide', 'Lien invalide');
	}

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
