<?php

namespace app\controllers;

use app\utils\Csrf;
use flight\Engine;

class DashboardController
{
	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	/** GET / */
	public function index(): void
	{
		$this->app->render('dashboard', [
			'user'       => $_SESSION['user'],
			'csrf_token' => Csrf::token(),
		], 'content');

		$this->app->render('layouts/main', ['title' => 'Tableau de bord']);
	}
}
