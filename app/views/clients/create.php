<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vetvet - Nouveau client</title>
</head>

<body>
    <h1>Nouveau client</h1>

    <?php if (count($erreurs) > 0) { ?>
        <p style="color: red;">Le formulaire contient des erreurs.</p>
    <?php } ?>

    <!-- novalidate : on laisse le serveur faire toute la validation -->
    <form action="/clients/create" method="POST" novalidate>
        <p>
            <label for="nom">Nom *</label><br>
            <input type="text" id="nom" name="nom" value="<?= htmlspecialchars($anciens['nom']) ?>">
            <?php if (isset($erreurs['nom'])) { ?>
                <br><span style="color: red;"><?= htmlspecialchars($erreurs['nom']) ?></span>
            <?php } ?>
        </p>

        <p>
            <label for="telephone">Telephone</label><br>
            <input type="text" id="telephone" name="telephone" value="<?= htmlspecialchars($anciens['telephone']) ?>">
            <?php if (isset($erreurs['telephone'])) { ?>
                <br><span style="color: red;"><?= htmlspecialchars($erreurs['telephone']) ?></span>
            <?php } ?>
        </p>

        <p>
            <label for="email">Email</label><br>
            <input type="email" id="email" name="email" value="<?= htmlspecialchars($anciens['email']) ?>">
            <?php if (isset($erreurs['email'])) { ?>
                <br><span style="color: red;"><?= htmlspecialchars($erreurs['email']) ?></span>
            <?php } ?>
        </p>

        <input type="submit" value="Enregistrer">
        <a href="/clients">Annuler</a>
    </form>
</body>

</html>
