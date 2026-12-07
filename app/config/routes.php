<?php

use app\controllers\ApiExampleController;
use app\controllers\CustomerController;
use app\controllers\AuthController;
use app\middlewares\AuthMiddleware;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

/**
 * @var Router $router
 * @var Engine $app
 */

$router->group('', function (Router $router) use ($app) {

	$router->get('/register', [AuthController::class, 'showRegister']);
	$router->post('/register', [AuthController::class, 'register']);
	$router->get('/login', [AuthController::class, 'showLogin']);
	$router->post('/login', [AuthController::class, 'login']);
	$router->post('/logout', [AuthController::class, 'logout']);

	$router->group('', function (Router $router) use ($app) {

		$router->get('/', function () use ($app) {
			$user = $app->get('user');
			$app->render('home', ['user' => $user], 'contenu');
			$app->render('layout', ['titre' => 'Accueil', 'user' => $user]);
		});

	}, [AuthMiddleware::class]);

	$router->get('/hello-world/@name', function ($name) {
		echo '<h1>Hello world! Oh hey ' . htmlspecialchars($name) . '!</h1>';
	});

	$router->group('/api', function () use ($router) {
		$router->get('/users', [ApiExampleController::class, 'getUsers']);
		$router->get('/users/@id:[0-9]', [ApiExampleController::class, 'getUser']);
		$router->post('/users/@id:[0-9]', [ApiExampleController::class, 'updateUser']);
	});

	$router->group('/clients', function () use ($router){ 
		$router->get('/',[CustomerController::class, 'list']);
	});


}, [SecurityHeadersMiddleware::class]);
