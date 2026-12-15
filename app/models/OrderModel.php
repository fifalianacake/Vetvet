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

    public const DELAI_RETARD_JOURS = 7;
    public const CONDITION_RETARD = 'o.statut = \'validated\' AND date(COALESCE(
            (SELECT MAX(h."date") FROM "OrderStatusHistory" h WHERE h.order_id = o.id AND h.nouveau_statut = \'validated\'),
            o."date")) < :limite_retard';

    public static function limiteRetard(): string
    {
        return date('Y-m-d', strtotime('-' . self::DELAI_RETARD_JOURS . ' days'));
    }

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
        if (($filtres['retard'] ?? '') === '1') {
            $where .= ' AND ' . self::CONDITION_RETARD;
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
        if (($filtres['retard'] ?? '') === '1') {
            $stmt->bindValue(':limite_retard', self::limiteRetard());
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

    // Toutes les commandes non supprimées, par id croissant (LIMIT -1 : sans limite en SQLite)
    public function lister()
    {
        return $this->listFiltree(['client' => '', 'du' => '', 'au' => ''], 'id', 'ASC', -1, 0);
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

    public const MAX_LIGNES = 20;

    // Validation de la saisie. $lignes : liste de ['product_id' => '…', 'qty' => '…'] ; les lignes vides sont ignorées.
    // Retourne ['customer_id' => msg, 'lignes' => msg général, 'ligne' => [index => msg]] (vide si tout est bon).
    public function valider($customerId, $lignes)
    {
        $erreurs = [];

        if ($customerId === '') {
            $erreurs['customer_id'] = 'Le client est obligatoire.';
        } elseif (!ctype_digit($customerId) || !$this->existe('Customer', $customerId)) {
            $erreurs['customer_id'] = "Ce client n'existe pas.";
        }

        $produitsVus = [];
        $nbLignes = 0;
        foreach ($lignes as $i => $ligne) {
            if ($ligne['product_id'] === '' && $ligne['qty'] === '') {
                continue; // ligne laissée vide
            }
            $nbLignes++;
            if ($ligne['product_id'] === '' || !ctype_digit($ligne['product_id']) || !$this->existe('Product', $ligne['product_id'])) {
                $erreurs['ligne'][$i] = 'Choisissez un produit.';
            } elseif (isset($produitsVus[$ligne['product_id']])) {
                // un même produit ne peut figurer qu'une fois (index uq_orderline_produit)
                $erreurs['ligne'][$i] = 'Ce produit est déjà sur une autre ligne : modifiez plutôt sa quantité.';
            } elseif (!ctype_digit($ligne['qty']) || (int) $ligne['qty'] < 1 || (int) $ligne['qty'] > 1000) {
                $erreurs['ligne'][$i] = 'La quantité doit être un nombre entier entre 1 et 1000.';
            }
            $produitsVus[$ligne['product_id']] = true;
        }

        if ($nbLignes === 0) {
            $erreurs['lignes'] = 'Ajoutez au moins un produit à la commande.';
        }

        return $erreurs;
    }

    // Vrai si la ligne existe dans la table et n'est pas supprimée ($table vient du code, jamais de l'utilisateur)
    private function existe($table, $id)
    {
        $stmt = $this->db->prepare('SELECT 1 FROM "' . $table . '" WHERE id = ? AND deleted_at IS NULL');
        $stmt->execute([(int) $id]);
        return $stmt->fetchColumn() !== false;
    }

    // Enregistre la commande et ses lignes en une seule transaction ; retourne l'id de la commande.
    // Dénormalisation : le prix de chaque ligne est COPIÉ depuis le pu actuel du produit, en SQL,
    // pour que la facture garde son montant même si le prix du produit change plus tard.
    // $userId : compte connecté qui crée la commande (pris dans la session, jamais dans le formulaire).
    public function creer($customerId, $lignes, $userId)
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('INSERT INTO "Order" (customer_id, user_id, "date") VALUES (?, ?, ?)');
            $stmt->execute([(int) $customerId, (int) $userId, date('Y-m-d H:i:s')]);
            $orderId = (int) $this->db->lastInsertId();

            $insertLigne = $this->db->prepare('INSERT INTO "OrderLine" (order_id, product_id, qty, pu)
                SELECT :order_id, p.id, :qty, p.pu FROM "Product" p WHERE p.id = :product_id AND p.deleted_at IS NULL');
            foreach ($lignes as $ligne) {
                if ($ligne['product_id'] === '' && $ligne['qty'] === '') {
                    continue;
                }
                $insertLigne->execute([
                    ':order_id' => $orderId,
                    ':qty' => (int) $ligne['qty'],
                    ':product_id' => (int) $ligne['product_id']
                ]);
                if ($insertLigne->rowCount() !== 1) {
                    // produit supprimé entre la validation et l'enregistrement
                    throw new \RuntimeException('Produit introuvable : ' . (int) $ligne['product_id']);
                }
            }

            // Total de la commande = somme des lignes, calculé avec les prix copiés
            $stmt = $this->db->prepare('UPDATE "Order" SET prix_total = (
                    SELECT COALESCE(SUM(qty * pu), 0) FROM "OrderLine" WHERE order_id = ? AND deleted_at IS NULL
                ) WHERE id = ?');
            $stmt->execute([$orderId, $orderId]);

            $this->ecrireHistorique($orderId, null, 'draft', (int) $userId);

            $this->db->commit();
            return $orderId;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function changerStatut($id, $ancien, $nouveau, $userId)
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('UPDATE "Order" SET statut = ? WHERE id = ? AND statut = ? AND deleted_at IS NULL');
            $stmt->execute([$nouveau, (int) $id, $ancien]);
            if ($stmt->rowCount() === 0) {
                $this->db->rollBack();
                return false;
            }
            if ($nouveau === 'validated') {
                $this->engagerStock((int) $id);
            } elseif ($ancien === 'validated' && $nouveau === 'cancelled') {
                $this->rendreStock((int) $id);
            }
            $this->ecrireHistorique((int) $id, $ancien, $nouveau, (int) $userId);
            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    private function engagerStock(int $orderId): void
    {
        $lignes = $this->db->prepare('SELECT l.product_id, l.qty, p.libelle
            FROM "OrderLine" l JOIN "Product" p ON p.id = l.product_id
            WHERE l.order_id = ? AND l.deleted_at IS NULL');
        $lignes->execute([$orderId]);

        $retrait = $this->db->prepare('UPDATE "Product" SET stock = stock - :qty
            WHERE id = :id AND stock IS NOT NULL AND stock >= :qty');
        $lecture = $this->db->prepare('SELECT stock FROM "Product" WHERE id = ?');
        $manques = [];
        foreach ($lignes->fetchAll(\PDO::FETCH_ASSOC) as $ligne) {
            $retrait->execute([':qty' => (int) $ligne['qty'], ':id' => (int) $ligne['product_id']]);
            if ($retrait->rowCount() === 0) {
                $lecture->execute([(int) $ligne['product_id']]);
                $stock = $lecture->fetchColumn();
                if ($stock !== null && $stock !== false) { 
                    $manques[] = ['libelle' => $ligne['libelle'], 'stock' => (int) $stock, 'demande' => (int) $ligne['qty']];
                }
            }
        }
        if ($manques !== []) {
            throw new StockInsuffisantException($manques);
        }
    }

    private function rendreStock(int $orderId): void
    {
        $stmt = $this->db->prepare('UPDATE "Product" SET stock = stock + (
                SELECT SUM(l.qty) FROM "OrderLine" l
                WHERE l.order_id = :order AND l.product_id = "Product".id AND l.deleted_at IS NULL)
            WHERE stock IS NOT NULL AND id IN (
                SELECT product_id FROM "OrderLine" WHERE order_id = :order AND deleted_at IS NULL)');
        $stmt->execute([':order' => $orderId]);
    }

    private function ecrireHistorique(int $orderId, ?string $ancien, string $nouveau, int $userId): void
    {
        $stmt = $this->db->prepare('INSERT INTO "OrderStatusHistory" (order_id, ancien_statut, nouveau_statut, user_id, "date")
            VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$orderId, $ancien, $nouveau, $userId, date('Y-m-d H:i:s')]);
    }

    // Historique d'une commande, du plus ancien au plus récent
    public function historique($id)
    {
        $stmt = $this->db->prepare('SELECT h.id, h."date", h.ancien_statut, h.nouveau_statut, u.nom AS utilisateur
            FROM "OrderStatusHistory" h LEFT JOIN "User" u ON u.id = h.user_id
            WHERE h.order_id = ? ORDER BY h."date", h.id');
        $stmt->execute([(int) $id]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
}
