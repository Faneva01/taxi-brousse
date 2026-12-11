<?php $user = $_SESSION['user']; ?>
<header class="topbar">
	<nav class="menu">
		<a href="/" class="brand"><strong>Taxi<span>-</span>brousse</strong></a>
		<a href="/">Tableau de bord</a>
		<a href="/clients">Clients</a>
		<a href="/trajets">Trajets</a>
		<a href="/reservations">Réservations</a>
		<?php if (\app\utils\Auth::can('corbeille')): ?><a href="/corbeille">Corbeille</a><?php endif; ?>
		<?php if (\app\utils\Auth::can('utilisateurs')): ?><a href="/admin/utilisateurs">Comptes</a><?php endif; ?>
		<?php if (\app\utils\Auth::can('journal')): ?><a href="/admin/journal">Journal</a><?php endif; ?>
	</nav>
	<form method="post" action="/logout">
		<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(\app\utils\Csrf::token()) ?>">
		<a href="/profil" title="Mon profil"><?= htmlspecialchars(trim(($user['prenom'] ?? '') . ' ' . $user['nom'])) ?></a> <span>(<?= htmlspecialchars($user['role']) ?>)</span>
		<button type="submit" class="btn btn-link">Déconnexion</button>
	</form>
</header>
<?php if (!\app\utils\Auth::verified()): ?>
	<p class="verify-banner" role="status">
		<span aria-hidden="true">⚠</span> <strong>Adresse e-mail non vérifiée :</strong> consultation seulement.
		<a href="/profil">Vérifier mon adresse</a>
	</p>
<?php endif; ?>
