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

/**
 * Recherche avec délai de déclenchement : la liste se recharge 300 ms après la dernière frappe
 * (pas une requête à chaque lettre). Les filtres (listes déroulantes, dates) s'appliquent dès qu'on les change.
 */
(function () {
	var DELAY = 300;
	var timer = null;

	document.addEventListener('input', function (event) {
		var input = event.target;
		if (!input.matches('input[data-search]')) {
			return;
		}
		clearTimeout(timer);
		timer = setTimeout(function () {
			sessionStorage.setItem('refocus', input.id);
			input.form.requestSubmit();
		}, DELAY);
	});

	document.addEventListener('change', function (event) {
		if (event.target.matches('[data-autosubmit]')) {
			event.target.form.requestSubmit();
		}
	});

	// Après le rechargement, on remet le curseur à la fin du champ de recherche pour continuer à taper
	document.addEventListener('DOMContentLoaded', function () {
		var id = sessionStorage.getItem('refocus');
		sessionStorage.removeItem('refocus');
		var input = id ? document.getElementById(id) : null;
		if (input) {
			input.focus();
			input.setSelectionRange(input.value.length, input.value.length);
		}
	});
})();

/** Formulaire de réservation : bouton « Ajouter une ligne » (copie du modèle <template>). */
document.addEventListener('click', function (event) {
	var button = event.target.closest('[data-add-line]');
	if (!button) {
		return;
	}
	var container = document.getElementById('order-lines');
	var template = document.getElementById('order-line-template');
	var count = container.querySelectorAll('[data-line]').length;
	if (count >= Number(container.dataset.max)) {
		button.disabled = true;
		button.textContent = 'Nombre maximum de lignes atteint';
		return;
	}
	var html = template.innerHTML.split('__INDEX__').join(String(count));
	container.insertAdjacentHTML('beforeend', html);
	container.lastElementChild.querySelector('select').focus();
});
