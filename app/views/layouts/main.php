<!DOCTYPE html>
<html lang="<?= \app\utils\Lang::current() ?>">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?= htmlspecialchars($title ?? 'Taxi-brousse') ?> · Taxi-brousse</title>
	<link rel="stylesheet" href="/css/style.css">
	<script src="/js/app.js" nonce="<?= htmlspecialchars((string) Flight::get('csp_nonce')) ?>" defer></script>
</head>
<body>
	<?php if (isset($_SESSION['user'])) include __DIR__ . '/../partials/topbar.php'; ?>
	<p id="offline-banner" class="offline-banner" role="status" hidden>
		<span aria-hidden="true">📡</span> <strong><?= \app\utils\Lang::t('reseau.hors_ligne') ?></strong> <?= \app\utils\Lang::t('reseau.hors_ligne_aide') ?>
	</p>
	<?= $content ?>
	<template id="net-error-template">
		<div class="alert alert-error net-error" role="alert">
			<p><span aria-hidden="true">⚠</span> <strong><?= \app\utils\Lang::t('reseau.echec') ?></strong> <?= \app\utils\Lang::t('reseau.echec_aide') ?></p>
			<button type="button" class="btn btn-inline" data-retry><?= \app\utils\Lang::t('reseau.reessayer') ?></button>
		</div>
	</template>
</body>
</html>
