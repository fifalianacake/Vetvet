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

        $photo = null;
        if (!empty($produit['photo'])) {
            $fichier = basename($produit['photo']);
            $racinePublique = __DIR__ . '/../../public';
            if (is_file($racinePublique . ProductModel::DOSSIER_PHOTOS . $fichier)) {
                $photo = ProductModel::DOSSIER_PHOTOS . rawurlencode($fichier);
            }
        }

        $this->app->render('produits/detail', ['produit' => $produit, 'photo' => $photo], 'contenu');
        $this->app->render('layout', [
            'titre' => $produit['libelle'],
            'user' => $this->app->get('user'),
            'filAriane' => [['Produits', '/produits'], [$produit['libelle'], null]]
        ]);
    }

}
