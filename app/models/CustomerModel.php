<?php

namespace app\models;

use flight\database\PdoWrapper;

class CustomerModel
{
	private PdoWrapper $db;

	public function __construct(PdoWrapper $db)
	{
		$this->db = $db;
	}

	/** Nombre de clients non supprimés. */
	public function count(): int
	{
		return (int) $this->db->fetchField('SELECT COUNT(*) FROM customers WHERE deleted_at IS NULL');
	}

	/**
	 * Une page de clients : la base ne renvoie que les lignes de la page (LIMIT / OFFSET).
	 */
	public function paginate(int $page, int $perPage): array
	{
		return $this->db->fetchAll(
			'SELECT id, nom, prenom, telephone, adresse
			FROM customers
			WHERE deleted_at IS NULL
			ORDER BY nom, prenom
			LIMIT ? OFFSET ?',
			[$perPage, ($page - 1) * $perPage]
		);
	}

	/** Client non supprimé, ou null s'il n'existe pas. */
	public function find(int $id): ?array
	{
		$customer = $this->db->fetchRow(
			'SELECT * FROM customers WHERE id = ? AND deleted_at IS NULL',
			[$id]
		);

		return count($customer) > 0 ? $customer->getData() : null;
	}

	/**
	 * Réservations du client avec leur statut et leur total, en une seule requête (pas de N+1).
	 */
	public function orders(int $id): array
	{
		return $this->db->fetchAll(
			'SELECT o.id, o.reference, o.date_depart, s.libelle AS statut,
				COALESCE(SUM(l.quantite * l.prix_unitaire), 0) AS total
			FROM orders o
			JOIN order_status s ON s.id = o.id_statut
			LEFT JOIN order_lines l ON l.id_order = o.id
			WHERE o.id_customer = ? AND o.deleted_at IS NULL
			GROUP BY o.id
			ORDER BY o.date_depart DESC',
			[$id]
		);
	}

	/** Vrai si la valeur est déjà prise par un autre client (supprimés compris, à cause de UNIQUE). */
	public function exists(string $column, string $value, ?int $exceptId = null): bool
	{
		if (in_array($column, ['telephone', 'cin'], true) === false) {
			return false;
		}

		return (int) $this->db->fetchField(
			"SELECT COUNT(*) FROM customers WHERE $column = ? AND id <> ?",
			[$value, $exceptId ?? 0]
		) > 0;
	}

	/** Crée le client et retourne son identifiant. */
	public function create(array $data): int
	{
		$this->db->runQuery(
			'INSERT INTO customers (nom, prenom, telephone, cin, email, adresse) VALUES (?, ?, ?, ?, ?, ?)',
			[$data['nom'], $data['prenom'], $data['telephone'], $data['cin'], $data['email'], $data['adresse']]
		);

		return (int) $this->db->lastInsertId();
	}

	public function update(int $id, array $data): void
	{
		$this->db->runQuery(
			"UPDATE customers
			SET nom = ?, prenom = ?, telephone = ?, cin = ?, email = ?, adresse = ?, updated_at = datetime('now')
			WHERE id = ? AND deleted_at IS NULL",
			[$data['nom'], $data['prenom'], $data['telephone'], $data['cin'], $data['email'], $data['adresse'], $id]
		);
	}

	/** Suppression logique : le client disparaît des listes mais ses réservations restent. */
	public function softDelete(int $id): void
	{
		$this->db->runQuery(
			"UPDATE customers SET deleted_at = datetime('now') WHERE id = ? AND deleted_at IS NULL",
			[$id]
		);
	}
}
