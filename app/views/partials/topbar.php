<?php
use app\utils\Auth;
use app\utils\Lang;

$user = $_SESSION['user'];
$name = trim(($user['prenom'] ?? '') . ' ' . $user['nom']);

// Initiales pour l'avatar (ex : Taxi Gestionnaire -> TG)
$initials = '';
foreach (preg_split('/\s+/', $name) as $part) {
	$initials .= mb_strtoupper(mb_substr($part, 0, 1));
}
$initials = mb_substr($initials, 0, 2);

// Page active : même adresse, ou une page en dessous (ex : /clients/3 -> Clients)
$path   = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$link   = function (string $href, string $label) use ($path): string {
	$active = $href === '/' ? $path === '/' : ($path === $href || str_starts_with($path, $href . '/'));

	return '<a href="' . $href . '"' . ($active ? ' class="is-active" aria-current="page"' : '') . '>' . $label . '</a>';
};
?>
<header class="topbar">
	<nav class="menu" aria-label="Menu principal">
		<a href="/" class="brand"><img src="/images/logo.jpeg" alt="" class="brand-logo"><strong>Taxi<span>-</span>brousse</strong></a>
		<?= $link('/', Lang::t('menu.tableau')) ?>
		<?= $link('/clients', Lang::t('menu.clients')) ?>
		<?= $link('/trajets', Lang::t('menu.trajets')) ?>
		<?= $link('/reservations', Lang::t('menu.reservations')) ?>
		<?php if (Auth::can('corbeille')): ?><?= $link('/corbeille', Lang::t('menu.corbeille')) ?><?php endif; ?>
		<?php if (Auth::can('utilisateurs')): ?><?= $link('/admin/utilisateurs', Lang::t('menu.comptes')) ?><?php endif; ?>
		<?php if (Auth::can('journal')): ?><?= $link('/admin/journal', Lang::t('menu.journal')) ?><?php endif; ?>
	</nav>
	<form class="account" method="post" action="/logout">
		<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(\app\utils\Csrf::token()) ?>">
		<a href="/profil" class="user-chip<?= $path === '/profil' ? ' is-active' : '' ?>" title="<?= Lang::t('menu.profil') ?>"<?= $path === '/profil' ? ' aria-current="page"' : '' ?>>
			<span class="avatar" aria-hidden="true"><?= htmlspecialchars($initials) ?></span>
			<span class="user-text">
				<strong><?= htmlspecialchars($name) ?></strong>
				<span class="role role-<?= htmlspecialchars($user['role']) ?>"><?= htmlspecialchars(ucfirst($user['role'])) ?></span>
			</span>
		</a>
		<button type="submit" class="btn btn-inline btn-logout"><?= Lang::t('menu.deconnexion') ?></button>
	</form>
</header>
<?php if (!Auth::verified()): ?>
	<p class="verify-banner" role="status">
		<?= \app\utils\Icon::svg('alert') ?> <strong><?= Lang::t('verif.titre') ?></strong> <?= Lang::t('verif.texte') ?>
		<a href="/profil"><?= Lang::t('verif.lien') ?></a>
	</p>
<?php endif; ?>
