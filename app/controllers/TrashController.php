<?php

namespace app\controllers;

use app\models\TrashModel;
use app\utils\Audit;
use app\utils\Csrf;
use app\utils\Flash;
use flight\Engine;

/** Corbeille : restaurer ou supprimer définitivement. */
class TrashController
{
	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	/** GET /corbeille */
	public function index(): void
	{
		$model    = new TrashModel($this->app->db());
		$sections = [];
		foreach (TrashModel::TYPES as $type => $t) {
			$sections[$type] = ['title' => $t['title'], 'items' => $model->deleted($type)];
		}

		$this->app->render('trash/index', [
			'sections'   => $sections,
			'flash'      => Flash::get(),
			'csrf_token' => Csrf::token(),
		], 'content');
		$this->app->render('layouts/main', ['title' => 'Corbeille']);
	}

	/** POST /corbeille/@type/@id/restaurer */
	public function restore(string $type, int $id): void
	{
		$model = new TrashModel($this->app->db());
		$item  = $this->findOr404($model, $type, $id);
		if ($item === null || $this->checkCsrf() === false) {
			return;
		}

		$problem = $model->restoreProblem($type, $id);
		if ($problem !== null) {
			Flash::set('error', 'Restauration impossible : ' . $problem);
		} else {
			$model->restore($type, $id);
			Audit::log('corbeille.restauration', rtrim($type, 's'), $id, $item['label']);
			Flash::set('success', '« ' . $item['label'] . ' » restauré.');
		}
		$this->app->redirect('/corbeille');
	}

	/** GET /corbeille/@type/@id/supprimer : confirmation de la suppression définitive */
	public function confirmDestroy(string $type, int $id): void
	{
		$model = new TrashModel($this->app->db());
		$item  = $this->findOr404($model, $type, $id);
		if ($item === null) {
			return;
		}

		$blockers = $model->blockers($type, $id);
		$cascade  = $model->cascadeCount($type, $id);
		$warning  = null;
		if ($blockers > 0) {
			$warning = sprintf(TrashModel::TYPES[$type]['blocked'], $blockers);
		} elseif ($cascade > 0) {
			$warning = "Ses $cascade ligne(s) seront aussi supprimées définitivement.";
		}

		$this->app->render('confirm', [
			'heading'    => 'Supprimer définitivement ?',
			'message'    => 'Vous allez effacer <strong>' . htmlspecialchars($item['label']) . '</strong>. '
				. 'Cette action est <strong>irréversible</strong>.',
			'warning'    => $warning,
			'blocked'    => $blockers > 0,
			'action'     => "/corbeille/$type/$id/supprimer",
			'cancelUrl'  => '/corbeille',
			'crumbs'     => ['Corbeille' => '/corbeille', 'Suppression définitive' => null],
			'button'     => 'Supprimer définitivement',
			'flash'      => Flash::get(),
			'csrf_token' => Csrf::token(),
		], 'content');
		$this->app->render('layouts/main', ['title' => 'Suppression définitive']);
	}

	/** POST /corbeille/@type/@id/supprimer */
	public function destroy(string $type, int $id): void
	{
		$model = new TrashModel($this->app->db());
		$item  = $this->findOr404($model, $type, $id);
		if ($item === null || $this->checkCsrf() === false) {
			return;
		}

		// Vérifié de nouveau ici : la page de confirmation peut être contournée
		if ($model->blockers($type, $id) > 0) {
			Flash::set('error', 'Suppression définitive refusée : des réservations utilisent encore cet élément.');
			$this->app->redirect("/corbeille/$type/$id/supprimer");
			return;
		}

		$model->destroy($type, $id);
		Audit::log('corbeille.suppression_definitive', rtrim($type, 's'), $id, $item['label']);
		Flash::set('success', '« ' . $item['label'] . ' » supprimé définitivement.');
		$this->app->redirect('/corbeille');
	}

	private function findOr404(TrashModel $model, string $type, int $id): ?array
	{
		$item = isset(TrashModel::TYPES[$type]) ? $model->find($type, $id) : null;
		if ($item === null) {
			$this->app->notFound();
		}

		return $item;
	}

	private function checkCsrf(): bool
	{
		if (Csrf::isValid($this->app->request()->data->csrf_token) === false) {
			Flash::set('error', 'Session expirée, veuillez réessayer.');
			$this->app->redirect('/corbeille');
			return false;
		}

		return true;
	}
}
