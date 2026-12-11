<?php

declare(strict_types=1);

namespace app\utils;

/**
 * Le dossier app/log/ est ignoré par Git
 */
class Mail
{
	public static function fichier(): string
	{
		return getenv('VETVET_MAILS') ?: __DIR__ . '/../log/mails.log';
	}

	
	public static function lien(string $chemin): string
	{
		$base = rtrim((string) (\Flight::get('url_application') ?: 'http://localhost:8000'), '/');
		return $base . $chemin;
	}

	public static function envoyer(string $destinataire, string $sujet, string $texte): void
	{
		$message = sprintf(
			"==================== %s UTC\nÀ : %s\nSujet : %s\n\n%s\n\n",
			gmdate('Y-m-d H:i:s'),
			$destinataire,
			$sujet,
			$texte
		);
		file_put_contents(self::fichier(), $message, FILE_APPEND | LOCK_EX);
	}
}
