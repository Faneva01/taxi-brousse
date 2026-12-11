<?php use app\utils\Lang; $user = $_SESSION['user']; ?>
<header class="topbar">
	<nav class="menu">
		<a href="/" class="brand"><strong>Taxi<span>-</span>brousse</strong></a>
		<a href="/"><?= Lang::t('menu.tableau') ?></a>
		<a href="/clients"><?= Lang::t('menu.clients') ?></a>
		<a href="/trajets"><?= Lang::t('menu.trajets') ?></a>
		<a href="/reservations"><?= Lang::t('menu.reservations') ?></a>
		<?php if (\app\utils\Auth::can('corbeille')): ?><a href="/corbeille"><?= Lang::t('menu.corbeille') ?></a><?php endif; ?>
		<?php if (\app\utils\Auth::can('utilisateurs')): ?><a href="/admin/utilisateurs"><?= Lang::t('menu.comptes') ?></a><?php endif; ?>
		<?php if (\app\utils\Auth::can('journal')): ?><a href="/admin/journal"><?= Lang::t('menu.journal') ?></a><?php endif; ?>
	</nav>
	<form method="post" action="/logout">
		<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(\app\utils\Csrf::token()) ?>">
		<a href="/profil" title="<?= Lang::t('menu.profil') ?>"><?= htmlspecialchars(trim(($user['prenom'] ?? '') . ' ' . $user['nom'])) ?></a> <span>(<?= htmlspecialchars($user['role']) ?>)</span>
		<button type="submit" class="btn btn-link"><?= Lang::t('menu.deconnexion') ?></button>
	</form>
</header>
<?php if (!\app\utils\Auth::verified()): ?>
	<p class="verify-banner" role="status">
		<span aria-hidden="true">⚠</span> <strong><?= Lang::t('verif.titre') ?></strong> <?= Lang::t('verif.texte') ?>
		<a href="/profil"><?= Lang::t('verif.lien') ?></a>
	</p>
<?php endif; ?>
