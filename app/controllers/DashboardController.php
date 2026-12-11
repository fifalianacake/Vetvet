<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\DashboardModel;
use DateTimeImmutable;
use Flight;
use flight\Engine;

class DashboardController
{
    protected Engine $app;

    public function __construct($app)
    {
        $this->app = $app;
    }

    public function getDashboard()
    {
        $model = new DashboardModel(Flight::db());
        $aujourdhui = new DateTimeImmutable('today');
        $jour = $aujourdhui->format('Y-m-d');

        $raccourcis = [
            'Aujourd’hui' => [$jour, $jour],
            '7 derniers jours' => [$aujourdhui->modify('-6 days')->format('Y-m-d'), $jour],
            '30 derniers jours' => [$aujourdhui->modify('-29 days')->format('Y-m-d'), $jour],
            'Ce mois' => [$aujourdhui->modify('first day of this month')->format('Y-m-d'), $jour],
            'Toute la période' => [$model->premiereDate() ?? $jour, $jour],
        ];

        [$du, $au] = $raccourcis['30 derniers jours'];
        $dateValide = function ($valeur) {
            $d = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $valeur);
            return $d !== false && $d->format('Y-m-d') === $valeur ? $valeur : null;
        };
        $duDemande = $dateValide($_GET['du'] ?? '');
        $auDemande = $dateValide($_GET['au'] ?? '');
        $periodeInvalide = false;
        if ($duDemande !== null && $auDemande !== null) {
            if ($duDemande <= $auDemande) {
                [$du, $au] = [$duDemande, $auDemande];
            } else {
                $periodeInvalide = true;
            }
        } elseif (isset($_GET['du']) || isset($_GET['au'])) {
            $periodeInvalide = true;
        }

        $this->page('dashboard/index', 'Tableau de bord', [['Tableau de bord', null]], [
            'du' => $du,
            'au' => $au,
            'jour' => $jour,
            'raccourcis' => $raccourcis,
            'periodeInvalide' => $periodeInvalide,
            'commandes' => $model->commandesDuJour($jour),
            'ca' => $model->chiffreAffaires($du, $au),
            'attente' => $model->commandesEnAttente($du, $au),
            'alerteStock' => $model->produitsEnStockBas(),
            'alerteRetard' => $model->commandesEnRetard(),
            'points' => $model->evolutionCA($du, $au),
            'parMois' => $model->parMois($du, $au),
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
}
