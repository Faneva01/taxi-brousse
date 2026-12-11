/**
 * Indicateur de chargement + protection contre le double envoi.
 * Sur un <form data-loading="Texte…">, le bouton est désactivé dès l'envoi
 * et affiche le texte donné avec une petite animation.
 */
document.addEventListener('submit', function (event) {
	var form = event.target;
	if (!form.matches('form[data-loading]')) {
		return;
	}

	// Deuxième clic pendant l'envoi : on bloque
	if (form.dataset.sending === '1') {
		event.preventDefault();
		return;
	}
	form.dataset.sending = '1';
	form.setAttribute('aria-busy', 'true');

	var button = form.querySelector('button[type="submit"]');
	if (button) {
		button.dataset.label = button.textContent;
		button.textContent = form.dataset.loading;
		button.classList.add('is-loading');
		button.disabled = true;
	}
});

// Retour arrière du navigateur : la page peut revenir depuis le cache avec le bouton encore bloqué
window.addEventListener('pageshow', function () {
	document.querySelectorAll('form[data-sending="1"]').forEach(function (form) {
		delete form.dataset.sending;
		form.removeAttribute('aria-busy');
		var button = form.querySelector('button.is-loading');
		if (button) {
			button.textContent = button.dataset.label;
			button.classList.remove('is-loading');
			button.disabled = false;
		}
	});
});
