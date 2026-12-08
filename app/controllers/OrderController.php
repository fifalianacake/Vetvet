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
            'statutsSuivants' => in_array($user['role'], RoleMiddleware::GESTIONNAIRE, true)
                ? OrderModel::TRANSITIONS[$facture['statut']] : []
        ], 'contenu');
        $this->app->render('layout', [
            'titre' => $titre,
            'user' => $user,
            'filAriane' => [['Clients', '/clients'], [$facture['client_nom'], $this->urlClient($facture)], [$titre, null]]
        ]);
    }

    public function changerStatut($id)
    {
        $model = new OrderModel(Flight::db());
        $nouveau = (string) $this->app->request()->data->statut;
        $retour = '/factures/' . (int) $id;

        try {
            $facture = $model->find($id);
            if ($facture === null) {
                $this->app->notFound();
                return;
            }
            $this->exigerAcces($facture);

            if (!in_array($nouveau, OrderModel::TRANSITIONS[$facture['statut']], true)) {
                Flash::erreur('Ce changement de statut n’est pas possible pour une commande « '
                    . OrderModel::STATUTS[$facture['statut']] . ' ».');
                $this->app->redirect($retour);
                return;
            }

            if (!$model->changerStatut($id, $facture['statut'], $nouveau)) {
                Flash::avertissement('Le statut de cette commande vient d’être modifié par quelqu’un d’autre.');
                $this->app->redirect($retour);
                return;
            }
        } catch (PDOException $e) {
            Journal::erreur($e);
            Flash::erreur('Le statut n’a pas pu être modifié. Réessayez dans un instant.');
            $this->app->redirect($retour);
            return;
        }

        Flash::succes('Facture n° ' . (int) $id . ' : statut passé à « ' . OrderModel::STATUTS[$nouveau] . ' »');
        $this->app->redirect($retour);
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
