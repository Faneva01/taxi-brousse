<main class="container">
	<?php $crumbs = ['Clients' => \app\utils\Nav::back('/clients'), $customer['nom'] . ' ' . ($customer['prenom'] ?? '') => '/clients/' . (int) $customer['id'], 'Supprimer' => null]; include __DIR__ . '/../partials/breadcrumb.php'; ?>
	<form class="card card-wide" method="post" action="/clients/<?= (int) $customer['id'] ?>/supprimer" data-loading="Suppression…">
		<h1>Supprimer ce client ?</h1>

		<?php include __DIR__ . '/../partials/flash.php'; ?>

		<p>
			Vous allez supprimer <strong><?= htmlspecialchars($customer['nom'] . ' ' . ($customer['prenom'] ?? '')) ?></strong>
			(<?= htmlspecialchars($customer['telephone']) ?>).
		</p>

		<?php if ($nbOrders > 0): ?>
			<p class="alert alert-warning">
				Ce client a <?= $nbOrders ?> réservation(s). Elles seront conservées dans l'historique,
				mais le client n'apparaîtra plus dans la liste.
			</p>
		<?php endif; ?>

		<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">

		<div class="form-actions">
			<a href="/clients/<?= (int) $customer['id'] ?>" class="btn btn-inline btn-secondary">Annuler</a>
			<button type="submit" class="btn btn-inline btn-danger">Oui, supprimer</button>
		</div>
	</form>
</main>
