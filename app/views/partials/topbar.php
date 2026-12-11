<?php $user = $_SESSION['user']; ?>
<header class="topbar">
	<nav class="menu">
		<a href="/" class="brand"><strong>Taxi<span>-</span>brousse</strong></a>
		<a href="/">Tableau de bord</a>
		<a href="/clients">Clients</a>
		<a href="/trajets">Trajets</a>
		<a href="/reservations">Réservations</a>
		<?php if (\app\utils\Auth::can('corbeille')): ?><a href="/corbeille">Corbeille</a><?php endif; ?>
	</nav>
	<form method="post" action="/logout">
		<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(\app\utils\Csrf::token()) ?>">
		<a href="/profil" title="Mon profil"><?= htmlspecialchars(trim(($user['prenom'] ?? '') . ' ' . $user['nom'])) ?></a> <span>(<?= htmlspecialchars($user['role']) ?>)</span>
		<button type="submit" class="btn btn-link">Déconnexion</button>
	</form>
</header>
