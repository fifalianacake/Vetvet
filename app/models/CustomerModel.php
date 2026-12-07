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
    public function supprimer($id)
    {
        $stmt = $this->db->prepare("UPDATE Customer SET deleted_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL");
        $stmt->execute([(int) $id]);
        return $stmt->rowCount() > 0;
    }
    public function findAll()
    {
        $sql = "SELECT * FROM Customer";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

}