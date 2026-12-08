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
