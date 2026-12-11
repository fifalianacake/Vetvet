<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\AuditLogModel;
use Flight;
use flight\Engine;

class AuditController
{
    protected Engine $app;

    public function __construct($app)
    {
        $this->app = $app;
    }

    public function journal()
    {
        $model = new AuditLogModel(Flight::db());

        $limit = (int) ($_GET['nb_par_page'] ?? 10);
        if (!in_array($limit, [10, 20, 50], true)) {
            $limit = 10;
        }
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $date = fn($valeur) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $valeur) ? $valeur : '';
        $actions = $model->actions();
        $action = (string) ($_GET['action'] ?? '');
        $filtres = [
            'action' => in_array($action, $actions, true) ? $action : '',
            'utilisateur' => trim((string) ($_GET['utilisateur'] ?? '')),
            'du' => $date($_GET['du'] ?? ''),
            'au' => $date($_GET['au'] ?? ''),
        ];

        $total = $model->compter($filtres);
        $totalPages = (int) ceil($total / $limit);
        $page = min($page, max(1, $totalPages));

        $this->app->render('admin/journal', [
            'lignes' => $model->liste($filtres, $limit, ($page - 1) * $limit),
            'actions' => $actions,
            'filtres' => $filtres,
            'total' => $total,
            'totalPages' => $totalPages,
            'pageActuelle' => $page,
            'nbParPage' => $limit,
        ], 'contenu');
        $this->app->render('layout', [
            'titre' => 'Journal',
            'user' => $this->app->get('user'),
            'filAriane' => [['Journal', null]],
        ]);
    }
}
