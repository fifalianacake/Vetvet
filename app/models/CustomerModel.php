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

    public function findAll(){
        $sql = "SELECT * FROM Customer";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

}