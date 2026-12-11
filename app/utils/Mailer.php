<?php

namespace app\utils;

/** Envoi simulé : le message est écrit dans app/log/mails.log. */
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
