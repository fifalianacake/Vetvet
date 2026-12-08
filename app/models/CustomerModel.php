<?php

namespace app\models;

use Flight;

class CustomerModel
{
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }
    public function listPaginee($limit, $offset)
    {
        $stmt = $this->db->prepare("SELECT * FROM Customer WHERE deleted_at IS NULL ORDER BY id DESC LIMIT :limit OFFSET :offset");
        $stmt->bindValue(':limit', (int) $limit);
        $stmt->bindValue(':offset', (int) $offset);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
    public function countAll() {
        $stmt = $this->db->query("SELECT COUNT(*) FROM Customer WHERE deleted_at IS NULL");
        return (int) $stmt->fetchColumn();
    }
    public function listFiltree($filtres, $tri, $ordre, $limit, $offset)
    {
        $stmt = $this->db->prepare("SELECT * FROM Customer
            WHERE deleted_at IS NULL
            AND nom LIKE :nom
            AND IFNULL(telephone, '') LIKE :telephone
            AND IFNULL(email, '') LIKE :email
            ORDER BY $tri $ordre LIMIT :limit OFFSET :offset");
        $stmt->bindValue(':nom', '%' . $filtres['nom'] . '%');
        $stmt->bindValue(':telephone', '%' . $filtres['telephone'] . '%');
        $stmt->bindValue(':email', '%' . $filtres['email'] . '%');
        $stmt->bindValue(':limit', (int) $limit);
        $stmt->bindValue(':offset', (int) $offset);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
    public function countFiltree($filtres)
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM Customer
            WHERE deleted_at IS NULL
            AND nom LIKE :nom
            AND IFNULL(telephone, '') LIKE :telephone
            AND IFNULL(email, '') LIKE :email");
        $stmt->bindValue(':nom', '%' . $filtres['nom'] . '%');
        $stmt->bindValue(':telephone', '%' . $filtres['telephone'] . '%');
        $stmt->bindValue(':email', '%' . $filtres['email'] . '%');
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }
    public function find($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM Customer WHERE id = ? AND deleted_at IS NULL");
        $stmt->execute([(int) $id]);
        $client = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $client === false ? null : $client;
    }
    public function factures($id, $userId = null)
    {
        $stmt = $this->db->prepare('SELECT id, "date", statut, prix_total FROM "Order"
            WHERE customer_id = :client AND deleted_at IS NULL
            AND (:user IS NULL OR user_id = :user)
            ORDER BY "date" DESC, id DESC');
        $stmt->bindValue(':client', (int) $id, \PDO::PARAM_INT);
        $stmt->bindValue(':user', $userId, $userId === null ? \PDO::PARAM_NULL : \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
    public function supprimer($id)
    {
        $stmt = $this->db->prepare("UPDATE Customer SET deleted_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL");
        $stmt->execute([(int) $id]);
        return $stmt->rowCount() > 0;
    }
    public function valider($donnees)
    {
        $erreurs = [];

        if ($donnees['nom'] === '') {
            $erreurs['nom'] = 'Le nom est obligatoire.';
        } elseif (mb_strlen($donnees['nom']) > 100) {
            $erreurs['nom'] = 'Le nom ne doit pas depasser 100 caracteres.';
        }

        if ($donnees['telephone'] !== '') {
            if (mb_strlen($donnees['telephone']) > 20) {
                $erreurs['telephone'] = 'Le telephone ne doit pas depasser 20 caracteres.';
            } elseif (!preg_match('/^\+?[0-9 ]+$/', $donnees['telephone'])) {
                $erreurs['telephone'] = 'Le telephone ne doit contenir que des chiffres, des espaces et un + au debut.';
            }
        }

        if ($donnees['email'] !== '') {
            if (mb_strlen($donnees['email']) > 150) {
                $erreurs['email'] = 'L\'email ne doit pas depasser 150 caracteres.';
            } elseif (!filter_var($donnees['email'], FILTER_VALIDATE_EMAIL)) {
                $erreurs['email'] = 'L\'email n\'est pas valide.';
            }
        }

        return $erreurs;
    }
    public function creer($donnees)
    {
        $stmt = $this->db->prepare("INSERT INTO Customer (nom, telephone, email) VALUES (:nom, :telephone, :email)");
        $stmt->bindValue(':nom', $donnees['nom']);
        $stmt->bindValue(':telephone', $donnees['telephone'] !== '' ? $donnees['telephone'] : null);
        $stmt->bindValue(':email', $donnees['email'] !== '' ? $donnees['email'] : null);
        $stmt->execute();
    }
    public function modifier($id, $donnees)
    {
        $stmt = $this->db->prepare("UPDATE Customer SET nom = :nom, telephone = :telephone, email = :email
            WHERE id = :id AND deleted_at IS NULL");
        $stmt->bindValue(':nom', $donnees['nom']);
        $stmt->bindValue(':telephone', $donnees['telephone'] !== '' ? $donnees['telephone'] : null);
        $stmt->bindValue(':email', $donnees['email'] !== '' ? $donnees['email'] : null);
        $stmt->bindValue(':id', (int) $id);
        $stmt->execute();
    }
    public function findByUser($userId)
    {
        $stmt = $this->db->prepare('SELECT * FROM "Customer" WHERE user_id = ? AND deleted_at IS NULL');
        $stmt->execute([(int) $userId]);
        $client = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $client === false ? null : $client;
    }

    public function relierOuCreerPourCompte($userId, $nom, $email)
    {
        $stmt = $this->db->prepare('SELECT id, user_id FROM "Customer" WHERE lower(email) = ? AND deleted_at IS NULL');
        $stmt->execute([$email]);
        $existante = $stmt->fetch(\PDO::FETCH_ASSOC);

        if ($existante !== false) {
            if ($existante['user_id'] !== null) {
                return false;
            }
            $stmt = $this->db->prepare('UPDATE "Customer" SET user_id = ? WHERE id = ?');
            $stmt->execute([(int) $userId, (int) $existante['id']]);
            return true;
        }

        $stmt = $this->db->prepare('INSERT INTO "Customer" (nom, email, user_id) VALUES (?, ?, ?)');
        $stmt->execute([$nom, $email, (int) $userId]);
        return true;
    }
    public function findAll()
    {
        $sql = "SELECT * FROM Customer";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

}