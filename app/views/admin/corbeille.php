<?php
/**
 * @var list<array<string,mixed>> $clients  clients supprimés (nb_commandes : toutes, même annulées ou supprimées)
 * @var list<array<string,mixed>> $produits produits supprimés (nb_lignes : toutes les lignes de commande)
 */
use app\utils\Csrf;

// Un seul jeton pour toute la page : un seul formulaire peut être envoyé, et Csrf n'en garde que 20 par session
$jeton = '<input type="hidden" name="' . Csrf::CHAMP . '" value="' . Csrf::generer() . '">';
$date = fn(string $d) => date('d/m/Y à H:i', strtotime($d . ' UTC'));
$ar = fn($montant) => number_format((float) $montant, 0, ',', ' ') . ' Ar';
?>
<section class="carte carte-large">
	<div class="titre-page">
		<h1><i class="bi bi-trash3"></i> Corbeille</h1>
	</div>
	<p>Les éléments supprimés restent ici tant qu'ils ne sont pas supprimés définitivement. « Restaurer » les remet dans les listes.
		La suppression définitive est impossible pour un élément qui figure dans une commande, même annulée : les factures doivent rester lisibles.</p>

	<h2>Clients</h2>
	<?php if ($clients === []) {
		$this->render('partials/liste-vide', ['icone' => 'bi-trash3', 'message' => 'Aucun client dans la corbeille.']);
	} else { ?>
		<p class="resultats"><?= count($clients) ?> client<?= count($clients) > 1 ? 's' : '' ?> supprimé<?= count($clients) > 1 ? 's' : '' ?></p>
		<table>
			<tr>
				<th>Client</th>
				<th>Supprimé le</th>
				<th>Données liées</th>
				<th>Actions</th>
			</tr>
			<?php foreach ($clients as $c) {
				$n = (int) $c['nb_commandes']; ?>
				<tr>
					<td>
						<strong><?= htmlspecialchars($c['nom']) ?></strong>
						<?php if (!empty($c['email'])) { ?><br><span class="aide"><?= htmlspecialchars($c['email']) ?></span><?php } ?>
					</td>
					<td><?= $date($c['deleted_at']) ?></td>
					<td>
						<?= $n === 0 ? 'Aucune commande' : $n . ' commande' . ($n > 1 ? 's' : '') . ' (annulées ou supprimées)' ?>
						<?php if (!empty($c['compte'])) { ?><br><span class="aide">Compte relié : <?= htmlspecialchars($c['compte']) ?></span><?php } ?>
					</td>
					<td class="actions-ligne">
						<form method="post" action="/admin/corbeille/clients/<?= (int) $c['id'] ?>/restaurer"><?= $jeton ?>
							<button type="submit" class="bouton bouton-discret"><i class="bi bi-arrow-counterclockwise"></i> Restaurer</button>
						</form>
						<?php if ($n === 0) { ?>
							<form method="post" action="/admin/corbeille/clients/<?= (int) $c['id'] ?>/delete"
								data-confirmer="<?= htmlspecialchars('Supprimer définitivement le client ' . $c['nom'] . ' ? Cette action est irréversible.') ?>"><?= $jeton ?>
								<button type="submit" class="bouton"><i class="bi bi-x-octagon"></i> Supprimer définitivement</button>
							</form>
						<?php } else { ?>
							<span class="aide" title="Le client figure dans des commandes">Suppression définitive impossible</span>
						<?php } ?>
					</td>
				</tr>
			<?php } ?>
		</table>
	<?php } ?>

	<h2>Produits</h2>
	<?php if ($produits === []) {
		$this->render('partials/liste-vide', ['icone' => 'bi-trash3', 'message' => 'Aucun produit dans la corbeille.']);
	} else { ?>
		<p class="resultats"><?= count($produits) ?> produit<?= count($produits) > 1 ? 's' : '' ?> supprimé<?= count($produits) > 1 ? 's' : '' ?></p>
		<table>
			<tr>
				<th>Produit</th>
				<th>Supprimé le</th>
				<th>Données liées</th>
				<th>Actions</th>
			</tr>
			<?php foreach ($produits as $p) {
				$n = (int) $p['nb_lignes'];
				$categorieSupprimee = (int) $p['categorie_supprimee'] === 1; ?>
				<tr>
					<td>
						<strong><?= htmlspecialchars($p['libelle']) ?></strong>
						<br><span class="aide"><?= htmlspecialchars($p['categorie']) ?> · <?= $ar($p['pu']) ?><?= $p['stock'] !== null ? ' · stock ' . (int) $p['stock'] : '' ?></span>
					</td>
					<td><?= $date($p['deleted_at']) ?></td>
					<td>
						<?= $n === 0 ? 'Aucune commande' : 'Dans ' . $n . ' ligne' . ($n > 1 ? 's' : '') . ' de commande (annulées ou supprimées)' ?>
						<?php if ($categorieSupprimee) { ?><br><span class="aide"><i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i> Catégorie supprimée</span><?php } ?>
					</td>
					<td class="actions-ligne">
						<form method="post" action="/admin/corbeille/produits/<?= (int) $p['id'] ?>/restaurer"><?= $jeton ?>
							<button type="submit" class="bouton bouton-discret"><i class="bi bi-arrow-counterclockwise"></i> Restaurer</button>
						</form>
						<?php if ($n === 0) { ?>
							<form method="post" action="/admin/corbeille/produits/<?= (int) $p['id'] ?>/delete"
								data-confirmer="<?= htmlspecialchars('Supprimer définitivement le produit ' . $p['libelle'] . ' ? Cette action est irréversible.') ?>"><?= $jeton ?>
								<button type="submit" class="bouton"><i class="bi bi-x-octagon"></i> Supprimer définitivement</button>
							</form>
						<?php } else { ?>
							<span class="aide" title="Le produit figure dans des commandes">Suppression définitive impossible</span>
						<?php } ?>
					</td>
				</tr>
			<?php } ?>
		</table>
	<?php } ?>
</section>
