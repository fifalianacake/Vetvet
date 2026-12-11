<?php
/**
 * @var string               $jeton   jeton de l'adresse (déjà vérifié par le contrôleur)
 * @var array<string,string> $erreurs
 */
$champErreur = function (string $champ) use ($erreurs): void {
	if (isset($erreurs[$champ])) {
		echo '<p class="erreur-champ" id="erreur-' . $champ . '">' . htmlspecialchars($erreurs[$champ]) . ' <i class="bi bi-info-circle-fill" aria-hidden="true"></i></p>';
	}
};
$attrErreur = fn(string $champ): string => isset($erreurs[$champ]) ? ' aria-invalid="true" aria-describedby="erreur-' . $champ . '"' : '';
?>
<section class="carte">
	<h1>Nouveau mot de passe</h1>

	<?php if ($erreurs) { ?>
		<p class="message message-erreur" role="alert"><span aria-hidden="true">✕</span> Le formulaire contient des erreurs.</p>
	<?php } ?>

	<form method="post" action="/reinitialiser/<?= htmlspecialchars($jeton) ?>" novalidate>
		<?= \app\utils\Csrf::champ() ?>
		<label for="mot_de_passe">Nouveau mot de passe <span class="aide">(8 caractères minimum)</span></label>
		<input type="password" id="mot_de_passe" name="mot_de_passe" minlength="8" required autofocus
			autocomplete="new-password"<?= $attrErreur('mot_de_passe') ?>>
		<?php $champErreur('mot_de_passe') ?>

		<label for="confirmation">Confirmation du mot de passe</label>
		<input type="password" id="confirmation" name="confirmation" minlength="8" required
			autocomplete="new-password"<?= $attrErreur('confirmation') ?>>
		<?php $champErreur('confirmation') ?>

		<button type="submit" class="bouton"><i class="bi bi-key"></i> Enregistrer le mot de passe</button>
	</form>
</section>
