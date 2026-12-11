<?php

namespace app\models;

use app\utils\ListQuery;
use flight\database\PdoWrapper;

/**
 * Product = trajet (ville de départ → ville d'arrivée, type de prestation, tarif, places).
 */
class ProductModel
{
	private PdoWrapper $db;

	public function __construct(PdoWrapper $db)
	{
		$this->db = $db;
	}

	public function count(): int
	{
		return (int) $this->db->fetchField('SELECT COUNT(*) FROM products WHERE deleted_at IS NULL');
	}

	/** Colonnes triables : clé dans l'adresse => expression SQL (liste blanche). */
	public const SORTABLE = [
		'code'      => 'p.code',
		'trajet'    => 'p.ville_depart COLLATE NOCASE, p.ville_arrivee COLLATE NOCASE',
		'categorie' => 'c.libelle COLLATE NOCASE',
		'prix'      => 'p.prix',
		'places'    => 'p.places_max',
	];

	public const FILTERS = ['categorie', 'etat'];

	public function countSearch(ListQuery $list): int
	{
		[$where, $params] = $this->where($list);

		return (int) $this->db->fetchField(
			"SELECT COUNT(*) FROM products p JOIN categories c ON c.id = p.id_categorie WHERE $where",
			$params
		);
	}

	/** Une page de trajets avec le libellé de leur catégorie (jointure, pas de N+1). */
	public function search(ListQuery $list, int $perPage): array
	{
		[$where, $params] = $this->where($list);

		return $this->db->fetchAll(
			"SELECT p.id, p.code, p.ville_depart, p.ville_arrivee, p.prix, p.places_max, p.actif,
				c.libelle AS categorie
			FROM products p
			JOIN categories c ON c.id = p.id_categorie
			WHERE $where
			ORDER BY {$list->orderBy('p.id')}
			LIMIT ? OFFSET ?",
			[...$params, $perPage, ($list->page - 1) * $perPage]
		);
	}

	/** Recherche sur le code et les villes ; filtres catégorie et état (actif / inactif). */
	private function where(ListQuery $list): array
	{
		$where  = 'p.deleted_at IS NULL';
		$params = [];

		if ($list->q !== '') {
			$where .= " AND (p.code LIKE ? ESCAPE '\\' OR p.ville_depart LIKE ? ESCAPE '\\' OR p.ville_arrivee LIKE ? ESCAPE '\\')";
			array_push($params, $list->like(), $list->like(), $list->like());
		}
		if (ctype_digit((string) $list->filter('categorie'))) {
			$where   .= ' AND p.id_categorie = ?';
			$params[] = (int) $list->filter('categorie');
		}
		if (in_array($list->filter('etat'), ['actif', 'inactif'], true)) {
			$where .= $list->filter('etat') === 'actif' ? ' AND p.actif = 1' : ' AND p.actif = 0';
		}

		return [$where, $params];
	}

	/** Trajets proposables dans une réservation (actifs), avec leur prix actuel. */
	public function activeList(): array
	{
		return $this->db->fetchAll(
			'SELECT p.id, p.code, p.ville_depart, p.ville_arrivee, p.prix, p.places_max, c.libelle AS categorie
			FROM products p
			JOIN categories c ON c.id = p.id_categorie
			WHERE p.deleted_at IS NULL AND p.actif = 1
			ORDER BY p.ville_depart, p.ville_arrivee, c.libelle'
		);
	}

	/** Trajet non supprimé avec sa catégorie, ou null. */
	public function find(int $id): ?array
	{
		$product = $this->db->fetchRow(
			'SELECT p.*, c.libelle AS categorie
			FROM products p
			JOIN categories c ON c.id = p.id_categorie
			WHERE p.id = ? AND p.deleted_at IS NULL',
			[$id]
		);

		return count($product) > 0 ? $product->getData() : null;
	}

	/** Nombre de réservations (non supprimées) qui contiennent ce trajet. */
	public function countOrders(int $id): int
	{
		return (int) $this->db->fetchField(
			'SELECT COUNT(DISTINCT l.id_order)
			FROM order_lines l
			JOIN orders o ON o.id = l.id_order
			WHERE l.id_product = ? AND o.deleted_at IS NULL',
			[$id]
		);
	}

