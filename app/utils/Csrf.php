<?php

namespace app\utils;

/**
 * Jeton anti-CSRF stocké en session, à mettre dans chaque formulaire POST.
 */
class Csrf
{
	public static function token(): string
	{
		if (empty($_SESSION['csrf_token'])) {
			$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
		}

		return $_SESSION['csrf_token'];
	}

	public static function isValid(?string $token): bool
	{
		return is_string($token) && hash_equals(self::token(), $token);
	}
}
