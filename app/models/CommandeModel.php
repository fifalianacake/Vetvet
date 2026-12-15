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
    // Sans paramètre : toutes les commandes (comportement de la v1). $limite null : pas de pagination.
    public static function lister(?string $statut = null, ?int $limite = null, int $decalage = 0): array
    {
        $sql = 'SELECT * FROM "Order" WHERE deleted_at IS NULL';
        if ($statut !== null) {
            $sql .= ' AND statut = :statut';
        }
        $sql .= ' ORDER BY id';
        if ($limite !== null) {
            $sql .= ' LIMIT :limite OFFSET :decalage';
        }

        $stmt = Flight::db()->prepare($sql);
        if ($statut !== null) {
            $stmt->bindValue(':statut', $statut);
        }
        if ($limite !== null) {
            $stmt->bindValue(':limite', $limite, \PDO::PARAM_INT);
            $stmt->bindValue(':decalage', $decalage, \PDO::PARAM_INT);
        }
        $stmt->execute();

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public static function compter(?string $statut = null): int
    {
        $sql = 'SELECT COUNT(*) FROM "Order" WHERE deleted_at IS NULL';
        if ($statut !== null) {
            $sql .= ' AND statut = :statut';
        }

        $stmt = Flight::db()->prepare($sql);
        if ($statut !== null) {
            $stmt->bindValue(':statut', $statut);
        }
        $stmt->execute();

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
    // Retourne [champ => message] (vide si tout est valide).
    // $creation : true pour un POST (user_id obligatoire, statut facultatif) ; false pour un PUT (statut obligatoire).
    public static function valider(array $data, bool $creation = false): array
    {
        $erreurs = [];

        // Nombres acceptés aussi sous forme de texte ("1") : la v1 les a toujours acceptés
        if (empty($data['customer_id'])) {
            $erreurs['customer_id'] = 'obligatoire';
        } elseif (!self::existe('Customer', $data['customer_id'])) {
            $erreurs['customer_id'] = 'client introuvable';
        }

        if (!isset($data['prix_total']) || !is_numeric($data['prix_total']) || $data['prix_total'] < 0) {
            $erreurs['prix_total'] = 'entier positif attendu';
        }

        if (!isset($data['statut'])) {
            if (!$creation) {
                $erreurs['statut'] = 'obligatoire';
            }
        } elseif (!is_string($data['statut']) || !array_key_exists($data['statut'], self::STATUTS)) {
            $erreurs['statut'] = 'statut invalide';
        }

        if ($creation) {
            if (empty($data['user_id'])) {
                $erreurs['user_id'] = 'obligatoire';
            } elseif (!self::existe('User', $data['user_id'])) {
                $erreurs['user_id'] = 'utilisateur introuvable';
            }
        }

        if (isset($data['date']) && $data['date'] !== '') {
            $date = (string) $data['date'];
            $dateValide = \DateTime::createFromFormat('!Y-m-d', $date);
            if (!$dateValide || $dateValide->format('Y-m-d') !== $date) {
                $erreurs['date'] = 'format AAAA-MM-JJ attendu';
            }
        }

        return $erreurs;
    }

    // $table vient du code, jamais de l'utilisateur
    private static function existe(string $table, $id): bool
    {
        $id = filter_var($id, FILTER_VALIDATE_INT);
        if ($id === false) {
            return false;
        }
        $stmt = Flight::db()->prepare('SELECT 1 FROM "' . $table . '" WHERE id = ? AND deleted_at IS NULL');
        $stmt->execute([$id]);
        return $stmt->fetchColumn() !== false;
    }
}
