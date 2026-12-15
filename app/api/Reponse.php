<?php

namespace app\api;

use Flight;

class Reponse
{
	public static function ok($data, int $code = 200): void
	{
		Flight::json($data, $code);
	}

	public static function erreur(string $message, int $code): void
	{
		Flight::json(['erreur' => $message], $code);
	}

	public static function erreurDetaillee(string $codeErreur, string $message, int $code, array $champs = []): void
	{
		Flight::json(['erreur' => [
			'code'    => $codeErreur,
			'message' => $message,
			'champs'  => (object) $champs,
		]], $code);
	}
}
