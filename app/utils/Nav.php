<?php

namespace app\utils;

/** Garde la dernière adresse de chaque liste (filtres, tri, page). */
class Nav
{
	/** À appeler dans l'action « liste » : mémorise l'adresse demandée. */
	public static function remember(string $path, string $uri): void
	{
		// Adresses de cette liste seulement
		if ($uri === $path || str_starts_with($uri, $path . '?')) {
			$_SESSION['nav'][$path] = $uri;
		}
	}

	/** Dernière adresse connue de la liste, ou la liste sans paramètre. */
	public static function back(string $path): string
	{
		return $_SESSION['nav'][$path] ?? $path;
	}
}
