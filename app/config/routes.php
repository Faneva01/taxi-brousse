<?php

use app\controllers\AuthController;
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
	}, [AuthMiddleware::class]);

}, [SecurityHeadersMiddleware::class]);
