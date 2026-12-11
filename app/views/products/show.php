<?php
use app\utils\Auth;

$duree = $product['duree_minutes'] === null
	? '—'
	: intdiv((int) $product['duree_minutes'], 60) . ' h ' . str_pad((string) ((int) $product['duree_minutes'] % 60), 2, '0', STR_PAD_LEFT);
?>
<main class="container">
	<?php $crumbs = ['Trajets' => \app\utils\Nav::back('/trajets'), $product['ville_depart'] . ' → ' . $product['ville_arrivee'] => null]; include __DIR__ . '/../partials/breadcrumb.php'; ?>

	<?php include __DIR__ . '/../partials/flash.php'; ?>

	<div class="page-head">
		<h1><?= htmlspecialchars($product['ville_depart'] . ' → ' . $product['ville_arrivee']) ?></h1>
		<div>
			<?php if (Auth::can('trajets.modifier')): ?>
				<a href="/trajets/<?= (int) $product['id'] ?>/modifier" class="btn btn-inline">Modifier</a>
			<?php endif; ?>
			<?php if (Auth::can('trajets.supprimer')): ?>
				<a href="/trajets/<?= (int) $product['id'] ?>/supprimer" class="btn btn-inline btn-danger">Supprimer</a>
			<?php endif; ?>
		</div>
	</div>

	<dl class="details">
		<dt>Code</dt><dd><?= htmlspecialchars($product['code']) ?></dd>
		<dt>Catégorie</dt><dd><?= htmlspecialchars($product['categorie']) ?></dd>
		<dt>Prix</dt><dd><?= number_format((int) $product['prix'], 0, ',', ' ') ?> Ar</dd>
		<dt>Places par départ</dt><dd><?= (int) $product['places_max'] ?></dd>
		<dt>Durée estimée</dt><dd><?= htmlspecialchars($duree) ?></dd>
		<dt>État</dt><dd><?= (int) $product['actif'] === 1 ? 'Actif (proposé à la réservation)' : 'Inactif (non proposé)' ?></dd>
		<dt>Réservations</dt><dd><?= $nbOrders ?></dd>
		<dt>Créé le</dt><dd><?= htmlspecialchars($product['created_at']) ?></dd>
	</dl>
</main>
