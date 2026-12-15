<?php 
namespace app\api\v2;

class CommandePresenterV2
{
    public static function presenter(array $c): array
    {
        return [
            'id'            => (int) $c['id'],
            'customer_id'        => $c['customer_id'],
            'prix_total'       => ['valeur' => (int) $c['prix_total'], 'devise' => 'MGA'],
            'statut'        => $c['statut'],
            'date_commande' => $c['date'],
        ];
    }
}