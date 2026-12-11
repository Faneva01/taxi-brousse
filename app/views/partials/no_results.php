<?php /** Variables : $path (adresse de la liste sans filtre), $what (ex : « client ») */ ?>
<div class="empty" role="status">
	<p>Aucun <?= htmlspecialchars($what) ?> ne correspond à votre recherche ou à vos filtres.</p>
	<a href="<?= htmlspecialchars($path) ?>" class="btn btn-inline btn-secondary">Effacer la recherche et les filtres</a>
</div>
