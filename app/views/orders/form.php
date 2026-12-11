<?php
$err = fn (string $key) => $errors[$key] ?? null;

// Au moins 3 lignes
$lines = $order['lines'];
while (count($lines) < 3) {
	$lines[] = ['product' => '', 'quantite' => ''];
}

/** Une ligne du formulaire (aussi utilisée comme modèle pour le bouton « Ajouter une ligne »). */
$lineRow = function (string $index, array $line, ?string $error) use ($products): void { ?>
	<div class="order-line" data-line>
		<div class="filter">
			<label for="line-<?= $index ?>-product">Trajet</label>
			<select id="line-<?= $index ?>-product" name="lines[<?= $index ?>][product]" <?= $error ? 'aria-invalid="true"' : '' ?>>
				<option value="">— Choisir —</option>
				<?php foreach ($products as $p): ?>
					<option value="<?= (int) $p['id'] ?>" <?= (string) $p['id'] === (string) $line['product'] ? 'selected' : '' ?>>
						<?= htmlspecialchars($p['ville_depart'] . ' → ' . $p['ville_arrivee'] . ' · ' . $p['categorie'] . ' · ' . number_format((int) $p['prix'], 0, ',', ' ') . ' Ar') ?>
					</option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="filter filter-small">
			<label for="line-<?= $index ?>-quantite">Places</label>
			<input type="number" id="line-<?= $index ?>-quantite" name="lines[<?= $index ?>][quantite]"
				value="<?= htmlspecialchars((string) $line['quantite']) ?>" min="1" max="100" step="1"
				<?= $error ? 'aria-invalid="true"' : '' ?>>
		</div>
		<?php if ($error !== null): ?>
			<small class="field-error"><?= htmlspecialchars($error) ?></small>
		<?php endif; ?>
	</div>
<?php };
?>
<main class="container">
	<?php $crumbs = ['Réservations' => \app\utils\Nav::back('/reservations'), $heading => null]; include __DIR__ . '/../partials/breadcrumb.php'; ?>

	<form class="card card-wide card-large" method="post" action="<?= htmlspecialchars($action) ?>" data-loading="Enregistrement…">
		<h1><?= htmlspecialchars($heading) ?></h1>

		<?php if (isset($errors['_'])): ?>
			<p class="alert alert-error" role="alert"><?= htmlspecialchars($errors['_']) ?></p>
		<?php elseif ($errors !== []): ?>
			<p class="alert alert-error" role="alert">Le formulaire contient des erreurs, corrigez les champs indiqués.</p>
		<?php endif; ?>

		<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
		<input type="hidden" name="form_id" value="<?= \app\utils\FormToken::current() ?>">

		<label for="id_customer">Client <span aria-hidden="true">*</span></label>
		<select id="id_customer" name="id_customer" required <?= $err('id_customer') ? 'aria-invalid="true"' : '' ?>>
			<option value="">— Choisir —</option>
			<?php foreach ($customers as $c): ?>
				<option value="<?= (int) $c['id'] ?>" <?= (string) $c['id'] === (string) $order['id_customer'] ? 'selected' : '' ?>>
					<?= htmlspecialchars($c['nom'] . ' ' . $c['prenom'] . ' · ' . $c['telephone']) ?>
				</option>
			<?php endforeach; ?>
		</select>
		<?php if ($err('id_customer')): ?><small class="field-error"><?= htmlspecialchars($err('id_customer')) ?></small><?php endif; ?>

		<label for="date_depart">Date et heure de départ <span aria-hidden="true">*</span></label>
		<input type="datetime-local" id="date_depart" name="date_depart" required min="<?= date('Y-m-d') ?>T00:00"
			value="<?= htmlspecialchars(str_replace(' ', 'T', (string) $order['date_depart'])) ?>"
			<?= $err('date_depart') ? 'aria-invalid="true"' : '' ?>>
		<?php if ($err('date_depart')): ?><small class="field-error"><?= htmlspecialchars($err('date_depart')) ?></small><?php endif; ?>

		<h2>Lignes</h2>
		<p class="hint">Un trajet par ligne. Le prix est copié au moment de l'enregistrement. Les lignes vides sont ignorées.</p>
		<?php if ($err('lines')): ?><p class="field-error"><?= htmlspecialchars($err('lines')) ?></p><?php endif; ?>

		<div id="order-lines" data-max="<?= (int) $maxLines ?>">
			<?php foreach ($lines as $i => $line) {
				$lineRow((string) $i, $line, $err("lines.$i"));
			} ?>
		</div>

		<template id="order-line-template">
			<?php $lineRow('__INDEX__', ['product' => '', 'quantite' => ''], null); ?>
		</template>
		<button type="button" class="btn btn-inline btn-secondary" data-add-line>+ Ajouter une ligne</button>

		<button type="submit" class="btn">Enregistrer</button>
	</form>
</main>
