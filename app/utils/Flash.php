<?php

declare(strict_types=1);

namespace app\utils;


class Flash
{
	private const CLE = 'flash';

	public static function succes(string $texte): void
	{
		self::ajouter('succes', $texte);
	}

	public static function erreur(string $texte): void
	{
		self::ajouter('erreur', $texte);
	}

	public static function avertissement(string $texte): void
	{
		self::ajouter('avertissement', $texte);
	}

	
	public static function lire(): array
	{
		$messages = $_SESSION[self::CLE] ?? [];
		unset($_SESSION[self::CLE]);
		return is_array($messages) ? $messages : [];
	}

	private static function ajouter(string $type, string $texte): void
	{
		$_SESSION[self::CLE][] = ['type' => $type, 'texte' => $texte];
	}
}
