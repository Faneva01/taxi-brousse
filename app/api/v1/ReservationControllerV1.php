<?php

namespace app\api\v1;

use app\api\Reponse;
use app\models\OrderModel;
use app\models\UserModel;
use app\utils\Audit;
use app\utils\Auth;
use app\utils\ListQuery;
use flight\Engine;

class ReservationControllerV1
{
	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function lister(): void
	{
		if (!$this->autoriser('reservations.voir')) {
			return;
		}

		$model  = $this->model();
		$userId = Auth::can('reservations.toutes') ? null : Auth::id();
		$list   = new ListQuery([], OrderModel::SORTABLE, 'reference', 'asc');
		$total  = $model->countSearch($list, $userId);

		$reservations = [];
		foreach ($model->search($list, max(1, $total), $userId) as $row) {
			$reservations[] = $row->getData();
		}

		Reponse::ok($reservations);
	}

	public function lire(int $id): void
	{
		if (!$this->autoriser('reservations.voir') || $this->trouver($id) === null) {
			return;
		}

		Reponse::ok($this->detail($id));
	}

	public function creer(): void
	{
		if (!$this->autoriser('reservations.creer')) {
			return;
		}

		$data = $this->corps();
		if ($data === null || !$this->valide($data)) {
			return;
		}

		$id = $this->model()->create((int) $data['id_customer'], Auth::id(), $data['date_depart'], OrderModel::quantites($data['lines']));

		$this->app->response()->header('Location', "/api/v1/reservations/$id");
		Reponse::ok($this->detail($id), 201);
	}

	public function modifier(int $id): void
	{
		if (!$this->autoriser('reservations.creer')) {
			return;
		}

		$reservation = $this->trouver($id);
		if ($reservation === null) {
			return;
		}
		if ((int) $reservation['id_statut'] !== OrderModel::EN_ATTENTE) {
			Reponse::erreur('Seule une réservation en attente peut être modifiée', 409);
			return;
		}

		$data = $this->corps();
		if ($data === null || !$this->valide($data, $id)) {
			return;
		}

		$this->model()->update($id, (int) $data['id_customer'], $data['date_depart'], OrderModel::quantites($data['lines']));
		Reponse::ok($this->detail($id));
	}

	public function supprimer(int $id): void
	{
		if (!$this->autoriser('reservations.supprimer')) {
			return;
		}

		$reservation = $this->trouver($id);
		if ($reservation === null) {
			return;
		}
		if ((int) $reservation['id_statut'] !== OrderModel::ANNULEE) {
			Reponse::erreur('Seule une réservation annulée peut être supprimée', 409);
			return;
		}

		$this->model()->softDelete($id);
		Audit::log('reservation.suppression', 'reservation', $id, $reservation['reference'] . ' (suppression logique)');
		$this->app->response()->status(204);
	}

	private function autoriser(string $action): bool
	{
		$id   = Auth::id();
		$user = $id !== null ? (new UserModel($this->app->db()))->findById($id) : null;
		if ($user === null) {
			Reponse::erreur('Connexion requise', 401);
			return false;
		}
		Auth::login($user);

		if (!Auth::can($action)) {
			Reponse::erreur('Accès refusé', 403);
			return false;
		}

		return true;
	}

	private function trouver(int $id): ?array
	{
		$reservation = $this->model()->find($id);
		if ($reservation === null) {
			Reponse::erreur('Réservation introuvable', 404);
			return null;
		}
		if (!Auth::can('reservations.toutes') && (int) $reservation['id_user'] !== Auth::id()) {
			Reponse::erreur('Accès refusé', 403);
			return null;
		}

		return $reservation;
	}

	private function detail(int $id): array
	{
		$reservation = $this->model()->find($id);
		$reservation['lignes'] = [];
		foreach ($this->model()->lines($id) as $row) {
			$reservation['lignes'][] = $row->getData();
		}

		return $reservation;
	}

	private function corps(): ?array
	{
		$requete = $this->app->request();
		$json    = null;
		if (str_starts_with((string) $requete->type, 'application/json')) {
			$json = json_decode($requete->getBody(), true);
		}
		if (!is_array($json)) {
			Reponse::erreur('Corps JSON invalide', 400);
			return null;
		}

		$lignes = [];
		if (isset($json['lignes']) && is_array($json['lignes'])) {
			foreach ($json['lignes'] as $ligne) {
				$lignes[] = [
					'product'  => $this->texte($ligne['id_product'] ?? ''),
					'quantite' => $this->texte($ligne['quantite'] ?? ''),
				];
			}
		}

		return [
			'id_customer' => $this->texte($json['id_customer'] ?? ''),
			'date_depart' => $this->texte($json['date_depart'] ?? ''),
			'lines'       => $lignes,
		];
	}

	private function texte($valeur): string
	{
		if (is_string($valeur) || is_int($valeur)) {
			return trim((string) $valeur);
		}

		return '';
	}

	private function valide(array $data, ?int $id = null): bool
	{
		$erreurs = $this->model()->valider($data, $id);
		if ($erreurs === []) {
			return true;
		}

		$champ = array_key_first($erreurs);
		Reponse::erreur($champ . ' : ' . $erreurs[$champ], 400);

		return false;
	}

	private function model(): OrderModel
	{
		return new OrderModel($this->app->db());
	}
}
