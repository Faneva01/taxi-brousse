<?php

namespace app\utils;

/**
 * Garde en session la dernière adresse de chaque liste (avec recherche, filtres, tri et page),
 * pour que le fil d'Ariane et les retours ramènent à la liste telle qu'on l'a laissée.
 */
class Nav
{
	/** À appeler dans l'action « liste » : mémorise l'adresse demandée. */
	public static function remember(string $path, string $uri): void
	{
		// On ne garde que les adresses de cette liste (pas d'adresse extérieure)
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
