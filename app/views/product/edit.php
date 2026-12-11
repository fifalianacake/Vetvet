<section class="carte">
    <h1>Modifier le produit</h1>

    <?php if (count($erreurs) > 0) { ?>
        <p class="message message-erreur" role="alert">Le formulaire contient des erreurs.</p>
    <?php } ?>

    <form action="/produits/<?= (int) $id ?>/edit" method="POST" novalidate> <?= \app\utils\Csrf::champ() ?>
        <label for="libelle">Libelle <span class="requis" aria-hidden="true">*</span></label>
        <input type="text" id="libelle" name="libelle" <?= isset($erreurs['libelle']) ? 'aria-invalid="true" ' : '' ?>value="<?= htmlspecialchars($anciens['libelle']) ?>">
        <?php if (isset($erreurs['libelle'])) { ?>
            <p class="erreur-champ"><?= htmlspecialchars($erreurs['libelle']) ?> <i class="bi bi-info-circle-fill" aria-hidden="true"></i></p>
        <?php } ?>

        <label for="pu">Prix Unitaire <span class="requis" aria-hidden="true">*</span></label>
        <input type="number" id="pu" name="pu" placeholder="Ex. 25000" <?= isset($erreurs['pu']) ? 'aria-invalid="true" ' : '' ?>value="<?= htmlspecialchars((string) $anciens['pu']) ?>">
        <?php if (isset($erreurs['pu'])) { ?>
            <p class="erreur-champ"><?= htmlspecialchars($erreurs['pu']) ?> <i class="bi bi-info-circle-fill" aria-hidden="true"></i></p>
        <?php } ?>

        <label for="stock">Stock <span class="aide">(laisser vide si le produit n'est pas suivi en stock)</span></label>
        <input type="number" id="stock" name="stock" min="0" placeholder="Ex. 20" <?= isset($erreurs['stock']) ? 'aria-invalid="true" ' : '' ?>value="<?= htmlspecialchars((string) $anciens['stock']) ?>">
        <?php if (isset($erreurs['stock'])) { ?>
            <p class="erreur-champ"><?= htmlspecialchars($erreurs['stock']) ?> <i class="bi bi-info-circle-fill" aria-hidden="true"></i></p>
        <?php } ?>

        <label for="category_id">Categorie <span class="requis" aria-hidden="true">*</span></label>
        <select name="category_id" id="category_id" <?= isset($erreurs['category_id']) ? 'aria-invalid="true"' : '' ?>>
            <?php foreach ($categories as $cat) { ?>
                <!-- la catégorie actuelle (ou celle choisie avant l'erreur) reste sélectionnée -->
                <option value="<?= (int) $cat['id'] ?>" <?= (string) $cat['id'] === (string) $anciens['category_id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['libelle']) ?></option>
            <?php } ?>
        </select>
        <?php if (isset($erreurs['category_id'])) { ?>
            <p class="erreur-champ"><?= htmlspecialchars($erreurs['category_id']) ?> <i class="bi bi-info-circle-fill" aria-hidden="true"></i></p>
        <?php } ?>

        <p class="actions">
            <button type="submit" class="bouton"><i class="bi bi-check-lg"></i> Enregistrer</button>
            <a class="bouton bouton-discret" href="/produits/<?= (int) $id ?>"><i class="bi bi-arrow-left"></i> Retour à la fiche</a>
        </p>
    </form>
</section>
