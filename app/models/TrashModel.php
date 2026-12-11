<?php

namespace app\models;

use flight\database\PdoWrapper;

/**
 * Corbeille : éléments supprimés logiquement.
 * Un client ou trajet utilisé ne peut pas être supprimé définitivement.
 */
class TrashModel
{
	/** type dans l'adresse => table, libellé affiché, requête qui compte ce qui bloque, message */
	public const TYPES = [
		'clients' => [
			'table'   => 'customers',
			'title'   => 'Clients',
			'label'   => "nom || ' ' || IFNULL(prenom, '') || ' · ' || telephone",
			'blocker' => 'SELECT COUNT(*) FROM orders WHERE id_customer = ?',
			'blocked' => 'Ce client a encore %d réservation(s), même supprimées. Supprimez-les définitivement d\'abord.',
		],
		'trajets' => [
			'table'   => 'products',
			'title'   => 'Trajets',
			'label'   => "ville_depart || ' → ' || ville_arrivee || ' · ' || code",
			'blocker' => 'SELECT COUNT(DISTINCT id_order) FROM order_lines WHERE id_product = ?',
			'blocked' => 'Ce trajet apparaît dans %d réservation(s), même supprimées. Supprimez-les définitivement d\'abord.',
		],
		'reservations' => [
			'table'   => 'orders',
			'title'   => 'Réservations',
			'label'   => "reference || ' · départ ' || date_depart",
			'blocker' => null,
			'blocked' => null,
		],
	];

	private PdoWrapper $db;

	public function __construct(PdoWrapper $db)
	{
		$this->db = $db;
	}

	/** Éléments supprimés d'un type, les plus récents d'abord. */
	public function deleted(string $type): array
	{
		$t = self::TYPES[$type];

		return $this->db->fetchAll(
			"SELECT id, {$t['label']} AS label, deleted_at FROM {$t['table']}
			WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC LIMIT 100"
		);
	}

	public function find(string $type, int $id): ?array
	{
		$t   = self::TYPES[$type];
		$row = $this->db->fetchRow(
			"SELECT id, {$t['label']} AS label, deleted_at FROM {$t['table']} WHERE id = ? AND deleted_at IS NOT NULL",
			[$id]
		);

		return count($row) > 0 ? $row->getData() : null;
	}

	/** Nombre d'éléments liés qui empêchent la suppression définitive (0 = possible). */
	public function blockers(string $type, int $id): int
	{
		$sql = self::TYPES[$type]['blocker'];

		return $sql === null ? 0 : (int) $this->db->fetchField($sql, [$id]);
	}

	/** Nombre de lignes supprimées en cascade avec une réservation. */
	public function cascadeCount(string $type, int $id): int
	{
		return $type === 'reservations'
			? (int) $this->db->fetchField('SELECT COUNT(*) FROM order_lines WHERE id_order = ?', [$id])
			: 0;
	}

	/**
	 * Raison qui empêche la restauration, ou null si elle est possible.
	 * Règle : on restaure un seul élément, jamais ses données liées.
	 */
	public function restoreProblem(string $type, int $id): ?string
	{
		if ($type === 'trajets') {
			return $this->trajetConflict($id) ? 'un trajet identique existe déjà.' : null;
		}
		if ($type === 'reservations') {
			return $this->reservationProblem($id);
		}

		return null;
	}

	/** Vrai si un trajet identique existe déjà. */
	private function trajetConflict(int $id): bool
	{
		return (int) $this->db->fetchField(
			'SELECT COUNT(*) FROM products p
			JOIN products d ON d.id = ?
			WHERE p.deleted_at IS NULL AND p.id <> d.id AND p.id_categorie = d.id_categorie
				AND p.ville_depart = d.ville_depart COLLATE NOCASE AND p.ville_arrivee = d.ville_arrivee COLLATE NOCASE',
			[$id]
		) > 0;
	}

	/** Une réservation revient seulement si son client existe, et si ses trajets et ses places sont encore là. */
	private function reservationProblem(int $id): ?string
	{
		$order = $this->db->fetchRow(
			'SELECT o.date_depart, o.id_statut, c.deleted_at AS client_supprime
			FROM orders o JOIN customers c ON c.id = o.id_customer
			WHERE o.id = ?',
			[$id]
		)->getData();

		if ($order['client_supprime'] !== null) {
			return 'son client est dans la corbeille. Restaurez d\'abord le client.';
		}

		// Une réservation annulée ou terminée est de l'historique : pas de place à vérifier
		$status = (int) $order['id_statut'];
		if ($status === OrderModel::ANNULEE || $status === OrderModel::TERMINEE) {
			return null;
		}

		$lines = $this->db->fetchAll(
			'SELECT l.id_product, l.quantite, p.code, p.places_max, p.deleted_at
			FROM order_lines l JOIN products p ON p.id = l.id_product
			WHERE l.id_order = ?',
			[$id]
		);
		$orders = new OrderModel($this->db);
		foreach ($lines as $line) {
			if ($line['deleted_at'] !== null) {
				return 'le trajet ' . $line['code'] . ' est dans la corbeille. Restaurez d\'abord le trajet.';
			}
			$taken = $orders->seatsTaken((int) $line['id_product'], $order['date_depart'], $id);
			if ($taken + (int) $line['quantite'] > (int) $line['places_max']) {
				return 'plus assez de places sur ' . $line['code'] . ' pour ce départ.';
			}
		}

		return null;
	}

	public function restore(string $type, int $id): void
	{
		$this->db->runQuery(
			'UPDATE ' . self::TYPES[$type]['table'] . " SET deleted_at = NULL, updated_at = datetime('now') WHERE id = ? AND deleted_at IS NOT NULL",
			[$id]
		);
	}

	/** Suppression définitive. */
	public function destroy(string $type, int $id): void
	{
		$this->db->runQuery('DELETE FROM ' . self::TYPES[$type]['table'] . ' WHERE id = ? AND deleted_at IS NOT NULL', [$id]);
	}
}
