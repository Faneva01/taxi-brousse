<?php
use app\utils\Auth;

$path = '/clients';
?>
<main class="container">
	<div class="page-head">
		<h1>Clients <small>(<?= $total ?>)</small></h1>
		<?php if (Auth::can('clients.creer')): ?>
			<a href="/clients/nouveau" class="btn btn-inline">+ Nouveau client</a>
		<?php endif; ?>
	</div>

	<?php include __DIR__ . '/../partials/flash.php'; ?>

	<?php if ($total === 0): ?>
		<div class="empty">
			<p>Aucun client enregistré pour le moment.</p>
			<?php if (Auth::can('clients.creer')): ?>
				<a href="/clients/nouveau" class="btn btn-inline">Ajouter le premier client</a>
			<?php endif; ?>
		</div>
	<?php else: ?>
		<form class="filters" method="get" action="<?= $path ?>" role="search">
			<div class="filter">
				<label for="q">Rechercher</label>
				<input type="search" id="q" name="q" value="<?= htmlspecialchars($list->q) ?>"
					placeholder="Nom, prénom ou téléphone" data-search>
			</div>
			<input type="hidden" name="tri" value="<?= htmlspecialchars($list->sort) ?>">
			<input type="hidden" name="ordre" value="<?= htmlspecialchars($list->dir) ?>">
			<button type="submit" class="btn btn-inline btn-secondary">Rechercher</button>
		</form>

		<?php if ($found === 0): ?>
			<?php $what = 'client'; include __DIR__ . '/../partials/no_results.php'; ?>
		<?php else: ?>
			<p class="results-count"><?= $found ?> résultat<?= $found > 1 ? 's' : '' ?></p>
			<table class="table">
				<thead>
					<tr>
						<?= $list->th($path, 'nom', 'Nom') ?>
						<?= $list->th($path, 'prenom', 'Prénom') ?>
						<?= $list->th($path, 'telephone', 'Téléphone') ?>
						<?= $list->th($path, 'adresse', 'Adresse') ?>
						<th></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($customers as $c): ?>
						<tr>
							<td><?= htmlspecialchars($c['nom']) ?></td>
							<td><?= htmlspecialchars($c['prenom'] ?? '') ?></td>
							<td><?= htmlspecialchars($c['telephone']) ?></td>
							<td><?= htmlspecialchars($c['adresse'] ?? '') ?></td>
							<td class="actions"><a href="/clients/<?= (int) $c['id'] ?>">Voir</a></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<?php include __DIR__ . '/../partials/pagination.php'; ?>
		<?php endif; ?>
	<?php endif; ?>
</main>
