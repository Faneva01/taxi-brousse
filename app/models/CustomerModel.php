<?php

namespace app\models;

use app\utils\ListQuery;
use flight\database\PdoWrapper;

class CustomerModel
{
	private PdoWrapper $db;

	public function __construct(PdoWrapper $db)
	{
		$this->db = $db;
	}

	/** Colonnes triables : clé dans l'adresse => expression SQL (liste blanche). */
	public const SORTABLE = [
		'nom'       => 'nom COLLATE NOCASE',
		'prenom'    => 'prenom COLLATE NOCASE',
		'telephone' => 'telephone',
		'adresse'   => 'adresse COLLATE NOCASE',
		'creation'  => 'created_at',
	];

	/** Nombre total de clients non supprimés (pour savoir si la base est vide). */
	public function count(): int
	{
		return (int) $this->db->fetchField('SELECT COUNT(*) FROM customers WHERE deleted_at IS NULL');
	}

	/** Nombre de clients correspondant à la recherche. */
	public function countSearch(ListQuery $list): int
	{
		[$where, $params] = $this->where($list);

		return (int) $this->db->fetchField("SELECT COUNT(*) FROM customers WHERE $where", $params);
	}

	/**
	 * Une page de résultats : recherche, tri et pagination faits par la base (LIMIT / OFFSET).
	 */
	public function search(ListQuery $list, int $perPage): array
	{
		[$where, $params] = $this->where($list);

		return $this->db->fetchAll(
			"SELECT id, nom, prenom, telephone, adresse
			FROM customers
			WHERE $where
			ORDER BY {$list->orderBy()}
			LIMIT ? OFFSET ?",
			[...$params, $perPage, ($list->page - 1) * $perPage]
		);
	}

	/** Clause WHERE + paramètres : la recherche porte sur le nom, le prénom et le téléphone. */
	private function where(ListQuery $list): array
	{
		$where  = 'deleted_at IS NULL';
		$params = [];

		if ($list->q !== '') {
			$where   .= " AND (nom LIKE ? ESCAPE '\\' OR prenom LIKE ? ESCAPE '\\' OR telephone LIKE ? ESCAPE '\\'
				OR (nom || ' ' || IFNULL(prenom, '')) LIKE ? ESCAPE '\\')";
			$like     = $list->like();
			$params   = [$like, $like, str_replace(' ', '', $like), $like];
		}

		return [$where, $params];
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
