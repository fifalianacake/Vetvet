<?php

declare(strict_types=1);

namespace app\middlewares;

use flight\Engine;

class RoleMiddleware
{
	public const GESTION = ['Gestionnaire', 'Administrateur'];
	public const ADMIN = ['Administrateur'];
	public const GESTIONNAIRE = ['Gestionnaire'];
	public const COMMANDES = ['Utilisateur', 'Administrateur'];

	protected Engine $app;

	private array $roles;

	public function __construct(Engine $app, array $roles)
	{
		$this->app = $app;
		$this->roles = $roles;
	}

	/** @param array<string,mixed> $params */
	public function before(array $params): void
	{
		$user = $this->app->get('user');

		if (!is_array($user) || !in_array($user['role'], $this->roles, true)) {
			$view = $this->app->view();
			$contenu = $view->fetch('errors/403');
			$page = $view->fetch('layout', [
				'titre'   => 'Accès refusé',
				'user'    => is_array($user) ? $user : null,
				'contenu' => $contenu,
			]);
			$this->app->halt(403, $page);
		}
	}
}
