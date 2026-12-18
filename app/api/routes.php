<?php

use app\api\DeprecationMiddleware;
use app\api\Reponse;
use app\api\v1\ReservationControllerV1;
use app\api\v2\ReservationControllerV2;
use flight\net\Router;

/**
 * Routes de l'API, chargées depuis app/config/routes.php.
 *
 * @var Router $router
 */

$router->get('/api', function () {
	Reponse::ok([
		['version' => 'v1', 'etat' => 'dépréciée', 'retrait' => '2027-06-30', 'adresse' => '/api/v1'],
		['version' => 'v2', 'etat' => 'stable', 'adresse' => '/api/v2'],
	]);
});

$router->group('/api/v1', function (Router $router) {
	$router->get('/reservations', [ReservationControllerV1::class, 'lister']);
	$router->get('/reservations/@id:[0-9]+', [ReservationControllerV1::class, 'lire']);
	$router->post('/reservations', [ReservationControllerV1::class, 'creer']);
	$router->put('/reservations/@id:[0-9]+', [ReservationControllerV1::class, 'modifier']);
	$router->delete('/reservations/@id:[0-9]+', [ReservationControllerV1::class, 'supprimer']);
}, [
	function () {
		Flight::response()->header('X-API-Version', '1');
	},
	new DeprecationMiddleware(),
]);

// ---------------------------------------------------------------- v2
$router->group('/api/v2', function (Router $router) {
	$router->get('/reservations', [ReservationControllerV2::class, 'lister']);
	$router->get('/reservations/@id:[0-9]+', [ReservationControllerV2::class, 'lire']);
	$router->post('/reservations', [ReservationControllerV2::class, 'creer']);
	$router->put('/reservations/@id:[0-9]+', [ReservationControllerV2::class, 'modifier']);
	$router->delete('/reservations/@id:[0-9]+', [ReservationControllerV2::class, 'supprimer']);
}, [
	function () {
		Flight::response()->header('X-API-Version', '2');
	},
]);
