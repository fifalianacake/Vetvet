<section class="carte carte-large">
    <div class="titre-page">
        <h1>Clients</h1>
        <?php if ($peutModifier) { ?>
            <a class="bouton" href="/clients/create"><i class="bi bi-person-plus"></i> Nouveau client</a>
        <?php } ?>
    </div>

    <form action="/clients" method="GET" class="filtres">
        <input type="hidden" name="page" value="1">
        <input type="hidden" name="tri" value="<?= $tri ?>">
        <input type="hidden" name="ordre" value="<?= $ordre ?>">

        <span class="champ-recherche"><i class="bi bi-search"></i><input type="text" name="nom" placeholder="Nom" aria-label="Filtrer par nom" value="<?= htmlspecialchars($filtres['nom']) ?>"></span>
        <span class="champ-recherche"><i class="bi bi-search"></i><input type="text" name="telephone" placeholder="Telephone" aria-label="Filtrer par telephone" value="<?= htmlspecialchars($filtres['telephone']) ?>"></span>
        <span class="champ-recherche"><i class="bi bi-search"></i><input type="text" name="email" placeholder="Email" aria-label="Filtrer par email" value="<?= htmlspecialchars($filtres['email']) ?>"></span>

        <select name="nb_par_page">
            <option value="5" <?= $nbParPage == 5 ? 'selected' : '' ?>>5</option>
            <option value="10" <?= $nbParPage == 10 ? 'selected' : '' ?>>10</option>
            <option value="20" <?= $nbParPage == 20 ? 'selected' : '' ?>>20</option>
        </select>
        <!-- <button type="submit" class="bouton">Valider</button>
        <a class="bouton bouton-discret" href="/clients"><i class="bi bi-x-circle"></i> Reinitialiser</a> -->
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
    <?php if ($totalClients > 0) { ?>
        <p class="resultats"><?= $totalClients ?> client<?= $totalClients > 1 ? 's' : '' ?> trouvé<?= $totalClients > 1 ? 's' : '' ?></p>
    <?php } ?>
    <?php if ($totalPages == 0) { ?>
        <?php if (implode('', $filtres) === '') {
            $this->render('partials/liste-vide', [
                'message'  => 'Aucun client pour le moment.',
                'consigne' => $peutModifier
                    ? 'Ajoutez votre premier propriétaire pour commencer.'
                    : 'Les clients apparaîtront ici dès qu\'un gestionnaire les aura enregistrés.',
                'actions'  => $peutModifier ? [['Nouveau client', '/clients/create', 'bi-person-plus']] : [],
            ]);
        } else {
            $termes = implode(' · ', array_filter(array_map('trim', $filtres), 'strlen'));
            $this->render('partials/liste-vide', [
                'icone'    => 'bi-search',
                'message'  => 'Aucun client ne correspond à « ' . $termes . ' ».',
                'consigne' => 'Vérifiez l\'orthographe ou essayez avec moins de critères.',
                'actions'  => array_merge(
                    [['Réinitialiser les filtres', '/clients', 'bi-x-lg', true]],
                    $peutModifier ? [['Nouveau client', '/clients/create', 'bi-person-plus']] : []
                ),
            ]);
        } ?>
    <?php } else { ?>
    <table>
        <tr>
            <th><?= lienTri('nom', 'Nom', $tri, $ordre, $filtres, $nbParPage) ?></th>
            <th><?= lienTri('telephone', 'Telephone', $tri, $ordre, $filtres, $nbParPage) ?></th>
            <th><?= lienTri('email', 'Email', $tri, $ordre, $filtres, $nbParPage) ?></th>
            <?php if ($peutModifier) { ?>
                <th>Action</th>
            <?php } ?>
        </tr>

        <?php foreach ($clients as $cli) { ?>
            <tr>
                <td><a href="/clients/<?= (int) $cli['id'] ?>"><?= htmlspecialchars($cli['nom']) ?></a></td>
                <td><?= htmlspecialchars($cli['telephone'] ?? '') ?></td>
                <td><?= htmlspecialchars($cli['email'] ?? '') ?></td>
                <?php if ($peutModifier) { ?>
                    <td class="actions-ligne">
                        <a href="/clients/<?= (int) $cli['id'] ?>/edit"><i class="bi bi-pencil"></i> Modifier</a>
                        <?php if ($peutSupprimer) { ?>
                            <form action="/clients/<?= (int) $cli['id'] ?>/delete" method="POST" data-confirmer="<?= htmlspecialchars('Supprimer le client ' . $cli['nom'] . ' ?') ?>"> <?= \app\utils\Csrf::champ() ?>
                                <button type="submit" class="bouton-lien"><i class="bi bi-trash"></i> Supprimer</button>
                            </form>
                        <?php } ?>
                    </td>
                <?php } ?>

            </tr>
        <?php } ?>
    </table>
    <?php } ?>

    <?php $filtresUrl = '&' . http_build_query($filtres) . '&tri=' . $tri . '&ordre=' . $ordre; ?>
    <?php if ($totalPages > 1): ?>
        <nav class="pagination" aria-label="Pagination">
            <?php if ($pageActuelle > 1): ?>
                <a href="/clients?page=<?= $pageActuelle - 1 ?>&nb_par_page=<?= $nbParPage ?><?= $filtresUrl ?>"><i class="bi bi-chevron-left"></i> Précédent</a>
            <?php endif; ?>

            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <a href="/clients?page=<?= $i ?>&nb_par_page=<?= $nbParPage ?><?= $filtresUrl ?>"<?= $i == $pageActuelle ? ' class="actif" aria-current="page"' : '' ?>>
                    <?= $i ?>
                </a>
            <?php endfor; ?>

            <?php if ($pageActuelle < $totalPages): ?>
                <a href="/clients?page=<?= $pageActuelle + 1 ?>&nb_par_page=<?= $nbParPage ?><?= $filtresUrl ?>">Suivant <i class="bi bi-chevron-right"></i></a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</section>
