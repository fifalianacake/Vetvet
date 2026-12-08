<?php
namespace app\models;

class OrderModel
{
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public const STATUTS = [
        'draft' => 'Brouillon',
        'validated' => 'Validée',
        'delivered' => 'Livrée',
        'cancelled' => 'Annulée'
    ];

    public const TRANSITIONS = [
        'draft' => ['validated', 'cancelled'],
        'validated' => ['delivered', 'cancelled'],
        'delivered' => [],
        'cancelled' => []
    ];

    public const TRIS = ['id' => 'o.id', 'date' => 'o."date"', 'client' => 'c.nom', 'total' => 'o.prix_total'];

    // $filtres['user_id'] non nul : seulement les factures créées par ce compte
    private function whereFiltres($filtres)
    {
        $where = 'o.deleted_at IS NULL AND c.nom LIKE :client';
        if (($filtres['user_id'] ?? null) !== null) {
            $where .= ' AND o.user_id = :user_id';
        }
        if ($filtres['du'] !== '') {
            $where .= ' AND date(o."date") >= :du';
        }
        if ($filtres['au'] !== '') {
            $where .= ' AND date(o."date") <= :au';
        }
        return $where;
    }

    private function lierFiltres($stmt, $filtres)
    {
        $stmt->bindValue(':client', '%' . $filtres['client'] . '%');
        if (($filtres['user_id'] ?? null) !== null) {
            $stmt->bindValue(':user_id', (int) $filtres['user_id'], \PDO::PARAM_INT);
        }
        if ($filtres['du'] !== '') {
            $stmt->bindValue(':du', $filtres['du']);
        }
        if ($filtres['au'] !== '') {
            $stmt->bindValue(':au', $filtres['au']);
        }
    }

    public function listFiltree($filtres, $tri, $ordre, $limit, $offset)
    {
        $stmt = $this->db->prepare('SELECT o.id, o."date", o.statut, o.prix_total, o.customer_id,
                c.nom AS client_nom, c.deleted_at AS client_supprime
            FROM "Order" o
            JOIN "Customer" c ON c.id = o.customer_id
            WHERE ' . $this->whereFiltres($filtres) . '
            ORDER BY ' . self::TRIS[$tri] . ' ' . $ordre . ', o.id DESC LIMIT :limit OFFSET :offset');
        $this->lierFiltres($stmt, $filtres);
        $stmt->bindValue(':limit', (int) $limit, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int) $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function countFiltree($filtres)
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM "Order" o
            JOIN "Customer" c ON c.id = o.customer_id
            WHERE ' . $this->whereFiltres($filtres));
        $this->lierFiltres($stmt, $filtres);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    public function find($id)
    {
        $stmt = $this->db->prepare('SELECT o.id, o."date", o.statut, o.prix_total, o.customer_id, o.user_id,
                c.nom AS client_nom, c.deleted_at AS client_supprime, u.nom AS cree_par
            FROM "Order" o
            JOIN "Customer" c ON c.id = o.customer_id
            LEFT JOIN "User" u ON u.id = o.user_id
            WHERE o.id = ? AND o.deleted_at IS NULL');
        $stmt->execute([(int) $id]);
        $facture = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $facture === false ? null : $facture;
    }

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

    public function changerStatut($id, $ancien, $nouveau)
    {
        $stmt = $this->db->prepare('UPDATE "Order" SET statut = ? WHERE id = ? AND statut = ? AND deleted_at IS NULL');
        $stmt->execute([$nouveau, (int) $id, $ancien]);
        return $stmt->rowCount() > 0;
    }
}
