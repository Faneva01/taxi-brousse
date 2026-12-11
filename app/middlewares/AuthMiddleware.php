<?php

namespace app\middlewares;

use app\models\UserModel;
use app\utils\Auth;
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

		// Compte relu à chaque page : un nouveau rôle s'applique tout de suite
		$user = (new UserModel($this->app->db()))->findById((int) $_SESSION['user']['id']);
		if ($user === null) {
			$_SESSION = [];
			$this->app->redirect('/login');
			exit;
		}
		Auth::login($user);
	}
}
