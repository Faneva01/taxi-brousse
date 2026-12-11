<main class="container">
	<?php $crumbs = ['Comptes' => null]; include __DIR__ . '/../partials/breadcrumb.php'; ?>

	<div class="page-head">
		<h1>Comptes <small>(<?= count($users) ?>)</small></h1>
		<a href="/admin/journal?action=utilisateur.role" class="btn btn-inline btn-secondary">Historique des rôles</a>
	</div>

	<?php include __DIR__ . '/../partials/flash.php'; ?>

	<table class="table">
		<thead>
			<tr><th>Nom</th><th>Email</th><th>Adresse</th><th>Rôle</th></tr>
		</thead>
		<tbody>
			<?php foreach ($users as $u): ?>
				<tr>
					<td><?= htmlspecialchars(trim($u['nom'] . ' ' . $u['prenom'])) ?></td>
					<td><?= htmlspecialchars($u['email']) ?></td>
					<td>
						<?php if ($u['email_verified_at'] !== null): ?>
							<span class="badge badge-confirmed"><?= \app\utils\Icon::svg('check') ?> Vérifiée</span>
						<?php else: ?>
							<span class="badge badge-pending">Non vérifiée</span>
						<?php endif; ?>
					</td>
					<td>
						<?php if ((int) $u['id'] === $me): ?>
							<?= htmlspecialchars($u['role']) ?> <small>(vous)</small>
						<?php else: ?>
							<form method="post" action="/admin/utilisateurs/<?= (int) $u['id'] ?>/role" class="role-form" data-loading="…">
								<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
								<label for="role-<?= (int) $u['id'] ?>" class="visually-hidden">Rôle de <?= htmlspecialchars($u['email']) ?></label>
								<select id="role-<?= (int) $u['id'] ?>" name="id_role">
									<?php foreach ($roles as $id => $label): ?>
										<option value="<?= $id ?>" <?= $id === (int) $u['id_role'] ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
									<?php endforeach; ?>
								</select>
								<button type="submit" class="btn btn-inline btn-secondary">Changer</button>
							</form>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
</main>
