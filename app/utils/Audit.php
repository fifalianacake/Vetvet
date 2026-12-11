<?php

declare(strict_types=1);

namespace app\utils;

use app\models\AuditLogModel;
use Flight;
use Throwable;

class Audit
{
	public static function enregistrer(string $action, ?int $userId = null, ?string $email = null, ?string $details = null): void
	{
		try {
			(new AuditLogModel(Flight::db()))->ecrire($action, $userId, $email, $details);
		} catch (Throwable $e) {
			Journal::erreur($e);
		}
	}
}
