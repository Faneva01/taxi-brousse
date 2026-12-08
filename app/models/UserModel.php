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
			'SELECT * FROM users WHERE email = ? AND actif = 1 AND deleted_at IS NULL',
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
}
