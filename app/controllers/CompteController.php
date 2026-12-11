<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\UserModel;
use app\utils\Audit;
use app\utils\Flash;
use app\utils\Journal;
use flight\Engine;
use PDOException;

// Comptes et rôles (administrateur seulement : voir le groupe /admin de routes.php)
class CompteController
{
	protected Engine $app;
	private UserModel $users;

	public function __construct(Engine $app)
	{
		$this->app = $app;
		$this->users = new UserModel($app->db());
	}

	public function liste(): void
	{
		$this->app->render('admin/comptes', [
			'comptes' => $this->users->comptes(),
			'roles' => $this->users->roles(),
			'moi' => (int) $this->app->get('user')['id'],
			'dureeLien' => MotDePasseController::dureeLisible($this->dureeLienAdmin()),
		], 'contenu');
		$this->app->render('layout', [
			'titre' => 'Comptes',
			'user' => $this->app->get('user'),
			'filAriane' => [['Comptes', null]],
		]);
	}

	public function changerRole($id): void
	{
		$id = (int) $id;
		$moi = (int) $this->app->get('user')['id'];
		$retour = '/admin/comptes';

		$compte = $this->users->trouverCompte($id);
		if ($compte === null) {
			$this->app->notFound();
			return;
		}

		// Le rôle demandé doit être un rôle existant (liste fermée côté serveur)
		$demande = trim((string) $this->app->request()->data->id_role);
		$nouveau = null;
		foreach ($this->users->roles() as $role) {
			if ((string) $role['id'] === $demande) {
				$nouveau = $role;
			}
		}
		if ($nouveau === null) {
			Flash::erreur('Ce rôle n’existe pas.');
			$this->app->redirect($retour);
			return;
		}

		// Interdit de changer son propre rôle : l'administrateur connecté ne peut donc jamais être le dernier à se rétrograder
		if ($id === $moi) {
			Flash::erreur('Vous ne pouvez pas modifier votre propre rôle.');
			$this->app->redirect($retour);
			return;
		}
		if ((int) $nouveau['id'] === (int) $compte['id_role']) {
			Flash::avertissement($compte['nom'] . ' a déjà le rôle « ' . $compte['role'] . ' ».');
			$this->app->redirect($retour);
			return;
		}
		try {
			$this->users->changerRole($id, (int) $nouveau['id']);
		} catch (PDOException $e) {
			Journal::erreur($e);
			Flash::erreur('Le rôle n’a pas pu être modifié. Réessayez dans un instant.');
			$this->app->redirect($retour);
			return;
		}

		Audit::enregistrer('role_changement', $moi, null,
			'compte n° ' . $id . ' (' . $compte['nom'] . ') : ' . $compte['role'] . ' → ' . $nouveau['libelle']);
		Flash::succes('Le rôle de ' . $compte['nom'] . ' est maintenant « ' . $nouveau['libelle'] . ' ».');
		$this->app->redirect($retour);
	}

	/**
	 * Réinitialisation par l'administrateur : il ne choisit ni ne voit le nouveau mot de passe.
	 * Un lien est envoyé à l'adresse du compte, et c'est l'utilisateur qui choisit son mot de passe.
	 * Le mot de passe actuel reste valable tant que le lien n'a pas servi.
	 */
	public function reinitialiser($id): void
	{
		$compte = $this->users->trouverCompte((int) $id);
		if ($compte === null) {
			$this->app->notFound();
			return;
		}

		$moi = (int) $this->app->get('user')['id'];
		$duree = $this->dureeLienAdmin();
		MotDePasseController::envoyerLien($this->app, (int) $compte['id'], $compte['email'], $duree, $moi);
		Audit::enregistrer('mdp_lien_admin', $moi, null, 'compte n° ' . (int) $compte['id'] . ' (' . $compte['nom'] . ')');

		Flash::succes('Un lien de réinitialisation a été envoyé à ' . $compte['email'] . ' (valable ' . MotDePasseController::dureeLisible($duree) . '). Le mot de passe actuel reste valable tant que le lien n’a pas servi.');
		$this->app->redirect('/admin/comptes');
	}

	private function dureeLienAdmin(): int
	{
		return (int) (($this->app->get('auth') ?? [])['reinit_duree_admin'] ?? 24 * 60 * 60);
	}
}
