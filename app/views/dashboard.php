<?php
/** Tableau de bord : indicateurs et graphique SVG. */
use app\models\OrderModel;
use app\utils\Lang;

$money  = fn (int $n) => number_format($n, 0, ',', ' ') . ' Ar';
$period = ['du' => $from, 'au' => $to];
$link   = fn (array $extra = []) => '/reservations?' . http_build_query($period + $extra);
$fr     = fn (string $d) => (new DateTime($d))->format('d/m/Y');

// Graphique en barres
$w = 720; $h = 240; $left = 64; $bottom = 28; $top = 12;
$max   = max(1, ...array_column($days, 'montant'));
$step  = 10 ** max(0, (int) floor(log10($max)));
$scale = (int) (ceil($max / $step) * $step);
$n     = count($days);
$slot  = ($w - $left) / $n;
$barW  = max(2, $slot * 0.7);
$y     = fn (int $v) => $top + ($h - $top - $bottom) * (1 - $v / $scale);
$labelEvery = (int) ceil($n / 10);                        // 10 dates max
?>
<main class="container">
	<?php /* Bannière : la photo remplit tout le bloc */ ?>
	<div class="hero">
		<img src="/images/dashboard.jpeg" alt="" class="hero-img">
		<div class="hero-content">
			<h1><?= Lang::t('menu.tableau') ?> <?php if ($mine): ?><small><?= Lang::t('tb.mes') ?></small><?php endif; ?></h1>
			<?php if (\app\utils\Auth::can('reservations.creer')): ?>
				<a href="/reservations/nouveau" class="btn btn-inline"><?= Lang::t('tb.nouvelle') ?></a>
			<?php endif; ?>
		</div>
	</div>

	<?php include __DIR__ . '/partials/flash.php'; ?>
	<?php if ($error !== null): ?>
		<p class="alert alert-warning" role="status"><strong>Attention :</strong> <?= htmlspecialchars($error) ?></p>
	<?php endif; ?>

	<?php if ($late > 0 || $lowStock !== []): ?>
		<section class="alerts" aria-label="Alertes">
			<h2 class="visually-hidden"><?= Lang::t('alerte.titre') ?></h2>
			<?php if ($late > 0): ?>
				<p class="alert alert-danger">
					<span class="alert-icon"><?= \app\utils\Icon::svg('clock') ?></span>
					<span><strong><?= Lang::t('alerte.retard') ?></strong> <?= $late > 1 ? Lang::t('alerte.retard.plus', $late) : Lang::t('alerte.retard.un') ?>
					<a href="/reservations?retard=1"><?= Lang::t('alerte.voir_liste') ?></a></span>
				</p>
			<?php endif; ?>
			<?php foreach ($lowStock as $s): $day = substr($s['date_depart'], 0, 10); $left = (int) $s['restantes']; ?>
				<p class="alert alert-warning">
					<span class="alert-icon"><?= \app\utils\Icon::svg('alert') ?></span>
					<span><strong><?= Lang::t('alerte.stock') ?></strong> <?= htmlspecialchars($s['ville_depart'] . ' → ' . $s['ville_arrivee']) ?>
					(<?= htmlspecialchars($s['code']) ?>), <?= Lang::t('alerte.depart', (new DateTime($s['date_depart']))->format('d/m H:i')) ?> :
					<?= $left <= 0 ? Lang::t('alerte.complet') : ($left === 1 ? Lang::t('alerte.place') : Lang::t('alerte.places', $left)) ?>.
					<a href="/reservations?<?= htmlspecialchars(http_build_query(['trajet' => $s['id'], 'du' => $day, 'au' => $day])) ?>"><?= Lang::t('alerte.voir_resa') ?></a></span>
				</p>
			<?php endforeach; ?>
		</section>
	<?php endif; ?>

	<form class="filters" method="get" action="/" aria-label="Période">
		<div class="filter">
			<label for="du"><?= Lang::t('tb.du') ?></label>
			<input type="date" id="du" name="du" value="<?= htmlspecialchars($from) ?>" required>
		</div>
		<div class="filter">
			<label for="au"><?= Lang::t('tb.au') ?></label>
			<input type="date" id="au" name="au" value="<?= htmlspecialchars($to) ?>" required>
		</div>
		<button type="submit" class="btn btn-inline"><?= Lang::t('tb.afficher') ?></button>
		<a class="btn btn-inline btn-secondary" href="/?du=<?= date('Y-m-01') ?>&amp;au=<?= date('Y-m-t') ?>"><?= Lang::t('tb.mois') ?></a>
	</form>

	<section class="stats" aria-label="Indicateurs">
		<a class="stat" href="/reservations?<?= http_build_query(['du' => $today, 'au' => $today]) ?>">
			<span class="stat-label"><?= Lang::t('tb.aujourdhui') ?></span>
			<strong class="stat-value"><?= $ofToday ?></strong>
			<span class="stat-hint"><?= Lang::t('tb.hors_annul') ?> · <?= $fr($today) ?></span>
		</a>
		<a class="stat" href="<?= htmlspecialchars($link()) ?>">
			<span class="stat-label"><?= Lang::t('tb.periode') ?></span>
			<strong class="stat-value"><?= $summary['reservations'] ?></strong>
			<span class="stat-hint"><?= Lang::t('tb.tous_statuts') ?></span>
		</a>
		<a class="stat" href="<?= htmlspecialchars($link()) ?>">
			<span class="stat-label"><?= Lang::t('tb.ca') ?></span>
			<strong class="stat-value"><?= $money($summary['chiffre_affaires']) ?></strong>
			<span class="stat-hint"><?= Lang::t('tb.hors_annul') ?></span>
		</a>
		<a class="stat" href="<?= htmlspecialchars($link(['statut' => OrderModel::EN_ATTENTE])) ?>">
			<span class="stat-label"><?= Lang::t('tb.attente') ?></span>
			<strong class="stat-value"><?= $summary['en_attente'] ?></strong>
			<span class="stat-hint"><?= Lang::t('tb.a_confirmer') ?></span>
		</a>
	</section>

	<section class="card chart-card">
		<h2><?= Lang::t('tb.graphique') ?></h2>
		<p class="hint"><?= Lang::t('tb.graph_aide', $fr($from), $fr($to)) ?></p>

		<?php if ($summary['chiffre_affaires'] === 0): ?>
			<p class="empty"><?= Lang::t('tb.vide') ?></p>
		<?php else: ?>
			<svg class="chart" viewBox="0 0 <?= $w ?> <?= $h ?>" role="img"
				aria-label="Barres du chiffre d'affaires par jour, maximum <?= $money($max) ?>. Détail dans le tableau ci-dessous.">
				<?php for ($i = 0; $i <= 4; $i++): $v = (int) ($scale * $i / 4); ?>
					<line class="chart-grid" x1="<?= $left ?>" x2="<?= $w ?>" y1="<?= $y($v) ?>" y2="<?= $y($v) ?>"/>
					<text class="chart-axis" x="<?= $left - 6 ?>" y="<?= $y($v) + 4 ?>" text-anchor="end"><?= $v >= 1000 ? number_format($v / 1000, 0, ',', ' ') . ' k' : $v ?></text>
				<?php endfor; ?>
				<?php $i = 0; foreach ($days as $day => $d): $x = $left + $i * $slot + ($slot - $barW) / 2; ?>
					<?php if ($d['montant'] > 0): ?>
						<rect class="chart-bar" x="<?= round($x, 1) ?>" y="<?= round($y($d['montant']), 1) ?>"
							width="<?= round($barW, 1) ?>" height="<?= round($h - $bottom - $y($d['montant']), 1) ?>">
							<title><?= $fr($day) ?> : <?= $money($d['montant']) ?> (<?= $d['reservations'] ?> réservation<?= $d['reservations'] > 1 ? 's' : '' ?>)</title>
						</rect>
					<?php endif; ?>
					<?php if ($i % $labelEvery === 0): ?>
						<text class="chart-axis" x="<?= round($x + $barW / 2, 1) ?>" y="<?= $h - 8 ?>" text-anchor="middle"><?= (new DateTime($day))->format('d/m') ?></text>
					<?php endif; ?>
				<?php $i++; endforeach; ?>
			</svg>

			<details>
				<summary><?= Lang::t('tb.tableau') ?></summary>
				<table class="table">
					<thead><tr><th><?= Lang::t('tb.jour') ?></th><th class="num"><?= Lang::t('menu.reservations') ?></th><th class="num"><?= Lang::t('tb.montant') ?></th></tr></thead>
					<tbody>
						<?php foreach ($days as $day => $d): if ($d['reservations'] === 0) continue; ?>
							<tr><td><?= $fr($day) ?></td><td class="num"><?= $d['reservations'] ?></td><td class="num"><?= $money($d['montant']) ?></td></tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</details>
		<?php endif; ?>
	</section>
</main>
