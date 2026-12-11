<?php
/** @var string $email adresse du compte, pas encore vérifiée */
?>
<section class="carte">
	<h1><i class="bi bi-envelope-exclamation"></i> Vérifiez votre adresse e-mail</h1>
	<p>Cette page sera accessible dès que vous aurez confirmé votre adresse <strong><?= htmlspecialchars($email) ?></strong> avec le lien que nous vous avons envoyé.</p>
	<p>En attendant, vous pouvez consulter l'accueil et votre profil (par exemple pour corriger une adresse mal saisie).</p>
	<?php $this->render('partials/renvoi-verification') ?>
</section>
