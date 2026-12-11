<?php
use app\models\OrderModel;
use app\utils\Auth;

$path = '/reservations';
?>
<main class="container">
	<div class="page-head">
		<h1><?= $mine ? 'Mes réservations' : 'Réservations' ?> <small>(<?= $total ?>)</small></h1>
		<?php if (Auth::can('reservations.creer')): ?>
			<a href="/reservations/nouveau" class="btn btn-inline">+ Nouvelle réservation</a>
		<?php endif; ?>
	</div>

	<?php include __DIR__ . '/../partials/flash.php'; ?>

	<?php if ($total === 0): ?>
		<div class="empty">
			<p>Aucune réservation pour le moment.</p>
			<?php if (Auth::can('reservations.creer')): ?>
				<a href="/reservations/nouveau" class="btn btn-inline">Créer la première réservation</a>
			<?php endif; ?>
		</div>
	<?php else: ?>
		<form class="filters" method="get" action="<?= $path ?>" role="search">
			<div class="filter">
				<label for="q">Rechercher</label>
				<input type="search" id="q" name="q" value="<?= htmlspecialchars($list->q) ?>"
					placeholder="Référence, client ou téléphone" data-search>
			</div>
			<div class="filter">
				<label for="statut">Statut</label>
				<select id="statut" name="statut" data-autosubmit>
					<option value="">Tous</option>
					<?php foreach (OrderModel::LABELS as $id => $label): ?>
						<option value="<?= $id ?>" <?= $list->filter('statut') === (string) $id ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="filter">
				<label for="du">Départ du</label>
				<input type="date" id="du" name="du" value="<?= htmlspecialchars((string) $list->filter('du')) ?>" data-autosubmit>
			</div>
			<div class="filter">
				<label for="au">au</label>
				<input type="date" id="au" name="au" value="<?= htmlspecialchars((string) $list->filter('au')) ?>" data-autosubmit>
			</div>
			<?php foreach (['retard' => 'En retard', 'trajet' => 'Un trajet'] as $key => $label): ?>
				<?php if ($list->filter($key) !== null): ?>
					<input type="hidden" name="<?= $key ?>" value="<?= htmlspecialchars($list->filter($key)) ?>">
					<span class="chip">Filtre d'alerte : <?= $key === 'trajet' && $trajetCode !== null ? htmlspecialchars($trajetCode) : $label ?>
						<a href="<?= htmlspecialchars($list->url($path, [$key => null, 'page' => null])) ?>" aria-label="Retirer ce filtre"><?= \app\utils\Icon::svg('x') ?></a></span>
				<?php endif; ?>
			<?php endforeach; ?>
			<input type="hidden" name="tri" value="<?= htmlspecialchars($list->sort) ?>">
			<input type="hidden" name="ordre" value="<?= htmlspecialchars($list->dir) ?>">
			<button type="submit" class="btn btn-inline btn-secondary">Filtrer</button>
		</form>

		<?php if ($found === 0): ?>
			<?php $what = 'réservation'; include __DIR__ . '/../partials/no_results.php'; ?>
		<?php else: ?>
			<p class="results-count"><?= $found ?> résultat<?= $found > 1 ? 's' : '' ?>
				· montant hors annulées : <strong><?= number_format($amount, 0, ',', ' ') ?> Ar</strong></p>
			<table class="table">
				<thead>
					<tr>
						<?= $list->th($path, 'reference', 'Référence') ?>
						<?= $list->th($path, 'client', 'Client') ?>
						<?= $list->th($path, 'depart', 'Départ') ?>
						<?= $list->th($path, 'statut', 'Statut') ?>
						<?= $list->th($path, 'total', 'Total (Ar)', 'num') ?>
						<?php if (!$mine): ?><th>Saisie par</th><?php endif; ?>
						<th></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($orders as $o): ?>
						<tr>
							<td><?= htmlspecialchars($o['reference']) ?></td>
							<td><?= htmlspecialchars($o['client_nom'] . ' ' . $o['client_prenom']) ?></td>
							<td><?= htmlspecialchars($o['date_depart']) ?></td>
							<td><?php $statusId = $o['id_statut']; include __DIR__ . '/../partials/status.php'; ?></td>
							<td class="num"><?= number_format((int) $o['total'], 0, ',', ' ') ?></td>
							<?php if (!$mine): ?><td><?= htmlspecialchars($o['saisi_par']) ?></td><?php endif; ?>
							<td class="actions"><a href="/reservations/<?= (int) $o['id'] ?>">Voir</a></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<?php include __DIR__ . '/../partials/pagination.php'; ?>
		<?php endif; ?>
	<?php endif; ?>
</main>
