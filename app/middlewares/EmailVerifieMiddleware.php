<?php

declare(strict_types=1);

namespace app\middlewares;

use flight\Engine;


class EmailVerifieMiddleware
{
	public const CHEMINS_AUTORISES = ['/', '/profil', '/profil/mot-de-passe', '/verification/renvoyer'];

	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	/** @param array<string,mixed> $params */
	public function before(array $params): void
	{
		$user = $this->app->get('user');
		if (!is_array($user) || !empty($user['email_verified_at'])) {
			return;
		}

		$chemin = rtrim((string) parse_url($this->app->request()->url, PHP_URL_PATH), '/') ?: '/';
		if (in_array($chemin, self::CHEMINS_AUTORISES, true)) {
			return;
		}

		$view = $this->app->view();
		$page = $view->fetch('layout', [
			'titre'   => 'Adresse à vérifier',
			'user'    => $user,
			'sansBandeauVerification' => true,
			'contenu' => $view->fetch('auth/email-a-verifier', ['email' => $user['email']]),
		]);
		$this->app->halt(403, $page);
	}
}
