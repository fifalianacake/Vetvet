<?php

$ar = fn($montant) => number_format((float) $montant, 0, ',', ' ') . ' Ar';
$fr = fn($date) => date('d/m/Y', strtotime($date));

$donneesGraphique = [
		'labels' => array_column($points, 'libelle'),
	'ca' => array_column($points, 'ca'),
	'commandes' => array_column($points, 'commandes'),
];
?>
<section class="carte carte-large">
	<h1>Tableau de bord</h1>

	<?php $s = fn(int $n) => $n > 1 ? 's' : ''; ?>
	<ul class="alertes" aria-label="Alertes">
		<?php if ($alerteStock > 0) { ?>
			<li class="alerte alerte-attention">
				<i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
				<span><strong>Attention :</strong> <?= $alerteStock ?> produit<?= $s($alerteStock) ?> en stock bas (<?= \app\models\ProductModel::SEUIL_STOCK_BAS ?> unités ou moins)</span>
				<a href="/produits?stock=bas">Voir les produits</a>
			</li>
		<?php } else { ?>
			<li class="alerte alerte-ok"><i class="bi bi-check-circle" aria-hidden="true"></i> <span>Aucun produit en stock bas</span></li>
		<?php } ?>
		<?php if ($alerteRetard > 0) { ?>
			<li class="alerte alerte-attention">
				<i class="bi bi-clock-history" aria-hidden="true"></i>
				<span><strong>Attention :</strong> <?= $alerteRetard ?> commande<?= $s($alerteRetard) ?> en retard (validée<?= $s($alerteRetard) ?> depuis plus de <?= \app\models\OrderModel::DELAI_RETARD_JOURS ?> jours, non livrée<?= $s($alerteRetard) ?>)</span>
				<a href="/factures?retard=1">Voir les commandes</a>
			</li>
		<?php } else { ?>
			<li class="alerte alerte-ok"><i class="bi bi-check-circle" aria-hidden="true"></i> <span>Aucune commande en retard</span></li>
		<?php } ?>
	</ul>

	<?php if ($periodeInvalide) { ?>
		<p class="erreur-champ"><i class="bi bi-info-circle"></i> Période invalide : les 30 derniers jours sont affichés.</p>
	<?php } ?>

	<p class="raccourcis">
		<?php foreach ($raccourcis as $libelle => [$d, $a]) { ?>
			<a class="bouton bouton-discret<?= $d === $du && $a === $au ? ' actif' : '' ?>" href="/dashboard?du=<?= $d ?>&amp;au=<?= $a ?>"><?= htmlspecialchars($libelle) ?></a>
		<?php } ?>
	</p>

	<form action="/dashboard" method="GET" class="filtres">
		<input type="date" name="du" aria-label="Du" title="Du" value="<?= htmlspecialchars($du) ?>">
		<input type="date" name="au" aria-label="Au" title="Au" value="<?= htmlspecialchars($au) ?>">
		<button type="submit" class="bouton">Valider</button>
	</form>

	<div class="indicateurs">
		<div class="indicateur">
			<span class="indicateur-libelle"><i class="bi bi-calendar-day"></i> Commandes du jour</span>
			<strong><?= $commandes ?></strong>
			<span class="indicateur-aide"><?= $fr($jour) ?>, hors annulées</span>
		</div>
		<div class="indicateur">
			<span class="indicateur-libelle"><i class="bi bi-cash-coin"></i> Chiffre d'affaires</span>
			<strong><?= $ar($ca) ?></strong>
			<span class="indicateur-aide">du <?= $fr($du) ?> au <?= $fr($au) ?>, hors annulées</span>
		</div>
		<div class="indicateur">
			<span class="indicateur-libelle"><i class="bi bi-hourglass-split"></i> Commandes en attente</span>
			<strong><?= $attente ?></strong>
			<span class="indicateur-aide">validées, non livrées, sur la période</span>
		</div>
	</div>

	<h2>Évolution du chiffre d'affaires <span class="aide">(par <?= $parMois ? 'mois' : 'jour' ?>)</span></h2>
	<?php if ($points === []) { ?>
		<p>Aucune commande sur cette période.</p>
	<?php } else { ?>
		<div class="graphique">
			<canvas data-graphique="<?= htmlspecialchars(json_encode($donneesGraphique), ENT_QUOTES) ?>" role="img" aria-label="Évolution du chiffre d'affaires du <?= $fr($du) ?> au <?= $fr($au) ?>"></canvas>
		</div>
		<script nonce="<?= htmlspecialchars((string) Flight::get('csp_nonce')) ?>" src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
		<details>
			<summary>Voir les valeurs</summary>
			<table>
				<thead><tr><th><?= $parMois ? 'Mois' : 'Jour' ?></th><th>Commandes</th><th>Chiffre d'affaires</th></tr></thead>
				<tbody>
					<?php foreach ($points as $p) { ?>
						<tr><td><?= htmlspecialchars($p['libelle']) ?></td><td><?= $p['commandes'] ?></td><td><?= $ar($p['ca']) ?></td></tr>
					<?php } ?>
				</tbody>
			</table>
		</details>
	<?php } ?>
</section>
