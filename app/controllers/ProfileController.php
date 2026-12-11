<?php

namespace app\controllers;

use app\models\UserModel;
use app\utils\Auth;
use app\utils\Csrf;
use app\utils\Flash;
use flight\Engine;

/**
 * Profil de l'utilisateur connecté : nom, prénom, email, mot de passe.
 *
 * Sécurité :
 * - on ne lit que nom, prenom, email (et les mots de passe) : un champ « role » ou « id_role »
 *   ajouté à la requête est ignoré, le rôle ne peut donc pas être modifié ici ;
 * - changer d'email ou de mot de passe demande le mot de passe actuel (vérification supplémentaire).
 */
class ProfileController
{
	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	/** GET /profil */
	public function index(): void
	{
		$user = $this->currentUser();
		$this->renderPage($user, ['nom' => $user['nom'], 'prenom' => $user['prenom'], 'email' => $user['email']]);
	}

	/** POST /profil */
	public function updateProfile(): void
	{
		$user = $this->currentUser();
		$post = $this->app->request()->data;
		$data = [
			'nom'    => trim((string) $post->nom),
			'prenom' => trim((string) $post->prenom),
			'email'  => trim((string) $post->email),
		];

		if (Csrf::isValid($post->csrf_token) === false) {
			$this->renderPage($user, $data, ['_' => 'Session expirée, veuillez réessayer.']);
			return;
		}

		$model  = new UserModel($this->app->db());
		$errors = [];

		if ($data['nom'] === '') {
			$errors['nom'] = 'Le nom est obligatoire.';
		} elseif (mb_strlen($data['nom']) > 100) {
			$errors['nom'] = '100 caractères maximum.';
		}
		if (mb_strlen($data['prenom']) > 100) {
			$errors['prenom'] = '100 caractères maximum.';
		}

		$emailChanged = mb_strtolower($data['email']) !== mb_strtolower($user['email']);
		if (mb_strlen($data['email']) > 254 || filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
			$errors['email'] = 'Adresse email invalide.';
		} elseif ($emailChanged && $model->emailExists($data['email'], (int) $user['id'])) {
			$errors['email'] = 'Un autre compte utilise déjà cet email.';
		} elseif ($emailChanged && !password_verify((string) $post->current_password, $user['mot_de_passe'])) {
			$errors['current_password'] = "Mot de passe actuel incorrect : il est demandé pour changer d'email.";
		}

		if ($errors !== []) {
			$this->renderPage($user, $data, $errors);
			return;
		}

		$model->updateProfile((int) $user['id'], $data['nom'], $data['prenom'], $data['email']);

		// La session affiche le nom dans la barre du haut : on la met à jour
		$_SESSION['user']['nom']    = $data['nom'];
		$_SESSION['user']['prenom'] = $data['prenom'];
		$_SESSION['user']['email']  = $data['email'];

		Flash::set('success', 'Profil mis à jour.');
		$this->app->redirect('/profil');
	}

	/** POST /profil/mot-de-passe */
	public function updatePassword(): void
	{
		$user = $this->currentUser();
		$post = $this->app->request()->data;
		$old  = (string) $post->old_password;
		$new  = (string) $post->new_password;
		$conf = (string) $post->new_password_confirm;
		$profile = ['nom' => $user['nom'], 'prenom' => $user['prenom'], 'email' => $user['email']];

		if (Csrf::isValid($post->csrf_token) === false) {
			$this->renderPage($user, $profile, [], ['_' => 'Session expirée, veuillez réessayer.']);
			return;
		}

		$errors = [];
		if (!password_verify($old, $user['mot_de_passe'])) {
			$errors['old_password'] = 'Mot de passe actuel incorrect.';
		}
		if (strlen($new) < 8) {
			$errors['new_password'] = 'Au moins 8 caractères.';
		} elseif (strlen($new) > 72) {
			$errors['new_password'] = '72 caractères maximum.';
		} elseif ($new === $old) {
			$errors['new_password'] = "Le nouveau mot de passe doit être différent de l'ancien.";
		} elseif ($new !== $conf) {
			$errors['new_password_confirm'] = 'Les deux mots de passe ne correspondent pas.';
		}

		if ($errors !== []) {
			$this->renderPage($user, $profile, [], $errors);
			return;
		}

		(new UserModel($this->app->db()))->updatePassword((int) $user['id'], $new);
		session_regenerate_id(true); // nouvel identifiant de session après un changement sensible

		Flash::set('success', 'Mot de passe modifié.');
		$this->app->redirect('/profil');
	}

	// ----------------------------------------------------------------

	/** Compte de l'utilisateur connecté, relu en base (avec le hash du mot de passe pour les vérifications). */
	private function currentUser(): array
	{
		$user = (new UserModel($this->app->db()))->findById((int) Auth::id());
		if ($user === null) {
			// Compte désactivé ou supprimé entre-temps : on déconnecte
			$_SESSION = [];
			$this->app->redirect('/login');
			exit;
		}

		return $user;
	}

	private function renderPage(array $user, array $profile, array $profileErrors = [], array $passwordErrors = []): void
	{
		if ($profileErrors !== [] || $passwordErrors !== []) {
			$this->app->response()->status(422);
		}

		$this->app->render('profile/index', [
			'user'           => $user,
			'profile'        => $profile,
			'profileErrors'  => $profileErrors,
			'passwordErrors' => $passwordErrors,
			'flash'          => Flash::get(),
			'csrf_token'     => Csrf::token(),
		], 'content');
		$this->app->render('layouts/main', ['title' => 'Mon profil']);
	}
}
