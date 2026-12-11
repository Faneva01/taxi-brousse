<?php

namespace app\utils;

/**
 * Jeton unique par formulaire de création, contre les doublons.
 * Si le même formulaire est renvoyé (nouvel essai après une coupure),
 * on ne crée rien et on renvoie vers l'élément déjà créé.
 */
class FormToken
{
	private const MAX = 20;   // derniers formulaires gardés en session

	/** Jeton envoyé (gardé si le formulaire est réaffiché), sinon un nouveau. */
	public static function current(): string
	{
		$posted = $_POST['form_id'] ?? null;

		return is_string($posted) && preg_match('/^[0-9a-f]{32}$/', $posted) === 1
			? $posted
			: bin2hex(random_bytes(16));
	}

	/** Adresse de l'élément déjà créé avec ce jeton, ou null. */
	public static function doneUrl(mixed $token): ?string
	{
		return is_string($token) ? ($_SESSION['forms_done'][$token] ?? null) : null;
	}

	/** Note que ce jeton a créé l'élément à cette adresse. */
	public static function markDone(mixed $token, string $url): void
	{
		if (!is_string($token) || preg_match('/^[0-9a-f]{32}$/', $token) !== 1) {
			return;
		}
		$_SESSION['forms_done'][$token] = $url;
		$_SESSION['forms_done'] = array_slice($_SESSION['forms_done'], -self::MAX, null, true);
	}
}
