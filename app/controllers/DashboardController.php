<?php

namespace app\controllers;

use app\models\DashboardModel;
use app\models\OrderModel;
use app\utils\Auth;
use app\utils\Flash;
use app\utils\Lang;
use flight\Engine;

/** Tableau de bord : indicateurs sur une période. */
class DashboardController
{
	private const MAX_DAYS = 92;    // environ 3 mois
	private const DEFAULT_DAYS = 30;

	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	/** GET /?du=AAAA-MM-JJ&au=AAAA-MM-JJ */
	public function index(): void
	{
		$query  = $this->app->request()->query;
		$today  = date('Y-m-d');
		$error  = null;

		$from = is_string($query->du) && OrderModel::isDate($query->du) ? $query->du : null;
		$to   = is_string($query->au) && OrderModel::isDate($query->au) ? $query->au : null;
		$from ??= date('Y-m-d', strtotime('-' . (self::DEFAULT_DAYS - 1) . ' days'));
		$to   ??= $today;

		if ($from > $to) {
			$error = 'La date de début doit être avant la date de fin : période par défaut affichée.';
			$from  = date('Y-m-d', strtotime('-' . (self::DEFAULT_DAYS - 1) . ' days'));
			$to    = $today;
		} elseif ((new \DateTime($from))->diff(new \DateTime($to))->days >= self::MAX_DAYS) {
			$error = 'Période limitée à ' . self::MAX_DAYS . ' jours : la date de début a été ajustée.';
			$from  = date('Y-m-d', strtotime($to . ' -' . (self::MAX_DAYS - 1) . ' days'));
		}

		$userId = Auth::can('reservations.toutes') ? null : Auth::id();
		$model  = new DashboardModel($this->app->db());
		$notify = !empty($_SESSION['user']['notifications']);

		$this->app->render('dashboard', [
			'user'    => $_SESSION['user'],
			'from'    => $from,
			'to'      => $to,
			'today'   => $today,
			'mine'    => $userId !== null,
			'error'   => $error,
			'flash'   => Flash::get(),
			'summary' => $model->summary($from, $to, $userId),
			'ofToday' => $model->today($today, $userId),
			'days'    => $model->perDay($from, $to, $userId),
			// Alertes : seulement si le compte garde les notifications
			'lowStock' => $notify ? $model->lowStock(date('Y-m-d H:i'), $today) : [],
			'late'     => $notify ? $model->late(date('Y-m-d H:i'), $userId) : 0,
		], 'content');

		$this->app->render('layouts/main', ['title' => Lang::t('menu.tableau')]);
	}
}
