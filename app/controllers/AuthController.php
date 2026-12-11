<?php

namespace app\controllers;

use app\models\EmailVerificationModel;
use app\models\UserModel;
use app\utils\Audit;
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
			// Journal : email saisi et IP, jamais le mot de passe
			Audit::log('connexion.echec', null, null, 'Email saisi : ' . mb_substr($email, 0, 254));
			$this->renderLogin($email, 'Email ou mot de passe incorrect.');
			return;
		}

		session_regenerate_id(true);
		Auth::login($user);
		Audit::log('connexion.reussie', 'utilisateur', (int) $user['id']);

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

	/** POST /inscription : toujours le rôle « utilisateur ». */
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

		$id = $users->create($data['nom'], $data['prenom'] === '' ? null : $data['prenom'], $data['email'], $password, Auth::UTILISATEUR);

		// Lien de vérification (écrit dans app/log/mails.log)
		$token = (new EmailVerificationModel($this->app->db()))->create($id, $data['email']);
		EmailVerificationController::sendLink($this->app, $data['email'], trim($data['prenom'] . ' ' . $data['nom']), $token, false);

		Flash::set('success', 'Compte créé. Un lien de vérification a été envoyé à ' . $data['email']
			. '. Vous pouvez vous connecter : tant que l\'adresse n\'est pas vérifiée, vous pourrez seulement consulter les données.');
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
