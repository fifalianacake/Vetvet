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
