<?php

namespace app\models;

use Flight;

class ProductModel
{
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function valider($data)
    {
        $erreurs = [];

        if ($data['libelle'] === '') {
            $erreurs['libelle'] = 'Le libelle est obligatoire.';
        } elseif (mb_strlen($data['libelle']) > 100) {
            $erreurs['libelle'] = 'Le libelle ne doit pas depasser 100 caracteres.';
        }

        if ($data['pu'] <= 0) {
            $erreurs['pu'] = 'Le Prix doit être strictement positif';
        }

        if ($data['category_id'] === '') {
            $erreurs['category_id'] = 'La catégorie est obligatoire';
        }

        return $erreurs;
    }

    public function creer($data)
    {
        $stmt = $this->db->prepare("INSERT INTO Product (libelle, pu, category_id) VALUES (:libelle, :pu, :category_id)");
        $stmt->bindValue(':libelle', $data['libelle']);
        $stmt->bindValue(':pu', (double) $data['pu']);
        $stmt->bindValue(':category_id', $data['category_id']);
        $stmt->execute();

    }
}