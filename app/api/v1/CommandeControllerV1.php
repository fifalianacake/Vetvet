<?php

namespace app\api\v1;

use app\api\Reponse;
use app\models\CommandeModel;
use Flight;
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
		Reponse::ok(array_map([$this, 'champsPublics'], CommandeModel::lister()));
	}

	public function lire($id)
	{
		$commande = CommandeModel::trouver((int) $id);
		if ($commande === null) {
			Reponse::erreur('Commande introuvable', 404);
			return;
		}
		Reponse::ok($this->champsPublics($commande));
	}

	private function champsPublics(array $commande): array
	{
		unset($commande['user_id']);
		return $commande;
	}

	public function creer()
	{
		$data = json_decode(Flight::request()->getBody(), true);
		$erreurs = CommandeModel::valider($data);
		$keys = array_keys($erreurs);
		if (count($erreurs) > 0) {
			Reponse::erreur($keys[0]." : ".$erreurs[$keys[0]], 400);
			return;
		}
		$id = CommandeModel::creer($data);
		Reponse::ok($id, 201);
		Flight::response()->header('Location', "/api/v1/commandes/$id");

	}

	public function modifier($id)
	{
		$data = json_decode(Flight::request()->getBody(), true);
		$erreurs = CommandeModel::valider($data);
		$keys = array_keys($erreurs);
		if (count($erreurs) > 0) {
			Reponse::erreur($keys[0]." : ".$erreurs[$keys[0]], 400);
			return;
		}
		if (!CommandeModel::modifier($id, $data)) {
			Reponse::erreur('Commande Introuvable', 404);
			return;
		}
		Reponse::ok($data, 200);
	}

	public function supprimer($id)
	{
		if (!CommandeModel::supprimer($id)) {
			Reponse::erreur('Commande Introuvable', 404);
			return;
		}
		Reponse::ok([], 204);

	}
}
