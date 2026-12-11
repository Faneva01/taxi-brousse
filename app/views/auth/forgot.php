<main class="auth">
	<form class="card" method="post" action="/mot-de-passe-oublie" data-loading="Envoi…">
		<h1>Mot de passe oublié</h1>
		<p class="subtitle">Indiquez l'email de votre compte. Nous vous enverrons un lien pour choisir un nouveau mot de passe.</p>

		<?php include __DIR__ . '/../partials/flash.php'; ?>

		<?php if (!empty($error)): ?>
			<p class="alert alert-error" role="alert"><strong>Erreur :</strong> <?= htmlspecialchars($error) ?></p>
		<?php endif; ?>

		<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">

		<label for="email">Email</label>
		<input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>"
			autocomplete="email" required maxlength="254" autofocus
			<?= $fieldError ? 'aria-invalid="true" aria-describedby="email-error"' : '' ?>>
		<?php if ($fieldError): ?>
			<small class="field-error" id="email-error"><?= htmlspecialchars($fieldError) ?></small>
		<?php endif; ?>

		<button type="submit" class="btn">Envoyer le lien</button>
		<a href="/login" class="inscrire">Retour à la connexion</a>
	</form>
</main>
