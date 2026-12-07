<?php

require __DIR__ . '/vendor/autoload.php';

$config = require __DIR__ . '/app/config/bootstrap.php';

try {
    $db = Flight::db();
    
    $result = $db->query('SELECT id FROM Customer WHERE id = 1')->fetchColumn();
    
    if ($result == 1) {
        echo "MANDEHA\n\n";
    }
} catch (Throwable $e) {
    echo "Erreur de connexion : " . $e->getMessage() . "\n";
    exit(1);
}
