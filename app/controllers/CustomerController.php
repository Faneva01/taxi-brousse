<?php

namespace app\controllers;

use app\models\CustomerModel;
use app\utils\Audit;
use app\utils\Csrf;
use app\utils\Flash;
use app\utils\FormToken;
use app\utils\ListQuery;
use app\utils\Nav;
use flight\Engine;

class CustomerController
{
	private const PER_PAGE = 10;

	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	/** GET /clients?q=...&tri=nom&ordre=asc&page=N */
	public function index(): void
	{
		$model = $this->model();
		$list  = new ListQuery($this->app->request()->query->getData(), CustomerModel::SORTABLE, 'nom');
		$found = $model->countSearch($list);
		$pages = max(1, (int) ceil($found / self::PER_PAGE));
		$list->page = min($pages, $list->page);
		Nav::remember('/clients', $this->app->request()->url);

		$this->render('customers/index', 'Clients', [
			'customers' => $model->search($list, self::PER_PAGE),
			'total'     => $model->count(),
			'found'     => $found,
			'list'      => $list,
			'page'      => $list->page,
			'pages'     => $pages,
		]);
	}

	/** GET /clients/@id */
	public function show(int $id): void
	{
		$customer = $this->findOr404($id);
		if ($customer === null) {
			return;
		}

		$this->render('customers/show', $customer['nom'], [
			'customer' => $customer,
			'orders'   => $this->model()->orders($id),
		]);
	}

	/** GET /clients/nouveau */
	public function create(): void
	{
		$this->renderForm('Nouveau client', '/clients', $this->emptyCustomer());
	}

	/** POST /clients */
	public function store(): void
	{
		$data = $this->input();

		if (Csrf::isValid($this->app->request()->data->csrf_token) === false) {
			$this->renderForm('Nouveau client', '/clients', $data, ['_' => 'Session expirée, veuillez réessayer.']);
			return;
		}

		// Même formulaire renvoyé (nouvel essai) : pas de doublon
		$formId = $this->app->request()->data->form_id;
		$done   = FormToken::doneUrl($formId);
		if ($done !== null) {
			Flash::set('success', 'Ce client était déjà enregistré : rien n\'a été créé en double.');
			$this->app->redirect($done);
			return;
		}

		$errors = $this->validate($data);
		if ($errors !== []) {
			$this->renderForm('Nouveau client', '/clients', $data, $errors);
			return;
		}

		$id = $this->model()->create($data);
		FormToken::markDone($formId, '/clients/' . $id);
		Flash::set('success', 'Client créé.');
		$this->app->redirect('/clients/' . $id);
	}

	/** GET /clients/@id/modifier */
	public function edit(int $id): void
	{
		$customer = $this->findOr404($id);
		if ($customer === null) {
			return;
		}

		$this->renderForm('Modifier le client', "/clients/$id/modifier", $customer);
	}

	/** POST /clients/@id/modifier */
	public function update(int $id): void
	{
		if ($this->findOr404($id) === null) {
			return;
		}

		$data = $this->input();

		if (Csrf::isValid($this->app->request()->data->csrf_token) === false) {
			$this->renderForm('Modifier le client', "/clients/$id/modifier", $data, ['_' => 'Session expirée, veuillez réessayer.']);
			return;
		}

		$errors = $this->validate($data, $id);
		if ($errors !== []) {
			$this->renderForm('Modifier le client', "/clients/$id/modifier", $data, $errors);
			return;
		}

		$this->model()->update($id, $data);
		Flash::set('success', 'Client modifié.');
		$this->app->redirect('/clients/' . $id);
	}

	/** GET /clients/@id/supprimer : page de confirmation */
	public function confirmDelete(int $id): void
	{
		$customer = $this->findOr404($id);
		if ($customer === null) {
			return;
		}

		$this->render('customers/delete', 'Supprimer le client', [
			'customer'   => $customer,
			'nbOrders'   => count($this->model()->orders($id)),
			'csrf_token' => Csrf::token(),
		]);
	}

