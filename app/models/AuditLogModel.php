<?php

declare(strict_types=1);

namespace app\models;

class AuditLogModel
{
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public const LIBELLES = [
        'login_echec' => 'Connexion échouée',
        'login_blocage' => 'Blocage temporaire',
        'client_suppression' => 'Client supprimé',
        'produit_suppression' => 'Produit supprimé',
        'role_changement' => 'Rôle modifié',
        'client_restauration' => 'Client restauré',
        'client_suppression_definitive' => 'Client supprimé définitivement',
        'produit_restauration' => 'Produit restauré',
        'produit_suppression_definitive' => 'Produit supprimé définitivement',
        'mdp_lien_admin' => 'Lien de réinitialisation envoyé par l\'administrateur',
        'mdp_reinitialise' => 'Mot de passe réinitialisé par lien',
        'email_verifie' => 'Adresse e-mail vérifiée',
        'email_change' => 'Adresse e-mail changée',
    ];

    public static function libelle(string $action): string
    {
        return self::LIBELLES[$action] ?? $action;
    }

    public function actions(): array
    {
        return $this->db->query('SELECT DISTINCT action FROM "AuditLog" ORDER BY action')->fetchAll(\PDO::FETCH_COLUMN);
    }

    private function condition(array $filtres): array
    {
        $where = '1 = 1';
        $valeurs = [];
        if ($filtres['action'] !== '') {
            $where .= ' AND a.action = :action';
            $valeurs[':action'] = $filtres['action'];
        }
        if ($filtres['utilisateur'] !== '') {
            $where .= " AND (u.nom LIKE :utilisateur ESCAPE '\\' OR a.email LIKE :utilisateur ESCAPE '\\')";
            $valeurs[':utilisateur'] = '%' . addcslashes($filtres['utilisateur'], '%_\\') . '%';
        }
        if ($filtres['du'] !== '') {
            $where .= ' AND date(a."date") >= :du';
            $valeurs[':du'] = $filtres['du'];
        }
        if ($filtres['au'] !== '') {
            $where .= ' AND date(a."date") <= :au';
            $valeurs[':au'] = $filtres['au'];
        }
        return [$where, $valeurs];
    }

    public function liste(array $filtres, int $limit, int $offset): array
    {
        [$where, $valeurs] = $this->condition($filtres);
        $stmt = $this->db->prepare('SELECT a.id, a."date", a.action, a.email, a.details, a.user_id, u.nom AS utilisateur
            FROM "AuditLog" a LEFT JOIN "User" u ON u.id = a.user_id
            WHERE ' . $where . ' ORDER BY a."date" DESC, a.id DESC LIMIT :limit OFFSET :offset');
        foreach ($valeurs as $cle => $valeur) {
            $stmt->bindValue($cle, $valeur);
        }
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function compter(array $filtres): int
    {
        [$where, $valeurs] = $this->condition($filtres);
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM "AuditLog" a LEFT JOIN "User" u ON u.id = a.user_id WHERE ' . $where);
        $stmt->execute($valeurs);
        return (int) $stmt->fetchColumn();
    }

    public function ecrire(string $action, ?int $userId, ?string $email, ?string $details = null): void
    {
        $stmt = $this->db->prepare('INSERT INTO "AuditLog" ("date", action, user_id, email, details)
            VALUES (:date, :action, :user_id, :email, :details)');
        $stmt->bindValue(':date', date('Y-m-d H:i:s'));
        $stmt->bindValue(':action', mb_substr($action, 0, 50));
        $stmt->bindValue(':user_id', $userId, $userId === null ? \PDO::PARAM_NULL : \PDO::PARAM_INT);
        $stmt->bindValue(':email', $email === null ? null : mb_substr($email, 0, 150));
        $stmt->bindValue(':details', $details === null ? null : mb_substr($details, 0, 255));
        $stmt->execute();
    }
}
