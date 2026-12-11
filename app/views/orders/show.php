<main class="container">
	<?php $crumbs = ['Réservations' => \app\utils\Nav::back('/reservations'), $order['reference'] => null]; include __DIR__ . '/../partials/breadcrumb.php'; ?>

	<?php include __DIR__ . '/../partials/flash.php'; ?>

	<div class="page-head">
		<h1>Réservation <?= htmlspecialchars($order['reference']) ?></h1>
		<?php if ($can['modifier']): ?>
			<a href="/reservations/<?= (int) $order['id'] ?>/modifier" class="btn btn-inline">Modifier</a>
		<?php endif; ?>
	</div>

	<dl class="details">
		<dt>Statut</dt><dd><?php $statusId = $order['id_statut']; include __DIR__ . '/../partials/status.php'; ?></dd>
		<dt>Client</dt>
		<dd>
			<a href="/clients/<?= (int) $order['id_customer'] ?>"><?= htmlspecialchars($order['client_nom'] . ' ' . ($order['client_prenom'] ?? '')) ?></a>
			(<?= htmlspecialchars($order['client_telephone']) ?>)
		</dd>
		<dt>Départ</dt><dd><?= htmlspecialchars($order['date_depart']) ?></dd>
		<dt>Saisie par</dt><dd><?= htmlspecialchars($order['saisi_par']) ?>, le <?= htmlspecialchars($order['created_at']) ?></dd>
	</dl>

	<h2>Lignes</h2>
	<?php if ($lines === []): ?>
		<p class="empty">Cette réservation n'a aucune ligne.</p>
	<?php else: ?>
		<table class="table">
			<thead>
				<tr>
					<th>Trajet</th>
					<th>Catégorie</th>
					<th class="num">Places</th>
					<th class="num">Prix unitaire (Ar)</th>
					<th class="num">Sous-total (Ar)</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($lines as $l): ?>
					<tr>
						<td><a href="/trajets/<?= (int) $l['id_product'] ?>"><?= htmlspecialchars($l['ville_depart'] . ' → ' . $l['ville_arrivee']) ?></a></td>
						<td><?= htmlspecialchars($l['categorie']) ?></td>
						<td class="num"><?= (int) $l['quantite'] ?></td>
						<td class="num"><?= number_format((int) $l['prix_unitaire'], 0, ',', ' ') ?></td>
						<td class="num"><?= number_format((int) $l['sous_total'], 0, ',', ' ') ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
			<tfoot>
				<tr>
					<th colspan="4" class="num">Total</th>
					<th class="num"><?= number_format((int) $order['total'], 0, ',', ' ') ?> Ar</th>
				</tr>
			</tfoot>
		</table>
	<?php endif; ?>

	<?php
	$buttons = [
		'confirmer' => ['Confirmer la réservation', 'btn-inline'],
		'terminer'  => ['Marquer comme terminée', 'btn-inline'],
		'annuler'   => ['Annuler la réservation', 'btn-inline btn-danger'],
	];
	?>
	<?php if (in_array(true, $can, true)): ?>
		<div class="form-actions status-actions">
			<?php foreach ($buttons as $action => [$label, $class]): ?>
				<?php if ($can[$action]): ?>
					<form method="post" action="/reservations/<?= (int) $order['id'] ?>/statut" data-loading="Enregistrement…">
						<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
						<input type="hidden" name="action" value="<?= $action ?>">
						<button type="submit" class="btn <?= $class ?>"><?= $label ?></button>
					</form>
				<?php endif; ?>
			<?php endforeach; ?>
			<?php if ($can['supprimer']): ?>
				<a href="/reservations/<?= (int) $order['id'] ?>/supprimer" class="btn btn-inline btn-danger">Supprimer</a>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<h2>Historique des statuts</h2>
	<?php if ($history === []): ?>
		<p class="hint">Aucun changement enregistré (réservation créée avant l'historique).</p>
	<?php else: ?>
		<ol class="timeline">
			<?php foreach ($history as $h): ?>
				<li>
					<time><?= htmlspecialchars($h['created_at']) ?></time>
					<span>
						<?php if ($h['ancien_statut'] === null): ?>
							Créée :
						<?php else: ?>
							<?php $statusId = $h['ancien_statut']; include __DIR__ . '/../partials/status.php'; ?> →
						<?php endif; ?>
						<?php $statusId = $h['nouveau_statut']; include __DIR__ . '/../partials/status.php'; ?>
					</span>
					<span class="hint">par <?= htmlspecialchars($h['auteur']) ?></span>
				</li>
			<?php endforeach; ?>
		</ol>
	<?php endif; ?>
</main>
