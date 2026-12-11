<?php
/**
 * Page de confirmation générique.
 * Variables : $heading, $message, $warning (ou null), $blocked (bool), $action, $cancelUrl, $button, $csrf_token
 */
?>
<main class="container">
	<?php if (!empty($crumbs)) { include __DIR__ . '/partials/breadcrumb.php'; } ?>
	<form class="card card-wide" method="post" action="<?= htmlspecialchars($action) ?>" data-loading="Suppression…">
		<h1><?= htmlspecialchars($heading) ?></h1>

		<?php include __DIR__ . '/partials/flash.php'; ?>

		<p><?= $message /* déjà échappé par le contrôleur */ ?></p>

		<?php if ($warning !== null): ?>
			<p class="alert <?= $blocked ? 'alert-error' : 'alert-warning' ?>" role="<?= $blocked ? 'alert' : 'status' ?>">
				<?= $blocked ? '✕ ' : '⚠ ' ?><?= htmlspecialchars($warning) ?>
			</p>
		<?php endif; ?>

		<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">

		<div class="form-actions">
			<a href="<?= htmlspecialchars($cancelUrl) ?>" class="btn btn-inline btn-secondary"><?= $blocked ? 'Retour' : 'Annuler' ?></a>
			<?php if (!$blocked): ?>
				<button type="submit" class="btn btn-inline btn-danger"><?= htmlspecialchars($button) ?></button>
			<?php endif; ?>
		</div>
	</form>
</main>
