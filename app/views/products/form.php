<?php
/** Champ avec son message d'erreur éventuel. */
$field = function (string $name, string $label, string $type = 'text', bool $required = false, string $hint = '', string $extra = '') use ($product, $errors): void {
	$error = $errors[$name] ?? null;
	?>
	<label for="<?= $name ?>"><?= $label ?><?= $required ? ' <span aria-hidden="true">*</span>' : '' ?></label>
	<input type="<?= $type ?>" id="<?= $name ?>" name="<?= $name ?>"
		value="<?= htmlspecialchars((string) ($product[$name] ?? '')) ?>"
		<?= $required ? 'required' : '' ?> <?= $extra ?>
		<?= $error ? 'aria-invalid="true" aria-describedby="' . $name . '-error"' : '' ?>>
	<?php if ($hint !== '' && $error === null): ?>
		<small class="hint"><?= $hint ?></small>
	<?php endif; ?>
	<?php if ($error !== null): ?>
		<small class="field-error" id="<?= $name ?>-error"><?= htmlspecialchars($error) ?></small>
	<?php endif;
};
$catError = $errors['id_categorie'] ?? null;
?>
<main class="container">
	<?php $crumbs = ['Trajets' => \app\utils\Nav::back('/trajets'), $heading => null]; include __DIR__ . '/../partials/breadcrumb.php'; ?>

	<form class="card card-wide" method="post" action="<?= htmlspecialchars($action) ?>" data-loading="Enregistrement…">
		<h1><?= htmlspecialchars($heading) ?></h1>

		<?php if (isset($errors['_'])): ?>
			<p class="alert alert-error" role="alert"><?= htmlspecialchars($errors['_']) ?></p>
		<?php elseif ($errors !== []): ?>
			<p class="alert alert-error" role="alert">Le formulaire contient des erreurs, corrigez les champs indiqués.</p>
		<?php endif; ?>

		<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
		<input type="hidden" name="form_id" value="<?= \app\utils\FormToken::current() ?>">

		<?php
		$field('ville_depart', 'Ville de départ', 'text', true, '', 'minlength="2" maxlength="60"');
		$field('ville_arrivee', "Ville d'arrivée", 'text', true, '', 'minlength="2" maxlength="60"');
		?>

		<label for="id_categorie">Catégorie <span aria-hidden="true">*</span></label>
		<select id="id_categorie" name="id_categorie" required
			<?= $catError ? 'aria-invalid="true" aria-describedby="id_categorie-error"' : '' ?>>
			<option value="">— Choisir —</option>
			<?php foreach ($categories as $c): ?>
				<option value="<?= (int) $c['id'] ?>" <?= (string) $c['id'] === (string) $product['id_categorie'] ? 'selected' : '' ?>>
					<?= htmlspecialchars($c['libelle']) ?>
				</option>
			<?php endforeach; ?>
		</select>
		<?php if ($catError !== null): ?>
			<small class="field-error" id="id_categorie-error"><?= htmlspecialchars($catError) ?></small>
		<?php endif; ?>

		<?php
		$field('prix', 'Prix (Ariary)', 'number', true, 'Nombre entier, ex : 35000', 'min="1" max="10000000" step="1"');
		$field('places_max', 'Places par départ', 'number', true, 'Capacité du véhicule (1 à 100)', 'min="1" max="100" step="1"');
		$field('duree_minutes', 'Durée estimée (minutes)', 'number', false, 'Facultatif, ex : 600 pour 10 h', 'min="1" max="4320" step="1"');
		?>

		<label class="checkbox">
			<input type="checkbox" name="actif" value="1" <?= (int) $product['actif'] === 1 ? 'checked' : '' ?>>
			Actif (proposé à la réservation)
		</label>

		<button type="submit" class="btn">Enregistrer</button>
	</form>
</main>
