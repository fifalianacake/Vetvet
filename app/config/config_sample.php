<?php

/**********************************************
 *      FlightPHP Skeleton Sample Config      *
 **********************************************
 *
 * Copy this file to config.php and update values as needed.
 * All settings are required unless marked as optional.
 *
 * Example:
 *   cp app/config/config_sample.php app/config/config.php
 *
 * This file is NOT tracked by git. Store sensitive credentials here.
 **********************************************/

/**********************************************
 *         Application Environment            *
 **********************************************/
// Set your timezone (e.g., 'America/New_York', 'UTC')
date_default_timezone_set('UTC');

// Error reporting level (E_ALL recommended for development)
error_reporting(E_ALL);

// Character encoding
if (function_exists('mb_internal_encoding') === true) {
	mb_internal_encoding('UTF-8');
}

// Default Locale Change as needed or feel free to remove.
if (function_exists('setlocale') === true) {
	setlocale(LC_ALL, 'en_US.UTF-8');
}

/**********************************************
 *           FlightPHP Core Settings          *
 **********************************************/

// Get the $app var to use below
if (empty($app) === true) {
	$app = Flight::app();
}

// This autoloads your code in the app directory so you don't have to require_once everything
// You'll need to namespace your classes with "app\folder\" to include them properly
$app->path(__DIR__ . $ds . '..' . $ds . '..');

// Core config variables
$app->set('flight.base_url', '/',);           // Base URL for your app. Change if app is in a subdirectory (e.g., '/myapp/')
$app->set('flight.case_sensitive', false);    // Set true for case sensitive routes. Default: false
$app->set('flight.log_errors', true);         // Log errors to file. Recommended: true in production
$app->set('flight.handle_errors', false);     // Let Tracy handle errors if false. Set true to use Flight's error handler
$app->set('flight.views.path', __DIR__ . $ds . '..' . $ds . 'views'); // Path to views/templates
$app->set('flight.views.extension', '.php');  // View file extension (e.g., '.php', '.latte')
$app->set('flight.content_length', false);    // Send content length header. Usually false unless required by proxy

// Generate a CSP nonce for each request and store in $app
$nonce = bin2hex(random_bytes(16));
$app->set('csp_nonce', $nonce);

/**********************************************
 *           User Configuration               *
 **********************************************/
return [
	/**************************************
	 *         Database Settings          *
	 **************************************/
	'database' => [
		// MySQL Example:
		// 'host'     => 'localhost',      // Database host (e.g., 'localhost', 'db.example.com')
		// 'dbname'   => 'your_db_name',   // Database name (e.g., 'flightphp')
		// 'user'     => 'your_username',  // Database user (e.g., 'root')
		// 'password' => 'your_password',  // Database password (never commit real passwords)

		// SQLite Example:
		'file_path' => __DIR__ . $ds . '..' . $ds . '..' . $ds . 'base.db', // Fichier SQLite à la racine du projet
	],

	// Google OAuth Credentials
	// 'google_oauth' => [
	//     'client_id'     => 'your_client_id',     // Google API client ID
	//     'client_secret' => 'your_client_secret', // Google API client secret
	//     'redirect_uri'  => 'your_redirect_uri',  // Redirect URI for OAuth callback
	// ],

	/**************************************
	 *           Environnement            *
	 **************************************/
	// true : aucune trace ni requête SQL à l'écran, page 500 avec une référence.
	'production' => false,

	/**************************************
	 *         Authentification           *
	 **************************************/
	'url_application' => 'http://localhost:8000',

	'auth' => [
		'max_echecs'     => 5,       // Nombre d'échecs de connexion avant blocage
		'duree_blocage'  => 2 * 60,  // Durée du blocage, en secondes
		'cookie_secure'  => false,   // Mettre true en production (HTTPS uniquement)

		// Mot de passe oublié
		'reinit_duree'           => 30 * 60,      // Validité d'un lien demandé par l'utilisateur, en secondes
		'reinit_duree_admin'     => 24 * 60 * 60, // Validité d'un lien envoyé par l'administrateur, en secondes
		'reinit_max_par_heure'   => 3,            // Demandes par adresse et par heure (au-delà : rien n'est envoyé)
		'reinit_max_par_session' => 5,            // Demandes par navigateur sur 15 minutes

		// Vérification de l'adresse e-mail
		'verif_duree'         => 24 * 60 * 60, // Validité d'un lien de vérification, en secondes
		'verif_max_par_heure' => 3,            // Liens par compte et par heure (renvois et changements d'adresse)
	],

	// Add more configuration sections below as needed
];
