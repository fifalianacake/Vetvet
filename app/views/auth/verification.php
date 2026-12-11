<?php
/**
 * @var string $jeton      jeton du lien (déjà vérifié par le contrôleur)
 * @var string $email      adresse à confirmer
 * @var bool   $changement true : nouvelle adresse demandée dans le profil
 * @var string $ancienne   adresse actuelle du compte
 */
?>
<section class="carte">
	<h1>Confirmer l'adresse e-mail</h1>
	<?php if ($changement) { ?>
		<p>Vous allez remplacer l'adresse de votre compte <strong><?= htmlspecialchars($ancienne) ?></strong> par <strong><?= htmlspecialchars($email) ?></strong>. Vous vous connecterez ensuite avec la nouvelle adresse.</p>
	<?php } else { ?>
		<p>Confirmez que <strong><?= htmlspecialchars($email) ?></strong> est bien votre adresse.</p>
	<?php } ?>

	<form method="post" action="/verification/<?= htmlspecialchars($jeton) ?>">
		<?= \app\utils\Csrf::champ() ?>
		<button type="submit" class="bouton"><i class="bi bi-envelope-check"></i> Confirmer l'adresse</button>
	</form>
</section>
