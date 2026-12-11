<?php

namespace app\models;

use flight\database\PdoWrapper;

/**
 * Indicateurs du tableau de bord.
 * Mêmes conditions que la liste des réservations.
 */
class DashboardModel
{
	/** Seuil de stock bas : 3 places restantes ou moins. */
	public const STOCK_BAS = 3;

	private PdoWrapper $db;

	public function __construct(PdoWrapper $db)
	{
		$this->db = $db;
	}

	/** Réservations, chiffre d'affaires et en attente sur la période. */
	public function summary(string $from, string $to, ?int $userId): array
	{
		[$where, $params] = $this->where($from, $to, $userId);

		$row = $this->db->fetchRow(
			"SELECT
				COUNT(*) AS reservations,
				COALESCE(SUM(CASE WHEN o.id_statut <> 3 THEN t.total END), 0) AS chiffre_affaires,
				COALESCE(SUM(o.id_statut = 1), 0) AS en_attente
			FROM orders o
			LEFT JOIN (
				SELECT id_order, SUM(quantite * prix_unitaire) AS total FROM order_lines GROUP BY id_order
			) t ON t.id_order = o.id
			WHERE $where",
			$params
		);

		return array_map('intval', $row->getData());
	}

	/** Départs du jour (hors annulées). */
	public function today(string $today, ?int $userId): int
	{
		[$where, $params] = $this->where($today, $today, $userId);

		return (int) $this->db->fetchField("SELECT COUNT(*) FROM orders o WHERE $where AND o.id_statut <> 3", $params);
	}

	/** Chiffre d'affaires par jour (hors annulées). */
	public function perDay(string $from, string $to, ?int $userId): array
	{
		[$where, $params] = $this->where($from, $to, $userId);

		$rows = $this->db->fetchAll(
			"SELECT date(o.date_depart) AS jour, COUNT(*) AS reservations, COALESCE(SUM(t.total), 0) AS montant
			FROM orders o
			LEFT JOIN (
				SELECT id_order, SUM(quantite * prix_unitaire) AS total FROM order_lines GROUP BY id_order
			) t ON t.id_order = o.id
			WHERE $where AND o.id_statut <> 3
			GROUP BY jour",
			$params
		);

		// Tous les jours, même sans réservation
		$days = [];
		for ($d = new \DateTime($from); $d->format('Y-m-d') <= $to; $d->modify('+1 day')) {
			$days[$d->format('Y-m-d')] = ['reservations' => 0, 'montant' => 0];
		}
		foreach ($rows as $row) {
			$days[$row['jour']] = ['reservations' => (int) $row['reservations'], 'montant' => (int) $row['montant']];
		}

		return $days;
	}

	/**
	 * Alerte stock bas : départs des 7 prochains jours avec peu de places restantes.
	 * Même seuil pour tous les trajets (STOCK_BAS).
	 */
	public function lowStock(string $now, string $today): array
	{
		return $this->db->fetchAll(
			'SELECT p.id, p.code, p.ville_depart, p.ville_arrivee, o.date_depart,
				p.places_max - SUM(l.quantite) AS restantes
			FROM order_lines l
			JOIN orders o ON o.id = l.id_order
			JOIN products p ON p.id = l.id_product
			WHERE o.deleted_at IS NULL AND p.deleted_at IS NULL
				AND o.id_statut <> 3
				AND o.date_depart >= ? AND o.date_depart < date(?, \'+7 days\')
			GROUP BY p.id, o.date_depart
			HAVING p.places_max - SUM(l.quantite) <= ' . self::STOCK_BAS . '
			ORDER BY o.date_depart
			LIMIT 10',
			[$now, $today]
		);
	}

	/** Alerte retard : réservations en attente ou confirmées dont le départ est passé. */
	public function late(string $now, ?int $userId): int
	{
		$sql    = 'SELECT COUNT(*) FROM orders o WHERE o.deleted_at IS NULL AND o.id_statut IN (1, 2) AND o.date_depart < ?';
		$params = [$now];
		if ($userId !== null) {
			$sql     .= ' AND o.id_user = ?';
			$params[] = $userId;
		}

		return (int) $this->db->fetchField($sql, $params);
	}

	private function where(string $from, string $to, ?int $userId): array
	{
		$where  = "o.deleted_at IS NULL AND o.date_depart >= ? AND o.date_depart < date(?, '+1 day')";
		$params = [$from, $to];
		if ($userId !== null) {
			$where   .= ' AND o.id_user = ?';
			$params[] = $userId;
		}

		return [$where, $params];
	}
}
