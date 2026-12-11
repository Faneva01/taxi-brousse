<?php

namespace app\utils;

/**
 * Envoi d'e-mail SIMULÉ : le message est écrit à la fin de app/log/mails.log
 * au lieu d'être envoyé. Pour la démonstration, ouvrir ce fichier et cliquer sur le lien.
 * (Pour un envoi réel, il suffirait de remplacer le corps de send() par un appel SMTP.)
 */
class Mailer
{
	public static function send(string $to, string $subject, string $body): void
	{
		$file = __DIR__ . '/../log/mails.log';

		$message = "==================== " . date('Y-m-d H:i:s') . " UTC\n"
			. "À : $to\n"
			. "Sujet : $subject\n\n"
			. $body . "\n\n";

		file_put_contents($file, $message, FILE_APPEND | LOCK_EX);
	}
}
