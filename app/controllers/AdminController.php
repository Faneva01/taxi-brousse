<?php

namespace app\controllers;

use app\models\AuditModel;
use app\models\UserModel;
use app\utils\Audit;
use app\utils\Auth;
use app\utils\Csrf;
use app\utils\Flash;
use app\utils\ListQuery;
use app\utils\Nav;
use flight\Engine;

/** Administration : comptes (rôles) et journal des actions. */
class AdminController
{
	private const PER_PAGE = 25;

	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	/** GET /admin/utilisateurs */
	public function users(): void
	{
		$model = new UserModel($this->app->db());

		$this->app->render('admin/users', [
			'users'      => $model->all(),
			'roles'      => $model->roles(),
			'me'         => Auth::id(),
			'flash'      => Flash::get(),
			'csrf_token' => Csrf::token(),
		], 'content');
		$this->app->render('layouts/main', ['title' => 'Comptes']);
	}

	/** POST /admin/utilisateurs/@id/role */
	public function changeRole(int $id): void
	{
		$model  = new UserModel($this->app->db());
		$target = $model->findById($id);
		$roles  = $model->roles();
		$roleId = (int) $this->app->request()->data->id_role;

		if ($target === null) {
			$this->app->notFound();
			return;
		}
		if (Csrf::isValid($this->app->request()->data->csrf_token) === false) {
			Flash::set('error', 'Session expirée, veuillez réessayer.');
		} elseif ($id === Auth::id()) {
			// Un administrateur ne peut pas se retirer ses propres droits
			Flash::set('error', 'Vous ne pouvez pas changer votre propre rôle. Demandez-le à un autre administrateur.');
		} elseif (!isset($roles[$roleId])) {
			Flash::set('error', 'Rôle inconnu.');
		} elseif ($roleId === (int) $target['id_role']) {
			Flash::set('success', 'Rôle inchangé.');
		} else {
			$model->setRole($id, $roleId);
			Audit::log('utilisateur.role', 'utilisateur', $id, $target['email'] . ' : ' . $target['role'] . ' → ' . $roles[$roleId]);
			Flash::set('success', 'Rôle de ' . $target['email'] . ' changé : ' . $roles[$roleId] . '.');
		}

		$this->app->redirect('/admin/utilisateurs');
	}

	/** GET /admin/journal?action=...&utilisateur=...&du=...&au=...&q=...&page=N */
	public function journal(): void
	{
		$model = new AuditModel($this->app->db());
		$list  = new ListQuery($this->app->request()->query->getData(), AuditModel::SORTABLE, 'date', 'desc', AuditModel::FILTERS);
		$found = $model->countSearch($list);
		$pages = max(1, (int) ceil($found / self::PER_PAGE));
		$list->page = min($pages, $list->page);
		Nav::remember('/admin/journal', $this->app->request()->url);

		$this->app->render('admin/journal', [
			'logs'    => $model->search($list, self::PER_PAGE),
			'authors' => $model->authors(),
			'found'   => $found,
			'list'    => $list,
			'page'    => $list->page,
			'pages'   => $pages,
		], 'content');
		$this->app->render('layouts/main', ['title' => 'Journal des actions']);
	}
}
