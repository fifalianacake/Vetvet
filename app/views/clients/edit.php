<section class="carte">
    <h1>Modifier le client</h1>

    <?php if (count($erreurs) > 0) { ?>
        <p class="message message-erreur" role="alert">Le formulaire contient des erreurs.</p>
    <?php } ?>

    <form action="/clients/<?= (int) $id ?>/edit" method="POST" novalidate> <?= \app\utils\Csrf::champ() ?>
        <label for="nom">Nom <span class="requis" aria-hidden="true">*</span></label>
        <input type="text" id="nom" name="nom" <?= isset($erreurs['nom']) ? 'aria-invalid="true" ' : '' ?>value="<?= htmlspecialchars($anciens['nom']) ?>">
        <?php if (isset($erreurs['nom'])) { ?>
            <p class="erreur-champ"><?= htmlspecialchars($erreurs['nom']) ?> <i class="bi bi-info-circle-fill" aria-hidden="true"></i></p>
        <?php } ?>

        <label for="telephone">Telephone</label>
        <input type="text" id="telephone" name="telephone" placeholder="Ex. 034 12 345 67" <?= isset($erreurs['telephone']) ? 'aria-invalid="true" ' : '' ?>value="<?= htmlspecialchars($anciens['telephone']) ?>">
        <?php if (isset($erreurs['telephone'])) { ?>
            <p class="erreur-champ"><?= htmlspecialchars($erreurs['telephone']) ?> <i class="bi bi-info-circle-fill" aria-hidden="true"></i></p>
        <?php } ?>

        <label for="email">Email</label>
        <input type="email" id="email" name="email" placeholder="Ex. nom@exemple.mg" <?= isset($erreurs['email']) ? 'aria-invalid="true" ' : '' ?>value="<?= htmlspecialchars($anciens['email']) ?>">
        <?php if (isset($erreurs['email'])) { ?>
            <p class="erreur-champ"><?= htmlspecialchars($erreurs['email']) ?> <i class="bi bi-info-circle-fill" aria-hidden="true"></i></p>
        <?php } ?>

        <p class="actions">
            <button type="submit" class="bouton"><i class="bi bi-check-lg"></i> Enregistrer</button>
            <a class="bouton bouton-discret" href="/clients/<?= (int) $id ?>"><i class="bi bi-arrow-left"></i> Retour à la fiche</a>
        </p>
    </form>
</section>
