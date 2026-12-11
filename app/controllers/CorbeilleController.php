<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\CorbeilleModel;
use app\utils\Audit;
use app\utils\Flash;
use app\utils\Journal;
use flight\Engine;
use PDOException;

/**
 * Corbeille (routes /admin, réservées à l'administrateur) : restauration et suppression définitive
 * des clients et des produits supprimés. Les règles sur les données liées sont dans CorbeilleModel.
 */
class CorbeilleController
{
	private const RETOUR = '/admin/corbeille';

	protected Engine $app;
	private CorbeilleModel $corbeille;

	public function __construct(Engine $app)
	{
		$this->app = $app;
		$this->corbeille = new CorbeilleModel($app->db());
	}

	public function index(): void
	{
		$this->app->render('admin/corbeille', [
			'clients' => $this->corbeille->clients(),
			'produits' => $this->corbeille->produits(),
		], 'contenu');
		$this->app->render('layout', [
			'titre' => 'Corbeille',
			'user' => $this->app->get('user'),
			'filAriane' => [['Corbeille', null]],
		]);
	}

	// ---------- Clients ----------

	public function restaurerClient($id): void
	{
		$id = (int) $id;
		$client = $this->corbeille->client($id);
		$resultat = $this->executer(fn() => $this->corbeille->restaurerClient($id));

		if ($resultat === CorbeilleModel::OK) {
			Audit::enregistrer('client_restauration', $this->moi(), null, 'client n° ' . $id . ' (' . $client['nom'] . ')');
			Flash::succes('Client ' . $client['nom'] . ' restauré : il apparaît de nouveau dans la liste des clients.');
		} elseif ($resultat === CorbeilleModel::EMAIL_PRIS) {
			$autre = $this->corbeille->clientActifAvecEmail($client['email'], $id);
			Flash::erreur('Restauration impossible : le client actif « ' . ($autre['nom'] ?? '?') . ' » (n° ' . (int) ($autre['id'] ?? 0)
				. ') utilise déjà l’adresse ' . $client['email'] . '. Modifiez son adresse, puis réessayez.');
		} else {
			$this->introuvable($resultat);
		}
		$this->app->redirect(self::RETOUR);
	}

	public function supprimerClient($id): void
	{
		$id = (int) $id;
		$client = $this->corbeille->client($id);
		$resultat = $this->executer(fn() => $this->corbeille->supprimerClient($id));

		if ($resultat === CorbeilleModel::OK) {
			Audit::enregistrer('client_suppression_definitive', $this->moi(), null, 'client n° ' . $id . ' (' . $client['nom'] . ')');
			Flash::succes('Client ' . $client['nom'] . ' supprimé définitivement.');
		} elseif ($resultat === CorbeilleModel::DONNEES_LIEES) {
			$n = $this->corbeille->nbCommandesClient($id);
			Flash::erreur('Suppression définitive impossible : ' . $client['nom'] . ' figure dans ' . $n . ' commande' . ($n > 1 ? 's' : '')
				. ' (annulées ou supprimées comprises). Les factures doivent rester lisibles : le client reste dans la corbeille.');
		} else {
			$this->introuvable($resultat);
		}
		$this->app->redirect(self::RETOUR);
	}

	// ---------- Produits ----------

	public function restaurerProduit($id): void
	{
		$id = (int) $id;
		$produit = $this->corbeille->produit($id);
		$resultat = $this->executer(fn() => $this->corbeille->restaurerProduit($id));

		if ($resultat === CorbeilleModel::OK) {
			Audit::enregistrer('produit_restauration', $this->moi(), null, 'produit n° ' . $id . ' (' . $produit['libelle'] . ')');
			Flash::succes('Produit ' . $produit['libelle'] . ' restauré, avec son prix et son stock d’avant la suppression.');
		} elseif ($resultat === CorbeilleModel::CATEGORIE_SUPPRIMEE) {
			Flash::erreur('Restauration impossible : la catégorie « ' . $produit['categorie'] . ' » de ce produit est supprimée.');
		} else {
			$this->introuvable($resultat);
		}
		$this->app->redirect(self::RETOUR);
	}

	public function supprimerProduit($id): void
	{
		$id = (int) $id;
		$produit = $this->corbeille->produit($id);
		$resultat = $this->executer(fn() => $this->corbeille->supprimerProduit($id));

		if ($resultat === CorbeilleModel::OK) {
			Audit::enregistrer('produit_suppression_definitive', $this->moi(), null, 'produit n° ' . $id . ' (' . $produit['libelle'] . ')');
			Flash::succes('Produit ' . $produit['libelle'] . ' supprimé définitivement.');
		} elseif ($resultat === CorbeilleModel::DONNEES_LIEES) {
			$n = $this->corbeille->nbLignesProduit($id);
			Flash::erreur('Suppression définitive impossible : ' . $produit['libelle'] . ' figure dans ' . $n . ' ligne' . ($n > 1 ? 's' : '')
				. ' de commande (annulées ou supprimées comprises). Les factures doivent rester lisibles : le produit reste dans la corbeille.');
		} else {
			$this->introuvable($resultat);
		}
		$this->app->redirect(self::RETOUR);
	}

	// ---------- Utilitaires ----------

	/** Exécute l'opération ; une erreur de base est journalisée et devient un message, pas une page 500. */
	private function executer(callable $operation): string
	{
		try {
			return $operation();
		} catch (PDOException $e) {
			Journal::erreur($e);
			return 'erreur';
		}
	}

	private function introuvable(string $resultat): void
	{
		if ($resultat === 'erreur') {
			Flash::erreur('L’opération n’a pas pu être faite. Réessayez dans un instant.');
		} else {
			// Élément absent de la corbeille : déjà restauré, déjà supprimé, ou jamais supprimé
			Flash::avertissement('Cet élément n’est pas (ou plus) dans la corbeille.');
		}
	}

	private function moi(): int
	{
		return (int) $this->app->get('user')['id'];
	}
}
