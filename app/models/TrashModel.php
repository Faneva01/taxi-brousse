<?php

namespace app\models;

use flight\database\PdoWrapper;

/**
 * Corbeille : éléments supprimés logiquement (deleted_at rempli).
 * L'administrateur peut les restaurer ou les supprimer définitivement.
 *
 * Règle pour les données liées (même logique que les clés étrangères de la base) :
 * - client ou trajet encore utilisé par une réservation : suppression définitive BLOQUÉE (RESTRICT) ;
 * - réservation : ses lignes sont supprimées avec elle (ON DELETE CASCADE).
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
	 * Un trajet ne peut pas être restauré si un trajet identique (mêmes villes, même catégorie) existe déjà.
	 */
	public function restoreConflict(string $type, int $id): bool
	{
		if ($type !== 'trajets') {
			return false;
		}

		return (int) $this->db->fetchField(
			'SELECT COUNT(*) FROM products p
			JOIN products d ON d.id = ?
			WHERE p.deleted_at IS NULL AND p.id <> d.id AND p.id_categorie = d.id_categorie
				AND p.ville_depart = d.ville_depart COLLATE NOCASE AND p.ville_arrivee = d.ville_arrivee COLLATE NOCASE',
			[$id]
		) > 0;
	}

	public function restore(string $type, int $id): void
	{
		$this->db->runQuery(
			'UPDATE ' . self::TYPES[$type]['table'] . " SET deleted_at = NULL, updated_at = datetime('now') WHERE id = ? AND deleted_at IS NOT NULL",
			[$id]
		);
	}

	/**
	 * Suppression définitive (DELETE). Les clés étrangères de SQLite (PRAGMA foreign_keys = ON)
	 * bloquent aussi en base si une vérification était oubliée.
	 */
	public function destroy(string $type, int $id): void
	{
		$this->db->runQuery('DELETE FROM ' . self::TYPES[$type]['table'] . ' WHERE id = ? AND deleted_at IS NOT NULL', [$id]);
	}
}
