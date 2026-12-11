<?php

namespace app\models;

use flight\database\PdoWrapper;

/**
 * Indicateurs du tableau de bord.
 * Mêmes conditions que la liste des réservations.
 */
class DashboardModel
{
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
