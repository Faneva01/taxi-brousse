<?php

namespace app\models;

use flight\database\PdoWrapper;

class UserModel
{
	private PdoWrapper $db;

	public function __construct(PdoWrapper $db)
	{
		$this->db = $db;
	}

	/**
	 * Utilisateur actif et non supprimé, recherché par email.
	 */
	public function findByEmail(string $email): ?array
	{
		$user = $this->db->fetchRow(
			'SELECT u.*, r.libelle AS role
			FROM users u
			JOIN roles r ON r.id = u.id_role
			WHERE u.email = ? AND u.actif = 1 AND u.deleted_at IS NULL',
			[$email]
		);

		return count($user) > 0 ? $user->getData() : null;
	}

	/**
	 * Retourne l'utilisateur si l'email et le mot de passe sont corrects, sinon null.
	 */
	public function authenticate(string $email, string $password): ?array
	{
		$user = $this->findByEmail($email);

		if ($user === null || password_verify($password, $user['mot_de_passe']) === false) {
			return null;
		}

		return $user;
	}

	/** Vrai si l'email est déjà pris par un autre compte (comptes supprimés compris, à cause de UNIQUE). */
	public function emailExists(string $email, ?int $exceptId = null): bool
	{
		return (int) $this->db->fetchField('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?', [$email, $exceptId ?? 0]) > 0;
	}

	/** Compte actif avec son rôle, par identifiant. */
	public function findById(int $id): ?array
	{
		$user = $this->db->fetchRow(
			'SELECT u.*, r.libelle AS role
			FROM users u
			JOIN roles r ON r.id = u.id_role
			WHERE u.id = ? AND u.actif = 1 AND u.deleted_at IS NULL',
			[$id]
		);

		return count($user) > 0 ? $user->getData() : null;
	}

	/**
	 * Met à jour le profil. Seuls nom, prénom et email sont modifiables :
	 * le rôle n'est jamais dans cette requête, il ne peut donc pas être changé ici.
	 */
	public function updateProfile(int $id, string $nom, string $prenom, string $email): void
	{
		$this->db->runQuery(
			"UPDATE users SET nom = ?, prenom = ?, email = ?, updated_at = datetime('now') WHERE id = ?",
			[$nom, $prenom, $email, $id]
		);
	}

	public function updatePassword(int $id, string $password): void
	{
		$this->db->runQuery(
			"UPDATE users SET mot_de_passe = ?, updated_at = datetime('now') WHERE id = ?",
			[password_hash($password, PASSWORD_DEFAULT), $id]
		);
	}

	/**
	 * Crée un compte avec le mot de passe haché (password_hash : bcrypt + sel aléatoire).
	 */
	public function create(string $nom, ?string $prenom, string $email, string $password, string $role): int
	{
		$this->db->runQuery(
			'INSERT INTO users (nom, prenom, email, mot_de_passe, id_role)
			VALUES (?, ?, ?, ?, (SELECT id FROM roles WHERE libelle = ?))',
			[$nom, $prenom ?? '', $email, password_hash($password, PASSWORD_DEFAULT), $role]
		);

		return (int) $this->db->lastInsertId();
	}
}
