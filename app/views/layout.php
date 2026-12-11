<?php


use app\middlewares\RoleMiddleware;

$filAriane = $filAriane ?? [];
$chemin = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$peutGerer = !empty($user) && in_array($user['role'], RoleMiddleware::GESTION, true);

$estAdmin = !empty($user) && in_array($user['role'], RoleMiddleware::ADMIN, true);

$actif = fn(bool $condition) => $condition ? ' class="actif" aria-current="page"' : '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= htmlspecialchars($titre) ?> · VetVet</title>
	<link rel="icon" type="image/svg+xml" href="/img/logo.svg">
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource/ibm-plex-sans@5/400.css">
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource/ibm-plex-sans@5/600.css">
	<link rel="stylesheet" href="/css/app.css">
	<script nonce="<?= htmlspecialchars((string) Flight::get('csp_nonce')) ?>" src="/js/app.js" defer></script>
</head>
<body>
	<header class="entete">
		<a class="marque" href="/"><img src="/img/logo.svg" alt="" width="32" height="32">VetVet</a>
		<?php if (!empty($user)) { ?>
			<div class="session">
				<a href="/profil"<?= $actif($chemin === '/profil') ?>><i class="bi bi-person-circle"></i> <?= htmlspecialchars($user['nom']) ?> · <?= htmlspecialchars($user['role']) ?></a>
				<form method="post" action="/logout">
					<?= \app\utils\Csrf::champ() ?>
					<button type="submit" class="bouton bouton-discret"><i class="bi bi-box-arrow-right"></i> Se déconnecter</button>
				</form>
			</div>
		<?php } ?>
	</header>

	<?php if (!empty($user)) { ?>
		<nav class="menu" aria-label="Menu principal">
			<a href="/"<?= $actif($chemin === '/') ?>><i class="bi bi-house"></i> Accueil</a>
			<a href="/clients"<?= $actif(str_starts_with($chemin, '/clients') && $chemin !== '/clients/create') ?>><i class="bi bi-people"></i> Clients</a>
			<a href="/produits"<?= $actif(str_starts_with($chemin, '/produits') || str_starts_with($chemin, '/product')) ?>><i class="bi bi-box-seam"></i> Produits</a>
			<a href="/factures"<?= $actif(str_starts_with($chemin, '/factures')) ?>><i class="bi bi-receipt"></i> Commandes</a>
			<?php if ($estAdmin) { ?>
				<a href="/admin/comptes"<?= $actif($chemin === '/admin/comptes') ?>><i class="bi bi-people-fill"></i> Comptes</a>
				<a href="/admin/journal"<?= $actif($chemin === '/admin/journal') ?>><i class="bi bi-journal-text"></i> Journal</a>
				<a href="/admin/corbeille"<?= $actif($chemin === '/admin/corbeille') ?>><i class="bi bi-trash3"></i> Corbeille</a>
			<?php } ?>
			<?php if ($peutGerer) { ?>
				<a href="/dashboard"<?= $actif($chemin === '/dashboard') ?>><i class="bi bi-bar-chart-line"></i> Tableau de bord</a>
				<a href="/clients/create"<?= $actif($chemin === '/clients/create') ?>><i class="bi bi-person-plus"></i> Nouveau client</a>
			<?php } ?>
		</nav>
	<?php } ?>

	<?php // Visiteur (connexion, inscription) : carte étroite centrée dans la page ?>
	<main<?= empty($user) ? ' class="centre"' : '' ?>>
		<?php if ($filAriane !== []) { ?>
			<nav class="fil-ariane" aria-label="Fil d'Ariane">
				<a href="/"><i class="bi bi-house"></i></a>
				<?php foreach ($filAriane as [$libelle, $url]) { ?>
					<i class="bi bi-chevron-right separateur"></i>
					<?php if ($url !== null) { ?>
						<a href="<?= htmlspecialchars($url) ?>"><?= htmlspecialchars($libelle) ?></a>
					<?php } else { ?>
						<span aria-current="page"><?= htmlspecialchars($libelle) ?></span>
					<?php } ?>
				<?php } ?>
			</nav>
		<?php } ?>

		<?php if (!empty($user) && empty($user['email_verified_at']) && empty($sansBandeauVerification)) { ?>
			<div class="message message-avertissement bandeau-verification" role="status">
				<span aria-hidden="true">⚠</span>
				<strong>Adresse à vérifier :</strong> ouvrez le lien envoyé à <?= htmlspecialchars($user['email']) ?> pour accéder à toutes les pages.
				<form method="post" action="/verification/renvoyer" class="bandeau-action">
					<?= \app\utils\Csrf::champ() ?>
					<button type="submit" class="bouton-lien">Renvoyer le lien</button>
				</form>
			</div>
		<?php } ?>
		<?php $this->render('partials/flash') ?>
		<?= $contenu ?>
	</main>
</body>
</html>
