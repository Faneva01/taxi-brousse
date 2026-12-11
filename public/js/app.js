/**
 * Envoi des formulaires POST :
 * 1. on teste le réseau (/ping) ;
 * 2. réseau absent : message, saisie gardée, bouton « Réessayer » ;
 * 3. réseau présent : envoi normal, bouton bloqué (pas de double clic).
 */
(function () {
	var PING_TIMEOUT = 5000;   // ms

	/** Vrai si le serveur répond. */
	function ping() {
		if (!navigator.onLine) {
			return Promise.resolve(false);
		}
		var controller = new AbortController();
		var timer = setTimeout(function () { controller.abort(); }, PING_TIMEOUT);

		return fetch('/ping', { cache: 'no-store', signal: controller.signal })
			.then(function (response) { return response.ok; })
			.catch(function () { return false; })
			.finally(function () { clearTimeout(timer); });
	}

	function setLoading(form, on) {
		var button = form.querySelector('button[type="submit"]');
		if (on) {
			form.dataset.sending = '1';
			form.setAttribute('aria-busy', 'true');
		} else {
			delete form.dataset.sending;
			form.removeAttribute('aria-busy');
		}
		if (!button) {
			return;
		}
		if (on && form.dataset.loading) {
			button.dataset.label = button.textContent;
			button.textContent = form.dataset.loading;
			button.classList.add('is-loading');
		} else if (!on && button.classList.contains('is-loading')) {
			button.textContent = button.dataset.label;
			button.classList.remove('is-loading');
		}
		button.disabled = on;
	}

	function showError(form) {
		if (form.querySelector('.net-error')) {
			form.querySelector('.net-error [data-retry]').focus();
			return;
		}
		var template = document.getElementById('net-error-template');
		form.insertAdjacentHTML('afterbegin', template.innerHTML);
		form.querySelector('.net-error [data-retry]').focus();
	}

	function hideError(form) {
		var box = form.querySelector('.net-error');
		if (box) {
			box.remove();
		}
	}

	function trySend(form) {
		setLoading(form, true);
		ping().then(function (ok) {
			if (!ok) {
				setLoading(form, false);
				showError(form);
				return;
			}
			hideError(form);
			form.submit();   // envoi réel (sans repasser par l'événement submit)
		});
	}

	document.addEventListener('submit', function (event) {
		var form = event.target;
		if (form.method.toLowerCase() !== 'post') {
			return;
		}
		event.preventDefault();
		if (form.dataset.sending === '1') {
			return;   // double clic pendant l'envoi
		}
		trySend(form);
	});

	document.addEventListener('click', function (event) {
		var button = event.target.closest('[data-retry]');
		if (button) {
			trySend(button.closest('form'));
		}
	});

	// Retour arrière : débloquer le bouton
	window.addEventListener('pageshow', function () {
		document.querySelectorAll('form[data-sending="1"]').forEach(function (form) {
			setLoading(form, false);
		});
	});

	// Bandeau en ligne / hors ligne
	function updateBanner() {
		var banner = document.getElementById('offline-banner');
		if (banner) {
			banner.hidden = navigator.onLine;
		}
	}
	window.addEventListener('online', updateBanner);
	window.addEventListener('offline', updateBanner);
	document.addEventListener('DOMContentLoaded', updateBanner);
})();

/** Recherche lancée 300 ms après la dernière frappe. */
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

	// Remettre le curseur dans la recherche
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
