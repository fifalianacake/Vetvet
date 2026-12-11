<?php

declare(strict_types=1);

namespace app\utils;

class Csrf
{
	private const CLE = 'jetons';
	private const MAX = 20;
	public const CHAMP = '_jeton';

	public static function generer(): string
	{
		$jeton = bin2hex(random_bytes(32));
		$jetons = $_SESSION[self::CLE] ?? [];
		$jetons[] = $jeton;
		$_SESSION[self::CLE] = array_slice($jetons, -self::MAX);
		return $jeton;
	}

	public static function champ(): string
	{
		return '<input type="hidden" name="' . self::CHAMP . '" value="' . self::generer() . '">';
	}

	public static function verifier(?string $jeton): bool
	{
		if ($jeton === null || $jeton === '') {
			return false;
		}
		foreach ($_SESSION[self::CLE] ?? [] as $i => $connu) {
			if (hash_equals($connu, $jeton)) {
				unset($_SESSION[self::CLE][$i]);
				$_SESSION[self::CLE] = array_values($_SESSION[self::CLE]);
				return true;
			}
		}
		return false;
	}
}
