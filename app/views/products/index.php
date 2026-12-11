<?php
use app\utils\Auth;

$path = '/trajets';
?>
<main class="container">
	<div class="page-head">
		<h1>Trajets <small>(<?= $total ?>)</small></h1>
		<?php if (Auth::can('trajets.creer')): ?>
			<a href="/trajets/nouveau" class="btn btn-inline">+ Nouveau trajet</a>
		<?php endif; ?>
	</div>

	<?php include __DIR__ . '/../partials/flash.php'; ?>

	<?php if ($total === 0): ?>
		<div class="empty">
			<p>Aucun trajet enregistré pour le moment.</p>
			<?php if (Auth::can('trajets.creer')): ?>
				<a href="/trajets/nouveau" class="btn btn-inline">Ajouter le premier trajet</a>
			<?php endif; ?>
		</div>
	<?php else: ?>
		<form class="filters" method="get" action="<?= $path ?>" role="search">
			<div class="filter">
				<label for="q">Rechercher</label>
				<input type="search" id="q" name="q" value="<?= htmlspecialchars($list->q) ?>"
					placeholder="Code ou ville" data-search>
			</div>
			<div class="filter">
				<label for="categorie">Catégorie</label>
				<select id="categorie" name="categorie" data-autosubmit>
					<option value="">Toutes</option>
					<?php foreach ($categories as $c): ?>
						<option value="<?= (int) $c['id'] ?>" <?= $list->filter('categorie') === (string) $c['id'] ? 'selected' : '' ?>>
							<?= htmlspecialchars($c['libelle']) ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="filter">
				<label for="etat">État</label>
				<select id="etat" name="etat" data-autosubmit>
					<option value="">Tous</option>
					<option value="actif" <?= $list->filter('etat') === 'actif' ? 'selected' : '' ?>>Actifs</option>
					<option value="inactif" <?= $list->filter('etat') === 'inactif' ? 'selected' : '' ?>>Inactifs</option>
				</select>
			</div>
			<input type="hidden" name="tri" value="<?= htmlspecialchars($list->sort) ?>">
			<input type="hidden" name="ordre" value="<?= htmlspecialchars($list->dir) ?>">
			<button type="submit" class="btn btn-inline btn-secondary">Filtrer</button>
		</form>

		<?php if ($found === 0): ?>
			<?php $what = 'trajet'; include __DIR__ . '/../partials/no_results.php'; ?>
		<?php else: ?>
			<p class="results-count"><?= $found ?> résultat<?= $found > 1 ? 's' : '' ?></p>
			<table class="table">
				<thead>
					<tr>
						<?= $list->th($path, 'code', 'Code') ?>
						<?= $list->th($path, 'trajet', 'Trajet') ?>
						<?= $list->th($path, 'categorie', 'Catégorie') ?>
						<?= $list->th($path, 'prix', 'Prix (Ar)', 'num') ?>
						<?= $list->th($path, 'places', 'Places', 'num') ?>
						<th>État</th>
						<th></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($products as $p): ?>
						<tr>
							<td><?= htmlspecialchars($p['code']) ?></td>
							<td><?= htmlspecialchars($p['ville_depart'] . ' → ' . $p['ville_arrivee']) ?></td>
							<td><?= htmlspecialchars($p['categorie']) ?></td>
							<td class="num"><?= number_format((int) $p['prix'], 0, ',', ' ') ?></td>
							<td class="num"><?= (int) $p['places_max'] ?></td>
							<td><?= (int) $p['actif'] === 1 ? 'Actif' : 'Inactif' ?></td>
							<td class="actions"><a href="/trajets/<?= (int) $p['id'] ?>">Voir</a></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<?php include __DIR__ . '/../partials/pagination.php'; ?>
		<?php endif; ?>
	<?php endif; ?>
</main>
