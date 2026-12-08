<?php

namespace app\controllers;

use app\models\CategoryModel;
use app\models\ProductModel;
use app\middlewares\RoleMiddleware;
use app\utils\Flash;
use app\utils\Journal;
use PDOException;
use Flight;
use flight\Engine;

class ProductController
{
    protected Engine $app;

    public function __construct($app)
    {
        $this->app = $app;
    }

    private function page($vue, $titre, $filAriane, $data)
    {
        $this->app->render($vue, $data, 'contenu');
        $this->app->render('layout', [
            'titre' => $titre,
            'user' => $this->app->get('user'),
            'filAriane' => $filAriane
        ]);
    }
    public function showCreate()
    {
        $category_model = new CategoryModel(Flight::db());
        $categories = $category_model->findAll(); 
        $this->page('product/create', 'Nouveau Produit', [['Clients', '/clients'], ['Nouveau Produit', null]], [
            'categories' => $categories,
            'erreurs' => [],
            'anciens' => ['libelle' => '', 'pu' => '', 'category_id' => '']
        ]);
    }


    public function create()
    {
        $model = new ProductModel(Flight::db());
        $data = $this->app->request()->data;

        $donnees = [
            'libelle' => trim((string) $data->libelle),
            'pu' => trim((string) $data->pu),
            'category_id' => trim((string) $data->category_id)
        ];

        $erreurs = $model->valider($donnees);

        if (count($erreurs) > 0) {
            $this->app->response()->status(422);
            $this->page('product/create', 'Nouveau Produit', [['Clients', '/clients'], ['Nouveau Produit', null]], [
                'erreurs' => $erreurs,
                'anciens' => $donnees
            ]);
            return;
        }

        $model->creer($donnees);
        $this->app->redirect('/clients');
    }

}