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

    public function list(){
        $model = new CustomerModel(Flight::db());
        $clients = $model->findAll();

        Flight::render('clients/list', [
            'clients' => $clients
        ]);


    }

}

