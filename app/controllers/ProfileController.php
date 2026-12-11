<?php

namespace app\controllers;

use app\models\EmailVerificationModel;
use app\models\UserModel;
use app\utils\Audit;
use app\utils\Auth;
use app\utils\Csrf;
use app\utils\Flash;
use app\utils\Lang;
use app\utils\Mailer;
use flight\Engine;

/**
 * Profil : nom, prénom, email, mot de passe, préférences.
 * Le rôle n'est jamais lu ici.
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

		// L'email ne change qu'après confirmation
		$model->updateProfile((int) $user['id'], $data['nom'], $data['prenom'], $user['email']);
		$_SESSION['user']['nom']    = $data['nom'];
		$_SESSION['user']['prenom'] = $data['prenom'];

		if ($emailChanged === false) {
			Flash::set('success', 'Profil mis à jour.');
			$this->app->redirect('/profil');
			return;
		}

		$verifications = new EmailVerificationModel($this->app->db());
		if ($verifications->tooManyRequests((int) $user['id'])) {
			Flash::set('error', "Trop de liens envoyés en une heure : l'adresse n'a pas été changée. Réessayez plus tard.");
			$this->app->redirect('/profil');
			return;
		}

		$name  = trim($data['prenom'] . ' ' . $data['nom']);
		$token = $verifications->create((int) $user['id'], $data['email']);
		EmailVerificationController::sendLink($this->app, $data['email'], $name, $token, true);
		// Prévenir l'ancienne adresse
		Mailer::send($user['email'], "Taxi-brousse : demande de changement d'adresse", implode("\n", [
			"Bonjour $name,",
			'',
			"Une demande de changement d'adresse vers " . $data['email'] . ' a été faite sur votre compte.',
			"Votre adresse actuelle reste active tant que la nouvelle n'est pas confirmée.",
			"Si vous n'êtes pas à l'origine de cette demande, changez votre mot de passe.",
		]));

		Flash::set('success', 'Un lien de confirmation a été envoyé à ' . $data['email']
			. ". Votre adresse actuelle reste active jusqu'au clic sur ce lien.");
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
		session_regenerate_id(true);
		Audit::log('mot_de_passe.modification', 'utilisateur', (int) $user['id']);

		Flash::set('success', 'Mot de passe modifié.');
		$this->app->redirect('/profil');
	}

	/** POST /profil/preferences : langue et notifications, gardées en base */
	public function updatePreferences(): void
	{
		$user   = $this->currentUser();
		$post   = $this->app->request()->data;
		$langue = is_string($post->langue) ? $post->langue : '';

		if (Csrf::isValid($post->csrf_token) === false) {
			Flash::set('error', 'Session expirée, veuillez réessayer.');
		} elseif (isset(Lang::LANGUES[$langue]) === false) {
			Flash::set('error', Lang::t('pref.erreur'));
		} else {
			$notifications = $post->notifications === '1';
			(new UserModel($this->app->db()))->savePreferences((int) $user['id'], $langue, $notifications);
			$_SESSION['user']['langue']        = $langue;
			$_SESSION['user']['notifications'] = $notifications;
			Flash::set('success', Lang::t('pref.ok'));
		}
		$this->app->redirect('/profil');
	}

	// ----------------------------------------------------------------

	/** Compte connecté, relu en base. */
	private function currentUser(): array
	{
		$user = (new UserModel($this->app->db()))->findById((int) Auth::id());
		if ($user === null) {
			// Compte désactivé : déconnexion
			$_SESSION = [];
			$this->app->redirect('/login');
			exit;
		}
		// Session à jour
		$_SESSION['user']['verified'] = $user['email_verified_at'] !== null;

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
			'pendingEmail'   => (new EmailVerificationModel($this->app->db()))->pendingEmail((int) $user['id'], $user['email']),
			'flash'          => Flash::get(),
			'csrf_token'     => Csrf::token(),
		], 'content');
		$this->app->render('layouts/main', ['title' => Lang::t('menu.profil')]);
	}
}
