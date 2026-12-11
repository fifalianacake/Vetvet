<form method="post" action="/verification/renvoyer" class="actions">
	<?= \app\utils\Csrf::champ() ?>
	<button type="submit" class="bouton"><i class="bi bi-envelope"></i> Renvoyer le lien</button>
	<a class="bouton bouton-discret" href="/profil"><i class="bi bi-person-circle"></i> Mon profil</a>
</form>
