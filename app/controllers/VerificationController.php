<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\EmailVerificationModel;
use app\models\UserModel;
use app\utils\Audit;
use app\utils\Flash;
use app\utils\Mail;
use flight\Engine;
use PDOException;


class VerificationController
{
	protected Engine $app;
	private UserModel $users;
	private EmailVerificationModel $liens;

	public function __construct(Engine $app)
	{
		$this->app = $app;
		$this->users = new UserModel($app->db());
		$this->liens = new EmailVerificationModel($app->db());
	}

	/** @return array{duree:int,max_par_heure:int} */
	public static function config(Engine $app): array
	{
		$auth = $app->get('auth') ?? [];
		return [
			'duree'         => (int) ($auth['verif_duree'] ?? 24 * 60 * 60),
			'max_par_heure' => (int) ($auth['verif_max_par_heure'] ?? 3),
		];
	}

	public static function peutEnvoyer(Engine $app, int $userId): bool
	{
		return (new EmailVerificationModel($app->db()))->demandesRecentes($userId, 3600) < self::config($app)['max_par_heure'];
	}

	public static function envoyerLien(Engine $app, int $userId, string $nom, string $email, bool $changement): void
	{
		$duree = self::config($app)['duree'];
		$jeton = (new EmailVerificationModel($app->db()))->creer($userId, $email, $duree);
		$lien = Mail::lien('/verification/' . $jeton);
		$validite = MotDePasseController::dureeLisible($duree);

		$texte = $changement
			? "Bonjour $nom,\n\nVous avez demandé à utiliser cette adresse pour votre compte VetVet. Ouvrez ce lien pour la confirmer :\n\n$lien\n\nIl est valable $validite. Tant que vous ne l'avez pas ouvert, votre ancienne adresse reste celle du compte.\nSi vous n'avez rien demandé, ignorez ce message."
			: "Bonjour $nom,\n\nBienvenue sur VetVet. Ouvrez ce lien pour confirmer votre adresse e-mail :\n\n$lien\n\nIl est valable $validite. Tant que l'adresse n'est pas confirmée, seuls l'accueil et votre profil sont accessibles.";
		Mail::envoyer($email, $changement ? 'VetVet : confirmez votre nouvelle adresse e-mail' : 'VetVet : confirmez votre adresse e-mail', $texte);
	}


	public function show(string $jeton): void
	{
		$this->proteger();
		$lien = $this->liens->trouverValide($jeton);
		if ($lien === null) {
			$this->lienInvalide();
			return;
		}
		$this->page('auth/verification', 'Confirmer l\'adresse', [
			'jeton' => $jeton,
			'email' => $lien['email'],
			'changement' => $lien['email'] !== $lien['email_actuel'],
			'ancienne' => $lien['email_actuel'],
		]);
	}

	public function confirmer(string $jeton): void
	{
		$this->proteger();
		$lien = $this->liens->trouverValide($jeton);
		if ($lien === null) {
			$this->lienInvalide();
			return;
		}
		$changement = $lien['email'] !== $lien['email_actuel'];

		$db = $this->app->db();
		$db->beginTransaction();
		try {
			if (!$this->liens->consommer($lien['id'])) {
				$db->rollBack();
				$this->lienInvalide(); 
				return;
			}
			if (!$changement) {
				$this->users->marquerVerifie($lien['user_id']);
			} elseif ($this->users->emailPrisParAutre($lien['email'], $lien['user_id'])) {
				$db->rollBack();
				$this->app->response()->status(409);
				$this->page('auth/verification-invalide', 'Adresse déjà utilisée', [
					'message' => 'Cette adresse est maintenant utilisée par un autre compte. Votre adresse actuelle (' . $lien['email_actuel'] . ') n\'a pas changé.',
				]);
				return;
			} else {
				$this->users->confirmerNouvelEmail($lien['user_id'], $lien['email']);
			}
			$db->commit();
		} catch (PDOException $e) {
			$db->rollBack();
			throw $e;
		}

		if ($changement) {
			Mail::envoyer($lien['email_actuel'], 'VetVet : votre adresse e-mail a changé',
				"Bonjour {$lien['nom']},\n\nL'adresse e-mail de votre compte VetVet est maintenant {$lien['email']}.\nSi vous n'êtes pas à l'origine de ce changement, contactez un administrateur.");
			Audit::enregistrer('email_change', $lien['user_id'], $lien['email'], 'ancienne adresse : ' . $lien['email_actuel']);
			Flash::succes('Votre nouvelle adresse e-mail (' . $lien['email'] . ') est confirmée. Utilisez-la pour vous connecter.');
		} else {
			Audit::enregistrer('email_verifie', $lien['user_id'], $lien['email']);
			Flash::succes('Votre adresse e-mail est confirmée : toutes les pages vous sont accessibles.');
		}
		$this->app->redirect(!empty($_SESSION['user_id']) ? '/' : '/login');
	}


	public function renvoyer(): void
	{
		$user = $this->app->get('user');
		if (!empty($user['email_verified_at'])) {
			Flash::avertissement('Votre adresse e-mail est déjà vérifiée.');
		} elseif (!self::peutEnvoyer($this->app, (int) $user['id'])) {
			Flash::erreur('Trop de liens envoyés en une heure. Utilisez le dernier reçu ou réessayez plus tard.');
		} else {
			self::envoyerLien($this->app, (int) $user['id'], $user['nom'], $user['email'], false);
			Flash::succes('Un nouveau lien de vérification a été envoyé à ' . $user['email'] . '. Les liens précédents ne fonctionnent plus.');
		}
		$this->app->redirect('/profil');
	}

	// ---------- Utilitaires ----------

	private function proteger(): void
	{
		$this->app->response()->header('Referrer-Policy', 'no-referrer');
		$this->app->response()->header('Cache-Control', 'no-store');
	}

	private function lienInvalide(): void
	{
		$this->app->response()->status(400);
		$this->page('auth/verification-invalide', 'Lien invalide', [
			'message' => 'Ce lien de vérification est expiré, a déjà servi ou a été remplacé par un lien plus récent.',
		]);
	}

	private function page(string $vue, string $titre, array $data): void
	{
		$id = (int) ($_SESSION['user_id'] ?? 0);
		$user = $id > 0 ? $this->users->trouverActifParId($id) : null;
		$this->app->render($vue, $data + ['connecte' => $user !== null], 'contenu');
		$this->app->render('layout', ['titre' => $titre, 'user' => $user, 'sansBandeauVerification' => true]);
	}
}
