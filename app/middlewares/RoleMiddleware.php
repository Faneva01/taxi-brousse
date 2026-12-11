<?php

namespace app\middlewares;

use app\utils\Auth;
use app\utils\Flash;
use flight\Engine;

/** Vérifie que le rôle autorise l'action. */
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

		// Email non vérifié : lecture seule
		$write = Auth::can($this->action) === false || $this->app->request()->method === 'POST';
		if (Auth::roleAllows($this->action) && Auth::verified() === false && $write) {
			Flash::set('error', 'Vérifiez d\'abord votre adresse e-mail : avant cela, vous pouvez seulement consulter les données.');
			$this->app->redirect('/profil');
			exit;
		}

		if (Auth::can($this->action) === false) {
			$this->app->forbidden(); // page 403, définie dans routes.php
		}
	}
}
