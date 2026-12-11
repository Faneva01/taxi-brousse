<?php if (!empty($flash)): ?>
	<p class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>" role="<?= $flash['type'] === 'success' ? 'status' : 'alert' ?>">
		<?= htmlspecialchars($flash['message']) ?>
	</p>
<?php endif; ?>
