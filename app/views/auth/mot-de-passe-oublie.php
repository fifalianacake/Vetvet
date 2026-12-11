<?php
/**
 * @var array<string,string> $erreurs
 * @var array<string,string> $anciens
 * @var string|null          $erreur  message général (trop de demandes)
 */
?>
<section class="carte">
	<h1>Mot de passe oublié</h1>
	<p>Saisissez l'adresse e-mail de votre compte : vous recevrez un lien pour choisir un nouveau mot de passe.</p>

	<?php if ($erreur) { ?>
		<p class="message message-erreur" role="alert"><span aria-hidden="true">✕</span> <?= htmlspecialchars($erreur) ?></p>
	<?php } ?>

	<form method="post" action="/mot-de-passe-oublie" novalidate>
		<?= \app\utils\Csrf::champ() ?>
		<label for="email">E-mail</label>
		<input type="email" id="email" name="email" maxlength="150" required autofocus
			autocomplete="username" value="<?= htmlspecialchars($anciens['email'] ?? '') ?>"<?= isset($erreurs['email']) ? ' aria-invalid="true" aria-describedby="erreur-email"' : '' ?>>
		<?php if (isset($erreurs['email'])) { ?>
			<p class="erreur-champ" id="erreur-email"><?= htmlspecialchars($erreurs['email']) ?> <i class="bi bi-info-circle-fill" aria-hidden="true"></i></p>
		<?php } ?>

		<button type="submit" class="bouton"><i class="bi bi-envelope"></i> Recevoir le lien</button>
	</form>

	<p class="lien-bas"><a href="/login">Retour à la connexion</a></p>
</section>
