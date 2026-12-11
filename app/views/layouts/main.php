<!DOCTYPE html>
<html lang="<?= \app\utils\Lang::current() ?>">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?= htmlspecialchars($title ?? 'Taxi-brousse') ?> · Taxi-brousse</title>
	<link rel="icon" href="/images/logo.jpeg">
	<link rel="stylesheet" href="/css/style.css">
	<script src="/js/app.js" nonce="<?= htmlspecialchars((string) Flight::get('csp_nonce')) ?>" defer></script>
</head>
<body>
	<?php if (isset($_SESSION['user'])) include __DIR__ . '/../partials/topbar.php'; ?>
	<p id="offline-banner" class="offline-banner" role="status" hidden>
		<?= \app\utils\Icon::svg('offline') ?> <strong><?= \app\utils\Lang::t('reseau.hors_ligne') ?></strong> <?= \app\utils\Lang::t('reseau.hors_ligne_aide') ?>
	</p>
	<?php if (isset($_SESSION['user'])): ?>
		<?= $content ?>
	<?php else: ?>
		<?php /* Pages publiques : photo à gauche, formulaire à droite */ ?>
		<div class="guest">
			<div class="auth-visual">
				<img src="/images/fond_principal.jpeg" alt="">
				<div class="auth-visual-text">
					<img src="/images/logo.jpeg" alt="" class="auth-logo">
					<p><strong>Taxi-brousse</strong><br>Clients, trajets et réservations de la coopérative.</p>
				</div>
			</div>
			<?= $content ?>
		</div>
	<?php endif; ?>
	<template id="net-error-template">
		<div class="alert alert-error net-error" role="alert">
			<p><?= \app\utils\Icon::svg('alert') ?> <strong><?= \app\utils\Lang::t('reseau.echec') ?></strong> <?= \app\utils\Lang::t('reseau.echec_aide') ?></p>
			<button type="button" class="btn btn-inline" data-retry><?= \app\utils\Lang::t('reseau.reessayer') ?></button>
		</div>
	</template>
</body>
</html>
