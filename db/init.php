<?php

/**
 * Crée la base : migrations puis seeds.
 * php db/init.php [--fresh]
 */

$ds     = DIRECTORY_SEPARATOR;
$dbFile = __DIR__ . $ds . 'taxi_brousse.sqlite';

if (in_array('--fresh', $argv ?? [], true) && file_exists($dbFile)) {
	unlink($dbFile);
	echo "Base supprimée.\n";
}

$pdo = new PDO('sqlite:' . $dbFile, null, null, [
	PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);
$pdo->exec('PRAGMA foreign_keys = ON');

// Une migration déjà appliquée n'est pas relancée
$pdo->exec('CREATE TABLE IF NOT EXISTS migrations (fichier TEXT PRIMARY KEY, applied_at TEXT NOT NULL DEFAULT (datetime(\'now\')))');
$done = $pdo->query('SELECT fichier FROM migrations')->fetchAll(PDO::FETCH_COLUMN);

foreach (['Migrations', 'Seeds'] as $folder) {
	$files = glob(__DIR__ . $ds . $folder . $ds . '*.sql');
	sort($files);
	foreach ($files as $file) {
		$name = basename($file);
		if ($folder === 'Migrations' && in_array($name, $done, true)) {
			continue;
		}

		$pdo->beginTransaction();
		$pdo->exec(file_get_contents($file));
		if ($folder === 'Migrations') {
			$pdo->prepare('INSERT INTO migrations (fichier) VALUES (?)')->execute([$name]);
		}
		$pdo->commit();
		echo "[$folder] $name OK\n";
	}
}

echo "Base prête : $dbFile\n";
