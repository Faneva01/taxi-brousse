<?php
use app\utils\Audit;

$path = '/admin/journal';
?>
<main class="container">
	<?php $crumbs = ['Journal des actions' => null]; include __DIR__ . '/../partials/breadcrumb.php'; ?>

	<div class="page-head">
		<h1>Journal des actions <small>(<?= $found ?>)</small></h1>
	</div>

	<form class="filters" method="get" action="<?= $path ?>" role="search">
		<div class="filter">
			<label for="q">Rechercher</label>
			<input type="search" id="q" name="q" value="<?= htmlspecialchars($list->q) ?>" placeholder="Email, détail ou IP" data-search>
		</div>
		<div class="filter">
			<label for="action">Action</label>
			<select id="action" name="action" data-autosubmit>
				<option value="">Toutes</option>
				<?php foreach (Audit::ACTIONS as $key => $label): ?>
					<option value="<?= $key ?>" <?= $list->filter('action') === $key ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="filter">
			<label for="utilisateur">Utilisateur</label>
			<select id="utilisateur" name="utilisateur" data-autosubmit>
				<option value="">Tous</option>
				<?php foreach ($authors as $id => $label): ?>
					<option value="<?= $id ?>" <?= $list->filter('utilisateur') === (string) $id ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="filter">
			<label for="du">Du</label>
			<input type="date" id="du" name="du" value="<?= htmlspecialchars((string) $list->filter('du')) ?>" data-autosubmit>
		</div>
		<div class="filter">
			<label for="au">au</label>
			<input type="date" id="au" name="au" value="<?= htmlspecialchars((string) $list->filter('au')) ?>" data-autosubmit>
		</div>
		<input type="hidden" name="tri" value="<?= htmlspecialchars($list->sort) ?>">
		<input type="hidden" name="ordre" value="<?= htmlspecialchars($list->dir) ?>">
		<button type="submit" class="btn btn-inline btn-secondary">Filtrer</button>
	</form>

	<?php if ($found === 0 && $list->isFiltered()): ?>
		<?php $what = 'événement'; include __DIR__ . '/../partials/no_results.php'; ?>
	<?php elseif ($found === 0): ?>
		<div class="empty" role="status"><p>Le journal est vide pour le moment.</p></div>
	<?php else: ?>
		<p class="results-count"><?= $found ?> événement<?= $found > 1 ? 's' : '' ?> · heures en UTC</p>
		<table class="table">
			<thead>
				<tr>
					<?= $list->th($path, 'date', 'Date') ?>
					<?= $list->th($path, 'action', 'Action') ?>
					<?= $list->th($path, 'auteur', 'Auteur') ?>
					<th>Cible</th>
					<th>Détails</th>
					<th>IP</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($logs as $log): ?>
					<tr>
						<td><?= htmlspecialchars($log['created_at']) ?></td>
						<td><?= htmlspecialchars(Audit::ACTIONS[$log['action']] ?? $log['action']) ?></td>
						<td><?= $log['user_label'] !== null ? htmlspecialchars($log['user_label']) : '<em>non connecté</em>' ?></td>
						<td><?= $log['cible_type'] !== null ? htmlspecialchars($log['cible_type'] . ' #' . $log['cible_id']) : '—' ?></td>
						<td><?= htmlspecialchars((string) $log['details']) ?></td>
						<td><?= htmlspecialchars((string) $log['ip']) ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

		<?php include __DIR__ . '/../partials/pagination.php'; ?>
	<?php endif; ?>
</main>
