<?php

namespace app\api\v2;

use app\models\OrderModel;
use app\models\UserModel;
use app\utils\Audit;
use app\utils\Auth;
use app\utils\ListQuery;
use flight\Engine;

/**
 * API v2 des réservations.
 * Même session et mêmes droits que le site.
 */
class ReservationControllerV2
{
	private const LIMITE_DEFAUT = 10;
	private const LIMITE_MAX = 100;

	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	/** GET /api/v2/reservations?page=1&limite=10&statut=2 */
	public function lister(): void
	{
		if (!$this->autoriser('reservations.voir')) {
			return;
		}

		$query  = $this->app->request()->query;
		$statut = $query->statut;
		if ($statut !== null && !(is_string($statut) && isset(OrderModel::LABELS[$statut]))) {
			$this->erreur(400, 'VALIDATION', 'Paramètre invalide.', [
				'statut' => 'Valeurs possibles : ' . implode(', ', array_keys(OrderModel::LABELS)) . '.',
			]);
			return;
		}

		$page   = min(1000000, max(1, (int) ($query->page ?? 1)));
		$limite = min(self::LIMITE_MAX, max(1, (int) ($query->limite ?? self::LIMITE_DEFAUT)));

		$list = new ListQuery(
			['statut' => $statut, 'page' => (string) $page],
			OrderModel::SORTABLE,
			'depart',
			'desc',
			OrderModel::FILTERS
		);
		$userId = Auth::can('reservations.toutes') ? null : Auth::id();
		$model  = $this->model();

		$this->app->json([
			'data' => array_map(
				fn ($row) => ReservationPresenterV2::presenter($row->getData()),
				$model->search($list, $limite, $userId)
			),
			'meta' => ['page' => $page, 'limite' => $limite, 'total' => $model->countSearch($list, $userId)],
		]);
	}

	/** GET /api/v2/reservations/@id */
	public function lire(int $id): void
	{
		if (!$this->autoriser('reservations.voir') || $this->trouver($id) === null) {
			return;
		}

		$this->app->json($this->representation($id));
	}

	/** POST /api/v2/reservations */
	public function creer(): void
	{
		if (!$this->autoriser('reservations.creer')) {
			return;
		}
		$data = $this->corps();
		if ($data === null || !$this->valide($data)) {
			return;
		}

		$id = $this->model()->create(
			(int) $data['id_customer'],
			Auth::id(),
			$data['date_depart'],
			OrderModel::quantites($data['lines'])
		);

		$this->app->response()->header('Location', "/api/v2/reservations/$id");
		$this->app->json($this->representation($id), 201);
	}

	/** PUT /api/v2/reservations/@id : remplace le client, le départ et les lignes */
	public function modifier(int $id): void
	{
		if (!$this->autoriser('reservations.creer')) {
			return;
		}
		$order = $this->trouver($id);
		if ($order === null) {
			return;
		}
		if ((int) $order['id_statut'] !== OrderModel::EN_ATTENTE) {
			$this->erreur(409, 'CONFLIT', 'Seule une réservation en attente peut être modifiée.');
			return;
		}
		$data = $this->corps();
		if ($data === null || !$this->valide($data, $id)) {
			return;
		}

		$this->model()->update(
			$id,
			(int) $data['id_customer'],
			$data['date_depart'],
			OrderModel::quantites($data['lines'])
		);

		$this->app->json($this->representation($id));
	}

	/** DELETE /api/v2/reservations/@id : suppression logique */
	public function supprimer(int $id): void
	{
		if (!$this->autoriser('reservations.supprimer')) {
			return;
		}
		$order = $this->trouver($id);
		if ($order === null) {
			return;
		}
		if ((int) $order['id_statut'] !== OrderModel::ANNULEE) {
			$this->erreur(409, 'CONFLIT', 'Seule une réservation annulée peut être supprimée.');
			return;
		}

		$this->model()->softDelete($id);
		Audit::log('reservation.suppression', 'reservation', $id, $order['reference'] . ' (suppression logique)');
		$this->app->response()->status(204);
	}

