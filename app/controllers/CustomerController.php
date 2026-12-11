<?php

namespace app\controllers;

use app\models\CustomerModel;
use app\middlewares\RoleMiddleware;
use app\utils\Audit;
use app\utils\Flash;
use app\utils\Journal;
use PDOException;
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

        $this->page('clients/list', 'Clients', [['Clients', null]], [
            'clients' => $clients,
            'pageActuelle' => $page,
            'totalPages' => $totalPages,
            'totalClients' => $totalClients,
            'nbParPage' => $limit,
            'filtres' => $filtres,
            'tri' => $tri,
            'ordre' => $ordre,
            'peutModifier' => in_array($this->app->get('user')['role'], RoleMiddleware::GESTION, true),
            'peutSupprimer' => in_array($this->app->get('user')['role'], RoleMiddleware::ADMIN, true)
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

        $user = $this->app->get('user');
        $seulementDe = in_array($user['role'], RoleMiddleware::GESTION, true) ? null : (int) $user['id'];
        $factures = $model->factures($id, $seulementDe);

        $this->page('clients/detail', $client['nom'], [['Clients', '/clients'], [$client['nom'], null]], [
            'client' => $client,
            'factures' => $factures,
            'totalDepense' => array_sum(array_map(fn($f) => $f['statut'] === 'cancelled' ? 0 : $f['prix_total'], $factures)),
            'derniereVisite' => $factures[0]['date'] ?? null,
            'peutModifier' => in_array($user['role'], RoleMiddleware::GESTION, true),
            'peutSupprimer' => in_array($user['role'], RoleMiddleware::ADMIN, true)
        ]);
    }

    public function showCreate()
    {
        $this->page('clients/create', 'Nouveau client', [['Clients', '/clients'], ['Nouveau client', null]], [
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
            $this->page('clients/create', 'Nouveau client', [['Clients', '/clients'], ['Nouveau client', null]], [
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
        $client = $model->find($id);
        if ($client === null) {
            $this->app->notFound();
            return;
        }

        $this->page('clients/edit', 'Modifier ' . $client['nom'], $this->filModification($id, $client['nom']), [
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
        $client = $model->find($id);
        if ($client === null) {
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
            $this->page('clients/edit', 'Modifier ' . $client['nom'], $this->filModification($id, $client['nom']), [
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
        try {
            $client = $model->find($id);
            if ($client === null) {
                $this->app->notFound();
                return;
            }

            $nbFactures = count($model->factures($id));
            if ($nbFactures > 0) {
                Flash::erreur('Ce client a ' . $nbFactures . ' facture' . ($nbFactures > 1 ? 's' : '')
                    . ', il ne peut pas être supprimé.');
                $this->app->redirect('/clients/' . (int) $id);
                return;
            }

            if ($model->supprimer($id)) {
                Audit::enregistrer('client_suppression', (int) $this->app->get('user')['id'], null,
                    'client n° ' . (int) $id . ' (' . $client['nom'] . ')');
            }
        } catch (PDOException $e) {
            Journal::erreur($e);
            Flash::erreur('Le client n’a pas pu être supprimé. Réessayez dans un instant.');
            $this->app->redirect('/clients/' . (int) $id);
            return;
        }

        Flash::succes('Client ' . $client['nom'] . ' supprimé. Il reste restaurable depuis la corbeille.');
        $this->app->redirect('/clients');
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

    private function filModification($id, $nom)
    {
        return [['Clients', '/clients'], [$nom, '/clients/' . (int) $id], ['Modifier', null]];
    }

}

