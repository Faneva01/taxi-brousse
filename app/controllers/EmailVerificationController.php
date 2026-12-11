<?php

namespace app\controllers;

use app\models\EmailVerificationModel;
use app\models\UserModel;
use app\utils\Audit;
use app\utils\Auth;
use app\utils\Csrf;
use app\utils\Flash;
use app\utils\Mailer;
use flight\Engine;

/** Vérification de l'adresse e-mail : clic sur le lien, renvoi, annulation. */
class EmailVerificationController
{
	private const MESSAGES = [
		'expired' => 'Ce lien a expiré. Connectez-vous et demandez un nouveau lien depuis votre profil.',
		'used'    => 'Ce lien a déjà été utilisé ou remplacé par un lien plus récent.',
		'unknown' => "Ce lien n'est pas valide. Vérifiez que vous avez copié l'adresse en entier.",
		'taken'   => 'Cette adresse est maintenant utilisée par un autre compte : changement impossible.',
	];

	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	/** GET /verifier-email?token=... */
	public function verify(): void
	{
		$token = $this->app->request()->query->token;
		[$state, $row] = (new EmailVerificationModel($this->app->db()))->confirm(is_string($token) ? trim($token) : '');

		if ($state === 'verified' || $state === 'changed') {
			$user = (new UserModel($this->app->db()))->findById((int) $row['id_user']);
			if ($state === 'changed') {
				Audit::log('email.modification', 'utilisateur', (int) $row['id_user'], $row['current_email'] . ' → ' . $row['email'], $user);
			}
			// Met à jour la session si c'est le compte connecté
			if (Auth::id() === (int) $row['id_user'] && $user !== null) {
				Auth::login($user);
			}

			Flash::set('success', $state === 'changed'
				? 'Nouvelle adresse confirmée : ' . $row['email'] . '. Utilisez-la désormais pour vous connecter.'
				: 'Adresse e-mail vérifiée. Vous avez maintenant accès à toutes les fonctions de votre rôle.');
			$this->app->redirect(Auth::id() !== null ? '/profil' : '/login');
			return;
		}

		$this->app->response()->header('Referrer-Policy', 'no-referrer');
		$this->app->response()->status($state === 'unknown' ? 404 : ($state === 'taken' ? 409 : 410));
		$this->app->render('auth/verify', ['message' => self::MESSAGES[$state]], 'content');
		$this->app->render('layouts/main', ['title' => 'Vérification de l\'adresse']);
	}

	/** POST /profil/verification : renvoie le lien. */
	public function resend(): void
	{
		if (Csrf::isValid($this->app->request()->data->csrf_token) === false) {
			Flash::set('error', 'Session expirée, veuillez réessayer.');
			$this->app->redirect('/profil');
			return;
		}

		$user   = (new UserModel($this->app->db()))->findById((int) Auth::id());
		$model  = new EmailVerificationModel($this->app->db());
		$target = $model->pendingEmail((int) $user['id'], $user['email']);

		if ($target === null && $user['email_verified_at'] !== null) {
			Flash::set('success', 'Votre adresse est déjà vérifiée.');
		} elseif ($model->tooManyRequests((int) $user['id'])) {
			Flash::set('error', 'Trop de liens envoyés en une heure. Utilisez le dernier lien reçu ou réessayez plus tard.');
		} else {
			$target ??= $user['email'];
			$token = $model->create((int) $user['id'], $target);
			self::sendLink($this->app, $target, trim($user['prenom'] . ' ' . $user['nom']), $token, $target !== $user['email']);
			Flash::set('success', 'Un nouveau lien a été envoyé à ' . $target . '. Il est valable ' . EmailVerificationModel::VALIDITY_HOURS . ' heures.');
		}
		$this->app->redirect('/profil');
	}

	/** POST /profil/email/annuler */
	public function cancelChange(): void
	{
		if (Csrf::isValid($this->app->request()->data->csrf_token)) {
			(new EmailVerificationModel($this->app->db()))->cancel((int) Auth::id());
			Flash::set('success', "Changement d'adresse annulé. Votre adresse actuelle ne change pas.");
		}
		$this->app->redirect('/profil');
	}

	/** Envoie le lien (simulé). */
	public static function sendLink(Engine $app, string $to, string $name, string $token, bool $isChange): void
	{
		$link = $app->get('app.url') . '/verifier-email?token=' . $token;

		Mailer::send($to, 'Taxi-brousse : vérifiez votre adresse e-mail', implode("\n", [
			"Bonjour $name,",
			'',
			$isChange
				? 'Vous avez demandé à utiliser cette adresse pour votre compte. Pour confirmer, ouvrez ce lien :'
				: 'Pour vérifier votre adresse et activer votre compte, ouvrez ce lien :',
			$link,
			'',
			'Ce lien est valable ' . EmailVerificationModel::VALIDITY_HOURS . " heures et ne sert qu'une fois.",
			"Si vous n'êtes pas à l'origine de cette demande, ignorez ce message.",
		]));
	}
}
