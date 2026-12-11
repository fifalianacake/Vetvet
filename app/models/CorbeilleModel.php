<?php

declare(strict_types=1);

namespace app\models;

use PDO;


class CorbeilleModel
{
	public const OK = 'ok';
	public const INTROUVABLE = 'introuvable';
	public const EMAIL_PRIS = 'email_pris';
	public const CATEGORIE_SUPPRIMEE = 'categorie_supprimee';
	public const DONNEES_LIEES = 'donnees_liees';

	private PDO $db;

	public function __construct(PDO $db)
	{
		$this->db = $db;
	}

	public function clients(): array
	{
		return $this->db->query(
			'SELECT c.id, c.nom, c.email, c.telephone, c.deleted_at, u.email AS compte,
			        (SELECT count(*) FROM "Order" o WHERE o.customer_id = c.id) AS nb_commandes
			 FROM "Customer" c
			 LEFT JOIN "User" u ON u.id = c.user_id
			 WHERE c.deleted_at IS NOT NULL
			 ORDER BY c.deleted_at DESC, c.id DESC'
		)->fetchAll(PDO::FETCH_ASSOC);
	}

	public function produits(): array
	{
		return $this->db->query(
			'SELECT p.id, p.libelle, p.pu, p.stock, p.deleted_at, cat.libelle AS categorie,
			        cat.deleted_at IS NOT NULL AS categorie_supprimee,
			        (SELECT count(*) FROM "OrderLine" l WHERE l.product_id = p.id) AS nb_lignes
			 FROM "Product" p
			 JOIN "Category" cat ON cat.id = p.category_id
			 WHERE p.deleted_at IS NOT NULL
			 ORDER BY p.deleted_at DESC, p.id DESC'
		)->fetchAll(PDO::FETCH_ASSOC);
	}

	public function client(int $id): ?array
	{
		$stmt = $this->db->prepare('SELECT id, nom, email FROM "Customer" WHERE id = ? AND deleted_at IS NOT NULL');
		$stmt->execute([$id]);
		return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
	}
	public function produit(int $id): ?array
	{
		$stmt = $this->db->prepare(
			'SELECT p.id, p.libelle, p.category_id, cat.libelle AS categorie, cat.deleted_at IS NOT NULL AS categorie_supprimee
			 FROM "Product" p JOIN "Category" cat ON cat.id = p.category_id
			 WHERE p.id = ? AND p.deleted_at IS NOT NULL'
		);
		$stmt->execute([$id]);
		return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
	}

	public function clientActifAvecEmail(?string $email, int $id): ?array
	{
		if ($email === null || $email === '') {
			return null;
		}
		$stmt = $this->db->prepare(
			'SELECT id, nom FROM "Customer" WHERE lower(email) = lower(?) AND id <> ? AND deleted_at IS NULL'
		);
		$stmt->execute([$email, $id]);
		return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
	}

	public function restaurerClient(int $id): string
	{
		$client = $this->client($id);
		if ($client === null) {
			return self::INTROUVABLE;
		}
		if ($this->clientActifAvecEmail($client['email'], $id) !== null) {
			return self::EMAIL_PRIS;
		}
		$stmt = $this->db->prepare('UPDATE "Customer" SET deleted_at = NULL WHERE id = ? AND deleted_at IS NOT NULL');
		$stmt->execute([$id]);
		return $stmt->rowCount() === 1 ? self::OK : self::INTROUVABLE;
	}

	public function restaurerProduit(int $id): string
	{
		$produit = $this->produit($id);
		if ($produit === null) {
			return self::INTROUVABLE;
		}
		if ((int) $produit['categorie_supprimee'] === 1) {
			return self::CATEGORIE_SUPPRIMEE;
		}
		$stmt = $this->db->prepare('UPDATE "Product" SET deleted_at = NULL WHERE id = ? AND deleted_at IS NOT NULL');
		$stmt->execute([$id]);
		return $stmt->rowCount() === 1 ? self::OK : self::INTROUVABLE;
	}

	public function nbCommandesClient(int $id): int
	{
		$stmt = $this->db->prepare('SELECT count(*) FROM "Order" WHERE customer_id = ?');
		$stmt->execute([$id]);
		return (int) $stmt->fetchColumn();
	}

	public function nbLignesProduit(int $id): int
	{
		$stmt = $this->db->prepare('SELECT count(*) FROM "OrderLine" WHERE product_id = ?');
		$stmt->execute([$id]);
		return (int) $stmt->fetchColumn();
	}

	public function supprimerClient(int $id): string
	{
		if ($this->client($id) === null) {
			return self::INTROUVABLE;
		}
		if ($this->nbCommandesClient($id) > 0) {
			return self::DONNEES_LIEES;
		}
		$stmt = $this->db->prepare('DELETE FROM "Customer" WHERE id = ? AND deleted_at IS NOT NULL');
		$stmt->execute([$id]);
		return $stmt->rowCount() === 1 ? self::OK : self::INTROUVABLE;
	}

	public function supprimerProduit(int $id): string
	{
		if ($this->produit($id) === null) {
			return self::INTROUVABLE;
		}
		if ($this->nbLignesProduit($id) > 0) {
			return self::DONNEES_LIEES;
		}
		$stmt = $this->db->prepare('DELETE FROM "Product" WHERE id = ? AND deleted_at IS NOT NULL');
		$stmt->execute([$id]);
		return $stmt->rowCount() === 1 ? self::OK : self::INTROUVABLE;
	}
}
