<?php

/**
 * Initialise la base SQLite : exécute les migrations puis les seeds (ordre alphabétique).
 *
 * Usage :
 *   php db/init.php          # crée / met à jour la base
 *   php db/init.php --fresh  # supprime la base et la recrée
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

foreach (['Migrations', 'Seeds'] as $folder) {
	$files = glob(__DIR__ . $ds . $folder . $ds . '*.sql');
	sort($files);
	foreach ($files as $file) {
		$pdo->exec(file_get_contents($file));
		echo "[$folder] " . basename($file) . " OK\n";
	}
}

echo "Base prête : $dbFile\n";
