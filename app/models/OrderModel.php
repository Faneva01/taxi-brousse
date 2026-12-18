<?php

namespace app\models;

use app\utils\ListQuery;
use flight\database\PdoWrapper;

/**
 * Réservations et leurs lignes.
 * Le total est calculé à chaque lecture.
 */
class OrderModel
{
	// Identifiants de la table order_status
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

	/** Transitions autorisées : action => statuts de départ et statut d'arrivée. */
	public const TRANSITIONS = [
		'confirmer' => ['de' => [self::EN_ATTENTE], 'vers' => self::CONFIRMEE],
		'terminer'  => ['de' => [self::CONFIRMEE], 'vers' => self::TERMINEE],
		'annuler'   => ['de' => [self::EN_ATTENTE, self::CONFIRMEE], 'vers' => self::ANNULEE],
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

	public const FILTERS = ['statut', 'du', 'au', 'retard', 'trajet'];

	public const MAX_LINES = 10;

	private PdoWrapper $db;

	public function __construct(PdoWrapper $db)
	{
		$this->db = $db;
	}

	// ---------------------------------------------------------------- Lecture

	/** Nombre de réservations visibles. */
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

	/** Montant des résultats, hors annulées. */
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

	/** Une page de réservations avec leur total. */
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

	/** Recherche et filtres (statut, période). */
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
		// Alerte retard : départ passé, ni terminée ni annulée
		if ($list->filter('retard') === '1') {
			$where   .= ' AND o.id_statut IN (?, ?) AND o.date_depart < ?';
			array_push($params, self::EN_ATTENTE, self::CONFIRMEE, date('Y-m-d H:i'));
		}
		// Alerte stock bas : réservations qui contiennent ce trajet
		if (ctype_digit((string) $list->filter('trajet'))) {
			$where   .= ' AND o.id IN (SELECT id_order FROM order_lines WHERE id_product = ?)';
			$params[] = (int) $list->filter('trajet');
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

	/** Places déjà réservées pour ce départ. */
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

	// ---------------------------------------------------------------- Validation

	/**
	 * Règles d'une réservation, partagées par le site et l'API.
	 * $data : id_customer, date_depart (AAAA-MM-JJ HH:MM), lines [['product' => , 'quantite' => ]], en texte.
	 * $orderId : réservation modifiée, null pour une création.
	 * Retourne champ => message (vide si tout est valide).
	 */
	public function valider(array $data, ?int $orderId = null): array
	{
		$errors = [];
		$lines  = [];

		if (!ctype_digit($data['id_customer']) || !$this->customerExists((int) $data['id_customer'])) {
			$errors['id_customer'] = 'Choisissez un client de la liste.';
		}

		$date = \DateTime::createFromFormat('!Y-m-d H:i', $data['date_depart']);
		if ($date === false || $date->format('Y-m-d H:i') !== $data['date_depart']) {
			$errors['date_depart'] = 'Date et heure de départ obligatoires.';
		} elseif ($date < new \DateTime('today')) {
			$errors['date_depart'] = 'Le départ ne peut pas être dans le passé.';
		}

		if ($data['lines'] === []) {
			$errors['lines'] = 'Ajoutez au moins une ligne (un trajet et un nombre de places).';
		} elseif (count($data['lines']) > self::MAX_LINES) {
			$errors['lines'] = 'Pas plus de ' . self::MAX_LINES . ' lignes.';
		}

		$ids      = array_map('intval', array_filter(array_column($data['lines'], 'product'), 'ctype_digit'));
		$products = $this->productsById($ids);

		foreach ($data['lines'] as $i => $line) {
			$pid = ctype_digit($line['product']) ? (int) $line['product'] : 0;
			$qte = ctype_digit($line['quantite']) ? (int) $line['quantite'] : 0;

			if (!isset($products[$pid])) {
				$errors["lines.$i"] = 'Choisissez un trajet.';
			} elseif ((int) $products[$pid]['actif'] !== 1 && !$this->wasInOrder($orderId, $pid)) {
				$errors["lines.$i"] = "Ce trajet n'est plus proposé.";
			} elseif ($qte < 1 || $qte > 100) {
				$errors["lines.$i"] = 'Nombre de places : entre 1 et 100.';
			} elseif (isset($lines[$pid])) {
				$errors["lines.$i"] = 'Ce trajet est déjà sur une autre ligne : modifiez le nombre de places.';
			} else {
				$lines[$pid] = $qte;
			}
		}

		// Places restantes pour ce départ
		if (!isset($errors['date_depart'])) {
			foreach ($data['lines'] as $i => $line) {
				$pid = (int) $line['product'];
				if (isset($errors["lines.$i"]) || !isset($lines[$pid])) {
					continue;
				}
				$left = (int) $products[$pid]['places_max'] - $this->seatsTaken($pid, $data['date_depart'], $orderId);
				if ($lines[$pid] > $left) {
					$errors["lines.$i"] = $left > 0 ? "Plus que $left place(s) pour ce départ." : 'Ce départ est complet.';
				}
			}
		}

		return $errors;
	}

	/** Lignes validées sous la forme attendue par create() et update() : trajet => places. */
	public static function quantites(array $lines): array
	{
		$quantites = [];
		foreach ($lines as $line) {
			$quantites[(int) $line['product']] = (int) $line['quantite'];
		}

		return $quantites;
	}

	private function wasInOrder(?int $orderId, int $productId): bool
	{
		return $orderId !== null && in_array($productId, array_map('intval', array_column($this->lines($orderId), 'id_product')), true);
	}

	// ---------------------------------------------------------------- Écriture

	/** Crée la réservation et ses lignes (prix copié). */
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
			$this->addHistory($id, null, self::EN_ATTENTE, $userId);
			$this->db->commit();
		} catch (\Throwable $e) {
			$this->db->rollBack();
			throw $e;
		}

		return $id;
	}

	/** Modifie la réservation. Une ligne existante garde son prix. */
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

	/**
	 * Change le statut et l'ajoute à l'historique.
	 * Retourne false si le statut a changé entre-temps.
	 */
	public function setStatus(int $id, int $from, int $to, int $userId): bool
	{
		$this->db->beginTransaction();
		$changed = $this->db->runQuery(
			"UPDATE orders SET id_statut = ?, updated_at = datetime('now') WHERE id = ? AND id_statut = ? AND deleted_at IS NULL",
			[$to, $id, $from]
		)->rowCount();

		if ($changed !== 1) {
			$this->db->rollBack();
			return false;
		}

		$this->addHistory($id, $from, $to, $userId);
		$this->db->commit();

		return true;
	}

	/** Historique des statuts, du plus ancien au plus récent. */
	public function history(int $id): array
	{
		return $this->db->fetchAll(
			"SELECT h.ancien_statut, h.nouveau_statut, h.created_at, u.prenom || ' ' || u.nom AS auteur
			FROM order_status_history h
			JOIN users u ON u.id = h.id_user
			WHERE h.id_order = ?
			ORDER BY h.created_at, h.id",
			[$id]
		);
	}

	private function addHistory(int $orderId, ?int $from, int $to, int $userId): void
	{
		$this->db->runQuery(
			'INSERT INTO order_status_history (id_order, ancien_statut, nouveau_statut, id_user) VALUES (?, ?, ?, ?)',
			[$orderId, $from, $to, $userId]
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
