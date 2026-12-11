<?php
/** Fil d'Ariane : $crumbs = [libellé => adresse]. */
?>
<nav class="breadcrumb" aria-label="Fil d'Ariane">
	<ol>
		<li><a href="/">Accueil</a></li>
		<?php foreach ($crumbs as $label => $url): ?>
			<li>
				<?php if ($url !== null): ?>
					<a href="<?= htmlspecialchars($url) ?>"><?= htmlspecialchars($label) ?></a>
				<?php else: ?>
					<span aria-current="page"><?= htmlspecialchars($label) ?></span>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ol>
</nav>
