<?php

declare(strict_types=1);

namespace app\middlewares;

use app\controllers\AuthController;
use app\models\UserModel;
use flight\Engine;


class AuthMiddleware
{
	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	/** @param array<string,mixed> $params */
	public function before(array $params): void
	{
		$id = (int) ($_SESSION['user_id'] ?? 0);
		$user = $id > 0 ? (new UserModel($this->app->db()))->trouverActifParId($id) : null;

		if ($user === null) {
			if ($id > 0) {
				AuthController::detruireSession();
			}
			$this->app->redirect('/login');
			exit;
		}

		$this->app->set('user', $user);
	}
}
