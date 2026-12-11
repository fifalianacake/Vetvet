<?php

declare(strict_types=1);

namespace app\middlewares;

use app\utils\Csrf;
use flight\Engine;

class CsrfMiddleware
{
	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function before(array $params): void
	{
		$request = $this->app->request();
		if (in_array($request->method, ['GET', 'HEAD', 'OPTIONS'], true)) {
			return;
		}

		$jeton = $request->data[Csrf::CHAMP] ?? null;
		if (is_string($jeton) && Csrf::verifier($jeton)) {
			return;
		}

		$view = $this->app->view();
		$page = $view->fetch('layout', [
			'titre' => 'Formulaire expiré',
			'user' => $this->app->get('user'),
			'contenu' => $view->fetch('errors/403', [
				'message' => 'Formulaire expiré ou déjà envoyé. Recommencez depuis la page précédente.',
			]),
		]);
		$this->app->halt(403, $page);
	}
}
