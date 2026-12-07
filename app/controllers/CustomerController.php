<?php

namespace app\controllers;

use app\models\CustomerModel;
use app\models\MessagesModel;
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

        $clients = $model->listPaginee($limit, $offset);
        $totalClients = $model->countAll();
        $totalPages = ceil($totalClients / $limit);

        Flight::render('clients/list', [
            'clients' => $clients,
            'pageActuelle' => $page,
            'totalPages' => $totalPages,
            'nbParPage' => $limit
        ]);


    }

}

