<?php

use app\controllers\AuthController;
use app\controllers\CustomerController;
use app\controllers\DashboardController;
use app\controllers\OrderController;
use app\controllers\PasswordResetController;
use app\controllers\ProductController;
use app\controllers\ProfileController;
use app\controllers\TrashController;
use app\middlewares\AuthMiddleware;
use app\middlewares\RoleMiddleware;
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
	$router->get('/inscription', [AuthController::class, 'showRegister']);
	$router->post('/inscription', [AuthController::class, 'register']);

	// Mot de passe oublié (pages publiques)
	$router->get('/mot-de-passe-oublie', [PasswordResetController::class, 'showRequest']);
	$router->post('/mot-de-passe-oublie', [PasswordResetController::class, 'sendLink']);
	$router->get('/reinitialiser', [PasswordResetController::class, 'showReset']);
	$router->post('/reinitialiser', [PasswordResetController::class, 'reset']);

	// Pages réservées aux personnes connectées (AuthMiddleware sur tout le groupe)
	$router->group('', function (Router $router) use ($app) {
		$router->get('/', [DashboardController::class, 'index']);

		// Profil : chaque personne connectée gère seulement son propre compte
		$router->get('/profil', [ProfileController::class, 'index']);
		$router->post('/profil', [ProfileController::class, 'updateProfile']);
		$router->post('/profil/mot-de-passe', [ProfileController::class, 'updatePassword']);

		// Clients : chaque route vérifie aussi le droit du rôle (voir app/utils/Auth.php)
		// @id:[0-9]+ : seuls les identifiants numériques correspondent, sinon 404
		$can = fn (string $action) => new RoleMiddleware($app, $action);

		$router->get('/clients', [CustomerController::class, 'index'])->addMiddleware($can('clients.voir'));
		$router->get('/clients/nouveau', [CustomerController::class, 'create'])->addMiddleware($can('clients.creer'));
		$router->post('/clients', [CustomerController::class, 'store'])->addMiddleware($can('clients.creer'));
		$router->get('/clients/@id:[0-9]+', [CustomerController::class, 'show'])->addMiddleware($can('clients.voir'));
		$router->get('/clients/@id:[0-9]+/modifier', [CustomerController::class, 'edit'])->addMiddleware($can('clients.modifier'));
		$router->post('/clients/@id:[0-9]+/modifier', [CustomerController::class, 'update'])->addMiddleware($can('clients.modifier'));
		$router->get('/clients/@id:[0-9]+/supprimer', [CustomerController::class, 'confirmDelete'])->addMiddleware($can('clients.supprimer'));
		$router->post('/clients/@id:[0-9]+/supprimer', [CustomerController::class, 'delete'])->addMiddleware($can('clients.supprimer'));

		// Trajets : lecture pour tous les employés, écriture pour gestionnaire / administrateur
		$router->get('/trajets', [ProductController::class, 'index'])->addMiddleware($can('trajets.voir'));
		$router->get('/trajets/nouveau', [ProductController::class, 'create'])->addMiddleware($can('trajets.creer'));
		$router->post('/trajets', [ProductController::class, 'store'])->addMiddleware($can('trajets.creer'));
		$router->get('/trajets/@id:[0-9]+', [ProductController::class, 'show'])->addMiddleware($can('trajets.voir'));
		$router->get('/trajets/@id:[0-9]+/modifier', [ProductController::class, 'edit'])->addMiddleware($can('trajets.modifier'));
		$router->post('/trajets/@id:[0-9]+/modifier', [ProductController::class, 'update'])->addMiddleware($can('trajets.modifier'));
		$router->get('/trajets/@id:[0-9]+/supprimer', [ProductController::class, 'confirmDelete'])->addMiddleware($can('trajets.supprimer'));
		$router->post('/trajets/@id:[0-9]+/supprimer', [ProductController::class, 'delete'])->addMiddleware($can('trajets.supprimer'));

		// Réservations : le contrôleur vérifie en plus que la réservation appartient à l'utilisateur
		$router->get('/reservations', [OrderController::class, 'index'])->addMiddleware($can('reservations.voir'));
		$router->get('/reservations/nouveau', [OrderController::class, 'create'])->addMiddleware($can('reservations.creer'));
		$router->post('/reservations', [OrderController::class, 'store'])->addMiddleware($can('reservations.creer'));
		$router->get('/reservations/@id:[0-9]+', [OrderController::class, 'show'])->addMiddleware($can('reservations.voir'));
		$router->get('/reservations/@id:[0-9]+/modifier', [OrderController::class, 'edit'])->addMiddleware($can('reservations.creer'));
		$router->post('/reservations/@id:[0-9]+/modifier', [OrderController::class, 'update'])->addMiddleware($can('reservations.creer'));
		$router->post('/reservations/@id:[0-9]+/statut', [OrderController::class, 'changeStatus'])->addMiddleware($can('reservations.voir'));
		$router->get('/reservations/@id:[0-9]+/supprimer', [OrderController::class, 'confirmDelete'])->addMiddleware($can('reservations.supprimer'));
		$router->post('/reservations/@id:[0-9]+/supprimer', [OrderController::class, 'delete'])->addMiddleware($can('reservations.supprimer'));

		// Corbeille : administrateur uniquement
		$router->get('/corbeille', [TrashController::class, 'index'])->addMiddleware($can('corbeille'));
		$router->post('/corbeille/@type:clients|trajets|reservations/@id:[0-9]+/restaurer', [TrashController::class, 'restore'])->addMiddleware($can('corbeille'));
		$router->get('/corbeille/@type:clients|trajets|reservations/@id:[0-9]+/supprimer', [TrashController::class, 'confirmDestroy'])->addMiddleware($can('corbeille'));
		$router->post('/corbeille/@type:clients|trajets|reservations/@id:[0-9]+/supprimer', [TrashController::class, 'destroy'])->addMiddleware($can('corbeille'));
	}, [AuthMiddleware::class]);

}, [SecurityHeadersMiddleware::class]);

// Page 403 : action interdite pour le rôle ($app->forbidden() dans un middleware ou un contrôleur)
$app->map('forbidden', function () use ($app) {
	$app->render('errors/403', [], 'content');
	$html = $app->view()->fetch('layouts/main', ['title' => 'Accès refusé']);
	$app->halt(403, $html);
});

// Page 404 : adresse inexistante ou identifiant introuvable ($app->notFound() dans un contrôleur)
$app->map('notFound', function () use ($app) {
	$app->render('errors/404', [], 'content');
	$html = $app->view()->fetch('layouts/main', ['title' => 'Page introuvable']);
	$app->halt(404, $html);
});
