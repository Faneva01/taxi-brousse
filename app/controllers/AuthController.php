<?php

namespace app\controllers;

use app\models\UserModel;
use app\utils\Auth;
use app\utils\Csrf;
use app\utils\Flash;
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

	/** GET /inscription */
	public function showRegister(): void
	{
		if (isset($_SESSION['user'])) {
			$this->app->redirect('/');
			return;
		}

		$this->renderRegister(['nom' => '', 'prenom' => '', 'email' => '']);
	}

	/**
	 * POST /inscription
	 * Un compte créé par inscription reçoit toujours le rôle « utilisateur » :
	 * le rôle n'est jamais lu dans le formulaire, seul un administrateur pourra le changer.
	 */
	public function register(): void
	{
		$post = $this->app->request()->data;
		$data = [
			'nom'    => trim((string) $post->nom),
			'prenom' => trim((string) $post->prenom),
			'email'  => trim((string) $post->email),
		];
		$password = (string) $post->password;
		$confirm  = (string) $post->password_confirm;

		if (Csrf::isValid($post->csrf_token) === false) {
			$this->renderRegister($data, ['_' => 'Session expirée, veuillez réessayer.']);
			return;
		}

		$errors = [];
		$users  = new UserModel($this->app->db());

		if ($data['nom'] === '') {
			$errors['nom'] = 'Le nom est obligatoire.';
		} elseif (mb_strlen($data['nom']) > 100) {
			$errors['nom'] = '100 caractères maximum.';
		}

		if (mb_strlen($data['prenom']) > 100) {
			$errors['prenom'] = '100 caractères maximum.';
		}

		if (mb_strlen($data['email']) > 254 || filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
			$errors['email'] = 'Adresse email invalide.';
		} elseif ($users->emailExists($data['email'])) {
			$errors['email'] = 'Un compte existe déjà avec cet email.';
		}

		// OWASP : 8 caractères minimum ; bcrypt ignore ce qui dépasse 72 octets
		if (strlen($password) < 8) {
			$errors['password'] = 'Au moins 8 caractères.';
		} elseif (strlen($password) > 72) {
			$errors['password'] = '72 caractères maximum.';
		} elseif ($password !== $confirm) {
			$errors['password_confirm'] = 'Les deux mots de passe ne correspondent pas.';
		}

		if ($errors !== []) {
			$this->renderRegister($data, $errors);
			return;
		}

		$users->create($data['nom'], $data['prenom'] === '' ? null : $data['prenom'], $data['email'], $password, Auth::UTILISATEUR);

		Flash::set('success', 'Compte créé. Vous pouvez maintenant vous connecter.');
		$this->app->redirect('/login');
	}

	private function renderRegister(array $data, array $errors = []): void
	{
		if ($errors !== []) {
			$this->app->response()->status(422);
		}

		$this->app->render('auth/signin', [
			'data'       => $data,
			'errors'     => $errors,
			'csrf_token' => Csrf::token(),
		], 'content');

		$this->app->render('layouts/main', ['title' => 'Inscription']);
	}

	private function renderLogin(string $email = '', ?string $error = null): void
	{
		$this->app->render('auth/login', [
			'email'      => $email,
			'error'      => $error,
			'flash'      => Flash::get(),
			'csrf_token' => Csrf::token(),
		], 'content');

		$this->app->render('layouts/main', ['title' => 'Connexion']);
	}
}