	/** Nombre de réservations en cours (en attente ou confirmées) qui utilisent ce trajet. */
	public function countActiveOrders(int $id): int
	{
		return (int) $this->db->fetchField(
			'SELECT COUNT(DISTINCT o.id)
			FROM order_lines l
			JOIN orders o ON o.id = l.id_order
			WHERE l.id_product = ? AND o.deleted_at IS NULL AND o.id_statut IN (1, 2)',
			[$id]
		);
	}

	/** Suppression logique : le trajet n'est plus proposé, l'historique des réservations reste. */
	public function softDelete(int $id): void
	{
		$this->db->runQuery("UPDATE products SET deleted_at = datetime('now') WHERE id = ? AND deleted_at IS NULL", [$id]);
	}

	/** Catégories disponibles pour la liste déroulante. */
	public function categories(): array
	{
		return $this->db->fetchAll('SELECT id, libelle FROM categories WHERE deleted_at IS NULL ORDER BY libelle');
	}

	public function categoryExists(int $id): bool
	{
		return (int) $this->db->fetchField(
			'SELECT COUNT(*) FROM categories WHERE id = ? AND deleted_at IS NULL',
			[$id]
		) > 0;
	}

	/** Vrai si un autre trajet non supprimé a déjà ces villes et cette catégorie. */
	public function duplicateExists(string $depart, string $arrivee, int $idCategorie, ?int $exceptId = null): bool
	{
		return (int) $this->db->fetchField(
			'SELECT COUNT(*) FROM products
			WHERE ville_depart = ? COLLATE NOCASE AND ville_arrivee = ? COLLATE NOCASE
				AND id_categorie = ? AND id <> ? AND deleted_at IS NULL',
			[$depart, $arrivee, $idCategorie, $exceptId ?? 0]
		) > 0;
	}

	/** Crée le trajet avec un code généré automatiquement et retourne son identifiant. */
	public function create(array $data): int
	{
		$this->db->runQuery(
			'INSERT INTO products (code, ville_depart, ville_arrivee, prix, duree_minutes, places_max, actif, id_categorie)
			VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
			[
				$this->generateCode($data['ville_depart'], $data['ville_arrivee'], (int) $data['id_categorie']),
				$data['ville_depart'], $data['ville_arrivee'], $data['prix'], $data['duree_minutes'],
				$data['places_max'], $data['actif'], $data['id_categorie'],
			]
		);

		return (int) $this->db->lastInsertId();
	}

	/** Le code n'est pas modifié : c'est une référence stable du trajet. */
	public function update(int $id, array $data): void
	{
		$this->db->runQuery(
			"UPDATE products
			SET ville_depart = ?, ville_arrivee = ?, prix = ?, duree_minutes = ?, places_max = ?, actif = ?,
				id_categorie = ?, updated_at = datetime('now')
			WHERE id = ? AND deleted_at IS NULL",
			[
				$data['ville_depart'], $data['ville_arrivee'], $data['prix'], $data['duree_minutes'],
				$data['places_max'], $data['actif'], $data['id_categorie'], $id,
			]
		);
	}

	/**
	 * Code lisible : 3 premières lettres de chaque ville + de la catégorie (ex : ANT-FIA-VIP).
	 * Si le code existe déjà, on ajoute un numéro (ANT-FIA-VIP-2).
	 */
	private function generateCode(string $depart, string $arrivee, int $idCategorie): string
	{
		$categorie = (string) $this->db->fetchField('SELECT libelle FROM categories WHERE id = ?', [$idCategorie]);
		$part      = fn (string $s) => substr(strtoupper(preg_replace('/[^A-Za-z]/', '', iconv('UTF-8', 'ASCII//TRANSLIT', $s))), 0, 3);

		$base = $part($depart) . '-' . $part($arrivee) . '-' . $part($categorie);
		$code = $base;
		for ($i = 2; (int) $this->db->fetchField('SELECT COUNT(*) FROM products WHERE code = ?', [$code]) > 0; $i++) {
			$code = $base . '-' . $i;
		}

		return $code;
	}
}
