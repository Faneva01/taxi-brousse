<?php
/** Page d'erreur 500, sans détail technique. */
http_response_code(500);
if (str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/api')) {
	header('Content-Type: application/json');
	echo json_encode(['erreur' => 'Erreur interne']);
	return;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Erreur · Taxi-brousse</title>
	<link rel="stylesheet" href="/css/style.css">
</head>
<body>
	<main class="container">
		<div class="empty">
			<h1>Une erreur est survenue</h1>
			<p>L'opération n'a pas pu aboutir. Réessayez dans un instant ; si le problème continue, prévenez un administrateur.</p>
			<a href="/" class="btn btn-inline">Retour à l'accueil</a>
		</div>
	</main>
</body>
</html>
