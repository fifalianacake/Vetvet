<?php
/**
 * @var string|null $erreur
 * @var string|null $flash
 * @var array<string,string> $anciens
 */


?>
<section class="carte">
	<h1>Connexion</h1>

	<?php if ($flash) { ?>
		<p class="message message-succes" role="status"><?= htmlspecialchars($flash) ?></p>
	<?php } ?>
	<?php if ($erreur) { ?>
		<p class="message message-erreur" role="alert"><?= htmlspecialchars($erreur) ?></p>
	<?php } ?>

	<form method="post" action="/login" novalidate>
		<label for="email">E-mail</label>
		<input type="email" id="email" name="email" maxlength="150" required autofocus
			autocomplete="username" value="<?= htmlspecialchars($anciens['email'] ?? '') ?>">

		<label for="mot_de_passe">Mot de passe</label>
		<input type="password" id="mot_de_passe" name="mot_de_passe" required
			autocomplete="current-password">

		<button type="submit" class="bouton">Se connecter</button>
	</form>

	<p class="lien-bas">Pas encore de compte ? <a href="/register">S'inscrire</a></p>
</section>
