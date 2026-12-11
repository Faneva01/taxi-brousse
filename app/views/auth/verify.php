<main class="auth">
	<div class="card">
		<h1>Lien non valable</h1>
		<p class="alert alert-error" role="alert"><strong>Erreur :</strong> <?= htmlspecialchars($message) ?></p>
		<a href="<?= isset($_SESSION['user']) ? '/profil' : '/login' ?>" class="btn btn-inline">
			<?= isset($_SESSION['user']) ? 'Aller à mon profil' : 'Se connecter' ?>
		</a>
	</div>
</main>
