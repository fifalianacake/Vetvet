<?php
/**
 * @var array<string,mixed> $produit libelle, pu, categorie, nb_factures
 * @var string|null $photo adresse de la photo, null s'il n'y en a pas
 * @var bool $peutModifier Gestionnaire ou Administrateur
 * @var bool $peutSupprimer Administrateur seulement
 */

$ar = fn($montant) => number_format((float) $montant, 0, ',', ' ') . ' Ar';
$nb = (int) $produit['nb_factures'];
?>
<section class="carte carte-large">
	<h1><?= htmlspecialchars($produit['libelle']) ?></h1>

	<?php if ($photo !== null) { ?>
		<p><img src="<?= htmlspecialchars($photo) ?>" alt="Photo : <?= htmlspecialchars($produit['libelle']) ?>" width="240"></p>
	<?php } else { ?>
		<p><i class="bi bi-image"></i> Aucune photo</p>
	<?php } ?>

	<dl>
		<dt>Catégorie</dt>
		<dd><?= htmlspecialchars($produit['categorie']) ?></dd>
		<dt>Prix unitaire actuel</dt>
		<dd><?= $ar($produit['pu']) ?></dd>
		<dt>Stock</dt>
		<dd>
			<?php if ($produit['stock'] === null) { ?>
				Non suivi en stock
			<?php } elseif ((int) $produit['stock'] === 0) { ?>
				<i class="bi bi-exclamation-triangle" aria-hidden="true"></i> Rupture de stock
			<?php } else { ?>
				<?= (int) $produit['stock'] ?> en stock
			<?php } ?>
		</dd>
		<dt>Nombre de fois facturé</dt>
		<dd>
			<?php if ($nb === 0) { ?>
				Jamais facturé
			<?php } else { ?>
				Figure dans <?= $nb ?> facture<?= $nb > 1 ? 's' : '' ?>
			<?php } ?>
		</dd>
	</dl>

	<p class="actions">
		<?php if ($peutModifier) { ?>
			<a class="bouton" href="/produits/<?= (int) $produit['id'] ?>/edit"><i class="bi bi-pencil"></i> Modifier</a>
		<?php } ?>
		<a class="bouton bouton-discret" href="/produits"><i class="bi bi-arrow-left"></i> Retour à la liste</a>
	</p>
	<?php if ($peutSupprimer) { ?>
		<form method="post" action="/produits/<?= (int) $produit['id'] ?>/delete" class="actions"
			data-confirmer="<?= htmlspecialchars('Supprimer le produit ' . $produit['libelle'] . ' ?') ?>">
			<?= \app\utils\Csrf::champ() ?>
			<button type="submit" class="bouton bouton-discret"><i class="bi bi-trash"></i> Supprimer</button>
		</form>
	<?php } ?>
</section>
