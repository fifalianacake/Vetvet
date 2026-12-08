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

    public function detail($id)
    {
        $model = new OrderModel(Flight::db());
        $facture = $model->find($id);
        if ($facture === null) {
            $this->app->notFound();
            return;
        }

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

    private function urlClient($facture)
    {
        return $facture['client_supprime'] === null ? '/clients/' . (int) $facture['customer_id'] : null;
    }

}
