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
        $stmt = $this->db->prepare("SELECT * FROM Customer ORDER BY id DESC LIMIT :limit OFFSET :offset");
        $stmt->bindValue(':limit', (int) $limit);
        $stmt->bindValue(':offset', (int) $offset);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
    public function countAll() {
        $stmt = $this->db->query("SELECT COUNT(*) FROM Customer");
        return (int) $stmt->fetchColumn();
    }
    public function listFiltree($filtres, $tri, $ordre, $limit, $offset)
    {
        $stmt = $this->db->prepare("SELECT * FROM Customer
            WHERE nom LIKE :nom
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
            WHERE nom LIKE :nom
            AND IFNULL(telephone, '') LIKE :telephone
            AND IFNULL(email, '') LIKE :email");
        $stmt->bindValue(':nom', '%' . $filtres['nom'] . '%');
        $stmt->bindValue(':telephone', '%' . $filtres['telephone'] . '%');
        $stmt->bindValue(':email', '%' . $filtres['email'] . '%');
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }
    public function findAll()
    {
        $sql = "SELECT * FROM Customer";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

}