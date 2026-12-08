<?php

namespace app\controllers;

use app\middlewares\RoleMiddleware;
use app\models\OrderModel;
use app\models\ProductModel;
use app\utils\Flash;
use app\utils\Journal;
use Flight;
use flight\Engine;
use PDOException;

class OrderController
{

    protected Engine $app;

    public function __construct($app)
    {
        $this->app = $app;
    }

    public function list()
    {
        $model = new OrderModel(Flight::db());

        $limit = (int) ($_GET['nb_par_page'] ?? 10);
        if (!in_array($limit, [5, 10, 20], true)) {
            $limit = 10;
        }
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $offset = ($page - 1) * $limit;

        $date = fn($valeur) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $valeur ?? '') ? $valeur : '';
        $filtres = [
            'client' => $_GET['client'] ?? '',
            'du' => $date($_GET['du'] ?? ''),
            'au' => $date($_GET['au'] ?? ''),
            'user_id' => $this->proprietaireImpose()
        ];

        $tri = $_GET['tri'] ?? 'date';
        if (!array_key_exists($tri, OrderModel::TRIS)) {
            $tri = 'date';
        }
        $ordre = ($_GET['ordre'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC';

        $commandes = $model->listFiltree($filtres, $tri, $ordre, $limit, $offset);
        $totalCommandes = $model->countFiltree($filtres);
        unset($filtres['user_id']); 

        $this->app->render('factures/list', [
            'commandes' => $commandes,
            'pageActuelle' => $page,
            'totalPages' => ceil($totalCommandes / $limit),
            'totalCommandes' => $totalCommandes,
            'nbParPage' => $limit,
            'filtres' => $filtres,
            'tri' => $tri,
            'ordre' => $ordre
        ], 'contenu');
        $this->app->render('layout', [
            'titre' => 'Commandes',
            'user' => $this->app->get('user'),
            'filAriane' => [['Commandes', null]]
        ]);
    }

    public function detail($id)
    {
        $model = new OrderModel(Flight::db());
        $facture = $model->find($id);
        if ($facture === null) {
            $this->app->notFound();
            return;
        }
        $this->exigerAcces($facture);

        $lignes = $model->lignes($id);
        foreach ($lignes as &$ligne) {
            $ligne['photo_url'] = ProductModel::urlPhoto($ligne['photo']);
        }
        unset($ligne);

        $user = $this->app->get('user');
        $titre = 'Facture n° ' . (int) $facture['id'];

        $this->app->render('factures/detail', [
            'facture' => $facture,
            'lignes' => $lignes,
            'peutAnnuler' => in_array($user['role'], RoleMiddleware::GESTION, true)
        ], 'contenu');
        $this->app->render('layout', [
            'titre' => $titre,
            'user' => $user,
            'filAriane' => [['Clients', '/clients'], [$facture['client_nom'], $this->urlClient($facture)], [$titre, null]]
        ]);
    }

    public function annuler($id)
    {
        $model = new OrderModel(Flight::db());
        try {
            $facture = $model->find($id);
            if ($facture === null) {
                $this->app->notFound();
                return;
            }
            $this->exigerAcces($facture);
            $model->annuler($id);
        } catch (PDOException $e) {
            Journal::erreur($e);
            Flash::erreur('La facture n’a pas pu être annulée. Réessayez dans un instant.');
            $this->app->redirect('/factures/' . (int) $id);
            return;
        }

        Flash::succes('Facture n° ' . (int) $id . ' de ' . $facture['client_nom'] . ' annulée');
        $this->app->redirect($this->urlClient($facture) ?? '/clients');
    }

    private function proprietaireImpose()
    {
        $user = $this->app->get('user');
        return in_array($user['role'], RoleMiddleware::GESTION, true) ? null : (int) $user['id'];
    }

    private function exigerAcces($facture)
    {
        $proprietaire = $this->proprietaireImpose();
        if ($proprietaire !== null && (int) $facture['user_id'] !== $proprietaire) {
            RoleMiddleware::refuser($this->app);
        }
    }

    private function urlClient($facture)
    {
        return $facture['client_supprime'] === null ? '/clients/' . (int) $facture['customer_id'] : null;
    }

}
