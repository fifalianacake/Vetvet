<?php

declare(strict_types=1);

namespace app\models;

use PDO;

class UserModel
{
	public const ROLE_PAR_DEFAUT = 'Utilisateur';

	private PDO $db;

	public function __construct(PDO $db)
	{
		$this->db = $db;
	}

	public function comptes(): array
	{
		return $this->db->query('SELECT u.id, u.nom, u.email, u.id_role, r.libelle AS role
			FROM "User" u JOIN "Role" r ON r.id = u.id_role
			WHERE u.deleted_at IS NULL ORDER BY u.nom COLLATE NOCASE')->fetchAll(PDO::FETCH_ASSOC);
	}

	public function roles(): array
	{
		return $this->db->query('SELECT id, libelle FROM "Role" WHERE deleted_at IS NULL ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
	}

	public function trouverCompte(int $id): ?array
	{
		$stmt = $this->db->prepare('SELECT u.id, u.nom, u.email, u.id_role, r.libelle AS role
			FROM "User" u JOIN "Role" r ON r.id = u.id_role WHERE u.id = ? AND u.deleted_at IS NULL');
		$stmt->execute([$id]);
		$compte = $stmt->fetch(PDO::FETCH_ASSOC);
		return $compte === false ? null : $compte;
	}

	public function changerRole(int $id, int $idRole): bool
	{
		$stmt = $this->db->prepare('UPDATE "User" SET id_role = ? WHERE id = ? AND deleted_at IS NULL');
		$stmt->execute([$idRole, $id]);
		return $stmt->rowCount() > 0;
	}

	public static function normaliserEmail(string $email): string
	{
		return mb_strtolower(trim($email), 'UTF-8');
	}


	public function trouverActifParEmail(string $email): ?array
	{
		$stmt = $this->db->prepare(
			'SELECT id, nom, email, mot_de_passe, id_role
			 FROM "User"
			 WHERE email = ? AND deleted_at IS NULL'
		);
		$stmt->execute([self::normaliserEmail($email)]);
		$user = $stmt->fetch(PDO::FETCH_ASSOC);
		return $user === false ? null : $user;
	}


	public function trouverActifParId(int $id): ?array
	{
		$stmt = $this->db->prepare(
			'SELECT u.id, u.nom, u.email, u.id_role, u.email_verified_at, r.libelle AS role
			 FROM "User" u
			 JOIN "Role" r ON r.id = u.id_role
			 WHERE u.id = ? AND u.deleted_at IS NULL'
		);
		$stmt->execute([$id]);
		$user = $stmt->fetch(PDO::FETCH_ASSOC);
		return $user === false ? null : $user;
	}

	public function emailExiste(string $email): bool
	{
		$stmt = $this->db->prepare('SELECT 1 FROM "User" WHERE email = ?');
		$stmt->execute([self::normaliserEmail($email)]);
		return $stmt->fetchColumn() !== false;
	}

	public function emailPrisParAutre(string $email, int $id): bool
	{
		$stmt = $this->db->prepare('SELECT 1 FROM "User" WHERE email = ? AND id <> ?');
		$stmt->execute([self::normaliserEmail($email), $id]);
		return $stmt->fetchColumn() !== false;
	}

	public function hacheMotDePasse(int $id): ?string
	{
		$stmt = $this->db->prepare('SELECT mot_de_passe FROM "User" WHERE id = ? AND deleted_at IS NULL');
		$stmt->execute([$id]);
		$hache = $stmt->fetchColumn();
		return $hache === false ? null : (string) $hache;
	}


	public function modifierNom(int $id, string $nom): void
	{
		$stmt = $this->db->prepare('UPDATE "User" SET nom = ? WHERE id = ? AND deleted_at IS NULL');
		$stmt->execute([trim($nom), $id]);
	}

	public function marquerVerifie(int $id): void
	{
		$stmt = $this->db->prepare(
			"UPDATE \"User\" SET email_verified_at = datetime('now') WHERE id = ? AND email_verified_at IS NULL"
		);
		$stmt->execute([$id]);
	}

	public function confirmerNouvelEmail(int $id, string $email): void
	{
		$stmt = $this->db->prepare(
			"UPDATE \"User\" SET email = ?, email_verified_at = datetime('now') WHERE id = ? AND deleted_at IS NULL"
		);
		$stmt->execute([self::normaliserEmail($email), $id]);
	}

	public function idRole(string $libelle): ?int
	{
		$stmt = $this->db->prepare('SELECT id FROM "Role" WHERE libelle = ? AND deleted_at IS NULL');
		$stmt->execute([$libelle]);
		$id = $stmt->fetchColumn();
		return $id === false ? null : (int) $id;
	}

	public function creer(string $nom, string $email, string $motDePasse, int $idRole): int
	{
		$stmt = $this->db->prepare(
			'INSERT INTO "User" (nom, email, mot_de_passe, id_role) VALUES (?, ?, ?, ?)'
		);
		$stmt->execute([
			trim($nom),
			self::normaliserEmail($email),
			password_hash($motDePasse, PASSWORD_DEFAULT),
			$idRole,
		]);
		return (int) $this->db->lastInsertId();
	}

	public function changerMotDePasse(int $id, string $motDePasse): void
	{
		$stmt = $this->db->prepare('UPDATE "User" SET mot_de_passe = ? WHERE id = ?');
		$stmt->execute([password_hash($motDePasse, PASSWORD_DEFAULT), $id]);
	}

	public static function valider(string $nom, string $email, string $motDePasse): array
	{
		$erreurs = self::validerIdentite($nom, $email);
		$erreurMdp = self::validerMotDePasse($motDePasse);
		if ($erreurMdp !== null) {
			$erreurs['mot_de_passe'] = $erreurMdp;
		}
		return $erreurs;
	}

	public static function validerIdentite(string $nom, string $email): array
	{
		$erreurs = [];
		$nom = trim($nom);
		$email = self::normaliserEmail($email);

		if ($nom === '' || mb_strlen($nom) > 100) {
			$erreurs['nom'] = 'Le nom est obligatoire (100 caractères maximum).';
		}
		if (mb_strlen($email) > 150 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
			$erreurs['email'] = 'Saisissez une adresse e-mail valide.';
		}
		return $erreurs;
	}

	public static function validerMotDePasse(string $motDePasse): ?string
	{
		if (mb_strlen($motDePasse) < 8) {
			return 'Le mot de passe doit contenir au moins 8 caractères.';
		}
		if (strlen($motDePasse) > 72) {
			return 'Le mot de passe est trop long (72 caractères maximum).';
		}
		return null;
	}
}
