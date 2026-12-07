<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vetvet - Liste Clients</title>
</head>

<body>
    <?php $this->render('partials/flash') ?>

    <form action="/clients" method="GET">
        <input type="hidden" name="page" value="1">
        <input type="hidden" name="tri" value="<?= $tri ?>">
        <input type="hidden" name="ordre" value="<?= $ordre ?>">

        <input type="text" name="nom" placeholder="Nom" value="<?= htmlspecialchars($filtres['nom']) ?>">
        <input type="text" name="telephone" placeholder="Telephone" value="<?= htmlspecialchars($filtres['telephone']) ?>">
        <input type="text" name="email" placeholder="Email" value="<?= htmlspecialchars($filtres['email']) ?>">

        <select name="nb_par_page">
            <option value="5" <?= $nbParPage == 5 ? 'selected' : '' ?>>5</option>
            <option value="10" <?= $nbParPage == 10 ? 'selected' : '' ?>>10</option>
            <option value="20" <?= $nbParPage == 20 ? 'selected' : '' ?>>20</option>
        </select>
        <input type="submit" value="Valider">
        <a href="/clients">Reinitialiser</a>
    </form>
    <?php
    function lienTri($colonne, $label, $tri, $ordre, $filtres, $nbParPage)
    {
        $nouvelOrdre = ($tri === $colonne && $ordre === 'ASC') ? 'DESC' : 'ASC';
        $fleche = '';
        if ($tri === $colonne) {
            $fleche = $ordre === 'ASC' ? ' ▲' : ' ▼';
        }
        $url = '/clients?page=1&nb_par_page=' . $nbParPage . '&tri=' . $colonne . '&ordre=' . $nouvelOrdre . '&' . http_build_query($filtres);
        return '<a href="' . htmlspecialchars($url) . '">' . $label . $fleche . '</a>';
    }
    ?>
    <?php if ($totalPages == 0) { ?>
        <?php if (implode('', $filtres) === '') { ?>
            <p>Aucun client pour le moment. Ajoutez votre premier propriétaire.</p>
        <?php } else { ?>
            <p>Aucun client ne correspond à votre recherche. <a href="/clients">Réinitialiser les filtres</a></p>
        <?php } ?>
    <?php } else { ?>
    <table border="1">
        <tr>
            <th><?= lienTri('nom', 'Nom', $tri, $ordre, $filtres, $nbParPage) ?></th>
            <th><?= lienTri('telephone', 'Telephone', $tri, $ordre, $filtres, $nbParPage) ?></th>
            <th><?= lienTri('email', 'Email', $tri, $ordre, $filtres, $nbParPage) ?></th>
            <?php if ($peutSupprimer) { ?>
                <th>Action</th>
            <?php } ?>
        </tr>

        <?php foreach ($clients as $cli) { ?>
            <tr>
                <td><a href="/clients/<?= (int) $cli['id'] ?>"><?= htmlspecialchars($cli['nom']) ?></a></td>
                <td><?= htmlspecialchars($cli['telephone'] ?? '') ?></td>
                <td><?= htmlspecialchars($cli['email'] ?? '') ?></td>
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
    <?php } ?>

    <?php $filtresUrl = '&' . http_build_query($filtres) . '&tri=' . $tri . '&ordre=' . $ordre; ?>
    <?php if ($totalPages > 1): ?>
        <?php if ($pageActuelle > 1): ?>
            <a href="/clients?page=<?= $pageActuelle - 1 ?>&nb_par_page=<?= $nbParPage ?><?= $filtresUrl ?>">Précédent</a>
        <?php endif; ?>

        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="/clients?page=<?= $i ?>&nb_par_page=<?= $nbParPage ?><?= $filtresUrl ?>">
                <?= $i ?>
            </a>
        <?php endfor; ?>

        <?php if ($pageActuelle < $totalPages): ?>
            <a href="/clients?page=<?= $pageActuelle + 1 ?>&nb_par_page=<?= $nbParPage ?><?= $filtresUrl ?>">Suivant</a>
        <?php endif; ?>
    <?php endif; ?>
</body>

</html>