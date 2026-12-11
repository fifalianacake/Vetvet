<?php

declare(strict_types=1);

namespace app\models;

use DateTimeImmutable;

class DashboardModel
{
    public const STATUTS_CA = ['draft', 'validated', 'delivered'];
    public const STATUT_ATTENTE = 'validated';

    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function commandesDuJour(string $jour): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM "Order"
            WHERE deleted_at IS NULL AND statut IN (' . $this->statutsCA() . ') AND date("date") = :jour');
        $stmt->execute([':jour' => $jour]);
        return (int) $stmt->fetchColumn();
    }

    public function chiffreAffaires(string $du, string $au): float
    {
        $stmt = $this->db->prepare('SELECT COALESCE(SUM(prix_total), 0) FROM "Order"
            WHERE deleted_at IS NULL AND statut IN (' . $this->statutsCA() . ')
              AND date("date") BETWEEN :du AND :au');
        $stmt->execute([':du' => $du, ':au' => $au]);
        return (float) $stmt->fetchColumn();
    }

    public function commandesEnAttente(string $du, string $au): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM "Order"
            WHERE deleted_at IS NULL AND statut = :statut AND date("date") BETWEEN :du AND :au');
        $stmt->execute([':statut' => self::STATUT_ATTENTE, ':du' => $du, ':au' => $au]);
        return (int) $stmt->fetchColumn();
    }

    public function produitsEnStockBas(): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM "Product" p
            WHERE p.deleted_at IS NULL AND p.stock IS NOT NULL AND p.stock <= :seuil');
        $stmt->execute([':seuil' => ProductModel::SEUIL_STOCK_BAS]);
        return (int) $stmt->fetchColumn();
    }

    public function commandesEnRetard(): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM "Order" o WHERE o.deleted_at IS NULL AND ' . OrderModel::CONDITION_RETARD);
        $stmt->execute([':limite_retard' => OrderModel::limiteRetard()]);
        return (int) $stmt->fetchColumn();
    }

    public function premiereDate(): ?string
    {
        $date = $this->db->query('SELECT MIN(date("date")) FROM "Order" WHERE deleted_at IS NULL')->fetchColumn();
        return $date === false || $date === null ? null : (string) $date;
    }

    public function evolutionCA(string $du, string $au): array
    {
        $parMois = $this->parMois($du, $au);
        $format = $parMois ? '%Y-%m' : '%Y-%m-%d';

        $stmt = $this->db->prepare('SELECT strftime(\'' . $format . '\', "date") AS cle,
                SUM(prix_total) AS ca, COUNT(*) AS commandes
            FROM "Order"
            WHERE deleted_at IS NULL AND statut IN (' . $this->statutsCA() . ')
              AND date("date") BETWEEN :du AND :au
            GROUP BY cle ORDER BY cle');
        $stmt->execute([':du' => $du, ':au' => $au]);
        $trouves = [];
        foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $ligne) {
            $trouves[$ligne['cle']] = $ligne;
        }

        $points = [];
        foreach ($trouves as $cle => $ligne) {
            $date = new DateTimeImmutable($parMois ? $cle . '-01' : $cle);
            $points[] = [
                'cle' => $cle,
                'libelle' => $date->format($parMois ? 'm/Y' : 'd/m'),
                'ca' => (float) $ligne['ca'],
                'commandes' => (int) $ligne['commandes'],
            ];
        }
        return $points;
    }

    public function parMois(string $du, string $au): bool
    {
        return (new DateTimeImmutable($du))->diff(new DateTimeImmutable($au))->days > 62;
    }

    private function statutsCA(): string
    {
        return "'" . implode("','", self::STATUTS_CA) . "'";
    }
}
