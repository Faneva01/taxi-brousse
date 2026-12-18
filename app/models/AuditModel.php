<?php

namespace app\models;

use app\utils\Audit;
use app\utils\ListQuery;
use flight\database\PdoWrapper;

/** Journal des actions : lecture et ajout. */
class AuditModel
{
	public const SORTABLE = [
		'date'   => 'a.created_at',
		'action' => 'a.action',
		'auteur' => 'a.user_label COLLATE NOCASE',
	];

	public const FILTERS = ['action', 'utilisateur', 'du', 'au'];

	private PdoWrapper $db;

	public function __construct(PdoWrapper $db)
	{
		$this->db = $db;
	}

	public function countSearch(ListQuery $list): int
	{
		[$where, $params] = $this->where($list);

		return (int) $this->db->fetchField("SELECT COUNT(*) FROM audit_logs a WHERE $where", $params);
	}

	public function search(ListQuery $list, int $perPage): array
	{
		[$where, $params] = $this->where($list);

		return $this->db->fetchAll(
			"SELECT a.* FROM audit_logs a
			WHERE $where
			ORDER BY {$list->orderBy('a.id')}
			LIMIT ? OFFSET ?",
			[...$params, $perPage, ($list->page - 1) * $perPage]
		);
	}

	/** Ajoute une entrée au journal. */
	public function create(?int $userId, ?string $userLabel, string $action, ?string $targetType, ?int $targetId, ?string $details, ?string $ip): void
	{
		$this->db->runQuery(
			'INSERT INTO audit_logs (id_user, user_label, action, cible_type, cible_id, details, ip) VALUES (?, ?, ?, ?, ?, ?, ?)',
			[$userId, $userLabel, $action, $targetType, $targetId, $details, $ip]
		);
	}

	/** Auteurs du journal : id => libellé. */
	public function authors(): array
	{
		$authors = [];
		foreach ($this->db->fetchAll(
			'SELECT id_user, MAX(user_label) AS label FROM audit_logs WHERE id_user IS NOT NULL GROUP BY id_user ORDER BY label'
		) as $row) {
			$authors[(int) $row['id_user']] = $row['label'];
		}

		return $authors;
	}

	/** Recherche et filtres : action, auteur, période. */
	private function where(ListQuery $list): array
	{
		$where  = '1 = 1';
		$params = [];

		if ($list->q !== '') {
			$where   .= " AND (a.details LIKE ? ESCAPE '\\' OR a.user_label LIKE ? ESCAPE '\\' OR a.ip LIKE ? ESCAPE '\\')";
			array_push($params, $list->like(), $list->like(), $list->like());
		}
		if (isset(Audit::ACTIONS[(string) $list->filter('action')])) {
			$where   .= ' AND a.action = ?';
			$params[] = $list->filter('action');
		}
		if (ctype_digit((string) $list->filter('utilisateur'))) {
			$where   .= ' AND a.id_user = ?';
			$params[] = (int) $list->filter('utilisateur');
		}
		if (OrderModel::isDate($list->filter('du'))) {
			$where   .= ' AND a.created_at >= ?';
			$params[] = $list->filter('du');
		}
		if (OrderModel::isDate($list->filter('au'))) {
			$where   .= " AND a.created_at < date(?, '+1 day')";
			$params[] = $list->filter('au');
		}

		return [$where, $params];
	}
}
