<main class="container">
	<?php $crumbs = ['Clients' => \app\utils\Nav::back('/clients'), $customer['nom'] . ' ' . ($customer['prenom'] ?? '') => null]; include __DIR__ . '/../partials/breadcrumb.php'; ?>

	<?php include __DIR__ . '/../partials/flash.php'; ?>

	<div class="page-head">
		<h1><?= htmlspecialchars($customer['nom'] . ' ' . ($customer['prenom'] ?? '')) ?></h1>
		<div>
			<?php if (\app\utils\Auth::can('clients.modifier')): ?>
				<a href="/clients/<?= (int) $customer['id'] ?>/modifier" class="btn btn-inline">Modifier</a>
			<?php endif; ?>
			<?php if (\app\utils\Auth::can('clients.supprimer')): ?>
				<a href="/clients/<?= (int) $customer['id'] ?>/supprimer" class="btn btn-inline btn-danger">Supprimer</a>
			<?php endif; ?>
		</div>
	</div>

	<dl class="details">
		<dt>Téléphone</dt><dd><?= htmlspecialchars($customer['telephone']) ?></dd>
		<dt>CIN</dt><dd><?= htmlspecialchars($customer['cin'] ?? '—') ?></dd>
		<dt>Email</dt><dd><?= htmlspecialchars($customer['email'] ?? '—') ?></dd>
		<dt>Adresse</dt><dd><?= htmlspecialchars($customer['adresse'] ?? '—') ?></dd>
		<dt>Créé le</dt><dd><?= htmlspecialchars($customer['created_at']) ?></dd>
	</dl>

	<div class="page-head">
		<h2>Réservations</h2>
		<?php if (\app\utils\Auth::can('reservations.creer')): ?>
			<a href="/reservations/nouveau?client=<?= (int) $customer['id'] ?>" class="btn btn-inline">+ Nouvelle réservation</a>
		<?php endif; ?>
	</div>

	<?php if ($orders === []): ?>
		<p class="empty">Ce client n'a encore aucune réservation.</p>
	<?php else: ?>
		<table class="table">
			<thead>
				<tr>
					<th>Référence</th>
					<th>Départ</th>
					<th>Statut</th>
					<th class="num">Total (Ar)</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($orders as $o): ?>
					<tr>
						<td><a href="/reservations/<?= (int) $o['id'] ?>"><?= htmlspecialchars($o['reference']) ?></a></td>
						<td><?= htmlspecialchars($o['date_depart']) ?></td>
						<td><?= htmlspecialchars($o['statut']) ?></td>
						<td class="num"><?= number_format((int) $o['total'], 0, ',', ' ') ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
</main>
