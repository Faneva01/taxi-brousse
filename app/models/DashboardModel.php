<?php

namespace app\models;

use flight\database\PdoWrapper;

/**
 * Indicateurs du tableau de bord.
 *
 * Les conditions sont les mêmes que celles de la liste des réservations (OrderModel::where) :
 * réservations non supprimées, date de départ entre « du » et « au » inclus,
 * et seulement les siennes pour un utilisateur simple. Les totaux sont donc identiques
 * à ceux de /reservations?du=...&au=... (le lien de chaque indicateur ouvre cette liste).
 */
class DashboardModel
{
	private PdoWrapper $db;

	public function __construct(PdoWrapper $db)
	{
		$this->db = $db;
	}

	/**
	 * Chiffres de la période : nombre de réservations, chiffre d'affaires (hors annulées),
	 * réservations en attente. Une seule requête.
	 */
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

	/** Réservations dont le départ est aujourd'hui (tous statuts sauf annulées). */
	public function today(string $today, ?int $userId): int
	{
		[$where, $params] = $this->where($today, $today, $userId);

		return (int) $this->db->fetchField("SELECT COUNT(*) FROM orders o WHERE $where AND o.id_statut <> 3", $params);
	}

	/**
	 * Chiffre d'affaires et nombre de réservations par jour de départ (hors annulées).
	 * @return array<string, array{reservations:int, montant:int}> clé AAAA-MM-JJ, chaque jour de la période présent
	 */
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

		// Tous les jours de la période, même ceux sans réservation (barre à zéro)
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
