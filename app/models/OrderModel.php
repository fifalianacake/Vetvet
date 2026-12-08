<?php
namespace app\models;

class OrderModel
{
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function find($id)
    {
        $stmt = $this->db->prepare('SELECT o.id, o."date", o.prix_total, o.customer_id,
                c.nom AS client_nom, c.deleted_at AS client_supprime
            FROM "Order" o
            JOIN "Customer" c ON c.id = o.customer_id
            WHERE o.id = ? AND o.deleted_at IS NULL');
        $stmt->execute([(int) $id]);
        $facture = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $facture === false ? null : $facture;
    }

    // pas une requête par ligne
    // l.pu est le prix enregistré au moment de la facture
    public function lignes($id)
    {
        $stmt = $this->db->prepare('SELECT l.id, l.qty, l.pu, l.qty * l.pu AS total_ligne,
                p.id AS product_id, p.libelle, p.photo, p.deleted_at AS produit_supprime,
                c.libelle AS categorie
            FROM "OrderLine" l
            JOIN "Product" p ON p.id = l.product_id
            JOIN "Category" c ON c.id = p.category_id
            WHERE l.order_id = ? AND l.deleted_at IS NULL
            ORDER BY l.id');
        $stmt->execute([(int) $id]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function annuler($id)
    {
        $maintenant = date('Y-m-d H:i:s');
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('UPDATE "OrderLine" SET deleted_at = ? WHERE order_id = ? AND deleted_at IS NULL');
            $stmt->execute([$maintenant, (int) $id]);
            $stmt = $this->db->prepare('UPDATE "Order" SET deleted_at = ? WHERE id = ? AND deleted_at IS NULL');
            $stmt->execute([$maintenant, (int) $id]);
            $this->db->commit();
        } catch (\PDOException $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
