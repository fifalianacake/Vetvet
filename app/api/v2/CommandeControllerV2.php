<?php

namespace app\api\v2;

use app\api\Reponse;
use app\models\CommandeModel;
use Flight;
use flight\Engine;

class CommandeControllerV2
{
	private const LIMITE_DEFAUT = 10;
	private const LIMITE_MAX = 100;

	protected Engine $app;

	public function __construct($app)
	{
		$this->app = $app;
	}

	public function lister()
	{
		$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
		$limite = filter_var($_GET['limite'] ?? self::LIMITE_DEFAUT, FILTER_VALIDATE_INT);
		$statut = ($_GET['statut'] ?? '') === '' ? null : (string) $_GET['statut'];

		$champs = [];
		if ($page === false || $page < 1) {
			$champs['page'] = 'entier supérieur ou égal à 1 attendu';
		}
		if ($limite === false || $limite < 1 || $limite > self::LIMITE_MAX) {
			$champs['limite'] = 'entier entre 1 et ' . self::LIMITE_MAX . ' attendu';
		}
		if ($statut !== null && !array_key_exists($statut, CommandeModel::STATUTS)) {
			$champs['statut'] = 'statut invalide (' . implode(', ', array_keys(CommandeModel::STATUTS)) . ')';
		}
		if ($champs !== []) {
			Reponse::erreurDetaillee('VALIDATION', 'Paramètres invalides', 400, $champs);
			return;
		}

		$commandes = CommandeModel::lister($statut, $limite, ($page - 1) * $limite);
		Reponse::ok([
			'data' => array_map([CommandePresenterV2::class, 'presenter'], $commandes),
			'meta' => [
				'page' => $page,
				'limite' => $limite,
				'total' => CommandeModel::compter($statut),
			],
		]);
	}

	public function lire($id)
	{
		$commande = CommandeModel::trouver((int) $id);
		if ($commande === null) {
			Reponse::erreurDetaillee('NOT_FOUND', 'Commande introuvable', 404);
			return;
		}
		Reponse::ok(['data' => CommandePresenterV2::presenter($commande)]);
	}

	public function creer()
	{
		$data = $this->corps();
		if ($data === null) {
			return;
		}
		if (!$this->valide($data, true)) {
			return;
		}

		$id = CommandeModel::creer($data);
		Flight::response()->header('Location', "/api/v2/commandes/$id");
		Reponse::ok(['data' => CommandePresenterV2::presenter(CommandeModel::trouver($id))], 201);
	}

	public function modifier($id)
	{
		$data = $this->corps();
		if ($data === null) {
			return;
		}
		if (!$this->valide($data, false)) {
			return;
		}
		if (!CommandeModel::modifier((int) $id, $data)) {
			Reponse::erreurDetaillee('NOT_FOUND', 'Commande introuvable', 404);
			return;
		}
		Reponse::ok(['data' => CommandePresenterV2::presenter(CommandeModel::trouver((int) $id))]);
	}

	public function supprimer($id)
	{
		if (!CommandeModel::supprimer((int) $id)) {
			Reponse::erreurDetaillee('NOT_FOUND', 'Commande introuvable', 404);
			return;
		}
		Flight::halt(204, ''); 
	}

	private function corps(): ?array
	{
		$data = json_decode(Flight::request()->getBody(), true);
		if (!is_array($data)) {
			Reponse::erreurDetaillee('JSON_INVALIDE', 'Corps JSON invalide', 400);
			return null;
		}
		return $data;
	}

	private function valide(array $data, bool $creation): bool
	{
		$champs = CommandeModel::valider($data, $creation);
		if ($champs === []) {
			return true;
		}
		Reponse::erreurDetaillee('VALIDATION', 'Données invalides', 400, $champs);
		return false;
	}
}
