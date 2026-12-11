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

	/** Utilisateur actif, par email. */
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

	/** Utilisateur si email et mot de passe sont corrects. */
	public function authenticate(string $email, string $password): ?array
	{
		$user = $this->findByEmail($email);

		if ($user === null || password_verify($password, $user['mot_de_passe']) === false) {
			return null;
		}

		return $user;
	}

	/** Vrai si l'email est déjà pris. */
	public function emailExists(string $email, ?int $exceptId = null): bool
	{
		return (int) $this->db->fetchField('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?', [$email, $exceptId ?? 0]) > 0;
	}

	/** Compte actif avec son rôle et ses préférences (valeurs par défaut s'il n'en a pas). */
	public function findById(int $id): ?array
	{
		$user = $this->db->fetchRow(
			"SELECT u.*, r.libelle AS role,
				IFNULL(p.langue, 'fr') AS langue, IFNULL(p.notifications, 1) AS notifications
			FROM users u
			JOIN roles r ON r.id = u.id_role
			LEFT JOIN user_preferences p ON p.id_user = u.id
			WHERE u.id = ? AND u.actif = 1 AND u.deleted_at IS NULL",
			[$id]
		);

		return count($user) > 0 ? $user->getData() : null;
	}

	/** Enregistre les préférences (crée la ligne ou la remplace). */
	public function savePreferences(int $id, string $langue, bool $notifications): void
	{
		$this->db->runQuery(
			"INSERT OR REPLACE INTO user_preferences (id_user, langue, notifications, updated_at) VALUES (?, ?, ?, datetime('now'))",
			[$id, $langue, $notifications ? 1 : 0]
		);
	}

	/** Met à jour nom, prénom et email (jamais le rôle). */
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

	/** Crée un compte (mot de passe haché). */
	public function create(string $nom, ?string $prenom, string $email, string $password, string $role): int
	{
		$this->db->runQuery(
			'INSERT INTO users (nom, prenom, email, mot_de_passe, id_role)
			VALUES (?, ?, ?, ?, (SELECT id FROM roles WHERE libelle = ?))',
			[$nom, $prenom ?? '', $email, password_hash($password, PASSWORD_DEFAULT), $role]
		);

		return (int) $this->db->lastInsertId();
	}

	// ---------------------------------------------------------------- Administration

	/** Tous les comptes avec leur rôle. */
	public function all(): array
	{
		return $this->db->fetchAll(
			'SELECT u.id, u.nom, u.prenom, u.email, u.actif, u.email_verified_at, u.created_at, u.id_role, r.libelle AS role
			FROM users u
			JOIN roles r ON r.id = u.id_role
			WHERE u.deleted_at IS NULL
			ORDER BY u.nom COLLATE NOCASE, u.prenom COLLATE NOCASE'
		);
	}

	/** Rôles : id => libellé. */
	public function roles(): array
	{
		$roles = [];
		foreach ($this->db->fetchAll('SELECT id, libelle FROM roles ORDER BY id') as $row) {
			$roles[(int) $row['id']] = $row['libelle'];
		}

		return $roles;
	}

	public function setRole(int $id, int $roleId): void
	{
		$this->db->runQuery("UPDATE users SET id_role = ?, updated_at = datetime('now') WHERE id = ?", [$roleId, $id]);
	}
}
