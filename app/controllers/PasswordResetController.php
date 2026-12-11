<?php

namespace app\controllers;

use app\models\PasswordResetModel;
use app\models\UserModel;
use app\utils\Csrf;
use app\utils\Flash;
use app\utils\Mailer;
use flight\Engine;

/**
 * Mot de passe oublié.
 *
 * 1. GET/POST /mot-de-passe-oublie : la personne donne son email. Si un compte actif existe,
 *    un lien contenant un jeton est « envoyé » (écrit dans app/log/mails.log).
 *    Le message affiché est TOUJOURS le même : on ne révèle pas si l'adresse a un compte.
 * 2. GET/POST /reinitialiser?token=... : saisie du nouveau mot de passe si le jeton est valide.
 */
class PasswordResetController
{
	/** Message unique, que le compte existe ou non. */
	private const SENT = "Si un compte existe pour cette adresse, un lien de réinitialisation vient d'être envoyé. Il est valable "
		. PasswordResetModel::VALIDITY_MINUTES . ' minutes.';

	private const STATE_MESSAGES = [
		'expired' => 'Ce lien a expiré. Faites une nouvelle demande.',
		'used'    => 'Ce lien a déjà été utilisé ou remplacé par un lien plus récent. Faites une nouvelle demande si besoin.',
		'unknown' => "Ce lien n'est pas valide. Vérifiez que vous avez copié l'adresse en entier, ou faites une nouvelle demande.",
	];

	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	/** GET /mot-de-passe-oublie */
	public function showRequest(): void
	{
		$this->renderRequest('');
	}

	/** POST /mot-de-passe-oublie */
	public function sendLink(): void
	{
		$post  = $this->app->request()->data;
		$email = trim((string) $post->email);

		if (Csrf::isValid($post->csrf_token) === false) {
			$this->renderRequest($email, 'Session expirée, veuillez réessayer.');
			return;
		}
		if (mb_strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
			$this->renderRequest($email, null, 'Adresse email invalide.');
			return;
		}

		$resets = new PasswordResetModel($this->app->db());
		$ip     = (string) $this->app->request()->ip;

		// Limite appliquée de la même façon à une adresse connue ou inconnue
		if ($resets->tooManyRequests($email, $ip)) {
			$this->app->response()->status(429);
			$this->renderRequest($email, 'Trop de demandes pour le moment. Réessayez dans une heure, ou utilisez le dernier lien reçu.');
			return;
		}
		$resets->logRequest($email, $ip);

		$user = (new UserModel($this->app->db()))->findByEmail($email);
		if ($user !== null) {
			$token = $resets->create((int) $user['id']);
			$link  = $this->app->get('app.url') . '/reinitialiser?token=' . $token;

			Mailer::send($user['email'], 'Taxi-brousse : réinitialisation du mot de passe', implode("\n", [
				'Bonjour ' . trim($user['prenom'] . ' ' . $user['nom']) . ',',
				'',
				'Pour choisir un nouveau mot de passe, ouvrez ce lien :',
				$link,
				'',
				'Ce lien est valable ' . PasswordResetModel::VALIDITY_MINUTES . ' minutes et ne sert qu\'une fois.',
				"Si vous n'avez rien demandé, ignorez ce message : votre mot de passe ne change pas.",
			]));
		}

		Flash::set('success', self::SENT);
		$this->app->redirect('/mot-de-passe-oublie');
	}

	/** GET /reinitialiser?token=... */
	public function showReset(): void
	{
		$token = $this->token($this->app->request()->query->token);
		[$state] = (new PasswordResetModel($this->app->db()))->check($token);

		$this->renderReset($token, $state);
	}

	/** POST /reinitialiser */
	public function reset(): void
	{
		$post    = $this->app->request()->data;
		$token   = $this->token($post->token);
		$resets  = new PasswordResetModel($this->app->db());
		[$state, $row] = $resets->check($token);

		if (Csrf::isValid($post->csrf_token) === false) {
			$this->renderReset($token, $state, ['_' => 'Session expirée, veuillez réessayer.']);
			return;
		}
		if ($state !== 'valid') {
			$this->renderReset($token, $state);
			return;
		}

		$password = (string) $post->password;
		$errors   = [];
		if (strlen($password) < 8) {
			$errors['password'] = 'Au moins 8 caractères.';
		} elseif (strlen($password) > 72) {
			$errors['password'] = '72 caractères maximum.';
		} elseif ($password !== (string) $post->password_confirm) {
			$errors['password_confirm'] = 'Les deux mots de passe ne correspondent pas.';
		}
		if ($errors !== []) {
			$this->renderReset($token, $state, $errors);
			return;
		}

		if ($resets->resetPassword((int) $row['id'], (int) $row['id_user'], $password) === false) {
			// Le jeton a été utilisé ou a expiré entre l'affichage et l'envoi
			$this->renderReset($token, 'used');
			return;
		}

		// Si quelqu'un était connecté dans ce navigateur, on le déconnecte
		$_SESSION = [];
		session_regenerate_id(true);

		Flash::set('success', 'Mot de passe modifié. Vous pouvez vous connecter avec le nouveau mot de passe.');
		$this->app->redirect('/login');
	}

	// ----------------------------------------------------------------

	/** Le jeton peut arriver sous forme de tableau (?token[]=x) : on ne garde que du texte. */
	private function token(mixed $value): string
	{
		return is_string($value) ? trim($value) : '';
	}

	private function renderRequest(string $email, ?string $error = null, ?string $fieldError = null): void
	{
		if ($fieldError !== null) {
			$this->app->response()->status(422);
		}

		$this->app->render('auth/forgot', [
			'email'      => $email,
			'error'      => $error,
			'fieldError' => $fieldError,
			'flash'      => Flash::get(),
			'csrf_token' => Csrf::token(),
		], 'content');
		$this->app->render('layouts/main', ['title' => 'Mot de passe oublié']);
	}

	private function renderReset(string $token, string $state, array $errors = []): void
	{
		// Le jeton est dans l'adresse : on interdit de l'envoyer dans l'en-tête Referer
		$this->app->response()->header('Referrer-Policy', 'no-referrer');

		if ($state !== 'valid') {
			$this->app->response()->status($state === 'unknown' ? 404 : 410);
		} elseif ($errors !== []) {
			$this->app->response()->status(422);
		}

		$this->app->render('auth/reset', [
			'token'      => $token,
			'state'      => $state,
			'message'    => self::STATE_MESSAGES[$state] ?? null,
			'errors'     => $errors,
			'csrf_token' => Csrf::token(),
		], 'content');
		$this->app->render('layouts/main', ['title' => 'Nouveau mot de passe']);
	}
}
