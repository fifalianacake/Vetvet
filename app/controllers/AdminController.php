<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\UserModel;
use app\utils\Flash;
use flight\Engine;


class AdminController
{
	protected Engine $app;
	private UserModel $users;

	public function __construct(Engine $app)
	{
		$this->app = $app;
		$this->users = new UserModel($app->db());
	}

	public function comptes(): void
	{
		$user = $this->app->get('user');
		$this->app->render('admin/comptes', [
			'comptes' => $this->users->listerComptes(),
			'dureeLien' => MotDePasseController::dureeLisible($this->dureeAdmin()),
		], 'contenu');
		$this->app->render('layout', [
			'titre' => 'Comptes',
			'user' => $user,
			'filAriane' => [['Administration', null], ['Comptes', null]],
		]);
	}

	public function reinitialiser(string $id): void
	{
		$compte = $this->users->trouverActifParId((int) $id);
		if ($compte === null) {
			$this->app->notFound();
			return;
		}

		$admin = $this->app->get('user');
		MotDePasseController::envoyerLien($this->app, (int) $compte['id'], $compte['email'], $this->dureeAdmin(), (int) $admin['id']);

		Flash::succes('Un lien de réinitialisation a été envoyé à ' . $compte['email'] . ' (valable ' . MotDePasseController::dureeLisible($this->dureeAdmin()) . '). Le mot de passe actuel reste valable tant que le lien n\'a pas servi.');
		$this->app->redirect('/admin/comptes');
		exit;
	}

	private function dureeAdmin(): int
	{
		return (int) (($this->app->get('auth') ?? [])['reinit_duree_admin'] ?? 24 * 60 * 60);
	}
}
