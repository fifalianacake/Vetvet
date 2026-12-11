<?php

namespace app\models;

class ProductModel
{
    public const SEUIL_STOCK_BAS = 5;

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

    public function find($id)
    {
        $stmt = $this->db->prepare('SELECT p.id, p.libelle, p.pu, p.photo, p.category_id, p.stock, c.libelle AS categorie,
                (SELECT COUNT(DISTINCT l.order_id)
                 FROM "OrderLine" l
                 JOIN "Order" o ON o.id = l.order_id
                 WHERE l.product_id = p.id AND l.deleted_at IS NULL AND o.deleted_at IS NULL
                   AND o.statut <> \'cancelled\') AS nb_factures
            FROM "Product" p
            JOIN "Category" c ON c.id = p.category_id
            WHERE p.id = ? AND p.deleted_at IS NULL');
        $stmt->execute([(int) $id]);
        $produit = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $produit === false ? null : $produit;
    }
    private function categorieExiste($id)
    {
        $stmt = $this->db->prepare('SELECT 1 FROM "Category" WHERE id = ? AND deleted_at IS NULL');
        $stmt->execute([(int) $id]);
        return $stmt->fetchColumn() !== false;
    }

    public const TRIS = ['id' => 'p.id', 'libelle' => 'p.libelle', 'categorie' => 'c.libelle', 'pu' => 'p.pu', 'stock' => 'p.stock IS NULL, p.stock'];  // produits non suivis (NULL) toujours en dernier

    private function whereFiltres($filtres)
    {
        $where = 'p.deleted_at IS NULL AND p.libelle LIKE :libelle';
        if ($filtres['category_id'] !== '') {
            $where .= ' AND p.category_id = :category_id';
        }
        if (($filtres['stock'] ?? '') === 'bas') {
            $where .= ' AND p.stock IS NOT NULL AND p.stock <= ' . (int) self::SEUIL_STOCK_BAS;
        }
        return $where;
    }

    private function lierFiltres($stmt, $filtres)
    {
        $stmt->bindValue(':libelle', '%' . $filtres['libelle'] . '%');
        if ($filtres['category_id'] !== '') {
            $stmt->bindValue(':category_id', (int) $filtres['category_id']);
        }
    }

    public function listFiltree($filtres, $tri, $ordre, $limit, $offset)
    {
        $stmt = $this->db->prepare('SELECT p.id, p.libelle, p.pu, p.stock, c.libelle AS categorie
            FROM "Product" p
            JOIN "Category" c ON c.id = p.category_id
            WHERE ' . $this->whereFiltres($filtres) . '
            ORDER BY ' . self::TRIS[$tri] . ' ' . $ordre . ' LIMIT :limit OFFSET :offset');
        $this->lierFiltres($stmt, $filtres);
        $stmt->bindValue(':limit', (int) $limit, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int) $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function countFiltree($filtres)
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM "Product" p WHERE ' . $this->whereFiltres($filtres));
        $this->lierFiltres($stmt, $filtres);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    public function listActifs()
    {
        return $this->db->query('SELECT id, libelle, pu FROM "Product" WHERE deleted_at IS NULL ORDER BY libelle')
            ->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function valider($data)
    {
        $erreurs = [];

        if ($data['libelle'] === '') {
            $erreurs['libelle'] = 'Le libelle est obligatoire.';
        } elseif (mb_strlen($data['libelle']) > 150) {
            $erreurs['libelle'] = 'Le libelle ne doit pas depasser 100 caracteres.';
        }

        if ($data['pu'] <= 0 || !is_numeric($data['pu'])) {
            $erreurs['pu'] = 'Le Prix doit être un nombre strictement positif';
        }

        // Stock : vide = produit non suivi en stock ; sinon entier positif ou nul
        if ($data['stock'] !== '' && (!ctype_digit($data['stock']) || strlen($data['stock']) > 7)) {
            $erreurs['stock'] = 'Le stock doit être un nombre entier positif ou nul (7 chiffres maximum), ou rester vide.';
        }

        if ($data['category_id'] === '') {
            $erreurs['category_id'] = 'La catégorie est obligatoire';
        } elseif (!ctype_digit($data['category_id']) || !$this->categorieExiste($data['category_id'])) {
            $erreurs['category_id'] = "Cette catégorie n'existe pas.";
        }

        return $erreurs;
    }

    public function creer($data)
    {
        $stmt = $this->db->prepare("INSERT INTO Product (libelle, pu, stock, category_id) VALUES (:libelle, :pu, :stock, :category_id)");
        $stmt->bindValue(':libelle', $data['libelle']);
        $stmt->bindValue(':pu', (double) $data['pu']);
        $this->lierStock($stmt, $data['stock']);
        $stmt->bindValue(':category_id', $data['category_id']);
        $stmt->execute();

    }

    public function modifier($id, $data)
    {
        $stmt = $this->db->prepare("UPDATE Product SET libelle = :libelle, pu = :pu, stock = :stock, category_id = :category_id
            WHERE id = :id AND deleted_at IS NULL");
        $stmt->bindValue(':libelle', $data['libelle']);
        $stmt->bindValue(':pu', (double) $data['pu']);
        $this->lierStock($stmt, $data['stock']);
        $stmt->bindValue(':category_id', (int) $data['category_id']);
        $stmt->bindValue(':id', (int) $id);
        $stmt->execute();
    }

    // Stock vide : NULL (produit non suivi)
    private function lierStock($stmt, $stock)
    {
        if ($stock === '' || $stock === null) {
            $stmt->bindValue(':stock', null, \PDO::PARAM_NULL);
        } else {
            $stmt->bindValue(':stock', (int) $stock, \PDO::PARAM_INT);
        }
    }

    public function supprimer($id)
    {
        $stmt = $this->db->prepare("UPDATE Product SET deleted_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL");
        $stmt->execute([(int) $id]);
        return $stmt->rowCount() > 0;
    }
}
