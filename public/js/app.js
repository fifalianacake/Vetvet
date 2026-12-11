document.addEventListener('submit', function (event) {
	var message = event.target.dataset.confirmer;
	if (message && !window.confirm(message)) {
		event.preventDefault();
	}
});

document.addEventListener('click', function (event) {
	if (event.target.closest('[data-imprimer]')) {
		window.print();
	}
});

function formaterAriary(montant) {
	return Math.round(montant).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + ' Ar';
}

function calculerTotalCommande(tableau) {
	var total = 0;
	tableau.querySelectorAll('tr').forEach(function (ligne) {
		var produit = ligne.querySelector('select');
		var quantite = ligne.querySelector('input[type="number"]');
		if (!produit || !quantite) {
			return; // ligne d'en-tête
		}
		var option = produit.options[produit.selectedIndex];
		var pu = parseFloat(option ? option.dataset.pu : '');
		var qty = parseInt(quantite.value, 10);
		if (!isNaN(pu) && !isNaN(qty) && qty > 0) {
			total += pu * qty;
		}
	});
	return total;
}

document.addEventListener('DOMContentLoaded', function () {
	var tableau = document.querySelector('[data-lignes-commande]');
	var affichage = document.querySelector('[data-total-commande]');
	if (!tableau || !affichage) {
		return;
	}
	function mettreAJour() {
		affichage.textContent = formaterAriary(calculerTotalCommande(tableau));
	}
	tableau.addEventListener('input', mettreAJour);
	tableau.addEventListener('change', mettreAJour);
	affichage.closest('.total-commande').hidden = false;
	mettreAJour(); // lignes déjà remplies (réaffichage après « Ajouter une ligne » ou erreur)
});

document.addEventListener('DOMContentLoaded', function () {
	var DELAI = 400;
	var CLE = 'filtre-focus';

	var nomChamp = sessionStorage.getItem(CLE);
	if (nomChamp) {
		sessionStorage.removeItem(CLE);
		var champ = document.querySelector('form.filtres input[name="' + nomChamp + '"]');
		if (champ) {
			champ.focus();
			champ.setSelectionRange(champ.value.length, champ.value.length);
		}
	}

	document.querySelectorAll('form.filtres').forEach(function (formulaire) {
		var minuteur = null;

		formulaire.addEventListener('input', function (event) {
			var champ = event.target;
			if (champ.type !== 'text') {
				return;
			}
			clearTimeout(minuteur);
			minuteur = setTimeout(function () {
				sessionStorage.setItem(CLE, champ.name);
				formulaire.requestSubmit();
			}, DELAI);
		});

		formulaire.addEventListener('change', function (event) {
			if (event.target.type === 'text') {
				return;
			}
			clearTimeout(minuteur);
			formulaire.requestSubmit();
		});
	});
});


document.addEventListener('submit', function (event) {
	var formulaire = event.target;
	if (event.defaultPrevented) {
		return;
	}

	if (formulaire.method.toLowerCase() !== 'post') {
		var suivant = formulaire.nextElementSibling;
		while (suivant) {
			suivant.setAttribute('aria-busy', 'true');
			suivant = suivant.nextElementSibling;
		}
		return;
	}

	var clique = event.submitter || formulaire.querySelector('button[type="submit"]');
	if (clique && clique.classList.contains('bouton')) {
		clique.dataset.libelle = clique.innerHTML;
		clique.classList.add('en-cours');
		Array.prototype.slice.call(clique.childNodes).forEach(function (noeud) {
			if (noeud.nodeType === Node.TEXT_NODE) {
				clique.removeChild(noeud);
			}
		});
		clique.appendChild(document.createTextNode(' Envoi…'));
	}
	setTimeout(function () {
		formulaire.querySelectorAll('button[type="submit"]').forEach(function (bouton) {
			bouton.disabled = true;
		});
	}, 0);
});

window.addEventListener('pageshow', function (event) {
	if (!event.persisted) {
		return;
	}
	document.querySelectorAll('[aria-busy="true"]').forEach(function (element) {
		element.removeAttribute('aria-busy');
	});
	document.querySelectorAll('button[type="submit"]').forEach(function (bouton) {
		bouton.disabled = false;
		if (bouton.dataset.libelle !== undefined) {
			bouton.innerHTML = bouton.dataset.libelle;
			delete bouton.dataset.libelle;
			bouton.classList.remove('en-cours');
		}
	});
});
