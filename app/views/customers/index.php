<main class="container">
	<div class="page-head">
		<h1>Clients <small>(<?= $total ?>)</small></h1>
		<?php if (\app\utils\Auth::can('clients.creer')): ?>
			<a href="/clients/nouveau" class="btn btn-inline">+ Nouveau client</a>
		<?php endif; ?>
	</div>

	<?php include __DIR__ . '/../partials/flash.php'; ?>

	<?php if ($total === 0): ?>
		<div class="empty">
			<p>Aucun client enregistré pour le moment.</p>
			<a href="/clients/nouveau" class="btn btn-inline">Ajouter le premier client</a>
		</div>
	<?php else: ?>
		<table class="table">
			<thead>
				<tr>
					<th>Nom</th>
					<th>Prénom</th>
					<th>Téléphone</th>
					<th>Adresse</th>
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

		<?php if ($pages > 1): ?>
			<nav class="pagination" aria-label="Pagination">
				<?php if ($page > 1): ?>
					<a href="/clients?page=<?= $page - 1 ?>">&laquo; Précédent</a>
				<?php endif; ?>

				<?php for ($i = 1; $i <= $pages; $i++): ?>
					<?php if ($i === $page): ?>
						<span aria-current="page"><?= $i ?></span>
					<?php else: ?>
						<a href="/clients?page=<?= $i ?>"><?= $i ?></a>
					<?php endif; ?>
				<?php endfor; ?>

				<?php if ($page < $pages): ?>
					<a href="/clients?page=<?= $page + 1 ?>">Suivant &raquo;</a>
				<?php endif; ?>
			</nav>
		<?php endif; ?>
	<?php endif; ?>
</main>
