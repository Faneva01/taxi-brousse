<?php /** Variables : $list (ListQuery), $path, $page, $pages */ ?>
<?php if ($pages > 1): ?>
	<nav class="pagination" aria-label="Pagination">
		<?php if ($page > 1): ?>
			<a href="<?= htmlspecialchars($list->url($path, ['page' => $page - 1])) ?>">&laquo; Précédent</a>
		<?php endif; ?>

		<?php for ($i = max(1, $page - 3); $i <= min($pages, $page + 3); $i++): ?>
			<?php if ($i === $page): ?>
				<span aria-current="page"><?= $i ?></span>
			<?php else: ?>
				<a href="<?= htmlspecialchars($list->url($path, ['page' => $i])) ?>"><?= $i ?></a>
			<?php endif; ?>
		<?php endfor; ?>

		<?php if ($page < $pages): ?>
			<a href="<?= htmlspecialchars($list->url($path, ['page' => $page + 1])) ?>">Suivant &raquo;</a>
		<?php endif; ?>
	</nav>
	<p class="page-info">Page <?= $page ?> sur <?= $pages ?></p>
<?php endif; ?>
