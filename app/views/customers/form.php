<?php
/** Champ texte avec son message d'erreur éventuel. */
$field = function (string $name, string $label, string $type = 'text', bool $required = false, string $hint = '') use ($customer, $errors): void {
	$error = $errors[$name] ?? null;
	?>
	<label for="<?= $name ?>"><?= $label ?><?= $required ? ' <span aria-hidden="true">*</span>' : '' ?></label>
	<input type="<?= $type ?>" id="<?= $name ?>" name="<?= $name ?>"
		value="<?= htmlspecialchars((string) ($customer[$name] ?? '')) ?>"
		<?= $required ? 'required' : '' ?>
		<?= $error ? 'aria-invalid="true" aria-describedby="' . $name . '-error"' : '' ?>>
	<?php if ($hint !== '' && $error === null): ?>
		<small class="hint"><?= $hint ?></small>
	<?php endif; ?>
	<?php if ($error !== null): ?>
		<small class="field-error" id="<?= $name ?>-error"><?= htmlspecialchars($error) ?></small>
	<?php endif;
};
?>
<main class="container">
	<p><a href="/clients">&laquo; Retour à la liste</a></p>

	<form class="card card-wide" method="post" action="<?= htmlspecialchars($action) ?>" novalidate data-loading="Enregistrement…">
		<h1><?= htmlspecialchars($heading) ?></h1>

		<?php if (isset($errors['_'])): ?>
			<p class="alert alert-error" role="alert"><?= htmlspecialchars($errors['_']) ?></p>
		<?php elseif ($errors !== []): ?>
			<p class="alert alert-error" role="alert">Le formulaire contient des erreurs, corrigez les champs indiqués.</p>
		<?php endif; ?>

		<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">

		<?php
		$field('nom', 'Nom', 'text', true);
		$field('prenom', 'Prénom');
		$field('telephone', 'Téléphone', 'tel', true, 'Ex : 034 12 345 67');
		$field('cin', 'CIN', 'text', false, '12 chiffres, facultatif');
		$field('email', 'Email', 'email');
		$field('adresse', 'Adresse');
		?>

		<button type="submit" class="btn">Enregistrer</button>
	</form>
</main>
