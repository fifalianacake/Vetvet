<?php

declare(strict_types=1);

namespace app\utils;

use Throwable;

class Journal
{

	public static function erreur(Throwable $e): string
	{
		$reference = strtoupper(bin2hex(random_bytes(4)));
		$ligne = sprintf(
			"[%s] %s %s: %s dans %s:%d\n%s\n\n",
			date('Y-m-d H:i:s'),
			$reference,
			get_class($e),
			$e->getMessage(),
			$e->getFile(),
			$e->getLine(),
			$e->getTraceAsString()
		);
		error_log($ligne, 3, __DIR__ . '/../log/erreurs.log');
		return $reference;
	}
}
