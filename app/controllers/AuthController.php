<?php

namespace app\controllers;

use app\models\UserModel;
use app\utils\Csrf;
use flight\Engine;

class AuthController
{
	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	/** GET /login */
	public function showLogin(): void
	{
		if (isset($_SESSION['user'])) {
			$this->app->redirect('/');
			return;
		}

		$this->renderLogin();
	}

	/** POST /login */
	public function login(): void
	{
		$data     = $this->app->request()->data;
		$email    = trim((string) $data->email);
		$password = (string) $data->password;

		if (Csrf::isValid($data->csrf_token) === false) {
			$this->renderLogin($email, 'Session expirée, veuillez réessayer.');
			return;
		}

		if ($email === '' || $password === '') {
			$this->renderLogin($email, 'Veuillez remplir tous les champs.');
			return;
		}

		$user = (new UserModel($this->app->db()))->authenticate($email, $password);

		if ($user === null) {
			$this->renderLogin($email, 'Email ou mot de passe incorrect.');
			return;
		}

		session_regenerate_id(true); 
		$_SESSION['user'] = [
			'id'     => $user['id'],
			'nom'    => $user['nom'],
			'prenom' => $user['prenom'],
			'email'  => $user['email'],
			'role'   => $user['role'],
		];

		$this->app->redirect('/');
	}

	/** POST /logout */
	public function logout(): void
	{
		if (Csrf::isValid($this->app->request()->data->csrf_token)) {
			$_SESSION = [];
			session_destroy();
		}

		$this->app->redirect('/login');
	}

	private function renderLogin(string $email = '', ?string $error = null): void
	{
		$this->app->render('auth/login', [
			'email'      => $email,
			'error'      => $error,
			'csrf_token' => Csrf::token(),
		], 'content');

		$this->app->render('layouts/main', ['title' => 'Connexion']);
	}
}
