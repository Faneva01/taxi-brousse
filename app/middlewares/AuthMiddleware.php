<?php

namespace app\middlewares;

use flight\Engine;

/**
 * Bloque l'accès aux pages réservées aux personnes connectées.
 */
class AuthMiddleware
{
	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function before(array $params): void
	{
		if (empty($_SESSION['user'])) {
			$this->app->redirect('/login');
			exit;
		}
	}
}
