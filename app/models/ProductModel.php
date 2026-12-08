<?php

namespace app\models;

class ProductModel
{
    public const DOSSIER_PHOTOS = '/uploads/produits/';

    private $db;

    public static function urlPhoto($photo)
    {
        if (empty($photo)) {
            return null;
        }
        $fichier = basename($photo);
        if (!is_file(__DIR__ . '/../../public' . self::DOSSIER_PHOTOS . $fichier)) {
            return null;
        }
        return self::DOSSIER_PHOTOS . rawurlencode($fichier);
    }

    public function __construct($db)
    {
        $this->db = $db;
    }

    // Produit non supprimé, avec sa catégorie et le nombre de factures où il figure 
    public function find($id)
    {
        $stmt = $this->db->prepare('SELECT p.id, p.libelle, p.pu, p.photo, c.libelle AS categorie,
                (SELECT COUNT(DISTINCT l.order_id)
                 FROM "OrderLine" l
                 JOIN "Order" o ON o.id = l.order_id
                 WHERE l.product_id = p.id AND l.deleted_at IS NULL AND o.deleted_at IS NULL) AS nb_factures
            FROM "Product" p
            JOIN "Category" c ON c.id = p.category_id
            WHERE p.id = ? AND p.deleted_at IS NULL');
        $stmt->execute([(int) $id]);
        $produit = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $produit === false ? null : $produit;
    }
}
