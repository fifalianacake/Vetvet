<?php
/**
 * @var array<string,string> $erreurs erreurs par champ
 * @var array<string,string> $anciens valeurs à réafficher
 */


$champErreur = function (string $champ) use ($erreurs): void {
	if (isset($erreurs[$champ])) {
		echo '<p class="erreur-champ" id="erreur-' . $champ . '">' . htmlspecialchars($erreurs[$champ]) . ' <i class="bi bi-info-circle-fill" aria-hidden="true"></i></p>';
	}
};
$attrErreur = function (string $champ) use ($erreurs): string {
	return isset($erreurs[$champ]) ? ' aria-invalid="true" aria-describedby="erreur-' . $champ . '"' : '';
};
?>
<section class="carte">
	<h1>Inscription</h1>

	<?php if ($erreurs) { ?>
		<p class="message message-erreur" role="alert"><span aria-hidden="true">✕</span> Le formulaire contient des erreurs.</p>
	<?php } ?>

	<form method="post" action="/register" novalidate> <?= \app\utils\Csrf::champ() ?>
		<label for="nom">Nom</label>
		<input type="text" id="nom" name="nom" maxlength="100" required autofocus
			autocomplete="name" value="<?= htmlspecialchars($anciens['nom'] ?? '') ?>"<?= $attrErreur('nom') ?>>
		<?php $champErreur('nom') ?>

		<label for="email">E-mail</label>
		<input type="email" id="email" name="email" maxlength="150" required
			autocomplete="username" value="<?= htmlspecialchars($anciens['email'] ?? '') ?>"<?= $attrErreur('email') ?>>
		<?php $champErreur('email') ?>

		<label for="mot_de_passe">Mot de passe <span class="aide">(8 caractères minimum)</span></label>
		<input type="password" id="mot_de_passe" name="mot_de_passe" minlength="8" required
			autocomplete="new-password"<?= $attrErreur('mot_de_passe') ?>>
		<?php $champErreur('mot_de_passe') ?>

		<label for="confirmation">Confirmation du mot de passe</label>
		<input type="password" id="confirmation" name="confirmation" minlength="8" required
			autocomplete="new-password"<?= $attrErreur('confirmation') ?>>
		<?php $champErreur('confirmation') ?>

		<button type="submit" class="bouton">Créer mon compte</button>
	</form>

	<p class="lien-bas">Déjà un compte ? <a href="/login">Se connecter</a></p>
</section>
