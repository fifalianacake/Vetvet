<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\EmailVerificationModel;
use app\models\UserModel;
use app\utils\Csrf;
use app\utils\Flash;
use flight\Engine;


class ProfilController
{
	private const CHAMPS_PROFIL = ['nom', 'email'];
	private const CHAMPS_MOT_DE_PASSE = ['ancien_mot_de_passe', 'mot_de_passe', 'confirmation'];

	protected Engine $app;
	private UserModel $users;

	public function __construct(Engine $app)
	{
		$this->app = $app;
		$this->users = new UserModel($app->db());
	}

	public function show(): void
	{
		$user = $this->app->get('user');
		$this->page(['anciens' => ['nom' => $user['nom'], 'email' => $user['email']]]);
	}

	public function modifier(): void
	{
		$this->refuserChampsInattendus(self::CHAMPS_PROFIL);

		$user = $this->app->get('user');
		$id = (int) $user['id'];
		$data = $this->app->request()->data;
		$nom = trim((string) $data->nom);
		$email = UserModel::normaliserEmail((string) $data->email);

		$changeEmail = $email !== $user['email'];

		$erreurs = UserModel::validerIdentite($nom, $email);
		if ($changeEmail && !isset($erreurs['email'])) {
			if ($this->users->emailPrisParAutre($email, $id)) {
				$erreurs['email'] = 'Cette adresse e-mail est déjà utilisée.';
			} elseif (!VerificationController::peutEnvoyer($this->app, $id)) {
				$erreurs['email'] = 'Trop de liens envoyés en une heure. Réessayez plus tard.';
			}
		}

		if ($erreurs !== []) {
			$this->app->response()->status(422);
			$this->page(['erreurs' => $erreurs, 'anciens' => ['nom' => $nom, 'email' => $email]]);
			return;
		}

		$this->users->modifierNom($id, $nom);
		if ($changeEmail) {
			VerificationController::envoyerLien($this->app, $id, $nom, $email, true);
			Flash::succes('Un lien de confirmation a été envoyé à ' . $email . '. Votre adresse actuelle (' . $user['email'] . ') reste celle du compte tant que vous ne l\'avez pas ouvert.');
		} else {
			Flash::succes('Votre profil a été mis à jour.');
		}
		$this->rediriger('/profil');
	}

	public function changerMotDePasse(): void
	{
		$this->refuserChampsInattendus(self::CHAMPS_MOT_DE_PASSE);

		$user = $this->app->get('user');
		$id = (int) $user['id'];
		$data = $this->app->request()->data;
		$ancien = (string) $data->ancien_mot_de_passe;
		$nouveau = (string) $data->mot_de_passe;
		$confirmation = (string) $data->confirmation;

		$erreurs = [];
		$hache = $this->users->hacheMotDePasse($id);
		if ($hache === null || !password_verify($ancien, $hache)) {
			$erreurs['ancien_mot_de_passe'] = 'Le mot de passe actuel est incorrect.';
		}
		$erreurMdp = UserModel::validerMotDePasse($nouveau);
		if ($erreurMdp !== null) {
			$erreurs['mot_de_passe'] = $erreurMdp;
		}
		if ($nouveau !== $confirmation) {
			$erreurs['confirmation'] = 'Les deux mots de passe ne sont pas identiques.';
		}

		if ($erreurs !== []) {
			$this->app->response()->status(422);
			$this->page([
				'erreursMdp' => $erreurs,
				'anciens' => ['nom' => $user['nom'], 'email' => $user['email']],
			]);
			return;
		}

		$this->users->changerMotDePasse($id, $nouveau);
		session_regenerate_id(true);
		Flash::succes('Votre mot de passe a été changé.');
		$this->rediriger('/profil');
	}

	
	private function refuserChampsInattendus(array $autorises): void
	{
		$requete = $this->app->request();
		$recus = array_merge(array_keys($requete->data->getData()), array_keys($requete->query->getData()));
		// Le jeton CSRF est déjà vérifié par CsrfMiddleware
		$inattendus = array_diff($recus, [...$autorises, Csrf::CHAMP]);
		if ($inattendus === []) {
			return;
		}

		$user = $this->app->get('user');
		$view = $this->app->view();
		$page = $view->fetch('layout', [
			'titre'   => 'Requête refusée',
			'user'    => $user,
			'contenu' => '<section class="carte"><h1>Requête refusée</h1>'
				. '<p class="message message-erreur" role="alert">Le profil ne permet de modifier que le nom, l\'e-mail et le mot de passe.</p>'
				. '<p class="actions"><a class="bouton" href="/profil"><i class="bi bi-arrow-left"></i> Retour au profil</a></p></section>',
		]);
		$this->app->halt(400, $page);
	}

	private function page(array $data): void
	{
		$user = $this->app->get('user');
		$data += [
			'erreurs' => [], 'erreursMdp' => [], 'anciens' => [], 'role' => $user['role'],
			'emailActuel' => $user['email'],
			'emailVerifie' => !empty($user['email_verified_at']),
			'emailEnAttente' => (new EmailVerificationModel($this->app->db()))->changementEnAttente((int) $user['id']),
		];
		$this->app->render('profil/show', $data, 'contenu');
		// L'en-tête affiche le nom enregistré, pas celui en cours de saisie
		$this->app->render('layout', ['titre' => 'Mon profil', 'user' => $user, 'filAriane' => [['Mon profil', null]]]);
	}

	private function rediriger(string $url): void
	{
		$this->app->redirect($url);
		exit;
	}
}
