<?php

use app\controllers\AuthController;
use app\controllers\CustomerController;
use app\controllers\DashboardController;
use app\middlewares\AuthMiddleware;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

/**
 * @var Router $router
 * @var Engine $app
 */

$router->group('', function (Router $router) use ($app) {

	// Pages publiques
	$router->get('/login', [AuthController::class, 'showLogin']);
	$router->post('/login', [AuthController::class, 'login']);
	$router->post('/logout', [AuthController::class, 'logout']);

	// Pages réservées aux personnes connectées
	$router->group('', function (Router $router) {
		$router->get('/', [DashboardController::class, 'index']);

		// Clients (@id:[0-9]+ : seuls les identifiants numériques correspondent, sinon 404)
		$router->get('/clients', [CustomerController::class, 'index']);
		$router->get('/clients/nouveau', [CustomerController::class, 'create']);
		$router->post('/clients', [CustomerController::class, 'store']);
		$router->get('/clients/@id:[0-9]+', [CustomerController::class, 'show']);
		$router->get('/clients/@id:[0-9]+/modifier', [CustomerController::class, 'edit']);
		$router->post('/clients/@id:[0-9]+/modifier', [CustomerController::class, 'update']);
		$router->get('/clients/@id:[0-9]+/supprimer', [CustomerController::class, 'confirmDelete']);
		$router->post('/clients/@id:[0-9]+/supprimer', [CustomerController::class, 'delete']);
	}, [AuthMiddleware::class]);

}, [SecurityHeadersMiddleware::class]);

// Page 404 : adresse inexistante ou identifiant introuvable ($app->notFound() dans un contrôleur)
$app->map('notFound', function () use ($app) {
	$app->render('errors/404', [], 'content');
	$html = $app->view()->fetch('layouts/main', ['title' => 'Page introuvable']);
	$app->halt(404, $html);
});
