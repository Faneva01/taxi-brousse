<?php

namespace app\utils;

/**
 * Petites icônes SVG (à la place des emojis).
 * Elles prennent la couleur du texte et sont cachées aux lecteurs d'écran : le texte à côté suffit.
 */
class Icon
{
	private const PATHS = [
		'check'   => '<path d="M5 12l5 5L20 7"/>',
		'x'       => '<path d="M6 6l12 12M18 6L6 18"/>',
		'alert'   => '<path d="M12 3L2 21h20L12 3z"/><path d="M12 10v5M12 18v.01"/>',
		'clock'   => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/>',
		'offline' => '<path d="M3 3l18 18"/><path d="M8.5 16.5a5 5 0 0 1 7 0M5 13a10 10 0 0 1 5-2.8M14 10.2A10 10 0 0 1 19 13M2 9.5a15 15 0 0 1 4.5-3M11 5.1A15 15 0 0 1 22 9.5"/><path d="M12 20v.01"/>',
	];

	public static function svg(string $name): string
	{
		return '<svg class="icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor"'
			. ' stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
			. (self::PATHS[$name] ?? '') . '</svg>';
	}
}
