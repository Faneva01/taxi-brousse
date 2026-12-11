<main class="container">
	<h1>Corbeille</h1>
	<p class="hint">Éléments supprimés par les employés. Restaurer les remet dans les listes ; « Supprimer définitivement » les efface de la base.</p>
	<p class="hint">Restaurer un élément ne restaure pas ses données liées. Une réservation revient seulement si son client, ses trajets et ses places sont disponibles.</p>

	<?php include __DIR__ . '/../partials/flash.php'; ?>

	<?php foreach ($sections as $type => $section): ?>
		<h2><?= htmlspecialchars($section['title']) ?> <small>(<?= count($section['items']) ?>)</small></h2>

		<?php if ($section['items'] === []): ?>
			<p class="empty">Aucun élément supprimé.</p>
		<?php else: ?>
			<table class="table">
				<thead>
					<tr>
						<th>Élément</th>
						<th>Supprimé le</th>
						<th></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($section['items'] as $item): ?>
						<tr>
							<td><?= htmlspecialchars($item['label']) ?></td>
							<td><?= htmlspecialchars($item['deleted_at']) ?></td>
							<td class="actions trash-actions">
								<form method="post" action="/corbeille/<?= $type ?>/<?= (int) $item['id'] ?>/restaurer" data-loading="…">
									<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
									<button type="submit" class="btn btn-inline btn-secondary">Restaurer</button>
								</form>
								<a href="/corbeille/<?= $type ?>/<?= (int) $item['id'] ?>/supprimer" class="btn btn-inline btn-danger">Supprimer définitivement</a>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	<?php endforeach; ?>
</main>
