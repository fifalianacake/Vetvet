<?php

namespace app\models;

class ProductModel
{
    public const DOSSIER_PHOTOS = '/uploads/produits/';

    private $db;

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
    public function valider($data)
    {
        $erreurs = [];

        if ($data['libelle'] === '') {
            $erreurs['libelle'] = 'Le libelle est obligatoire.';
        } elseif (mb_strlen($data['libelle']) > 100) {
            $erreurs['libelle'] = 'Le libelle ne doit pas depasser 100 caracteres.';
        }

        if ($data['pu'] <= 0) {
            $erreurs['pu'] = 'Le Prix doit être strictement positif';
        }

        if ($data['category_id'] === '') {
            $erreurs['category_id'] = 'La catégorie est obligatoire';
        }

        return $erreurs;
    }

    public function creer($data)
    {
        $stmt = $this->db->prepare("INSERT INTO Product (libelle, pu, category_id) VALUES (:libelle, :pu, :category_id)");
        $stmt->bindValue(':libelle', $data['libelle']);
        $stmt->bindValue(':pu', (double) $data['pu']);
        $stmt->bindValue(':category_id', $data['category_id']);
        $stmt->execute();

    }
}
