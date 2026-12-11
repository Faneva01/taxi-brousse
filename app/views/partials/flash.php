<?php if (!empty($flash)): ?>
	<?php $ok = $flash['type'] === 'success'; ?>
	<p class="alert alert-<?= $ok ? 'success' : 'error' ?>" role="<?= $ok ? 'status' : 'alert' ?>">
		<?= \app\utils\Icon::svg($ok ? 'check' : 'x') ?>
		<strong><?= $ok ? 'Succès :' : 'Erreur :' ?></strong>
		<?= htmlspecialchars($flash['message']) ?>
	</p>
<?php endif; ?>
