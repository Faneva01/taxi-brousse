<?php

use flight\Engine;
use flight\net\Router;

/**
 * @var Router $router
 * @var Engine $app
 */

// Vérification de la connexion à la base
$router->get('/api/db-check', function () use ($app) {
	$nbUsers = $app->db()->fetchField('SELECT COUNT(*) FROM users');
	$app->json(['status' => 'ok', 'users' => (int) $nbUsers]);
});
