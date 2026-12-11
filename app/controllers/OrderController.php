<?php

namespace app\controllers;

use app\middlewares\RoleMiddleware;
use app\models\CustomerModel;
use app\models\OrderModel;
use app\models\ProductModel;
use app\models\StockInsuffisantException;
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
            'retard' => ($_GET['retard'] ?? '') === '1' ? '1' : '',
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
            'ordre' => $ordre,
            'peutCreer' => in_array($this->app->get('user')['role'], RoleMiddleware::COMMANDES, true)
        ], 'contenu');
        $this->app->render('layout', [
            'titre' => 'Commandes',
            'user' => $this->app->get('user'),
            'filAriane' => [['Commandes', null]]
        ]);
    }

    // Le client qui commande est celui relié au compte connecté (Customer.user_id), jamais une valeur du formulaire
    private function clientConnecte()
    {
        $client = (new CustomerModel(Flight::db()))->findByUser($this->app->get('user')['id']);
        if ($client === null) {
            Flash::erreur('Votre compte n’est relié à aucune fiche client : vous ne pouvez pas passer de commande.');
            $this->app->redirect('/factures');
        }
        return $client;
    }

    public function showCreate()
    {
        $client = $this->clientConnecte();
        if ($client === null) {
            return;
        }
        $this->formulaire($client, ['lignes' => $this->lignesVides(3)], []);
    }

    public function create()
    {
        $client = $this->clientConnecte();
        if ($client === null) {
            return;
        }
        $customerId = (string) $client['id'];
        $data = $this->app->request()->data;

        // Lignes envoyées : lignes[i][product_id], lignes[i][qty]
        $lignes = [];
        foreach ((array) $data->lignes as $ligne) {
            if (count($lignes) >= OrderModel::MAX_LIGNES) {
                break;
            }
            $lignes[] = [
                'product_id' => trim((string) ($ligne['product_id'] ?? '')),
                'qty' => trim((string) ($ligne['qty'] ?? ''))
            ];
        }

        // Bouton « Ajouter une ligne » : on réaffiche le formulaire avec une ligne vide de plus, sans enregistrer
        if ((string) $data->action === 'ajouter_ligne') {
            if (count($lignes) < OrderModel::MAX_LIGNES) {
                $lignes = array_merge($lignes, $this->lignesVides(1));
            }
            $this->formulaire($client, ['lignes' => $lignes], []);
            return;
        }

        $model = new OrderModel(Flight::db());
        $erreurs = $model->valider($customerId, $lignes);
        if (count($erreurs) > 0) {
            $this->app->response()->status(422);
            $this->formulaire($client, ['lignes' => $lignes], $erreurs);
            return;
        }

        try {
            $id = $model->creer($customerId, $lignes, (int) $this->app->get('user')['id']);
        } catch (\Throwable $e) {
            Journal::erreur($e);
            Flash::erreur('La commande n’a pas pu être enregistrée. Vérifiez les produits et réessayez.');
            $this->formulaire($client, ['lignes' => $lignes], []);
            return;
        }

        Flash::succes('Commande n° ' . $id . ' enregistrée.');
        $this->app->redirect('/factures/' . $id);
    }

    private function lignesVides($nombre)
    {
        return array_fill(0, $nombre, ['product_id' => '', 'qty' => '']);
    }

    private function formulaire($client, $anciens, $erreurs)
    {
        $this->app->render('factures/create', [
            'client' => $client,
            'produits' => (new ProductModel(Flight::db()))->listActifs(),
            'anciens' => $anciens,
            'erreurs' => $erreurs,
            'maxLignes' => OrderModel::MAX_LIGNES
        ], 'contenu');
        $this->app->render('layout', [
            'titre' => 'Nouvelle commande',
            'user' => $this->app->get('user'),
            'filAriane' => [['Commandes', '/factures'], ['Nouvelle commande', null]]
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
            'historique' => $model->historique($id),
            'statutsSuivants' => in_array($user['role'], RoleMiddleware::GESTIONNAIRE, true)
                ? OrderModel::TRANSITIONS[$facture['statut']] : []
        ], 'contenu');
        $this->app->render('layout', [
            'titre' => $titre,
            'user' => $user,
            'filAriane' => [['Commandes', '/factures'], [$titre, null]]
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

            if (!$model->changerStatut($id, $facture['statut'], $nouveau, (int) $this->app->get('user')['id'])) {
                Flash::avertissement('Le statut de cette commande vient d’être modifié par quelqu’un d’autre.');
                $this->app->redirect($retour);
                return;
            }
        } catch (StockInsuffisantException $e) {
            $details = array_map(
                fn($m) => $m['libelle'] . ' (stock : ' . $m['stock'] . ', demandé : ' . $m['demande'] . ')',
                $e->manques()
            );
            Flash::erreur('Stock insuffisant pour valider cette commande : ' . implode(' ; ', $details) . '.');
            $this->app->redirect($retour);
            return;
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

}
