<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vetvet - Liste Clients</title>
</head>

<body>

    <form action="/clients" method="GET">
        <input type="hidden" name="page" value="1">

        <select name="nb_par_page">
            <option value="5" <?= $nbParPage == 5 ? 'selected' : '' ?>>5</option>
            <option value="10" <?= $nbParPage == 10 ? 'selected' : '' ?>>10</option>
            <option value="20" <?= $nbParPage == 20 ? 'selected' : '' ?>>20</option>
        </select>
        <input type="submit" value="Valider">
    </form>
    <table border="1">
        <tr>
            <th>Nom</th>
            <th>Telephone</th>
            <th>Email</th>
            <?php if ($peutSupprimer) { ?>
                <th>Action</th>
            <?php } ?>
        </tr>

        <?php foreach ($clients as $cli) { ?>
            <tr>
                <td><?= $cli['nom'] ?></td>
                <td><?= $cli['telephone'] ?></td>
                <td><?= $cli['email'] ?></td>
                <?php if ($peutSupprimer) { ?>
                    <td>
                        <form action="/clients/<?= (int) $cli['id'] ?>/delete" method="POST">
                            <input type="submit" value="Supprimer">
                        </form>
                    </td>
                <?php } ?>

            </tr>
        <?php } ?>
    </table>

    <?php if ($totalPages > 1): ?>
        <?php if ($pageActuelle > 1): ?>
            <a href="/clients?page=<?= $pageActuelle - 1 ?>&nb_par_page=<?= $nbParPage ?>">Précédent</a>
        <?php endif; ?>

        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="/clients?page=<?= $i ?>&nb_par_page=<?= $nbParPage ?>">
                <?= $i ?>
            </a>
        <?php endfor; ?>

        <?php if ($pageActuelle < $totalPages): ?>
            <a href="/clients?page=<?= $pageActuelle + 1 ?>&nb_par_page=<?= $nbParPage ?>">Suivant</a>
        <?php endif; ?>
    <?php endif; ?>
</body>

</html>