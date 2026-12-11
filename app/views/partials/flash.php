<?php if (!empty($flash)): ?>
	<?php $ok = $flash['type'] === 'success'; ?>
	<p class="alert alert-<?= $ok ? 'success' : 'error' ?>" role="<?= $ok ? 'status' : 'alert' ?>">
		<?php /* Icône + mot en plus de la couleur : le message reste clair sans distinguer les couleurs */ ?>
		<span aria-hidden="true"><?= $ok ? '✓' : '✕' ?></span>
		<strong><?= $ok ? 'Succès :' : 'Erreur :' ?></strong>
		<?= htmlspecialchars($flash['message']) ?>
	</p>
<?php endif; ?>
