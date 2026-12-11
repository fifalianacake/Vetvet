<?php
/**
 * @var string $message  explication affichée
 * @var bool   $connecte la personne est connectée (elle peut alors redemander un lien depuis son profil)
 */
?>
<section class="carte">
	<h1>Vérification impossible</h1>
	<p class="message message-erreur" role="alert"><span aria-hidden="true">✕</span> <?= htmlspecialchars($message) ?></p>
	<p class="actions">
		<?php if ($connecte) { ?>
			<a class="bouton" href="/profil"><i class="bi bi-person-circle"></i> Aller à mon profil</a>
		<?php } else { ?>
			<a class="bouton" href="/login"><i class="bi bi-box-arrow-in-right"></i> Se connecter pour recevoir un nouveau lien</a>
		<?php } ?>
	</p>
</section>
