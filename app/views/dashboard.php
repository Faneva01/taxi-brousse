<header class="topbar">
	<strong>Taxi-brousse</strong>
	<form method="post" action="/logout">
		<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
		<span><?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?> (<?= htmlspecialchars($user['role']) ?>)</span>
		<button type="submit" class="btn btn-link">Déconnexion</button>
	</form>
</header>

<main class="container">
	<h1>Tableau de bord</h1>
	<p>Bienvenue, <?= htmlspecialchars($user['prenom']) ?>.</p>
</main>
