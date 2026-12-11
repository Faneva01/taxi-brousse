<?php

namespace app\controllers;

use app\models\OrderModel;
use app\models\ProductModel;
use app\utils\Auth;
use app\utils\Audit;
use app\utils\Csrf;
use app\utils\Flash;
use app\utils\FormToken;
use app\utils\ListQuery;
use app\utils\Nav;
use flight\Engine;

/**
 * Réservations et leurs lignes.
 * Un utilisateur ne gère que ses réservations.
 */
class OrderController
{
	private const PER_PAGE = 15;
	private const MAX_LINES = 10;

	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	/** GET /reservations?q=...&statut=1&du=AAAA-MM-JJ&au=AAAA-MM-JJ&retard=1&trajet=ID&tri=depart&ordre=desc&page=N */
	public function index(): void
	{
		$model  = $this->model();
		$userId = $this->onlyMine();
		$list   = new ListQuery($this->app->request()->query->getData(), OrderModel::SORTABLE, 'depart', 'desc', OrderModel::FILTERS);
		$found  = $model->countSearch($list, $userId);
		$pages  = max(1, (int) ceil($found / self::PER_PAGE));
		$list->page = min($pages, $list->page);
		Nav::remember('/reservations', $this->app->request()->url);
		$trajet = ctype_digit((string) $list->filter('trajet'))
			? (new ProductModel($this->app->db()))->find((int) $list->filter('trajet'))
			: null;

		$this->render('orders/index', 'Réservations', [
			'orders' => $model->search($list, self::PER_PAGE, $userId),
			'total'  => $model->count($userId),
			'found'  => $found,
			'amount' => $model->sumSearch($list, $userId),
			'list'   => $list,
			'page'   => $list->page,
			'pages'  => $pages,
			'mine'   => $userId !== null,
			'trajetCode' => $trajet['code'] ?? null,
		]);
	}

	/** GET /reservations/@id */
	public function show(int $id): void
	{
		$order = $this->findOrFail($id);
		if ($order === null) {
			return;
		}

		$this->render('orders/show', $order['reference'], [
			'order'      => $order,
			'lines'      => $this->model()->lines($id),
			'history'    => $this->model()->history($id),
			'can'        => $this->permissions($order),
			'csrf_token' => Csrf::token(),
		]);
	}

	/** GET /reservations/nouveau?client=ID */
	public function create(): void
	{
		$client = (string) $this->app->request()->query->client;

		$this->renderForm('Nouvelle réservation', '/reservations', [
			'id_customer' => ctype_digit($client) ? $client : '',
			'date_depart' => '',
			'lines'       => [],
		]);
	}

	/** POST /reservations */
	public function store(): void
	{
		$data = $this->input();

		if (Csrf::isValid($this->app->request()->data->csrf_token) === false) {
			$this->renderForm('Nouvelle réservation', '/reservations', $data, ['_' => 'Session expirée, veuillez réessayer.']);
			return;
		}

		// Même formulaire renvoyé (nouvel essai) : pas de doublon
		$formId = $this->app->request()->data->form_id;
		$done   = FormToken::doneUrl($formId);
		if ($done !== null) {
			Flash::set('success', 'Cette réservation était déjà enregistrée : rien n\'a été créé en double.');
			$this->app->redirect($done);
			return;
		}

		[$errors, $lines] = $this->validate($data);
		if ($errors !== []) {
			$this->renderForm('Nouvelle réservation', '/reservations', $data, $errors);
			return;
		}

		$id = $this->model()->create((int) $data['id_customer'], Auth::id(), $data['date_depart'], $lines);
		FormToken::markDone($formId, '/reservations/' . $id);
		Flash::set('success', 'Réservation créée (en attente). Vérifiez-la puis confirmez-la.');
		$this->app->redirect('/reservations/' . $id);
	}

	/** GET /reservations/@id/modifier */
	public function edit(int $id): void
	{
		$order = $this->findOrFail($id);
		if ($order === null || $this->requireEditable($order) === false) {
			return;
		}

		$lines = array_map(fn ($l) => ['product' => (string) $l['id_product'], 'quantite' => (string) $l['quantite']], $this->model()->lines($id));

		$this->renderForm('Modifier ' . $order['reference'], "/reservations/$id/modifier", [
			'id_customer' => (string) $order['id_customer'],
			'date_depart' => $order['date_depart'],
			'lines'       => $lines,
		], [], $id);
	}

