<main class="auth">
	<form class="card" method="post" action="/login" data-loading="Connexion…">
		<h1>Taxi-brousse</h1>
		<p class="subtitle">Connectez-vous pour continuer</p>

		<?php include __DIR__ . '/../partials/flash.php'; ?>

		<?php if (!empty($error)): ?>
			<p class="alert alert-error" role="alert"><?= htmlspecialchars($error) ?></p>
		<?php endif; ?>

		<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">

		<label for="email">Email</label>
		<input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>"
			autocomplete="email" required autofocus>

		<label for="password">Mot de passe</label>
		<input type="password" id="password" name="password"
			autocomplete="current-password" required>

		<a href="/mot-de-passe-oublie" class="forgot">Mot de passe oublié ?</a>

		<button type="submit" class="btn">Se connecter</button>
		<a href="/inscription" class="inscrire">Pas encore de compte ? S'inscrire</a>
	</form>
</main>
