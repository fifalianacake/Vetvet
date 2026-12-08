<?php

namespace app\controllers;

use app\models\ProductModel;
use Flight;
use flight\Engine;

class ProductController
{

    protected Engine $app;

    public function __construct($app)
    {
        $this->app = $app;
    }

    public function detail($id)
    {
        $model = new ProductModel(Flight::db());
        $produit = $model->find($id);
        if ($produit === null) {
            $this->app->notFound();
            return;
        }

        $photo = ProductModel::urlPhoto($produit['photo']);

        $this->app->render('produits/detail', ['produit' => $produit, 'photo' => $photo], 'contenu');
        $this->app->render('layout', [
            'titre' => $produit['libelle'],
            'user' => $this->app->get('user'),
            'filAriane' => [['Produits', '/produits'], [$produit['libelle'], null]]
        ]);
    }

}