	/** POST /reservations/@id/modifier */
	public function update(int $id): void
	{
		$order = $this->findOrFail($id);
		if ($order === null || $this->requireEditable($order) === false) {
			return;
		}

		$data    = $this->input();
		$heading = 'Modifier ' . $order['reference'];

		if (Csrf::isValid($this->app->request()->data->csrf_token) === false) {
			$this->renderForm($heading, "/reservations/$id/modifier", $data, ['_' => 'Session expirée, veuillez réessayer.'], $id);
			return;
		}

		[$errors, $lines] = $this->validate($data, $id);
		if ($errors !== []) {
			$this->renderForm($heading, "/reservations/$id/modifier", $data, $errors, $id);
			return;
		}

		$this->model()->update($id, (int) $data['id_customer'], $data['date_depart'], $lines);
		Flash::set('success', 'Réservation modifiée. Le total a été recalculé.');
		$this->app->redirect('/reservations/' . $id);
	}

	/** POST /reservations/@id/statut (action = confirmer | terminer | annuler) */
	public function changeStatus(int $id): void
	{
		$order = $this->findOrFail($id);
		if ($order === null) {
			return;
		}

		$post = $this->app->request()->data;
		if (Csrf::isValid($post->csrf_token) === false) {
			Flash::set('error', 'Session expirée, veuillez réessayer.');
			$this->app->redirect('/reservations/' . $id);
			return;
		}

		$messages = [
			'confirmer' => 'Réservation confirmée.',
			'terminer'  => 'Réservation marquée comme terminée.',
			'annuler'   => 'Réservation annulée.',
		];
		$action = (string) $post->action;

		// Transition inconnue, interdite pour ce statut ou pour ce rôle : refus
		if (!isset(OrderModel::TRANSITIONS[$action]) || $this->permissions($order)[$action] !== true) {
			$this->app->forbidden();
			return;
		}

		if ($action === 'confirmer' && $this->model()->lines($id) === []) {
			Flash::set('error', 'Impossible de confirmer une réservation sans ligne.');
			$this->app->redirect('/reservations/' . $id);
			return;
		}

		$from = (int) $order['id_statut'];
		$to   = OrderModel::TRANSITIONS[$action]['vers'];
		if ($this->model()->setStatus($id, $from, $to, (int) Auth::id())) {
			Flash::set('success', $messages[$action]);
		} else {
			Flash::set('error', 'Le statut a été modifié entre-temps. Vérifiez la réservation.');
		}
		$this->app->redirect('/reservations/' . $id);
	}

	/** GET /reservations/@id/supprimer : confirmation (seulement pour une réservation annulée) */
	public function confirmDelete(int $id): void
	{
		$order = $this->findOrFail($id);
		if ($order === null) {
			return;
		}

		$cancelled = (int) $order['id_statut'] === OrderModel::ANNULEE;

		$this->render('confirm', 'Supprimer la réservation', [
			'heading'    => 'Supprimer cette réservation ?',
			'message'    => 'Vous allez supprimer la réservation <strong>' . htmlspecialchars($order['reference']) . '</strong> de '
				. htmlspecialchars($order['client_nom'] . ' ' . ($order['client_prenom'] ?? '')) . '. Elle disparaîtra des listes.',
			'warning'    => $cancelled ? null : "Seule une réservation annulée peut être supprimée. Annulez-la d'abord.",
			'blocked'    => !$cancelled,
			'action'     => "/reservations/$id/supprimer",
			'cancelUrl'  => "/reservations/$id",
			'crumbs'     => ['Réservations' => Nav::back('/reservations'), $order['reference'] => "/reservations/$id", 'Supprimer' => null],
			'button'     => 'Oui, supprimer',
			'csrf_token' => Csrf::token(),
		]);
	}

	/** POST /reservations/@id/supprimer : suppression logique */
	public function delete(int $id): void
	{
		$order = $this->findOrFail($id);
		if ($order === null) {
			return;
		}

		if (Csrf::isValid($this->app->request()->data->csrf_token) === false) {
			Flash::set('error', 'Session expirée, veuillez réessayer.');
			$this->app->redirect("/reservations/$id/supprimer");
			return;
		}

		if ((int) $order['id_statut'] !== OrderModel::ANNULEE) {
			Flash::set('error', "Seule une réservation annulée peut être supprimée.");
			$this->app->redirect("/reservations/$id");
			return;
		}

		$this->model()->softDelete($id);
		Audit::log('reservation.suppression', 'reservation', $id, $order['reference'] . ' (suppression logique)');
		Flash::set('success', 'Réservation supprimée. Un administrateur peut la restaurer depuis la corbeille.');
		$this->app->redirect(Nav::back('/reservations'));
	}

	// ---------------------------------------------------------------- Droits

	/** Identifiant à utiliser pour filtrer : null si l'utilisateur voit toutes les réservations. */
	private function onlyMine(): ?int
	{
		return Auth::can('reservations.toutes') ? null : Auth::id();
	}

