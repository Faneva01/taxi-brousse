<?php

namespace app\models;

use flight\database\PdoWrapper;

/**
 * Jetons de réinitialisation du mot de passe.
 * Jeton haché en base, valable 30 min, usage unique.
 */
class PasswordResetModel
{
	public const VALIDITY_MINUTES = 30;
	public const MAX_PER_EMAIL    = 3;    // par heure
	public const MAX_PER_IP       = 10;   // par heure

	private PdoWrapper $db;

	public function __construct(PdoWrapper $db)
	{
		$this->db = $db;
	}

	/** Trop de demandes en une heure ? */
	public function tooManyRequests(string $email, string $ip): bool
	{
		$since = "datetime('now', '-1 hour')";
		$byEmail = (int) $this->db->fetchField("SELECT COUNT(*) FROM password_reset_requests WHERE email = ? AND created_at > $since", [$email]);
		$byIp    = (int) $this->db->fetchField("SELECT COUNT(*) FROM password_reset_requests WHERE ip = ? AND created_at > $since", [$ip]);

		return $byEmail >= self::MAX_PER_EMAIL || $byIp >= self::MAX_PER_IP;
	}

	/** Enregistre la demande. */
	public function logRequest(string $email, string $ip): void
	{
		$this->db->runQuery('INSERT INTO password_reset_requests (email, ip) VALUES (?, ?)', [$email, $ip]);
		// Efface les vieilles demandes
		$this->db->runQuery("DELETE FROM password_reset_requests WHERE created_at < datetime('now', '-1 day')");
	}

	/** Crée un jeton et le retourne. Les anciens ne marchent plus. */
	public function create(int $userId): string
	{
		$token = bin2hex(random_bytes(32));

		$this->db->beginTransaction();
		$this->db->runQuery("UPDATE password_resets SET used_at = datetime('now') WHERE id_user = ? AND used_at IS NULL", [$userId]);
		$this->db->runQuery(
			"INSERT INTO password_resets (id_user, token_hash, expires_at) VALUES (?, ?, datetime('now', ?))",
			[$userId, self::hash($token), '+' . self::VALIDITY_MINUTES . ' minutes']
		);
		$this->db->commit();

		return $token;
	}

	/** État du jeton : valid, expired, used ou unknown. */
	public function check(string $token): array
	{
		if (preg_match('/^[0-9a-f]{64}$/', $token) !== 1) {
			return ['unknown', null];
		}

		$row = $this->db->fetchRow(
			"SELECT r.*, r.expires_at <= datetime('now') AS expired
			FROM password_resets r
			JOIN users u ON u.id = r.id_user AND u.actif = 1 AND u.deleted_at IS NULL
			WHERE r.token_hash = ?",
			[self::hash($token)]
		);
		if (count($row) === 0) {
			return ['unknown', null];
		}

		$row = $row->getData();
		if ($row['used_at'] !== null) {
			return ['used', $row];
		}
		if ((int) $row['expired'] === 1) {
			return ['expired', $row];
		}

		return ['valid', $row];
	}

	/** Change le mot de passe et marque le jeton comme utilisé. */
	public function resetPassword(int $resetId, int $userId, string $password): bool
	{
		$this->db->beginTransaction();

		$used = $this->db->runQuery(
			"UPDATE password_resets SET used_at = datetime('now') WHERE id = ? AND used_at IS NULL AND expires_at > datetime('now')",
			[$resetId]
		)->rowCount();

		if ($used !== 1) {
			$this->db->rollBack();
			return false;
		}

		$this->db->runQuery(
			"UPDATE users SET mot_de_passe = ?, updated_at = datetime('now') WHERE id = ?",
			[password_hash($password, PASSWORD_DEFAULT), $userId]
		);
		// Les autres liens ne marchent plus
		$this->db->runQuery("UPDATE password_resets SET used_at = datetime('now') WHERE id_user = ? AND used_at IS NULL", [$userId]);

		$this->db->commit();

		return true;
	}

	private static function hash(string $token): string
	{
		return hash('sha256', $token);
	}
}
