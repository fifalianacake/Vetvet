<?php
/**
 * @var list<array{id:int,nom:string,email:string,role:string}> $comptes
 * @var string $dureeLien durée de validité d'un lien envoyé par l'administrateur
 */
use app\utils\Csrf;

$jeton = Csrf::generer();
?>
<section class="carte carte-large">
	<h1>Comptes</h1>
	<p class="resultats"><?= count($comptes) ?> compte<?= count($comptes) > 1 ? 's' : '' ?> actif<?= count($comptes) > 1 ? 's' : '' ?></p>

	<p>« Réinitialiser » envoie à l'utilisateur un lien pour choisir lui-même un nouveau mot de passe (valable <?= htmlspecialchars($dureeLien) ?>). Vous ne voyez jamais son mot de passe.</p>

	<table>
		<tr>
			<th>Nom</th>
			<th>E-mail</th>
			<th>Rôle</th>
			<th>Mot de passe</th>
		</tr>
		<?php foreach ($comptes as $compte) { ?>
			<tr>
				<td><?= htmlspecialchars($compte['nom']) ?></td>
				<td><?= htmlspecialchars($compte['email']) ?></td>
				<td><?= htmlspecialchars($compte['role']) ?></td>
				<td class="actions-ligne">
					<form method="post" action="/admin/comptes/<?= (int) $compte['id'] ?>/reinitialiser"
						data-confirmer="<?= htmlspecialchars('Envoyer un lien de réinitialisation à ' . $compte['email'] . ' ?') ?>">
						<input type="hidden" name="<?= Csrf::CHAMP ?>" value="<?= $jeton ?>">
						<button type="submit" class="bouton bouton-discret"><i class="bi bi-key"></i> Réinitialiser</button>
					</form>
				</td>
			</tr>
		<?php } ?>
	</table>
</section>
