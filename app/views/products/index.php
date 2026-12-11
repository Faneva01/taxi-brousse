<?php use app\utils\Auth; ?>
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
		<table class="table">
			<thead>
				<tr>
					<th>Code</th>
					<th>Trajet</th>
					<th>Catégorie</th>
					<th class="num">Prix (Ar)</th>
					<th class="num">Places</th>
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

		<?php if ($pages > 1): ?>
			<nav class="pagination" aria-label="Pagination">
				<?php if ($page > 1): ?>
					<a href="/trajets?page=<?= $page - 1 ?>">&laquo; Précédent</a>
				<?php endif; ?>
				<?php for ($i = 1; $i <= $pages; $i++): ?>
					<?php if ($i === $page): ?>
						<span aria-current="page"><?= $i ?></span>
					<?php else: ?>
						<a href="/trajets?page=<?= $i ?>"><?= $i ?></a>
					<?php endif; ?>
				<?php endfor; ?>
				<?php if ($page < $pages): ?>
					<a href="/trajets?page=<?= $page + 1 ?>">Suivant &raquo;</a>
				<?php endif; ?>
			</nav>
		<?php endif; ?>
	<?php endif; ?>
</main>
