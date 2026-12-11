<?php

namespace app\models;

use app\utils\ListQuery;
use flight\database\PdoWrapper;

/**
 * Order = réservation d'un voyageur (customers), saisie par un employé (users),
 * avec une ou plusieurs lignes (order_lines : un trajet × un nombre de places).
 *
 * Le total n'est jamais stocké : il est recalculé par SUM(quantite * prix_unitaire)
 * à chaque lecture, donc toujours à jour quand les lignes changent.
 */
class OrderModel
{
	// Identifiants fixes de la table order_status (insérés par la migration)
	public const EN_ATTENTE = 1;   // brouillon (draft)
	public const CONFIRMEE  = 2;   // validée (validated)
	public const ANNULEE    = 3;   // annulée (cancelled)
	public const TERMINEE   = 4;   // voyage effectué (delivered)

	public const LABELS = [
		self::EN_ATTENTE => 'En attente',
		self::CONFIRMEE  => 'Confirmée',
		self::ANNULEE    => 'Annulée',
		self::TERMINEE   => 'Terminée',
	];

	/** Colonnes triables : clé dans l'adresse => expression SQL (liste blanche). */
	public const SORTABLE = [
		'reference' => 'o.reference',
		'client'    => 'c.nom COLLATE NOCASE, c.prenom COLLATE NOCASE',
		'depart'    => 'o.date_depart',
		'statut'    => 'o.id_statut',
		'total'     => 'total',
		'creation'  => 'o.created_at',
	];

	public const FILTERS = ['statut', 'du', 'au'];

	private PdoWrapper $db;

	public function __construct(PdoWrapper $db)
	{
		$this->db = $db;
	}

	// ---------------------------------------------------------------- Lecture

	/**
	 * Nombre de réservations visibles (toutes, ou seulement celles de $userId).
	 */
	public function count(?int $userId = null): int
	{
		return (int) $this->db->fetchField(
			'SELECT COUNT(*) FROM orders WHERE deleted_at IS NULL' . ($userId !== null ? ' AND id_user = ?' : ''),
			$userId !== null ? [$userId] : []
		);
	}

	public function countSearch(ListQuery $list, ?int $userId = null): int
	{
		[$where, $params] = $this->where($list, $userId);

		return (int) $this->db->fetchField(
			"SELECT COUNT(*) FROM orders o JOIN customers c ON c.id = o.id_customer WHERE $where",
			$params
		);
	}

	/**
	 * Montant des réservations trouvées (mêmes filtres que la liste), sans les annulées.
	 * Sert à vérifier que le chiffre d'affaires du tableau de bord est le même que celui de la liste.
	 */
	public function sumSearch(ListQuery $list, ?int $userId = null): int
	{
		[$where, $params] = $this->where($list, $userId);

		return (int) $this->db->fetchField(
			"SELECT COALESCE(SUM(l.quantite * l.prix_unitaire), 0)
			FROM orders o
			JOIN customers c ON c.id = o.id_customer
			JOIN order_lines l ON l.id_order = o.id
			WHERE $where AND o.id_statut <> " . self::ANNULEE,
			$params
		);
	}

	/**
	 * Une page de réservations avec client, statut, employé et total.
	 * Le total vient d'une sous-requête groupée (une seule requête pour toute la page, pas de N+1).
	 */
	public function search(ListQuery $list, int $perPage, ?int $userId = null): array
	{
		[$where, $params] = $this->where($list, $userId);

		return $this->db->fetchAll(
			"SELECT o.id, o.reference, o.date_depart, o.id_statut, o.id_user,
				c.id AS id_customer, c.nom AS client_nom, c.prenom AS client_prenom,
				u.prenom || ' ' || u.nom AS saisi_par,
				COALESCE(t.total, 0) AS total
			FROM orders o
			JOIN customers c ON c.id = o.id_customer
			JOIN users u ON u.id = o.id_user
			LEFT JOIN (
				SELECT id_order, SUM(quantite * prix_unitaire) AS total FROM order_lines GROUP BY id_order
			) t ON t.id_order = o.id
			WHERE $where
			ORDER BY {$list->orderBy('o.id')}
			LIMIT ? OFFSET ?",
			[...$params, $perPage, ($list->page - 1) * $perPage]
		);
	}