	/** POST /clients/@id/supprimer */
	public function delete(int $id): void
	{
		$customer = $this->findOr404($id);
		if ($customer === null) {
			return;
		}

		if (Csrf::isValid($this->app->request()->data->csrf_token) === false) {
			Flash::set('error', 'Session expirée, veuillez réessayer.');
			$this->app->redirect("/clients/$id/supprimer");
			return;
		}

		$this->model()->softDelete($id);
		Audit::log('client.suppression', 'client', $id, trim($customer['nom'] . ' ' . ($customer['prenom'] ?? '')) . ' (suppression logique)');
		Flash::set('success', 'Client supprimé.');
		$this->app->redirect(Nav::back('/clients'));
	}

	// ----------------------------------------------------------------

	private function model(): CustomerModel
	{
		return new CustomerModel($this->app->db());
	}

	/** Retourne le client, ou affiche la page 404 et retourne null. */
	private function findOr404(int $id): ?array
	{
		$customer = $this->model()->find($id);
		if ($customer === null) {
			$this->app->notFound();
		}

		return $customer;
	}

	/** Données du formulaire, nettoyées (espaces retirés, champs vides → null). */
	private function input(): array
	{
		$post  = $this->app->request()->data;
		$clean = fn ($v) => trim((string) $v) === '' ? null : trim((string) $v);

		return [
			'nom'       => trim((string) $post->nom),
			'prenom'    => $clean($post->prenom),
			'telephone' => preg_replace('/[\s.-]/', '', (string) $post->telephone),
			'cin'       => $clean(preg_replace('/\s/', '', (string) $post->cin)),
			'email'     => $clean($post->email),
			'adresse'   => $clean($post->adresse),
		];
	}

	/** Validation côté serveur : retourne [champ => message], vide si tout est correct. */
	private function validate(array $data, ?int $id = null): array
	{
		$errors = [];
		$model  = $this->model();

		if ($data['nom'] === '') {
			$errors['nom'] = 'Le nom est obligatoire.';
		} elseif (mb_strlen($data['nom']) > 100) {
			$errors['nom'] = '100 caractères maximum.';
		}

		if ($data['prenom'] !== null && mb_strlen($data['prenom']) > 100) {
			$errors['prenom'] = '100 caractères maximum.';
		}

		if ($data['telephone'] === '') {
			$errors['telephone'] = 'Le téléphone est obligatoire.';
		} elseif (preg_match('/^03[2-8]\d{7}$/', $data['telephone']) !== 1) {
			$errors['telephone'] = 'Format attendu : 10 chiffres commençant par 032 à 038 (ex : 0341234567).';
		} elseif ($model->exists('telephone', $data['telephone'], $id)) {
			$errors['telephone'] = 'Ce numéro est déjà utilisé par un autre client.';
		}

		if ($data['cin'] !== null) {
			if (preg_match('/^\d{12}$/', $data['cin']) !== 1) {
				$errors['cin'] = 'Le CIN doit contenir 12 chiffres.';
			} elseif ($model->exists('cin', $data['cin'], $id)) {
				$errors['cin'] = 'Ce CIN est déjà utilisé par un autre client.';
			}
		}

		if ($data['email'] !== null && (mb_strlen($data['email']) > 254 || filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false)) {
			$errors['email'] = 'Adresse email invalide.';
		}

		if ($data['adresse'] !== null && mb_strlen($data['adresse']) > 255) {
			$errors['adresse'] = '255 caractères maximum.';
		}

		return $errors;
	}

	private function emptyCustomer(): array
	{
		return ['nom' => '', 'prenom' => null, 'telephone' => '', 'cin' => null, 'email' => null, 'adresse' => null];
	}

	private function renderForm(string $title, string $action, array $customer, array $errors = []): void
	{
		if ($errors !== []) {
			$this->app->response()->status(422);
		}

		$this->render('customers/form', $title, [
			'heading'    => $title,
			'action'     => $action,
			'customer'   => $customer,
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
