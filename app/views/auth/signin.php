<?php
/** Champ avec son message d'erreur éventuel. */
$field = function (string $name, string $label, string $type, string $autocomplete, bool $required = true, string $extra = '') use ($data, $errors): void {
	$error = $errors[$name] ?? null;
	$value = $type === 'password' ? '' : ($data[$name] ?? '');
	?>
	<label for="<?= $name ?>"><?= $label ?></label>
	<input type="<?= $type ?>" id="<?= $name ?>" name="<?= $name ?>"
		value="<?= htmlspecialchars($value) ?>" autocomplete="<?= $autocomplete ?>"
		<?= $required ? 'required' : '' ?> <?= $extra ?>
		<?= $error ? 'aria-invalid="true" aria-describedby="' . $name . '-error"' : '' ?>>
	<?php if ($error !== null): ?>
		<small class="field-error" id="<?= $name ?>-error"><?= htmlspecialchars($error) ?></small>
	<?php endif;
};
?>
<main class="auth">
	<form class="card" method="post" action="/inscription" data-loading="Création du compte…">
		<h1>Taxi-brousse</h1>
		<p class="subtitle">Créer un compte employé</p>

		<?php if (isset($errors['_'])): ?>
			<p class="alert alert-error" role="alert"><?= htmlspecialchars($errors['_']) ?></p>
		<?php elseif ($errors !== []): ?>
			<p class="alert alert-error" role="alert">Le formulaire contient des erreurs, corrigez les champs indiqués.</p>
		<?php endif; ?>

		<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">

		<?php
		// Mêmes règles que AuthController::register() (le serveur vérifie en plus l'email unique et la confirmation)
		$field('nom', 'Nom', 'text', 'family-name', true, 'maxlength="100"');
		$field('prenom', 'Prénom', 'text', 'given-name', false, 'maxlength="100"');
		$field('email', 'Email', 'email', 'email', true, 'maxlength="254"');
		$field('password', 'Mot de passe (8 caractères minimum)', 'password', 'new-password', true, 'minlength="8" maxlength="72"');
		$field('password_confirm', 'Confirmer le mot de passe', 'password', 'new-password', true, 'minlength="8" maxlength="72"');
		?>

		<button type="submit" class="btn">Créer mon compte</button>
		<a href="/login" class="inscrire">Déjà un compte ? Se connecter</a>
	</form>
</main>
