<?php

namespace app\models;

use Flight;

class CommandeModel
{
    public static function lister(): array
    {
        $pdo = Flight::db();
        return $pdo->query('SELECT * FROM "Order" WHERE deleted_at IS NULL ORDER BY id')
                   ->fetchAll(\PDO::FETCH_ASSOC);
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
}
