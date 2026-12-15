<?php

namespace app\models;

use Flight;

class CommandeModel
{
    public const STATUTS = [
        'draft' => 'Brouillon',
        'validated' => 'Validée',
        'delivered' => 'Livrée',
        'cancelled' => 'Annulée'
    ];
    public static function lister(?string $statut = null, ?int $limite = null, int $decalage = 0): array
    {
        $where = "";

        if ($statut !== null) {
            $where .= " AND statut = :statut";
        }
        $pdo = Flight::db();

        $sql = 'SELECT * FROM "Order" WHERE deleted_at IS NULL' . $where . ' ORDER by id LIMIT :limite OFFSET :decalage';

        $stmt = $pdo->prepare($sql);
        if ($statut !== null) {
            $stmt->bindValue(':statut', $statut);
        }
        $stmt->bindValue(':limit', (int) $limite, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int) $decalage, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);

    }
    public static function compter(?string $statut = null): int
    {
        // TODO
        $pdo = Flight::db();

        $where = "";

        if ($statut !== null) {
            $where .= " AND statut = :statut";
        }
        $sql = 'SELECT COUNT(*) FROM "Order" WHERE deleted_at IS NULL' . $where;
        $stmt = $pdo->prepare($sql);
        if ($statut !== null) {
            $stmt->bindValue(':statut', $statut);
        }
        return (int) $stmt->fetchColumn();

    }

    public static function trouver(int $id): ?array
    {
        $pdo = Flight::db();
        $stmt = $pdo->prepare('SELECT * FROM "Order" WHERE id = ? AND deleted_at IS NULL');
        $stmt->execute([$id]);
        $commande = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $commande === false ? null : $commande;
    }

    public static function creer(array $data): int
    {
        $pdo = Flight::db();
        $stmt = $pdo->prepare('INSERT INTO "Order" (customer_id, user_id, "date", statut, prix_total) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([
            $data['customer_id'],
            $data['user_id'],
            date('Y-m-d H:i:s'),
            $data['statut'] ?? 'draft',
            $data['prix_total'] ?? 0,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function modifier(int $id, array $data): bool
    {
        $pdo = Flight::db();
        $stmt = $pdo->prepare('UPDATE "Order" SET customer_id = ?, statut = ?, prix_total = ? WHERE id = ? AND deleted_at IS NULL');
        $stmt->execute([$data['customer_id'], $data['statut'], $data['prix_total'], $id]);
        return $stmt->rowCount() > 0;
    }

    public static function supprimer(int $id): bool
    {
        $pdo = Flight::db();
        $stmt = $pdo->prepare('UPDATE "Order" SET deleted_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL');
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }
    public static function valider(array $data): array
    {
        $erreurs = [];
        if (empty($data['customer_id']))
            $erreurs['customer_id'] = 'obligatoire';
        if (!isset($data['prix_total']) || $data['prix_total'] < 0)
            $erreurs['prix_total'] = 'entier positif attendu';
        if (isset($data['statut']) && !array_key_exists($data['statut'], self::STATUTS))
            $erreurs['statut'] = 'statut invalide';
        if (isset($data['date']) && $data['date'] !== '') {
            $date = (string) $data['date'];
            $dateValide = \DateTime::createFromFormat('!Y-m-d', $date);
            if (!$dateValide || $dateValide->format('Y-m-d') !== $date)
                $erreurs['date'] = 'format AAAA-MM-JJ attendu';
        }

        return $erreurs;
    }

}