	/** Ce que l'utilisateur connecté peut faire sur cette réservation (utilisé aussi par la vue). */
	private function permissions(array $order): array
	{
		// Compte non vérifié : lecture seule
		$mine   = ((int) $order['id_user'] === Auth::id() || Auth::can('reservations.toutes')) && Auth::verified();
		$status = (int) $order['id_statut'];
		$from   = fn (string $action) => in_array($status, OrderModel::TRANSITIONS[$action]['de'], true);

		return [
			'modifier'  => $mine && $status === OrderModel::EN_ATTENTE,
			'confirmer' => $mine && $from('confirmer'),
			'terminer'  => Auth::can('reservations.terminer') && $from('terminer'),
			'annuler'   => Auth::can('reservations.annuler') && $from('annuler'),
			'supprimer' => Auth::can('reservations.supprimer') && $status === OrderModel::ANNULEE,
		];
	}

	/** Réservation de l'utilisateur, sinon 404 ou 403. */
	private function findOrFail(int $id): ?array
	{
		$order = $this->model()->find($id);
		if ($order === null) {
			$this->app->notFound();
			return null;
		}
		if ($this->onlyMine() !== null && (int) $order['id_user'] !== Auth::id()) {
			$this->app->forbidden();
			return null;
		}

		return $order;
	}

	/** Seule une réservation en attente se modifie ; sinon message et retour au détail. */
	private function requireEditable(array $order): bool
	{
		if ($this->permissions($order)['modifier'] === false) {
			Flash::set('error', 'Seule une réservation en attente peut être modifiée.');
			$this->app->redirect('/reservations/' . $order['id']);
			return false;
		}

		return true;
	}

	// ---------------------------------------------------------------- Formulaire

	private function model(): OrderModel
	{
		return new OrderModel($this->app->db());
	}

	/** Données du formulaire. Les lignes arrivent sous la forme lines[i][product], lines[i][quantite]. */
	private function input(): array
	{
		$post  = $this->app->request()->data;
		$lines = [];
		foreach (is_array($post->lines) ? array_slice($post->lines, 0, self::MAX_LINES) : [] as $line) {
			$product  = is_array($line) ? trim((string) ($line['product'] ?? '')) : '';
			$quantite = is_array($line) ? trim((string) ($line['quantite'] ?? '')) : '';
			if ($product !== '' || $quantite !== '') {
				$lines[] = ['product' => $product, 'quantite' => $quantite];
			}
		}

		return [
			'id_customer' => trim((string) $post->id_customer),
			// <input type="datetime-local"> envoie AAAA-MM-JJTHH:MM
			'date_depart' => str_replace('T', ' ', trim((string) $post->date_depart)),
			'lines'       => $lines,
		];
	}

	/** Validation : retourne [erreurs, lignes]. */
	private function validate(array $data, ?int $orderId = null): array
	{
		$errors = [];
		$model  = $this->model();
		$lines  = [];

		if (!ctype_digit($data['id_customer']) || !$model->customerExists((int) $data['id_customer'])) {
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
		}

		$ids      = array_map('intval', array_filter(array_column($data['lines'], 'product'), 'ctype_digit'));
		$products = $model->productsById($ids);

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
				$left = (int) $products[$pid]['places_max'] - $model->seatsTaken($pid, $data['date_depart'], $orderId);
				if ($lines[$pid] > $left) {
					$errors["lines.$i"] = $left > 0 ? "Plus que $left place(s) pour ce départ." : 'Ce départ est complet.';
				}
			}
		}

		return [$errors, $lines];
	}

	private function wasInOrder(?int $orderId, int $productId): bool
	{
		return $orderId !== null && in_array($productId, array_map('intval', array_column($this->model()->lines($orderId), 'id_product')), true);
	}

	private function renderForm(string $title, string $action, array $order, array $errors = [], ?int $orderId = null): void
	{
		if ($errors !== []) {
			$this->app->response()->status(422);
		}

		$products = (new \app\models\ProductModel($this->app->db()))->activeList();
		// Garde un trajet inactif s'il est déjà dans la réservation
		if ($orderId !== null) {
			$activeIds = array_map('intval', array_column($products, 'id'));
			foreach ($this->model()->lines($orderId) as $l) {
				if (!in_array((int) $l['id_product'], $activeIds, true)) {
					$products[] = ['id' => $l['id_product'], 'code' => $l['code'], 'ville_depart' => $l['ville_depart'],
						'ville_arrivee' => $l['ville_arrivee'], 'categorie' => $l['categorie'], 'prix' => $l['prix_unitaire']];
				}
			}
		}

		$this->render('orders/form', $title, [
			'heading'    => $title,
			'action'     => $action,
			'order'      => $order,
			'customers'  => $this->model()->customers(),
			'products'   => $products,
			'errors'     => $errors,
			'maxLines'   => self::MAX_LINES,
			'csrf_token' => Csrf::token(),
		]);
	}

	private function render(string $view, string $title, array $data): void
	{
		$this->app->render($view, $data + ['flash' => Flash::get()], 'content');
		$this->app->render('layouts/main', ['title' => $title]);
	}
}
