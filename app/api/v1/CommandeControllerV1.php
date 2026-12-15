<?php

namespace app\api\v1;

use app\models\OrderModel;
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
		$this->app->json((new OrderModel($this->app->db()))->lister());
	}

	public function lire($id)
	{
		$commande = (new OrderModel($this->app->db()))->find($id);
		if ($commande === null) {
			$this->app->json(['erreur' => 'Commande introuvable'], 404);
			return;
		}
		unset($commande['user_id'], $commande['cree_par']);
		$this->app->json($commande);
	}
}
