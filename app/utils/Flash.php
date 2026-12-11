<?php

namespace app\utils;

/**
 * Message affiché une seule fois après une redirection (succès ou erreur).
 */
class Flash
{
	public static function set(string $type, string $message): void
	{
		$_SESSION['flash'] = ['type' => $type, 'message' => $message];
	}

	/** Retourne le message puis l'efface. */
	public static function get(): ?array
	{
		$flash = $_SESSION['flash'] ?? null;
		unset($_SESSION['flash']);

		return $flash;
	}
}
