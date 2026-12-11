<?php

namespace app\utils;

/**
 * Textes traduits : un fichier par langue dans app/lang.
 * Langue lue dans la session (préférence du compte).
 */
class Lang
{
	/** code => nom affiché */
	public const LANGUES = ['fr' => 'Français', 'mg' => 'Malagasy'];
	public const DEFAUT  = 'fr';

	private static array $textes = [];

	/** Langue du compte connecté, sinon le français. */
	public static function current(): string
	{
		$langue = $_SESSION['user']['langue'] ?? self::DEFAUT;

		return isset(self::LANGUES[$langue]) ? $langue : self::DEFAUT;
	}

	/** Texte traduit. Les %s sont remplacés par $args. Texte manquant : français, puis la clé. */
	public static function t(string $key, ...$args): string
	{
		$texte = self::load(self::current())[$key] ?? self::load(self::DEFAUT)[$key] ?? $key;

		return $args === [] ? $texte : vsprintf($texte, $args);
	}

	private static function load(string $langue): array
	{
		return self::$textes[$langue] ??= require __DIR__ . '/../lang/' . $langue . '.php';
	}
}
