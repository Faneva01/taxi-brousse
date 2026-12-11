<?php
/**
 * Page d'erreur 500 affichée par Tracy en mode production.
 * Page autonome (sans layout) : elle doit s'afficher même si le reste de l'application a planté.
 * Aucun détail technique : l'erreur complète est enregistrée dans app/log/.
 */
http_response_code(500);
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
