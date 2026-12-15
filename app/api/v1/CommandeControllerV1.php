<?php

namespace app\api\v1;

use app\models\CommandeModel;
use flight\Engine;

class CommandeControllerV1
{
	protected Engine $app;

	public function __construct($app)
	{
		$this->app = $app;
	}

	public function lister()
	{
		$this->app->json(array_map([$this, 'champsPublics'], CommandeModel::lister()));
	}

	public function lire($id)
	{
		$commande = CommandeModel::trouver((int) $id);
		if ($commande === null) {
			$this->app->json(['erreur' => 'Commande introuvable'], 404);
			return;
		}
		$this->app->json($this->champsPublics($commande));
	}

	private function champsPublics(array $commande): array
	{
		unset($commande['user_id']);
		return $commande;
	}
}
