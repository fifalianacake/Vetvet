<?php
/**
 * Gabarit commun à toutes les pages.
 *
 * @var string $titre
 * @var string $contenu HTML de la page, déjà rendu
 * @var array<string,mixed>|null $user compte connecté, null pour un visiteur
 */


?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= htmlspecialchars($titre) ?> · VetVet</title>
	<link rel="stylesheet" href="/css/app.css">
</head>
<body>
	<header class="entete">
		<a class="marque" href="/">VetVet</a>
		<?php if (!empty($user)) { ?>
			<div class="session">
				<span><?= htmlspecialchars($user['nom']) ?> · <?= htmlspecialchars($user['role']) ?></span>
				<form method="post" action="/logout">
					<button type="submit" class="bouton bouton-discret">Se déconnecter</button>
				</form>
			</div>
		<?php } ?>
	</header>
	<main>
		<?php $this->render('partials/flash') ?>
		<?= $contenu ?>
	</main>
</body>
</html>
