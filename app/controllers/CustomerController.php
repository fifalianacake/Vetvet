<?php

namespace app\controllers;

use app\models\CustomerModel;
use app\middlewares\RoleMiddleware;
use Flight;
use flight\Engine;

class CustomerController
{

    protected Engine $app;

    public function __construct($app)
    {
        $this->app = $app;
    }

    public function list()
    {
        $model = new CustomerModel(Flight::db());
        // $clients = $model->findAll();

        $limit = isset($_GET['nb_par_page']) ? (int) $_GET['nb_par_page'] : 5;
        $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;

        $offset = ($page - 1) * $limit;

        $filtres = [
            'nom' => $_GET['nom'] ?? '',
            'telephone' => $_GET['telephone'] ?? '',
            'email' => $_GET['email'] ?? ''
        ];

        $tri = $_GET['tri'] ?? 'id';
        if (!in_array($tri, ['id', 'nom', 'telephone', 'email'])) {
            $tri = 'id';
        }
        $ordre = ($_GET['ordre'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC';

        $clients = $model->listFiltree($filtres, $tri, $ordre, $limit, $offset);
        $totalClients = $model->countFiltree($filtres);
        $totalPages = ceil($totalClients / $limit);

        Flight::render('clients/list', [
            'clients' => $clients,
            'pageActuelle' => $page,
            'totalPages' => $totalPages,
            'nbParPage' => $limit,
            'filtres' => $filtres,
            'tri' => $tri,
            'ordre' => $ordre,
            'peutSupprimer' => in_array($this->app->get('user')['role'], RoleMiddleware::GESTION, true)
        ]);


    }

    public function detail($id)
    {
        $model = new CustomerModel(Flight::db());
        $client = $model->find($id);
        if ($client === null) {
            $this->app->notFound();
            return;
        }

        $factures = $model->factures($id);
        $user = $this->app->get('user');
        $erreur = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        $this->app->render('clients/detail', [
            'client' => $client,
            'erreur' => $erreur,
            'factures' => $factures,
            'totalDepense' => array_sum(array_column($factures, 'prix_total')),
            'derniereVisite' => $factures[0]['date'] ?? null,
            'peutSupprimer' => in_array($user['role'], RoleMiddleware::GESTION, true)
        ], 'contenu');
        $this->app->render('layout', ['titre' => $client['nom'], 'user' => $user]);
    }

    public function showCreate()
    {
        Flight::render('clients/create', [
            'erreurs' => [],
            'anciens' => ['nom' => '', 'telephone' => '', 'email' => '']
        ]);
    }

    public function create()
    {
        $model = new CustomerModel(Flight::db());
        $data = $this->app->request()->data;

        $donnees = [
            'nom' => trim((string) $data->nom),
            'telephone' => trim((string) $data->telephone),
            'email' => trim((string) $data->email)
        ];

        $erreurs = $model->valider($donnees);

        if (count($erreurs) > 0) {
            $this->app->response()->status(422);
            Flight::render('clients/create', [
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
        $model = new CustomerModel(Flight::db());
        $client = $model->findById($id);
        if ($client === null) {
            $this->app->notFound();
            return;
        }

        Flight::render('clients/edit', [
            'id' => (int) $id,
            'erreurs' => [],
            'anciens' => [
                'nom' => $client['nom'],
                'telephone' => $client['telephone'] ?? '',
                'email' => $client['email'] ?? ''
            ]
        ]);
    }

    public function edit($id)
    {
        $model = new CustomerModel(Flight::db());
        if ($model->findById($id) === null) {
            $this->app->notFound();
            return;
        }

        $data = $this->app->request()->data;
        $donnees = [
            'nom' => trim((string) $data->nom),
            'telephone' => trim((string) $data->telephone),
            'email' => trim((string) $data->email)
        ];

        $erreurs = $model->valider($donnees);

        if (count($erreurs) > 0) {
            $this->app->response()->status(422);
            Flight::render('clients/edit', [
                'id' => (int) $id,
                'erreurs' => $erreurs,
                'anciens' => $donnees
            ]);
            return;
        }

        $model->modifier($id, $donnees);
        $this->app->redirect('/clients');
    }

    public function delete($id)
    {
        $model = new CustomerModel(Flight::db());
        if ($model->find($id) === null) {
            $this->app->notFound();
            return;
        }

        $nbFactures = count($model->factures($id));
        if ($nbFactures > 0) {
            $_SESSION['flash'] = 'Ce client a ' . $nbFactures . ' facture' . ($nbFactures > 1 ? 's' : '')
                . ', il ne peut pas être supprimé.';
            $this->app->redirect('/clients/' . (int) $id);
            return;
        }

        $model->supprimer($id);
        $this->app->redirect('/clients');
    }

}

