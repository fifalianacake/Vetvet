<?php

declare(strict_types=1);

namespace app\models;

use PDO;


class EmailVerificationModel
{
	private PDO $db;

	public function __construct(PDO $db)
	{
		$this->db = $db;
	}

	private static function date(int $timestamp): string
	{
		return gmdate('Y-m-d H:i:s', $timestamp);
	}

	public function creer(int $userId, string $email, int $dureeSecondes): string
	{
		$jeton = bin2hex(random_bytes(32));
		$maintenant = time();

		$this->db->beginTransaction();
		try {
			$this->db->prepare(
				'UPDATE "EmailVerification" SET used_at = ? WHERE user_id = ? AND used_at IS NULL'
			)->execute([self::date($maintenant), $userId]);

			$this->db->prepare(
				'INSERT INTO "EmailVerification" (user_id, email, token_hash, created_at, expires_at)
				 VALUES (?, ?, ?, ?, ?)'
			)->execute([
				$userId,
				UserModel::normaliserEmail($email),
				hash('sha256', $jeton),
				self::date($maintenant),
				self::date($maintenant + $dureeSecondes),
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
		$stmt = $this->db->prepare('SELECT count(*) FROM "EmailVerification" WHERE user_id = ? AND created_at >= ?');
		$stmt->execute([$userId, self::date(time() - $secondes)]);
		return (int) $stmt->fetchColumn();
	}

	/**
	 * Lien encore utilisable, avec l'adresse actuelle du compte pour savoir s'il s'agit d'un changement.
	 *
	 * @return array{id:int,user_id:int,email:string,email_actuel:string,nom:string}|null
	 */
	public function trouverValide(string $jeton): ?array
	{
		$stmt = $this->db->prepare(
			'SELECT v.id, v.user_id, v.email, u.email AS email_actuel, u.nom
			 FROM "EmailVerification" v
			 JOIN "User" u ON u.id = v.user_id
			 WHERE v.token_hash = ? AND v.used_at IS NULL AND v.expires_at > ? AND u.deleted_at IS NULL'
		);
		$stmt->execute([hash('sha256', $jeton), self::date(time())]);
		$ligne = $stmt->fetch(PDO::FETCH_ASSOC);
		if ($ligne === false) {
			return null;
		}
		$ligne['id'] = (int) $ligne['id'];
		$ligne['user_id'] = (int) $ligne['user_id'];
		return $ligne;
	}

	public function consommer(int $id): bool
	{
		$stmt = $this->db->prepare('UPDATE "EmailVerification" SET used_at = ? WHERE id = ? AND used_at IS NULL');
		$stmt->execute([self::date(time()), $id]);
		return $stmt->rowCount() === 1;
	}

	public function changementEnAttente(int $userId): ?string
	{
		$stmt = $this->db->prepare(
			'SELECT v.email FROM "EmailVerification" v
			 JOIN "User" u ON u.id = v.user_id
			 WHERE v.user_id = ? AND v.used_at IS NULL AND v.expires_at > ? AND v.email <> u.email
			 ORDER BY v.id DESC LIMIT 1'
		);
		$stmt->execute([$userId, self::date(time())]);
		$email = $stmt->fetchColumn();
		return $email === false ? null : (string) $email;
	}
}