	/**
	 * Recherche sur la référence, le nom ou le téléphone du client ;
	 * filtres statut et période de départ (du / au, format AAAA-MM-JJ).
	 * Un utilisateur simple ($userId) ne voit que ses réservations.
	 */
	private function where(ListQuery $list, ?int $userId): array
	{
		$where  = 'o.deleted_at IS NULL';
		$params = [];

		if ($userId !== null) {
			$where   .= ' AND o.id_user = ?';
			$params[] = $userId;
		}
		if ($list->q !== '') {
			$where .= " AND (o.reference LIKE ? ESCAPE '\\' OR c.nom LIKE ? ESCAPE '\\'
				OR c.prenom LIKE ? ESCAPE '\\' OR c.telephone LIKE ? ESCAPE '\\')";
			array_push($params, $list->like(), $list->like(), $list->like(), $list->like());
		}
		if (isset(self::LABELS[(int) $list->filter('statut')])) {
			$where   .= ' AND o.id_statut = ?';
			$params[] = (int) $list->filter('statut');
		}
		if (self::isDate($list->filter('du'))) {
			$where   .= ' AND o.date_depart >= ?';
			$params[] = $list->filter('du');
		}
		if (self::isDate($list->filter('au'))) {
			$where   .= ' AND o.date_depart < date(?, \'+1 day\')';
			$params[] = $list->filter('au');
		}

