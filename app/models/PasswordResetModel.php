<?php

declare(strict_types=1);

namespace app\models;

use PDO;


class PasswordResetModel
{
	private PDO $db;

	public function __construct(PDO $db)
	{
		$this->db = $db;
	}

	public static function empreinte(string $jeton): string
	{
		return hash('sha256', $jeton);
	}

	private static function date(int $timestamp): string
	{
		return gmdate('Y-m-d H:i:s', $timestamp);
	}


	public function creer(int $userId, int $dureeSecondes, ?int $creePar = null): string
	{
		$jeton = bin2hex(random_bytes(32));
		$maintenant = time();

		$this->db->beginTransaction();
		try {
			$this->db->prepare(
				'UPDATE "PasswordReset" SET used_at = ? WHERE user_id = ? AND used_at IS NULL'
			)->execute([self::date($maintenant), $userId]);

			$this->db->prepare(
				'INSERT INTO "PasswordReset" (user_id, token_hash, created_at, expires_at, created_by)
				 VALUES (?, ?, ?, ?, ?)'
			)->execute([
				$userId,
				self::empreinte($jeton),
				self::date($maintenant),
				self::date($maintenant + $dureeSecondes),
				$creePar,
			]);
			$this->db->commit();
		} catch (\Throwable $e) {
			$this->db->rollBack();
			throw $e;
		}
		return $jeton;
	}

	public function demandesRecentes(int $userId, int $secondes): int
	{
		$stmt = $this->db->prepare(
			'SELECT count(*) FROM "PasswordReset"
			 WHERE user_id = ? AND created_by IS NULL AND created_at >= ?'
		);
		$stmt->execute([$userId, self::date(time() - $secondes)]);
		return (int) $stmt->fetchColumn();
	}

	/**
	 * Jeton encore utilisable : connu, ni utilisé ni remplacé, pas expiré, compte toujours actif.
	 *
	 * @return array{id:int,user_id:int,email:string}|null
	 */
	public function trouverValide(string $jeton): ?array
	{
		$stmt = $this->db->prepare(
			'SELECT r.id, r.user_id, u.email
			 FROM "PasswordReset" r
			 JOIN "User" u ON u.id = r.user_id
			 WHERE r.token_hash = ? AND r.used_at IS NULL AND r.expires_at > ? AND u.deleted_at IS NULL'
		);
		$stmt->execute([self::empreinte($jeton), self::date(time())]);
		$ligne = $stmt->fetch(PDO::FETCH_ASSOC);
		if ($ligne === false) {
			return null;
		}
		return ['id' => (int) $ligne['id'], 'user_id' => (int) $ligne['user_id'], 'email' => (string) $ligne['email']];
	}


	public function consommer(int $id): bool
	{
		$stmt = $this->db->prepare('UPDATE "PasswordReset" SET used_at = ? WHERE id = ? AND used_at IS NULL');
		$stmt->execute([self::date(time()), $id]);
		return $stmt->rowCount() === 1;
	}
}
