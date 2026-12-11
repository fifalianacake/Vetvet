<?php


$ar = fn($montant) => number_format((float) $montant, 0, ',', ' ') . ' Ar';
$lignes = $anciens['lignes'];
?>
<section class="carte">
    <h1>Nouvelle commande</h1>

    <?php if (count($erreurs) > 0) { ?>
        <p class="message message-erreur" role="alert">La commande contient des erreurs.</p>
    <?php } ?>

    <form action="/factures/new" method="POST" novalidate> <?= \app\utils\Csrf::champ() ?>
        <div class="champ">
            <label for="customer_id">Client</label>
            <select id="customer_id" name="customer_id" required <?= isset($erreurs['customer_id']) ? 'aria-invalid="true" aria-describedby="erreur-customer_id"' : '' ?>>
                <option value="">Choisir un client</option>
                <?php foreach ($clients as $c) { ?>
                    <option value="<?= (int) $c['id'] ?>" <?= (string) $c['id'] === $anciens['customer_id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['nom']) ?></option>
                <?php } ?>
            </select>
            <?php if (isset($erreurs['customer_id'])) { ?>
                <p class="erreur-champ" id="erreur-customer_id"><?= htmlspecialchars($erreurs['customer_id']) ?> <i class="bi bi-info-circle-fill" aria-hidden="true"></i></p>
            <?php } ?>
        </div>

        <h2>Produits</h2>
        <p class="aide">Le prix enregistré pour chaque ligne est le prix unitaire actuel du produit au moment de l'enregistrement. Les lignes laissées vides sont ignorées.</p>
        <?php if (isset($erreurs['lignes'])) { ?>
            <p class="erreur-champ"><?= htmlspecialchars($erreurs['lignes']) ?> <i class="bi bi-info-circle-fill" aria-hidden="true"></i></p>
        <?php } ?>

        <table class="lignes-commande" data-lignes-commande>
            <tr>
                <th>Produit</th>
                <th>Quantité</th>
            </tr>
            <?php foreach ($lignes as $i => $ligne) { ?>
                <?php $erreur = $erreurs['ligne'][$i] ?? null; ?>
                <tr>
                    <td>
                        <select name="lignes[<?= $i ?>][product_id]" aria-label="Produit, ligne <?= $i + 1 ?>" <?= $erreur ? 'aria-invalid="true"' : '' ?>>
                            <option value="">Choisir un produit</option>
                            <?php foreach ($produits as $p) { ?>
                                <option value="<?= (int) $p['id'] ?>" data-pu="<?= (float) $p['pu'] ?>" <?= (string) $p['id'] === $ligne['product_id'] ? 'selected' : '' ?>><?= htmlspecialchars($p['libelle']) ?> · <?= $ar($p['pu']) ?></option>
                            <?php } ?>
                        </select>
                        <?php if ($erreur) { ?>
                            <p class="erreur-champ"><?= htmlspecialchars($erreur) ?> <i class="bi bi-info-circle-fill" aria-hidden="true"></i></p>
                        <?php } ?>
                    </td>
                    <td>
                        <input type="number" name="lignes[<?= $i ?>][qty]" min="1" max="1000" placeholder="Ex. 1" aria-label="Quantité, ligne <?= $i + 1 ?>" <?= $erreur ? 'aria-invalid="true" ' : '' ?>value="<?= htmlspecialchars($ligne['qty']) ?>">
                    </td>
                </tr>
            <?php } ?>
        </table>

        <!-- montant calculé dans le navigateur (public/js/app.js), à titre indicatif : caché si le JavaScript est désactivé -->
        <p class="total-commande" hidden>Montant de la commande : <strong data-total-commande aria-live="polite">0 Ar</strong></p>

        <p class="actions">
            <!-- « Enregistrer » en premier : c'est le bouton déclenché par la touche Entrée -->
            <button type="submit" name="action" value="enregistrer" class="bouton"><i class="bi bi-check-lg"></i> Enregistrer la commande</button>
            <?php if (count($lignes) < $maxLignes) { ?>
                <!-- renvoie le formulaire au serveur, qui le réaffiche avec une ligne vide de plus (sans JavaScript) -->
                <button type="submit" name="action" value="ajouter_ligne" class="bouton bouton-discret"><i class="bi bi-plus-lg"></i> Ajouter une ligne</button>
            <?php } ?>
            <a class="bouton bouton-discret" href="/factures"><i class="bi bi-arrow-left"></i> Retour aux commandes</a>
        </p>
    </form>
</section>
