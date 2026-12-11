<?php

namespace app\controllers;

use app\models\ProductModel;
use app\models\CategoryModel;
use app\middlewares\RoleMiddleware;
use app\utils\Audit;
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

    public function list()
    {
        $model = new ProductModel(Flight::db());

        $limit = (int) ($_GET['nb_par_page'] ?? 5);
        if (!in_array($limit, [5, 10, 20], true)) {
            $limit = 5;
        }
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $offset = ($page - 1) * $limit;

        $filtres = [
            'libelle' => $_GET['libelle'] ?? '',
            'category_id' => ctype_digit($_GET['category_id'] ?? '') ? $_GET['category_id'] : '',
            'stock' => ($_GET['stock'] ?? '') === 'bas' ? 'bas' : ''
        ];

        $tri = $_GET['tri'] ?? 'id';
        if (!array_key_exists($tri, ProductModel::TRIS)) {
            $tri = 'id';
        }
        $ordre = ($_GET['ordre'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC';

        $produits = $model->listFiltree($filtres, $tri, $ordre, $limit, $offset);
        $totalProduits = $model->countFiltree($filtres);
        $totalPages = ceil($totalProduits / $limit);

        $this->page('produits/list', 'Produits', [['Produits', null]], [
            'produits' => $produits,
            'categories' => (new CategoryModel(Flight::db()))->findAll(),
            'pageActuelle' => $page,
            'totalPages' => $totalPages,
            'totalProduits' => $totalProduits,
            'nbParPage' => $limit,
            'filtres' => $filtres,
            'tri' => $tri,
            'ordre' => $ordre,
            'peutModifier' => in_array($this->app->get('user')['role'], RoleMiddleware::GESTION, true)
        ]);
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

        $this->app->render('produits/detail', [
            'produit' => $produit,
            'photo' => $photo,
            'peutModifier' => in_array($this->app->get('user')['role'], RoleMiddleware::GESTION, true),
            'peutSupprimer' => in_array($this->app->get('user')['role'], RoleMiddleware::ADMIN, true)
        ], 'contenu');
        $this->app->render('layout', [
            'titre' => $produit['libelle'],
            'user' => $this->app->get('user'),
            'filAriane' => [['Produits', '/produits'], [$produit['libelle'], null]]
        ]);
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
        $this->page('product/create', 'Nouveau Produit', [['Produits', '/produits'], ['Nouveau produit', null]], [
            'categories' => $categories,
            'erreurs' => [],
            'anciens' => ['libelle' => '', 'pu' => '', 'stock' => '', 'category_id' => '']
        ]);
    }


    public function create()
    {
        $model = new ProductModel(Flight::db());
        $data = $this->app->request()->data;

        $donnees = [
            'libelle' => trim((string) $data->libelle),
            'pu' => trim((string) $data->pu),
            'stock' => trim((string) $data->stock),
            'category_id' => trim((string) $data->category_id)
        ];

        $erreurs = $model->valider($donnees);

        if (count($erreurs) > 0) {
            $this->app->response()->status(422);
            $this->page('product/create', 'Nouveau Produit', [['Produits', '/produits'], ['Nouveau produit', null]], [
                'categories' => (new CategoryModel(Flight::db()))->findAll(),
                'erreurs' => $erreurs,
                'anciens' => $donnees
            ]);
            return;
        }

        $model->creer($donnees);
        $this->app->redirect('/clients');
    }

    public function showEdit($id)
    {
        $model = new ProductModel(Flight::db());
        $produit = $model->find($id);
        if ($produit === null) {
            $this->app->notFound();
            return;
        }

        // Pré-remplissage avec les valeurs de la base
        $this->page('product/edit', 'Modifier ' . $produit['libelle'], $this->filModification($id, $produit['libelle']), [
            'id' => (int) $id,
            'categories' => (new CategoryModel(Flight::db()))->findAll(),
            'erreurs' => [],
            'anciens' => [
                'libelle' => $produit['libelle'],
                'pu' => $produit['pu'],
                'stock' => $produit['stock'] === null ? '' : (string) $produit['stock'],
                'category_id' => $produit['category_id']
            ]
        ]);
    }

    public function edit($id)
    {
        $model = new ProductModel(Flight::db());
        $produit = $model->find($id);
        if ($produit === null) {
            $this->app->notFound();
            return;
        }

        $data = $this->app->request()->data;
        $donnees = [
            'libelle' => trim((string) $data->libelle),
            'pu' => trim((string) $data->pu),
            'stock' => trim((string) $data->stock),
            'category_id' => trim((string) $data->category_id)
        ];

        $erreurs = $model->valider($donnees);

        // Erreurs : on réaffiche le formulaire avec les valeurs saisies
        if (count($erreurs) > 0) {
            $this->app->response()->status(422);
            $this->page('product/edit', 'Modifier ' . $produit['libelle'], $this->filModification($id, $produit['libelle']), [
                'id' => (int) $id,
                'categories' => (new CategoryModel(Flight::db()))->findAll(),
                'erreurs' => $erreurs,
                'anciens' => $donnees
            ]);
            return;
        }

        $model->modifier($id, $donnees);
        $this->app->redirect('/produits/' . (int) $id);
    }
    public function delete($id)
    {
        $model = new ProductModel(Flight::db());
        try {
            $produit = $model->find($id);
            if ($produit === null) {
                $this->app->notFound();
                return;
            }

            $nbFactures = (int) $produit['nb_factures'];
            if ($nbFactures > 0) {
                Flash::erreur('Cet acte figure dans ' . $nbFactures . ' facture' . ($nbFactures > 1 ? 's' : '')
                    . ', il ne peut pas être supprimé.');
                $this->app->redirect('/produits/' . (int) $id);
                return;
            }

            if ($model->supprimer($id)) {
                Audit::enregistrer('produit_suppression', (int) $this->app->get('user')['id'], null,
                    'produit n° ' . (int) $id . ' (' . $produit['libelle'] . ')');
            }
        } catch (PDOException $e) {
            Journal::erreur($e);
            Flash::erreur('Le produit n’a pas pu être supprimé. Réessayez dans un instant.');
            $this->app->redirect('/produits/' . (int) $id);
            return;
        }

        Flash::succes('Produit ' . $produit['libelle'] . ' supprimé. Il reste restaurable depuis la corbeille.');
        $this->app->redirect('/produits');
    }

    // Fil d'Ariane des pages de modification : Produits > Libellé > Modifier
    private function filModification($id, $libelle)
    {
        return [['Produits', '/produits'], [$libelle, '/produits/' . (int) $id], ['Modifier', null]];
    }

}
