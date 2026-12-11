<main class="container">
	<div class="empty">
		<h1>Page introuvable</h1>
		<p>L'adresse demandée n'existe pas, ou l'élément a été supprimé.</p>
		<a href="<?= isset($_SESSION['user']) ? '/' : '/login' ?>" class="btn btn-inline">Retour à l'accueil</a>
	</div>
</main>
