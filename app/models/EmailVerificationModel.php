<?php

namespace app\models;

use flight\database\PdoWrapper;

/**
 * Liens de vérification d'adresse e-mail.
 * Jeton haché en base, valable 24 h, usage unique.
 */
class EmailVerificationModel
{
	public const VALIDITY_HOURS = 24;
	public const MAX_PER_HOUR   = 3;

	private PdoWrapper $db;

	public function __construct(PdoWrapper $db)
	{
		$this->db = $db;
	}

	/** Trop de liens envoyés en une heure ? */
	public function tooManyRequests(int $userId): bool
	{
		return (int) $this->db->fetchField(
			"SELECT COUNT(*) FROM email_verifications WHERE id_user = ? AND created_at > datetime('now', '-1 hour')",
			[$userId]
		) >= self::MAX_PER_HOUR;
	}

	/** Crée un lien et retourne le jeton. Les anciens liens ne marchent plus. */
	public function create(int $userId, string $email): string
	{
		$token = bin2hex(random_bytes(32));

		$this->db->beginTransaction();
		$this->db->runQuery("UPDATE email_verifications SET used_at = datetime('now') WHERE id_user = ? AND used_at IS NULL", [$userId]);
		$this->db->runQuery(
			"INSERT INTO email_verifications (id_user, email, token_hash, expires_at) VALUES (?, ?, ?, datetime('now', ?))",
			[$userId, $email, hash('sha256', $token), '+' . self::VALIDITY_HOURS . ' hours']
		);
		$this->db->commit();

		return $token;
	}

	/** Nouvelle adresse en attente, ou null. */
	public function pendingEmail(int $userId, string $currentEmail): ?string
	{
		$email = $this->db->fetchField(
			"SELECT email FROM email_verifications
			WHERE id_user = ? AND used_at IS NULL AND expires_at > datetime('now') AND email <> ? COLLATE NOCASE
			ORDER BY id DESC LIMIT 1",
			[$userId, $currentEmail]
		);

		return is_string($email) ? $email : null;
	}

	/** Annule les liens en cours. */
	public function cancel(int $userId): void
	{
		$this->db->runQuery("UPDATE email_verifications SET used_at = datetime('now') WHERE id_user = ? AND used_at IS NULL", [$userId]);
	}

	/** Utilise le jeton. Retourne [état, ligne]. */
	public function confirm(string $token): array
	{
		if (preg_match('/^[0-9a-f]{64}$/', $token) !== 1) {
			return ['unknown', null];
		}

		$row = $this->db->fetchRow(
			"SELECT v.*, v.expires_at <= datetime('now') AS expired, u.email AS current_email
			FROM email_verifications v
			JOIN users u ON u.id = v.id_user AND u.actif = 1 AND u.deleted_at IS NULL
			WHERE v.token_hash = ?",
			[hash('sha256', $token)]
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

		$change = strcasecmp($row['email'], $row['current_email']) !== 0;
		if ($change && (int) $this->db->fetchField('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?', [$row['email'], $row['id_user']]) > 0) {
			return ['taken', $row];
		}

		$this->db->beginTransaction();
		// used_at IS NULL : une seule utilisation
		$used = $this->db->runQuery(
			"UPDATE email_verifications SET used_at = datetime('now') WHERE id = ? AND used_at IS NULL",
			[$row['id']]
		)->rowCount();
		if ($used !== 1) {
			$this->db->rollBack();
			return ['used', $row];
		}
		$this->db->runQuery(
			"UPDATE users SET email = ?, email_verified_at = datetime('now'), updated_at = datetime('now') WHERE id = ?",
			[$row['email'], $row['id_user']]
		);
		$this->db->commit();

		return [$change ? 'changed' : 'verified', $row];
	}
}
