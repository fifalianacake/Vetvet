<?php
/**
 * @var array<string,mixed> $client
 * @var array<int,array<string,mixed>> $factures les plus récentes en premier
 * @var float $totalDepense
 * @var string|null $derniereVisite
 * @var bool $peutModifier gestionnaire et administrateur
 * @var bool $peutSupprimer administrateur seulement
 */

$ar = fn($montant) => number_format((float) $montant, 0, ',', ' ') . ' Ar';
$date = fn($d) => date('d/m/Y H:i', strtotime($d));
$ouVide = fn($valeur) => ($valeur === null || trim($valeur) === '') ? 'Non renseigné' : htmlspecialchars($valeur);
$id = (int) $client['id'];
?>
<section class="carte carte-large">
	<h1><?= htmlspecialchars($client['nom']) ?></h1>

	<dl>
		<dt>Téléphone</dt>
		<dd><?= $ouVide($client['telephone']) ?></dd>
		<dt>E-mail</dt>
		<dd><?= $ouVide($client['email']) ?></dd>
	</dl>

	<p class="actions">
		<?php if ($peutModifier) { ?>
			<a class="bouton" href="/clients/<?= $id ?>/edit"><i class="bi bi-pencil"></i> Modifier</a>
		<?php } ?>
	</p>
	<?php if ($peutSupprimer) { ?>
		<form method="post" action="/clients/<?= $id ?>/delete" data-confirmer="<?= htmlspecialchars('Supprimer le client ' . $client['nom'] . ' ?') ?>"> <?= \app\utils\Csrf::champ() ?>
			<button type="submit" class="bouton bouton-discret">Supprimer</button>
		</form>
	<?php } ?>

	<h2>Factures</h2>
	<?php if ($factures === []) { ?>
		<?php $this->render('partials/liste-vide', [
			'icone'    => 'bi-receipt',
			'message'  => 'Aucune facture pour ce client.',
			'consigne' => 'Les factures de ce client apparaîtront ici dès qu\'une commande sera saisie pour lui.',
		]) ?>
	<?php } else { ?>
		<p>
			Total dépensé : <strong><?= $ar($totalDepense) ?></strong> ·
			Dernière visite : <strong><?= $date($derniereVisite) ?></strong>
		</p>
		<table>
			<thead>
				<tr>
					<th>N°</th>
					<th>Date</th>
					<th>Statut</th>
					<th>Total</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($factures as $facture) { ?>
					<tr>
						<td><a href="/factures/<?= (int) $facture['id'] ?>">Facture n° <?= (int) $facture['id'] ?></a></td>
						<td><?= $date($facture['date']) ?></td>
						<td><?= htmlspecialchars(\app\models\OrderModel::STATUTS[$facture['statut']]) ?></td>
						<td><?= $ar($facture['prix_total']) ?></td>
					</tr>
				<?php } ?>
			</tbody>
		</table>
	<?php } ?>

	<p class="actions">
		<a class="bouton bouton-discret" href="/clients"><i class="bi bi-arrow-left"></i> Retour à la liste</a>
	</p>
</section>
