<?php
/**
 * Tableau de bord. Chaque indicateur est un lien vers la liste des réservations
 * avec les mêmes filtres : on peut vérifier que les chiffres sont identiques.
 * Le graphique est un SVG produit en PHP : pas de bibliothèque externe (CSP sans CDN).
 */
use app\models\OrderModel;

$money  = fn (int $n) => number_format($n, 0, ',', ' ') . ' Ar';
$period = ['du' => $from, 'au' => $to];
$link   = fn (array $extra = []) => '/reservations?' . http_build_query($period + $extra);
$fr     = fn (string $d) => (new DateTime($d))->format('d/m/Y');

// ---- Graphique : barres du chiffre d'affaires par jour de départ
$w = 720; $h = 240; $left = 64; $bottom = 28; $top = 12;
$max   = max(1, ...array_column($days, 'montant'));
$step  = 10 ** max(0, (int) floor(log10($max)));          // graduation « ronde »
$scale = (int) (ceil($max / $step) * $step);
$n     = count($days);
$slot  = ($w - $left) / $n;
$barW  = max(2, $slot * 0.7);
$y     = fn (int $v) => $top + ($h - $top - $bottom) * (1 - $v / $scale);
$labelEvery = (int) ceil($n / 10);                        // 10 dates maximum sous l'axe
?>
<main class="container">
	<div class="page-head">
		<h1>Tableau de bord <?php if ($mine): ?><small>(mes réservations)</small><?php endif; ?></h1>
		<?php if (\app\utils\Auth::can('reservations.creer')): ?>
			<a href="/reservations/nouveau" class="btn btn-inline">+ Nouvelle réservation</a>
		<?php endif; ?>
	</div>

	<?php include __DIR__ . '/partials/flash.php'; ?>
	<?php if ($error !== null): ?>
		<p class="alert alert-warning" role="status"><strong>Attention :</strong> <?= htmlspecialchars($error) ?></p>
	<?php endif; ?>

	<form class="filters" method="get" action="/" aria-label="Période">
		<div class="filter">
			<label for="du">Départs du</label>
			<input type="date" id="du" name="du" value="<?= htmlspecialchars($from) ?>" required>
		</div>
		<div class="filter">
			<label for="au">au</label>
			<input type="date" id="au" name="au" value="<?= htmlspecialchars($to) ?>" required>
		</div>
		<button type="submit" class="btn btn-inline">Afficher</button>
		<a class="btn btn-inline btn-secondary" href="/?du=<?= date('Y-m-01') ?>&amp;au=<?= date('Y-m-t') ?>">Ce mois-ci</a>
	</form>

	<section class="stats" aria-label="Indicateurs">
		<a class="stat" href="/reservations?<?= http_build_query(['du' => $today, 'au' => $today]) ?>">
			<span class="stat-label">Départs aujourd'hui</span>
			<strong class="stat-value"><?= $ofToday ?></strong>
			<span class="stat-hint">hors annulées · <?= $fr($today) ?></span>
		</a>
		<a class="stat" href="<?= htmlspecialchars($link()) ?>">
			<span class="stat-label">Réservations de la période</span>
			<strong class="stat-value"><?= $summary['reservations'] ?></strong>
			<span class="stat-hint">tous statuts</span>
		</a>
		<a class="stat" href="<?= htmlspecialchars($link()) ?>">
			<span class="stat-label">Chiffre d'affaires</span>
			<strong class="stat-value"><?= $money($summary['chiffre_affaires']) ?></strong>
			<span class="stat-hint">hors annulées</span>
		</a>
		<a class="stat" href="<?= htmlspecialchars($link(['statut' => OrderModel::EN_ATTENTE])) ?>">
			<span class="stat-label">En attente</span>
			<strong class="stat-value"><?= $summary['en_attente'] ?></strong>
			<span class="stat-hint">à confirmer</span>
		</a>
	</section>

	<section class="card chart-card">
		<h2>Chiffre d'affaires par jour de départ</h2>
		<p class="hint">Du <?= $fr($from) ?> au <?= $fr($to) ?>, réservations annulées exclues.</p>

		<?php if ($summary['chiffre_affaires'] === 0): ?>
			<p class="empty">Aucune réservation sur cette période. Choisissez d'autres dates.</p>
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
				<summary>Voir les chiffres en tableau</summary>
				<table class="table">
					<thead><tr><th>Jour de départ</th><th class="num">Réservations</th><th class="num">Montant</th></tr></thead>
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
