<?php
/**
 * @var array<string,mixed> $facture id, date, prix_total, customer_id, client_nom, client_supprime
 * @var array<int,array<string,mixed>> $lignes qty, pu, total_ligne, libelle, categorie, photo_url…
 * @var string[] $statutsSuivants statuts vers lesquels ce compte peut faire passer la commande (vide sinon)
 */

use app\models\OrderModel;

$ar = fn($montant) => number_format((float) $montant, 0, ',', ' ') . ' Ar';
$id = (int) $facture['id'];
$clientId = (int) $facture['customer_id'];
?>
<section class="carte carte-large">
	<h1>Facture n° <?= $id ?></h1>

	<dl>
		<dt>Statut</dt>
		<dd><strong><?= htmlspecialchars(OrderModel::STATUTS[$facture['statut']]) ?></strong></dd>
		<dt>Date</dt>
		<dd><?= date('d/m/Y à H:i', strtotime($facture['date'])) ?></dd>
		<dt>Client</dt>
		<dd>
			<?php if ($facture['client_supprime'] === null) { ?>
				<a href="/clients/<?= $clientId ?>"><?= htmlspecialchars($facture['client_nom']) ?></a>
			<?php } else { ?>
				<?= htmlspecialchars($facture['client_nom']) ?> (client supprimé)
			<?php } ?>
		</dd>
		<dt>Créée par</dt>
		<dd><?= htmlspecialchars($facture['cree_par'] ?? 'Non renseigné') ?></dd>
	</dl>

	<?php if ($lignes === []) { ?>
		<p>Cette facture ne contient aucune ligne.</p>
	<?php } else { ?>
		<table>
			<thead>
				<tr>
					<th>Acte / produit</th>
					<th>Catégorie</th>
					<th>Quantité</th>
					<th>Prix unitaire</th>
					<th>Total</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($lignes as $ligne) { ?>
					<tr>
						<td>
							<?php if ($ligne['photo_url'] !== null) { ?>
								<img src="<?= htmlspecialchars($ligne['photo_url']) ?>" alt="" width="40" height="40">
							<?php } ?>
							<?php if ($ligne['produit_supprime'] === null) { ?>
								<a href="/produits/<?= (int) $ligne['product_id'] ?>"><?= htmlspecialchars($ligne['libelle']) ?></a>
							<?php } else { ?>
								<?= htmlspecialchars($ligne['libelle']) ?>
							<?php } ?>
						</td>
						<td><?= htmlspecialchars($ligne['categorie']) ?></td>
						<td><?= (int) $ligne['qty'] ?></td>
						<td><?= $ar($ligne['pu']) ?></td>
						<td><?= $ar($ligne['total_ligne']) ?></td>
					</tr>
				<?php } ?>
			</tbody>
			<tfoot>
				<tr>
					<th colspan="4" scope="row">Total de la facture</th>
					<td><strong><?= $ar($facture['prix_total']) ?></strong></td>
				</tr>
			</tfoot>
		</table>
	<?php } ?>

	<h2>Historique des statuts</h2>
	<?php if ($historique === []) { ?>
		<p>Aucun historique enregistré pour cette commande.</p>
	<?php } else { ?>
		<table>
			<thead>
				<tr><th>Date</th><th>Changement</th><th>Par</th></tr>
			</thead>
			<tbody>
				<?php foreach ($historique as $h) { ?>
					<tr>
						<td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($h['date']))) ?></td>
						<td>
							<?php if ($h['ancien_statut'] === null) { ?>
								Commande créée (<?= htmlspecialchars(OrderModel::STATUTS[$h['nouveau_statut']]) ?>)
							<?php } else { ?>
								<?= htmlspecialchars(OrderModel::STATUTS[$h['ancien_statut']]) ?> → <strong><?= htmlspecialchars(OrderModel::STATUTS[$h['nouveau_statut']]) ?></strong>
							<?php } ?>
						</td>
						<td><?= htmlspecialchars($h['utilisateur'] ?? '—') ?></td>
					</tr>
				<?php } ?>
			</tbody>
		</table>
	<?php } ?>

	<p class="actions">
		<button type="button" class="bouton" data-imprimer><i class="bi bi-printer"></i> Imprimer</button>
		<?php if ($facture['client_supprime'] === null) { ?>
			<a class="bouton bouton-discret" href="/clients/<?= $clientId ?>"><i class="bi bi-arrow-left"></i> Retour à la fiche client</a>
		<?php } else { ?>
			<a class="bouton bouton-discret" href="/clients"><i class="bi bi-arrow-left"></i> Retour aux clients</a>
		<?php } ?>
	</p>
	<?php foreach ($statutsSuivants as $suivant) { ?>
		<?php $annulation = $suivant === 'cancelled'; ?>
		<form method="post" action="/factures/<?= $id ?>/statut" class="actions"
			<?php if ($annulation) { ?>data-confirmer="<?= htmlspecialchars('Annuler la facture n° ' . $id . ' de ' . $facture['client_nom'] . ' (' . $ar($facture['prix_total']) . ') ?') ?>"<?php } ?>>
			<?= \app\utils\Csrf::champ() ?>
			<input type="hidden" name="statut" value="<?= htmlspecialchars($suivant) ?>">
			<button type="submit" class="bouton<?= $annulation ? ' bouton-discret' : '' ?>">
				<i class="bi <?= $annulation ? 'bi-x-circle' : 'bi-check2-circle' ?>"></i>
				<?= $annulation ? 'Annuler la facture' : 'Passer à « ' . htmlspecialchars(OrderModel::STATUTS[$suivant]) . ' »' ?>
			</button>
		</form>
	<?php } ?>
</section>
