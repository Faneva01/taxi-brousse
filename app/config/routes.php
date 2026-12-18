<?php

use app\api\Reponse;
use app\controllers\AdminController;
use app\controllers\AuthController;
use app\controllers\CustomerController;
use app\controllers\DashboardController;
use app\controllers\EmailVerificationController;
use app\controllers\OrderController;
use app\controllers\PasswordResetController;
use app\controllers\ProductController;
use app\controllers\ProfileController;
use app\controllers\TrashController;
use app\middlewares\AuthMiddleware;
use app\middlewares\RoleMiddleware;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Route;
use flight\net\Router;

/**
 * @var Router $router
 * @var Engine $app
 */

$router->group('', function (Router $router) use ($app) {

	// Pages publiques
	// Test du réseau avant un envoi (voir public/js/app.js)
	$router->get('/ping', function () use ($app) {
		$app->response()->header('Cache-Control', 'no-store');
		$app->response()->status(204);
	});
	$router->get('/login', [AuthController::class, 'showLogin']);
	$router->post('/login', [AuthController::class, 'login']);
	$router->post('/logout', [AuthController::class, 'logout']);
	$router->get('/inscription', [AuthController::class, 'showRegister']);
	$router->post('/inscription', [AuthController::class, 'register']);

	// Vérification de l'email
	$router->get('/verifier-email', [EmailVerificationController::class, 'verify']);

	// Mot de passe oublié
	$router->get('/mot-de-passe-oublie', [PasswordResetController::class, 'showRequest']);
	$router->post('/mot-de-passe-oublie', [PasswordResetController::class, 'sendLink']);
	$router->get('/reinitialiser', [PasswordResetController::class, 'showReset']);
	$router->post('/reinitialiser', [PasswordResetController::class, 'reset']);

	// Pages des personnes connectées
	$router->group('', function (Router $router) use ($app) {
		$router->get('/', [DashboardController::class, 'index']);

		// Profil
		$router->get('/profil', [ProfileController::class, 'index']);
		$router->post('/profil', [ProfileController::class, 'updateProfile']);
		$router->post('/profil/mot-de-passe', [ProfileController::class, 'updatePassword']);
		$router->post('/profil/preferences', [ProfileController::class, 'updatePreferences']);
		$router->post('/profil/verification', [EmailVerificationController::class, 'resend']);
		$router->post('/profil/email/annuler', [EmailVerificationController::class, 'cancelChange']);

		// Clients
		$can = fn (string $action) => new RoleMiddleware($app, $action);

		$router->get('/clients', [CustomerController::class, 'index'])->addMiddleware($can('clients.voir'));
		$router->get('/clients/nouveau', [CustomerController::class, 'create'])->addMiddleware($can('clients.creer'));
		$router->post('/clients', [CustomerController::class, 'store'])->addMiddleware($can('clients.creer'));
		$router->get('/clients/@id:[0-9]+', [CustomerController::class, 'show'])->addMiddleware($can('clients.voir'));
		$router->get('/clients/@id:[0-9]+/modifier', [CustomerController::class, 'edit'])->addMiddleware($can('clients.modifier'));
		$router->post('/clients/@id:[0-9]+/modifier', [CustomerController::class, 'update'])->addMiddleware($can('clients.modifier'));
		$router->get('/clients/@id:[0-9]+/supprimer', [CustomerController::class, 'confirmDelete'])->addMiddleware($can('clients.supprimer'));
		$router->post('/clients/@id:[0-9]+/supprimer', [CustomerController::class, 'delete'])->addMiddleware($can('clients.supprimer'));

		// Trajets
		$router->get('/trajets', [ProductController::class, 'index'])->addMiddleware($can('trajets.voir'));
		$router->get('/trajets/nouveau', [ProductController::class, 'create'])->addMiddleware($can('trajets.creer'));
		$router->post('/trajets', [ProductController::class, 'store'])->addMiddleware($can('trajets.creer'));
		$router->get('/trajets/@id:[0-9]+', [ProductController::class, 'show'])->addMiddleware($can('trajets.voir'));
		$router->get('/trajets/@id:[0-9]+/modifier', [ProductController::class, 'edit'])->addMiddleware($can('trajets.modifier'));
		$router->post('/trajets/@id:[0-9]+/modifier', [ProductController::class, 'update'])->addMiddleware($can('trajets.modifier'));
		$router->get('/trajets/@id:[0-9]+/supprimer', [ProductController::class, 'confirmDelete'])->addMiddleware($can('trajets.supprimer'));
		$router->post('/trajets/@id:[0-9]+/supprimer', [ProductController::class, 'delete'])->addMiddleware($can('trajets.supprimer'));

		// Réservations
		$router->get('/reservations', [OrderController::class, 'index'])->addMiddleware($can('reservations.voir'));
		$router->get('/reservations/nouveau', [OrderController::class, 'create'])->addMiddleware($can('reservations.creer'));
		$router->post('/reservations', [OrderController::class, 'store'])->addMiddleware($can('reservations.creer'));
		$router->get('/reservations/@id:[0-9]+', [OrderController::class, 'show'])->addMiddleware($can('reservations.voir'));
		$router->get('/reservations/@id:[0-9]+/modifier', [OrderController::class, 'edit'])->addMiddleware($can('reservations.creer'));
		$router->post('/reservations/@id:[0-9]+/modifier', [OrderController::class, 'update'])->addMiddleware($can('reservations.creer'));
		$router->post('/reservations/@id:[0-9]+/statut', [OrderController::class, 'changeStatus'])->addMiddleware($can('reservations.voir'));
		$router->get('/reservations/@id:[0-9]+/supprimer', [OrderController::class, 'confirmDelete'])->addMiddleware($can('reservations.supprimer'));
		$router->post('/reservations/@id:[0-9]+/supprimer', [OrderController::class, 'delete'])->addMiddleware($can('reservations.supprimer'));

		// Corbeille
		$router->get('/corbeille', [TrashController::class, 'index'])->addMiddleware($can('corbeille'));
		$router->post('/corbeille/@type:clients|trajets|reservations/@id:[0-9]+/restaurer', [TrashController::class, 'restore'])->addMiddleware($can('corbeille'));
		$router->get('/corbeille/@type:clients|trajets|reservations/@id:[0-9]+/supprimer', [TrashController::class, 'confirmDestroy'])->addMiddleware($can('corbeille'));
		$router->post('/corbeille/@type:clients|trajets|reservations/@id:[0-9]+/supprimer', [TrashController::class, 'destroy'])->addMiddleware($can('corbeille'));

		// Administration
		$router->get('/admin/utilisateurs', [AdminController::class, 'users'])->addMiddleware($can('utilisateurs'));
		$router->post('/admin/utilisateurs/@id:[0-9]+/role', [AdminController::class, 'changeRole'])->addMiddleware($can('utilisateurs'));
		$router->get('/admin/journal', [AdminController::class, 'journal'])->addMiddleware($can('journal'));
	}, [AuthMiddleware::class]);

	require __DIR__ . '/../api/routes.php';

}, [SecurityHeadersMiddleware::class]);

$estApi = fn () => str_starts_with($app->request()->url, '/api');

// Page 403
$app->map('forbidden', function () use ($app, $estApi) {
	if ($estApi()) {
		Reponse::erreur('Accès refusé', 403);
		return;
	}
	$app->render('errors/403', [], 'content');
	$html = $app->view()->fetch('layouts/main', ['title' => 'Accès refusé']);
	$app->halt(403, $html);
});

// Page 404
$app->map('notFound', function () use ($app, $estApi) {
	if ($estApi()) {
		Reponse::erreur('Route introuvable', 404);
		return;
	}
	$app->render('errors/404', [], 'content');
	$html = $app->view()->fetch('layouts/main', ['title' => 'Page introuvable']);
	$app->halt(404, $html);
});

// Verbe non autorisé
$app->map('methodNotFound', function (Route $route) use ($app, $estApi) {
	$app->response()->header('Allow', implode(', ', $route->methods));
	if ($estApi()) {
		Reponse::erreur('Méthode non autorisée', 405);
		return;
	}
	$app->halt(405, 'Méthode non autorisée');
});
