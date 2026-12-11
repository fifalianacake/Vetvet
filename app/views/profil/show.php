<?php
/**
 * @var array<string,string> $erreurs    erreurs du formulaire nom / e-mail
 * @var array<string,string> $erreursMdp erreurs du formulaire mot de passe
 * @var array<string,string> $anciens    valeurs à réafficher
 * @var string               $role       rôle du compte (affiché, jamais modifiable ici)
 */

$champErreur = function (array $liste, string $champ): void {
	if (isset($liste[$champ])) {
		echo '<p class="erreur-champ" id="erreur-' . $champ . '">' . htmlspecialchars($liste[$champ]) . ' <i class="bi bi-info-circle-fill" aria-hidden="true"></i></p>';
	}
};
$attrErreur = function (array $liste, string $champ): string {
	return isset($liste[$champ]) ? ' aria-invalid="true" aria-describedby="erreur-' . $champ . '"' : '';
};
?>
<section class="carte">
	<h1>Mon profil</h1>

	<?php if ($erreurs) { ?>
		<p class="message message-erreur" role="alert"><span aria-hidden="true">✕</span> Le formulaire contient des erreurs.</p>
	<?php } ?>

	<form method="post" action="/profil" novalidate>
		<?= \app\utils\Csrf::champ() ?>
		<label for="nom">Nom</label>
		<input type="text" id="nom" name="nom" maxlength="100" required
			autocomplete="name" value="<?= htmlspecialchars($anciens['nom'] ?? '') ?>"<?= $attrErreur($erreurs, 'nom') ?>>
		<?php $champErreur($erreurs, 'nom') ?>

		<label for="email">E-mail</label>
		<input type="email" id="email" name="email" maxlength="150" required
			autocomplete="username" value="<?= htmlspecialchars($anciens['email'] ?? '') ?>"<?= $attrErreur($erreurs, 'email') ?>>
		<?php $champErreur($erreurs, 'email') ?>

		<p>Rôle : <strong><?= htmlspecialchars($role) ?></strong> <span class="aide">(seul un administrateur peut le changer)</span></p>

		<p class="actions">
			<button type="submit" class="bouton"><i class="bi bi-check-lg"></i> Enregistrer</button>
		</p>
	</form>
</section>

<section class="carte">
	<h2>Changer de mot de passe</h2>

	<?php if ($erreursMdp) { ?>
		<p class="message message-erreur" role="alert"><span aria-hidden="true">✕</span> Le mot de passe n'a pas été changé.</p>
	<?php } ?>

	<form method="post" action="/profil/mot-de-passe" novalidate>
		<?= \app\utils\Csrf::champ() ?>
		<label for="ancien_mot_de_passe">Mot de passe actuel</label>
		<input type="password" id="ancien_mot_de_passe" name="ancien_mot_de_passe" required
			autocomplete="current-password"<?= $attrErreur($erreursMdp, 'ancien_mot_de_passe') ?>>
		<?php $champErreur($erreursMdp, 'ancien_mot_de_passe') ?>

		<label for="mot_de_passe">Nouveau mot de passe <span class="aide">(8 caractères minimum)</span></label>
		<input type="password" id="mot_de_passe" name="mot_de_passe" minlength="8" required
			autocomplete="new-password"<?= $attrErreur($erreursMdp, 'mot_de_passe') ?>>
		<?php $champErreur($erreursMdp, 'mot_de_passe') ?>

		<label for="confirmation">Confirmation du nouveau mot de passe</label>
		<input type="password" id="confirmation" name="confirmation" minlength="8" required
			autocomplete="new-password"<?= $attrErreur($erreursMdp, 'confirmation') ?>>
		<?php $champErreur($erreursMdp, 'confirmation') ?>

		<p class="actions">
			<button type="submit" class="bouton"><i class="bi bi-key"></i> Changer le mot de passe</button>
		</p>
	</form>
</section>
