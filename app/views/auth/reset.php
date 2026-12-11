<main class="auth">
	<?php if ($state !== 'valid'): ?>
		<div class="card">
			<h1>Lien non valable</h1>
			<p class="alert alert-error" role="alert"><strong>Erreur :</strong> <?= htmlspecialchars($message) ?></p>
			<a href="/mot-de-passe-oublie" class="btn btn-inline">Faire une nouvelle demande</a>
			<a href="/login" class="inscrire">Retour à la connexion</a>
		</div>
	<?php else: ?>
		<form class="card" method="post" action="/reinitialiser" data-loading="Enregistrement…">
			<h1>Nouveau mot de passe</h1>
			<p class="subtitle">Choisissez un mot de passe d'au moins 8 caractères.</p>

			<?php if (isset($errors['_'])): ?>
				<p class="alert alert-error" role="alert"><strong>Erreur :</strong> <?= htmlspecialchars($errors['_']) ?></p>
			<?php endif; ?>

			<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
			<input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

			<?php foreach (['password' => 'Nouveau mot de passe', 'password_confirm' => 'Confirmer le mot de passe'] as $name => $label): ?>
				<label for="<?= $name ?>"><?= $label ?></label>
				<input type="password" id="<?= $name ?>" name="<?= $name ?>" autocomplete="new-password"
					required minlength="8" maxlength="72"
					<?= isset($errors[$name]) ? 'aria-invalid="true" aria-describedby="' . $name . '-error"' : '' ?>>
				<?php if (isset($errors[$name])): ?>
					<small class="field-error" id="<?= $name ?>-error"><?= htmlspecialchars($errors[$name]) ?></small>
				<?php endif; ?>
			<?php endforeach; ?>

			<button type="submit" class="btn">Enregistrer le mot de passe</button>
		</form>
	<?php endif; ?>
</main>
