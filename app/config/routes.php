<?php

use app\api\Reponse;
use app\controllers\CustomerController;
use app\controllers\AuditController;
use app\controllers\CompteController;
use app\controllers\DashboardController;
use app\controllers\OrderController;
use app\controllers\ProductController;
use app\controllers\ProfilController;
use app\controllers\AuthController;
use app\controllers\MotDePasseController;
use app\controllers\VerificationController;
use app\controllers\CorbeilleController;
use app\middlewares\AuthMiddleware;
use app\middlewares\EmailVerifieMiddleware;
use app\middlewares\RoleMiddleware;
use app\middlewares\SecurityHeadersMiddleware;
use app\middlewares\CsrfMiddleware;
use app\utils\Journal;
use flight\Engine;
use flight\net\Router;

/**
 * @var Router $router
 * @var Engine $app
 */

$app->map('notFound', function () use ($app) {
	if (preg_match('#^/api/v2(/|\?|$)#i', $app->request()->url)) {
		Reponse::erreurDetaillee('ROUTE_INTROUVABLE', 'Route introuvable', 404);
		return;
	}
	if (preg_match('#^/api(/|\?|$)#i', $app->request()->url)) {
		Reponse::erreur('Route introuvable', 404);
		return;
	}

	$view = $app->view();
	$page = $view->fetch('layout', [
		'titre' => 'Page introuvable',
		'user' => $app->get('user'),
		'contenu' => $view->fetch('errors/404'),
	]);
	$app->halt(404, $page);
});

$app->map('error', function (Throwable $e) use ($app) {
	$reference = Journal::erreur($e);
	try {
		$view = $app->view();
		$page = $view->fetch('layout', [
			'titre' => 'Erreur',
			'user' => $app->get('user'),
			'contenu' => $view->fetch('errors/500', ['reference' => $reference]),
		]);
	} catch (Throwable $t) {
		$page = 'Une erreur est survenue. Référence : ' . $reference;
	}
	$app->response()->cache(0)->clearBody()->status(500)->write($page)->send();
});

$router->group('', function (Router $router) use ($app) {

	$router->get('/register', [AuthController::class, 'showRegister']);
	$router->post('/register', [AuthController::class, 'register']);
	$router->get('/login', [AuthController::class, 'showLogin']);
	$router->post('/login', [AuthController::class, 'login']);
	$router->post('/logout', [AuthController::class, 'logout']);

	$router->get('/mot-de-passe-oublie', [MotDePasseController::class, 'showDemande']);
	$router->post('/mot-de-passe-oublie', [MotDePasseController::class, 'demande']);
	$router->get('/reinitialiser/@jeton:[0-9a-f]{64}', [MotDePasseController::class, 'showReinitialiser']);
	$router->post('/reinitialiser/@jeton:[0-9a-f]{64}', [MotDePasseController::class, 'reinitialiser']);

	$router->get('/verification/@jeton:[0-9a-f]{64}', [VerificationController::class, 'show']);
	$router->post('/verification/@jeton:[0-9a-f]{64}', [VerificationController::class, 'confirmer']);

	// Utilisateur, Gestionnaire, Administrateur
	$router->group('', function (Router $router) use ($app) {

		$router->get('/', function () use ($app) {
			$user = $app->get('user');
			$app->render('home', ['user' => $user], 'contenu');
			$app->render('layout', ['titre' => 'Accueil', 'user' => $user]);
		});

		$router->post('/verification/renvoyer', [VerificationController::class, 'renvoyer']);

		// Profil : chacun modifie son nom, son e-mail et son mot de passe (jamais son rôle)
		$router->get('/profil', [ProfilController::class, 'show']);
		$router->post('/profil', [ProfilController::class, 'modifier']);
		$router->post('/profil/mot-de-passe', [ProfilController::class, 'changerMotDePasse']);

		$router->get('/clients', [CustomerController::class, 'list']);
		$router->get('/clients/@id:[0-9]+', [CustomerController::class, 'detail']);
		$router->get('/produits', [ProductController::class, 'list']);
		$router->get('/produits/@id:[0-9]+', [ProductController::class, 'detail']);
		// Factures : un Utilisateur ne voit que les siennes
		$router->get('/factures', [OrderController::class, 'list']);
		$router->get('/factures/@id:[0-9]+', [OrderController::class, 'detail']);


		// Gestionnaire, Administrateur 
		$router->group('', function (Router $router) {
			$router->get('/dashboard', [DashboardController::class, 'getDashboard']);
			$router->get('/clients/create', [CustomerController::class, 'showCreate']);
			$router->post('/clients/create', [CustomerController::class, 'create']);
			$router->get('/clients/@id:[0-9]+/edit', [CustomerController::class, 'showEdit']);
			$router->post('/clients/@id:[0-9]+/edit', [CustomerController::class, 'edit']);
			$router->get('/produits/@id:[0-9]+/edit', [ProductController::class, 'showEdit']);
			$router->post('/produits/@id:[0-9]+/edit', [ProductController::class, 'edit']);
		}, [new RoleMiddleware($app, RoleMiddleware::GESTION)]);

		// Gestionnaire 
		$router->group('', function (Router $router) {
			$router->get('/product/create', [ProductController::class, 'showCreate']);
			$router->post('/product/create', [ProductController::class, 'create']);
			$router->post('/factures/@id:[0-9]+/statut', [OrderController::class, 'changerStatut']);
		}, [new RoleMiddleware($app, RoleMiddleware::GESTIONNAIRE)]);

		// Utilisateur, Administrateur : saisie des commandes
		$router->group('', function (Router $router) {
			$router->get('/factures/new', [OrderController::class, 'showCreate']);
			$router->post('/factures/new', [OrderController::class, 'create']);
		}, [new RoleMiddleware($app, RoleMiddleware::COMMANDES)]);

		// Administrateur : suppressions 
		$router->group('', function (Router $router) {
			$router->post('/clients/@id:[0-9]+/delete', [CustomerController::class, 'delete']);
			$router->post('/produits/@id:[0-9]+/delete', [ProductController::class, 'delete']);
		}, [new RoleMiddleware($app, RoleMiddleware::ADMIN)]);

		// Administrateur : comptes et rôles, corbeille, suppression définitive
		$router->group('/admin', function (Router $router) {
			$router->get('/journal', [AuditController::class, 'journal']);
			$router->get('/comptes', [CompteController::class, 'liste']);
			$router->post('/comptes/@id:[0-9]+/role', [CompteController::class, 'changerRole']);
			$router->post('/comptes/@id:[0-9]+/reinitialiser', [CompteController::class, 'reinitialiser']);
			// Corbeille : restauration et suppression définitive (seulement depuis la corbeille)
			$router->get('/corbeille', [CorbeilleController::class, 'index']);
			$router->post('/corbeille/clients/@id:[0-9]+/restaurer', [CorbeilleController::class, 'restaurerClient']);
			$router->post('/corbeille/clients/@id:[0-9]+/delete', [CorbeilleController::class, 'supprimerClient']);
			$router->post('/corbeille/produits/@id:[0-9]+/restaurer', [CorbeilleController::class, 'restaurerProduit']);
			$router->post('/corbeille/produits/@id:[0-9]+/delete', [CorbeilleController::class, 'supprimerProduit']);
		}, [new RoleMiddleware($app, RoleMiddleware::ADMIN)]);

	}, [AuthMiddleware::class, EmailVerifieMiddleware::class]);
	$router->group('', function (Router $router) use ($app) {
		$router->get('/commandes', [OrderController::class, 'list']);

	});

}, [SecurityHeadersMiddleware::class, CsrfMiddleware::class]);
