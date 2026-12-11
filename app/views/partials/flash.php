<?php if (!empty($flash)): ?>
	<?php $ok = $flash['type'] === 'success'; ?>
	<p class="alert alert-<?= $ok ? 'success' : 'error' ?>" role="<?= $ok ? 'status' : 'alert' ?>">
		<span aria-hidden="true"><?= $ok ? '✓' : '✕' ?></span>
		<strong><?= $ok ? 'Succès :' : 'Erreur :' ?></strong>
		<?= htmlspecialchars($flash['message']) ?>
	</p>
<?php endif; ?>
