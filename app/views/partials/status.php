<?php
/** Badge de statut : texte + couleur (la couleur seule ne suffit pas). Variable : $statusId */
$statusClass = [1 => 'pending', 2 => 'confirmed', 3 => 'cancelled', 4 => 'done'][(int) $statusId] ?? 'pending';
?>
<span class="badge badge-<?= $statusClass ?>"><?= htmlspecialchars(\app\models\OrderModel::LABELS[(int) $statusId] ?? '?') ?></span>
