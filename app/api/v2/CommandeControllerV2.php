<?php

namespace app\api\v2;

use app\api\Reponse;
use app\models\CommandeModel;
use CommandePresenterV2;
use Flight;
use flight\Engine;

class CommandeControllerV2
{
	protected Engine $app;

	public function __construct($app)
	{
		$this->app = $app;
	}

	public function lister()
	{
        $page = $_GET['page'] ?? 1;
        $limite = $_GET['limite'] ?? 10;
        $statut = $_GET['statut'] ?? "";
        

        $commandes = CommandeModel::lister($statut, $limite, $page);
        $data = [
            "data" => array_map([CommandePresenterV2::class, 'presenter'], $commandes),
            "meta" => [
                "page" => $page,
                "limite" => $limite,
                "total" => CommandeModel::compter($statut)
            ]
        ];

		Reponse::ok($data, 200);
	}

	public function lire($id)
	{
		$commande = CommandeModel::trouver((int) $id);
		if ($commande === null) {
			Reponse::erreur('Commande introuvable', 404);
			return;
		}
		Reponse::ok(CommandePresenterV2::presenter($commande));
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
		Flight::response()->header('Location', "/api/v2/commandes/$id");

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