		return [$where, $params];
	}

	/** Réservation avec son client, son statut, l'employé et le total, ou null. */
	public function find(int $id): ?array
	{
		$order = $this->db->fetchRow(
			"SELECT o.*, c.nom AS client_nom, c.prenom AS client_prenom, c.telephone AS client_telephone,
				u.prenom || ' ' || u.nom AS saisi_par,
				(SELECT COALESCE(SUM(quantite * prix_unitaire), 0) FROM order_lines WHERE id_order = o.id) AS total
			FROM orders o
			JOIN customers c ON c.id = o.id_customer
			JOIN users u ON u.id = o.id_user
			WHERE o.id = ? AND o.deleted_at IS NULL",
			[$id]
		);

		return count($order) > 0 ? $order->getData() : null;
	}

	/** Lignes d'une réservation avec le trajet de chaque ligne (une seule requête). */
	public function lines(int $orderId): array
	{
		return $this->db->fetchAll(
			'SELECT l.id, l.id_product, l.quantite, l.prix_unitaire, l.quantite * l.prix_unitaire AS sous_total,
				p.code, p.ville_depart, p.ville_arrivee, c.libelle AS categorie
			FROM order_lines l
			JOIN products p ON p.id = l.id_product
			JOIN categories c ON c.id = p.id_categorie
			WHERE l.id_order = ?
			ORDER BY l.id',
			[$orderId]
		);
	}

	/**
	 * Places déjà réservées sur ce trajet pour ce départ (réservations non annulées),
	 * sans compter la réservation $exceptOrderId (celle qu'on modifie).
	 */
	public function seatsTaken(int $productId, string $dateDepart, ?int $exceptOrderId = null): int
	{
		return (int) $this->db->fetchField(
			'SELECT COALESCE(SUM(l.quantite), 0)
			FROM order_lines l
			JOIN orders o ON o.id = l.id_order
			WHERE l.id_product = ? AND o.date_depart = ? AND o.id_statut <> ? AND o.deleted_at IS NULL AND o.id <> ?',
			[$productId, $dateDepart, self::ANNULEE, $exceptOrderId ?? 0]
		);
	}

	/** Clients disponibles pour la liste déroulante. */
	public function customers(): array
	{
		return $this->db->fetchAll(
			"SELECT id, nom, IFNULL(prenom, '') AS prenom, telephone FROM customers
			WHERE deleted_at IS NULL ORDER BY nom COLLATE NOCASE, prenom COLLATE NOCASE"
		);
	}

	public function customerExists(int $id): bool
	{
		return (int) $this->db->fetchField('SELECT COUNT(*) FROM customers WHERE id = ? AND deleted_at IS NULL', [$id]) > 0;
	}

	/** Trajets par identifiant (pour vérifier les lignes et lire le prix actuel). */
	public function productsById(array $ids): array
	{
		if ($ids === []) {
			return [];
		}
		$rows = $this->db->fetchAll(
			'SELECT id, code, prix, places_max, actif FROM products
			WHERE deleted_at IS NULL AND id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')',
			array_values($ids)
		);
		$byId = [];
		foreach ($rows as $row) {
			$byId[(int) $row['id']] = $row;
		}

		return $byId;
	}

	// ---------------------------------------------------------------- Écriture

	/**
	 * Crée la réservation et ses lignes dans une transaction (tout ou rien).
	 * Le prix unitaire de chaque ligne est copié depuis le trajet à ce moment-là.
	 *
	 * @param array<int, int> $lines id_product => quantite
	 */
	public function create(int $customerId, int $userId, string $dateDepart, array $lines): int
	{
		$this->db->beginTransaction();
		try {
			$this->db->runQuery(
				'INSERT INTO orders (reference, id_customer, id_user, date_depart, id_statut) VALUES (?, ?, ?, ?, ?)',
				[$this->nextReference(), $customerId, $userId, $dateDepart, self::EN_ATTENTE]
			);
			$id = (int) $this->db->lastInsertId();
			$this->insertLines($id, $lines, []);
			$this->db->commit();
		} catch (\Throwable $e) {
			$this->db->rollBack();
			throw $e;
		}

		return $id;
	}

	/**
	 * Remplace le client, la date et les lignes. Une ligne déjà présente garde son prix d'origine ;
	 * une nouvelle ligne prend le prix actuel du trajet.
	 *
	 * @param array<int, int> $lines id_product => quantite
	 */
	public function update(int $id, int $customerId, string $dateDepart, array $lines): void
	{
		$this->db->beginTransaction();
		try {
			$oldPrices = [];
			foreach ($this->lines($id) as $line) {
				$oldPrices[(int) $line['id_product']] = (int) $line['prix_unitaire'];
			}

			$this->db->runQuery(
				"UPDATE orders SET id_customer = ?, date_depart = ?, updated_at = datetime('now') WHERE id = ?",
				[$customerId, $dateDepart, $id]
			);
			$this->db->runQuery('DELETE FROM order_lines WHERE id_order = ?', [$id]);
			$this->insertLines($id, $lines, $oldPrices);
			$this->db->commit();
		} catch (\Throwable $e) {
			$this->db->rollBack();
			throw $e;
		}
	}

	/** Suppression logique (réservée aux réservations annulées, vérifié par le contrôleur). */
	public function softDelete(int $id): void
	{
		$this->db->runQuery("UPDATE orders SET deleted_at = datetime('now') WHERE id = ? AND deleted_at IS NULL", [$id]);
	}

	public function setStatus(int $id, int $status): void
	{
		$this->db->runQuery(
			"UPDATE orders SET id_statut = ?, updated_at = datetime('now') WHERE id = ? AND deleted_at IS NULL",
			[$status, $id]
		);
	}

	private function insertLines(int $orderId, array $lines, array $oldPrices): void
	{
		$products = $this->productsById(array_keys($lines));
		foreach ($lines as $productId => $quantite) {
			$this->db->runQuery(
				'INSERT INTO order_lines (id_order, id_product, quantite, prix_unitaire) VALUES (?, ?, ?, ?)',
				[$orderId, $productId, $quantite, $oldPrices[$productId] ?? (int) $products[$productId]['prix']]
			);
		}
	}

	/** Référence lisible : RES-AAAAMMJJ-NNNN (numéro du jour). */
	private function nextReference(): string
	{
		$prefix = 'RES-' . date('Ymd') . '-';
		$n      = (int) $this->db->fetchField('SELECT COUNT(*) FROM orders WHERE reference LIKE ?', [$prefix . '%']);
		do {
			$n++;
			$reference = $prefix . str_pad((string) $n, 4, '0', STR_PAD_LEFT);
		} while ((int) $this->db->fetchField('SELECT COUNT(*) FROM orders WHERE reference = ?', [$reference]) > 0);

		return $reference;
	}

	public static function isDate(?string $value): bool
	{
		$d = $value !== null ? \DateTime::createFromFormat('!Y-m-d', $value) : false;

		return $d !== false && $d->format('Y-m-d') === $value;
	}
}
