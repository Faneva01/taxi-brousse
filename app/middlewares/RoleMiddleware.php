<?php

namespace app\middlewares;

use app\utils\Auth;
use flight\Engine;

/**
 * Vérifie, côté serveur et avant le contrôleur, que le rôle de l'utilisateur autorise l'action.
 * Usage dans routes.php : ->addMiddleware(new RoleMiddleware($app, 'clients.supprimer'))
 */
class RoleMiddleware
{
	protected Engine $app;
	private string $action;

	public function __construct(Engine $app, string $action)
	{
		$this->app    = $app;
		$this->action = $action;
	}

	public function before(array $params): void
	{
		if (Auth::user() === null) {
			$this->app->redirect('/login');
			exit;
		}

		if (Auth::can($this->action) === false) {
			$this->app->render('errors/403', [], 'content');
			$html = $this->app->view()->fetch('layouts/main', ['title' => 'Accès refusé']);
			$this->app->halt(403, $html);
		}
	}
}
