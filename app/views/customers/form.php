<?php
/** Champ texte avec son message d'erreur éventuel. */
$field = function (string $name, string $label, string $type = 'text', bool $required = false, string $hint = '', string $extra = '') use ($customer, $errors): void {
	$error = $errors[$name] ?? null;
	?>
	<label for="<?= $name ?>"><?= $label ?><?= $required ? ' <span aria-hidden="true">*</span>' : '' ?></label>
	<input type="<?= $type ?>" id="<?= $name ?>" name="<?= $name ?>"
		value="<?= htmlspecialchars((string) ($customer[$name] ?? '')) ?>"
		<?= $required ? 'required' : '' ?> <?= $extra ?>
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
	<?php $crumbs = ['Clients' => \app\utils\Nav::back('/clients'), $heading => null]; include __DIR__ . '/../partials/breadcrumb.php'; ?>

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
		// Mêmes règles que le serveur
		$field('nom', 'Nom', 'text', true, '', 'maxlength="100" autocomplete="family-name"');
		$field('prenom', 'Prénom', 'text', false, '', 'maxlength="100" autocomplete="given-name"');
		$field('telephone', 'Téléphone', 'tel', true, 'Ex : 034 12 345 67',
			'pattern="0[\s.\-]*3[2-8]([\s.\-]*\d){7}" title="10 chiffres commençant par 032 à 038, ex : 034 12 345 67" autocomplete="tel"');
		$field('cin', 'CIN', 'text', false, '12 chiffres, facultatif',
			'pattern="(\s*\d){12}\s*" title="12 chiffres" inputmode="numeric"');
		$field('email', 'Email', 'email', false, '', 'maxlength="254" autocomplete="email"');
		$field('adresse', 'Adresse', 'text', false, '', 'maxlength="255" autocomplete="street-address"');
		?>

		<button type="submit" class="btn">Enregistrer</button>
	</form>
</main>
