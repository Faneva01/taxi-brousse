<?php
/** Champ avec son message d'erreur éventuel. */
$field = function (array $errors, string $name, string $label, string $type, string $value, string $extra = ''): void {
	$error = $errors[$name] ?? null;
	?>
	<label for="<?= $name ?>"><?= $label ?></label>
	<input type="<?= $type ?>" id="<?= $name ?>" name="<?= $name ?>" value="<?= htmlspecialchars($value) ?>" <?= $extra ?>
		<?= $error ? 'aria-invalid="true" aria-describedby="' . $name . '-error"' : '' ?>>
	<?php if ($error !== null): ?>
		<small class="field-error" id="<?= $name ?>-error"><?= htmlspecialchars($error) ?></small>
	<?php endif;
};
$formError = function (array $errors): void {
	if (isset($errors['_'])) {
		echo '<p class="alert alert-error" role="alert">' . htmlspecialchars($errors['_']) . '</p>';
	} elseif ($errors !== []) {
		echo '<p class="alert alert-error" role="alert">Le formulaire contient des erreurs, corrigez les champs indiqués.</p>';
	}
};
?>
<main class="container">
	<?php $crumbs = ['Mon profil' => null]; include __DIR__ . '/../partials/breadcrumb.php'; ?>

	<h1>Mon profil</h1>
	<?php include __DIR__ . '/../partials/flash.php'; ?>

	<?php /* État de l'email */ ?>
	<?php if ($user['email_verified_at'] === null || $pendingEmail !== null): ?>
		<div class="alert alert-warning verify-box" role="status">
			<p>
				<span aria-hidden="true">⚠</span> <strong>Attention :</strong>
				<?php if ($pendingEmail !== null): ?>
					changement d'adresse en attente vers <strong><?= htmlspecialchars($pendingEmail) ?></strong>.
					Cliquez sur le lien envoyé à cette adresse. En attendant, votre adresse reste <?= htmlspecialchars($user['email']) ?>.
				<?php else: ?>
					votre adresse <?= htmlspecialchars($user['email']) ?> n'est pas encore vérifiée.
					Vous pouvez consulter les données, mais pas créer ni modifier.
				<?php endif; ?>
			</p>
			<div class="verify-actions">
				<form method="post" action="/profil/verification" data-loading="Envoi…">
					<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
					<button type="submit" class="btn btn-inline">Renvoyer le lien</button>
				</form>
				<?php if ($pendingEmail !== null): ?>
					<form method="post" action="/profil/email/annuler">
						<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
						<button type="submit" class="btn btn-inline btn-secondary">Annuler le changement</button>
					</form>
				<?php endif; ?>
			</div>
		</div>
	<?php endif; ?>

	<div class="profile-grid">
		<form class="card" method="post" action="/profil" data-loading="Enregistrement…">
			<h2>Informations</h2>
			<p class="hint">Rôle : <strong><?= htmlspecialchars($user['role']) ?></strong> (modifiable uniquement par un administrateur).</p>
			<?php $formError($profileErrors); ?>
			<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
			<?php
			$field($profileErrors, 'nom', 'Nom *', 'text', $profile['nom'], 'required maxlength="100" autocomplete="family-name"');
			$field($profileErrors, 'prenom', 'Prénom', 'text', (string) $profile['prenom'], 'maxlength="100" autocomplete="given-name"');
			$field($profileErrors, 'email', 'Email *', 'email', $profile['email'], 'required maxlength="254" autocomplete="email"');
			$field($profileErrors, 'current_password', "Mot de passe actuel (seulement si vous changez d'email)", 'password', '', 'autocomplete="current-password"');
			?>
			<small class="hint">Une nouvelle adresse doit être confirmée par le lien envoyé à cette adresse avant de remplacer l'actuelle.</small>
			<?php
			?>
			<button type="submit" class="btn">Enregistrer</button>
		</form>

		<form class="card" method="post" action="/profil/mot-de-passe" data-loading="Modification…">
			<h2>Mot de passe</h2>
			<?php $formError($passwordErrors); ?>
			<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
			<?php
			$field($passwordErrors, 'old_password', 'Mot de passe actuel *', 'password', '', 'required autocomplete="current-password"');
			$field($passwordErrors, 'new_password', 'Nouveau mot de passe * (8 caractères minimum)', 'password', '', 'required minlength="8" maxlength="72" autocomplete="new-password"');
			$field($passwordErrors, 'new_password_confirm', 'Confirmer le nouveau mot de passe *', 'password', '', 'required minlength="8" maxlength="72" autocomplete="new-password"');
			?>
			<button type="submit" class="btn">Changer le mot de passe</button>
		</form>
	</div>
</main>
