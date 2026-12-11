<?php

namespace app\controllers;

use app\models\ProductModel;
use app\utils\Csrf;
use app\utils\Flash;
use app\utils\ListQuery;
use flight\Engine;

/**
 * Trajets (Product) : liste, détail, création, modification.
 */
class ProductController
{
	private const PER_PAGE = 10;

	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	/** GET /trajets?q=...&categorie=2&etat=actif&tri=prix&ordre=desc&page=N */
	public function index(): void
	{
		$model = $this->model();
		$list  = new ListQuery($this->app->request()->query->getData(), ProductModel::SORTABLE, 'trajet', 'asc', ProductModel::FILTERS);
		$found = $model->countSearch($list);
		$pages = max(1, (int) ceil($found / self::PER_PAGE));
		$list->page = min($pages, $list->page);

		$this->render('products/index', 'Trajets', [
			'products'   => $model->search($list, self::PER_PAGE),
			'categories' => $model->categories(),
			'total'      => $model->count(),
			'found'      => $found,
			'list'       => $list,
			'page'       => $list->page,
			'pages'      => $pages,
		]);
	}

	/** GET /trajets/@id */
	public function show(int $id): void
	{
		$product = $this->findOr404($id);
		if ($product === null) {
			return;
		}

		$this->render('products/show', $product['code'], [
			'product'  => $product,
			'nbOrders' => $this->model()->countOrders($id),
		]);
	}

	/** GET /trajets/nouveau */
	public function create(): void
	{
		$this->renderForm('Nouveau trajet', '/trajets', [
			'ville_depart' => '', 'ville_arrivee' => '', 'prix' => '', 'duree_minutes' => '',
			'places_max' => 18, 'actif' => 1, 'id_categorie' => '',
		]);
	}

	/** POST /trajets */
	public function store(): void
	{
		$data = $this->input();

		if (Csrf::isValid($this->app->request()->data->csrf_token) === false) {
			$this->renderForm('Nouveau trajet', '/trajets', $data, ['_' => 'Session expirée, veuillez réessayer.']);
			return;
		}

		$errors = $this->validate($data);
		if ($errors !== []) {
			$this->renderForm('Nouveau trajet', '/trajets', $data, $errors);
			return;
		}

		$id = $this->model()->create($data);
		Flash::set('success', 'Trajet créé.');
		$this->app->redirect('/trajets/' . $id);
	}

	/** GET /trajets/@id/modifier */
	public function edit(int $id): void
	{
		$product = $this->findOr404($id);
		if ($product === null) {
			return;
		}

		$this->renderForm('Modifier le trajet ' . $product['code'], "/trajets/$id/modifier", $product);
	}

	/** POST /trajets/@id/modifier */
	public function update(int $id): void
	{
		$product = $this->findOr404($id);
		if ($product === null) {
			return;
		}

		$data    = $this->input();
		$heading = 'Modifier le trajet ' . $product['code'];

		if (Csrf::isValid($this->app->request()->data->csrf_token) === false) {
			$this->renderForm($heading, "/trajets/$id/modifier", $data, ['_' => 'Session expirée, veuillez réessayer.']);
			return;
		}

		$errors = $this->validate($data, $id);
		if ($errors !== []) {
			$this->renderForm($heading, "/trajets/$id/modifier", $data, $errors);
			return;
		}

		$this->model()->update($id, $data);
		Flash::set('success', 'Trajet modifié.');
		$this->app->redirect('/trajets/' . $id);
	}

	// ----------------------------------------------------------------

	private function model(): ProductModel
	{
		return new ProductModel($this->app->db());
	}

	private function findOr404(int $id): ?array
	{
		$product = $this->model()->find($id);
		if ($product === null) {
			$this->app->notFound();
		}

		return $product;
	}

	/** Données du formulaire, nettoyées. Les nombres restent en texte pour être vérifiés. */
	private function input(): array
	{
		$post = $this->app->request()->data;

		return [
			'ville_depart'  => trim((string) $post->ville_depart),
			'ville_arrivee' => trim((string) $post->ville_arrivee),
			'prix'          => preg_replace('/\s/', '', (string) $post->prix),
			'duree_minutes' => trim((string) $post->duree_minutes),
			'places_max'    => trim((string) $post->places_max),
			'actif'         => $post->actif === '1' ? 1 : 0,
			'id_categorie'  => trim((string) $post->id_categorie),
		];
	}

	/**
	 * Validation côté serveur. Convertit aussi les nombres valides en entiers dans $data.
	 */
	private function validate(array &$data, ?int $id = null): array
	{
		$errors = [];
		$model  = $this->model();
		$isInt  = fn (string $v) => preg_match('/^\d+$/', $v) === 1;

		foreach (['ville_depart' => 'La ville de départ', 'ville_arrivee' => "La ville d'arrivée"] as $field => $label) {
			if ($data[$field] === '') {
				$errors[$field] = "$label est obligatoire.";
			} elseif (mb_strlen($data[$field]) < 2 || mb_strlen($data[$field]) > 60) {
				$errors[$field] = 'Entre 2 et 60 caractères.';
			}
		}
		if (!isset($errors['ville_arrivee']) && mb_strtolower($data['ville_depart']) === mb_strtolower($data['ville_arrivee'])) {
			$errors['ville_arrivee'] = "La ville d'arrivée doit être différente de la ville de départ.";
		}

		if (!$isInt($data['prix']) || (int) $data['prix'] < 1 || (int) $data['prix'] > 10000000) {
			$errors['prix'] = 'Prix en Ariary : nombre entier entre 1 et 10 000 000.';
		} else {
			$data['prix'] = (int) $data['prix'];
		}

		if ($data['duree_minutes'] === '') {
			$data['duree_minutes'] = null;
		} elseif (!$isInt($data['duree_minutes']) || (int) $data['duree_minutes'] < 1 || (int) $data['duree_minutes'] > 4320) {
			$errors['duree_minutes'] = 'Durée en minutes : entre 1 et 4 320 (3 jours).';
		} else {
			$data['duree_minutes'] = (int) $data['duree_minutes'];
		}

		if (!$isInt($data['places_max']) || (int) $data['places_max'] < 1 || (int) $data['places_max'] > 100) {
			$errors['places_max'] = 'Nombre de places : entre 1 et 100.';
		} else {
			$data['places_max'] = (int) $data['places_max'];
		}

		if (!$isInt($data['id_categorie']) || !$model->categoryExists((int) $data['id_categorie'])) {
			$errors['id_categorie'] = 'Choisissez une catégorie de la liste.';
		} else {
			$data['id_categorie'] = (int) $data['id_categorie'];
		}

		if ($errors === [] && $model->duplicateExists($data['ville_depart'], $data['ville_arrivee'], $data['id_categorie'], $id)) {
			$errors['ville_arrivee'] = 'Ce trajet existe déjà pour cette catégorie.';
		}

		return $errors;
	}

	private function renderForm(string $title, string $action, array $product, array $errors = []): void
	{
		if ($errors !== []) {
			$this->app->response()->status(422);
		}

		$this->render('products/form', $title, [
			'heading'    => $title,
			'action'     => $action,
			'product'    => $product,
			'categories' => $this->model()->categories(),
			'errors'     => $errors,
			'csrf_token' => Csrf::token(),
		]);
	}

	private function render(string $view, string $title, array $data): void
	{
		$this->app->render($view, $data + ['flash' => Flash::get()], 'content');
		$this->app->render('layouts/main', ['title' => $title]);
	}
}
