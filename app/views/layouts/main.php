<!DOCTYPE html>
<html lang="<?= \app\utils\Lang::current() ?>">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?= htmlspecialchars($title ?? 'Taxi-brousse') ?> · Taxi-brousse</title>
	<link rel="stylesheet" href="/css/style.css">
	<script src="/js/app.js" nonce="<?= htmlspecialchars((string) Flight::get('csp_nonce')) ?>" defer></script>
</head>
<body>
	<?php if (isset($_SESSION['user'])) include __DIR__ . '/../partials/topbar.php'; ?>
	<?= $content ?>
</body>
</html>
