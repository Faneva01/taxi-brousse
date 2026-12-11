<?php

namespace app\utils;

/**
 * Paramètres d'une liste lus dans l'adresse : recherche (q), tri (tri, ordre), filtres, page.
 * Ex : /reservations?q=rakoto&statut=2&tri=date&ordre=desc&page=2
 *
 * Sécurité : le tri n'accepte que les colonnes de la liste blanche $sortable
 * (on ne met jamais une valeur de l'adresse directement dans ORDER BY).
 */
class ListQuery
{
	public string $q;
	public string $sort;
	public string $dir;
	public int $page;
	/** @var array<string, string> filtres non vides */
	public array $filters = [];

	/** @var array<string, string> clé de tri => expression SQL */
	private array $sortable;

	/**
	 * @param array<string, string> $sortable    clé => expression SQL (liste blanche)
	 * @param string[]              $filterKeys  noms des filtres acceptés
	 */
	public function __construct(array $query, array $sortable, string $defaultSort, string $defaultDir = 'asc', array $filterKeys = [])
	{
		$this->sortable = $sortable;
		// Un paramètre peut arriver sous forme de tableau (?tri[]=x) : on ne garde que le texte
		$get = fn (string $key) => is_string($query[$key] ?? null) ? trim($query[$key]) : '';

		$this->q    = mb_substr($get('q'), 0, 100);
		$this->sort = isset($sortable[$get('tri')]) ? $get('tri') : $defaultSort;
		$this->dir  = in_array($get('ordre'), ['asc', 'desc'], true) ? $get('ordre') : $defaultDir;
		$this->page = max(1, (int) $get('page'));

		foreach ($filterKeys as $key) {
			$value = $get($key);
			if ($value !== '') {
				$this->filters[$key] = mb_substr($value, 0, 50);
			}
		}
	}

	/**
	 * Clause ORDER BY sûre (+ id pour un ordre stable entre les pages).
	 * Le sens (ASC / DESC) s'applique à chaque colonne d'une expression multiple.
	 */
	public function orderBy(string $idColumn = 'id'): string
	{
		$dir     = strtoupper($this->dir);
		$columns = array_map(fn ($c) => trim($c) . " $dir", explode(',', $this->sortable[$this->sort]));

		return implode(', ', $columns) . ", $idColumn $dir";
	}

	/** Texte de recherche prêt pour LIKE (les caractères % et _ sont échappés). */
	public function like(): string
	{
		return '%' . addcslashes($this->q, '%_\\') . '%';
	}

	public function filter(string $key): ?string
	{
		return $this->filters[$key] ?? null;
	}

	/** Vrai si une recherche ou un filtre est actif (pour le message « aucun résultat »). */
	public function isFiltered(): bool
	{
		return $this->q !== '' || $this->filters !== [];
	}

	/** Adresse de la liste avec les paramètres actuels, modifiés par $override. */
	public function url(string $path, array $override = []): string
	{
		$params = array_merge(
			['q' => $this->q] + $this->filters + ['tri' => $this->sort, 'ordre' => $this->dir, 'page' => $this->page],
			$override
		);
		$params = array_filter($params, fn ($v) => $v !== '' && $v !== null && $v !== 1);

		return $path . ($params === [] ? '' : '?' . http_build_query($params));
	}

	/** En-tête de colonne cliquable : un clic trie, un second clic inverse l'ordre. */
	public function th(string $path, string $key, string $label, string $class = ''): string
	{
		$active = $this->sort === $key;
		$dir    = $active && $this->dir === 'asc' ? 'desc' : 'asc';
		$arrow  = $active ? ($this->dir === 'asc' ? ' ▲' : ' ▼') : '';
		$aria   = $active ? ' aria-sort="' . ($this->dir === 'asc' ? 'ascending' : 'descending') . '"' : '';
		$href   = htmlspecialchars($this->url($path, ['tri' => $key, 'ordre' => $dir, 'page' => 1]));

		return '<th' . ($class !== '' ? " class=\"$class\"" : '') . "$aria><a href=\"$href\">" . htmlspecialchars($label) . "$arrow</a></th>";
	}
}