	// ---------------------------------------------------------------- Accès

	/** Vrai si la personne connectée peut faire l'action, sinon répond 401 ou 403. */
	private function autoriser(string $action): bool
	{
		// Compte relu à chaque appel, comme AuthMiddleware
		$id   = Auth::id();
		$user = $id !== null ? (new UserModel($this->app->db()))->findById($id) : null;
		if ($user === null) {
			$this->erreur(401, 'NON_AUTHENTIFIE', 'Connectez-vous pour utiliser l\'API.');
			return false;
		}
		Auth::login($user);

		if (!Auth::can($action)) {
			$this->erreur(403, 'INTERDIT', 'Vous n\'avez pas le droit de faire cette action.');
			return false;
		}

		return true;
	}

	/** Réservation accessible, sinon répond 404 ou 403. */
	private function trouver(int $id): ?array
	{
		$order = $this->model()->find($id);
		if ($order === null) {
			$this->erreur(404, 'INTROUVABLE', 'Réservation introuvable.');
			return null;
		}
		if (!Auth::can('reservations.toutes') && (int) $order['id_user'] !== Auth::id()) {
			$this->erreur(403, 'INTERDIT', 'Cette réservation appartient à un autre utilisateur.');
			return null;
		}

		return $order;
	}

	// ---------------------------------------------------------------- Entrée et sortie

	/**
	 * Corps JSON mis sous la forme attendue par OrderModel::valider(), sinon répond 400.
	 * Exiger application/json empêche aussi un formulaire d'un autre site d'écrire avec la session.
	 */
	private function corps(): ?array
	{
		$request = $this->app->request();
		$json    = str_starts_with(strtolower((string) $request->type), 'application/json')
			? json_decode($request->getBody(), true)
			: null;
		if (!is_array($json)) {
			$this->erreur(400, 'JSON_INVALIDE', 'Corps JSON attendu (Content-Type: application/json).');
			return null;
		}

		// Seuls les textes et les entiers sont acceptés
		$texte = fn ($v) => is_string($v) || is_int($v) ? trim((string) $v) : '';

		$lines = [];
		foreach (is_array($json['lines'] ?? null) ? array_values($json['lines']) : [] as $line) {
			$lines[] = [
				'product'  => $texte(is_array($line) ? ($line['product'] ?? null) : null),
				'quantite' => $texte(is_array($line) ? ($line['quantite'] ?? null) : null),
			];
		}

		return [
			'id_customer' => $texte($json['id_customer'] ?? null),
			'date_depart' => str_replace('T', ' ', $texte($json['date_heure_depart'] ?? null)),
			'lines'       => $lines,
		];
	}

	/** Applique les règles partagées, sinon répond 400 avec le détail par champ. */
	private function valide(array $data, ?int $orderId = null): bool
	{
		$champs = [];
		foreach ($this->model()->valider($data, $orderId) as $champ => $message) {
			// La v2 expose le départ sous un autre nom
			$champs[$champ === 'date_depart' ? 'date_heure_depart' : $champ] = $message;
		}
		if ($champs !== []) {
			$this->erreur(400, 'VALIDATION', 'Données invalides.', $champs);
			return false;
		}

		return true;
	}

	/** Une réservation complète, avec ses lignes. */
	private function representation(int $id): array
	{
		$model = $this->model();

		return ReservationPresenterV2::presenter($model->find($id)) + [
			'lines' => array_map(fn ($row) => ReservationPresenterV2::ligne($row->getData()), $model->lines($id)),
		];
	}

	/** Format d'erreur propre à la v2. */
	private function erreur(int $statut, string $code, string $message, array $champs = []): void
	{
		$erreur = ['code' => $code, 'message' => $message];
		if ($champs !== []) {
			$erreur['champs'] = $champs;
		}

		$this->app->json(['erreur' => $erreur], $statut);
	}

	private function model(): OrderModel
	{
		return new OrderModel($this->app->db());
	}
}
