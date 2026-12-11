<?php


$ar = fn($montant) => number_format((float) $montant, 0, ',', ' ') . ' Ar';

$lienTri = function ($colonne, $label) use ($tri, $ordre, $filtres, $nbParPage) {
    $nouvelOrdre = ($tri === $colonne && $ordre === 'ASC') ? 'DESC' : 'ASC';
    $fleche = $tri === $colonne ? ($ordre === 'ASC' ? ' ▲' : ' ▼') : '';
    $url = '/factures?page=1&nb_par_page=' . $nbParPage . '&tri=' . $colonne . '&ordre=' . $nouvelOrdre . '&' . http_build_query($filtres);
    return '<a href="' . htmlspecialchars($url) . '">' . $label . $fleche . '</a>';
};
?>
<section class="carte">
    <div class="titre-page">
        <h1>Commandes</h1>
        <?php if ($peutCreer) { ?>
            <a class="bouton" href="/factures/new"><i class="bi bi-plus-lg"></i> Nouvelle commande</a>
        <?php } ?>
    </div>

    <form action="/factures" method="GET" class="filtres">
        <input type="hidden" name="page" value="1">
        <input type="hidden" name="tri" value="<?= $tri ?>">
        <input type="hidden" name="ordre" value="<?= $ordre ?>">

        <span class="champ-recherche"><i class="bi bi-search"></i><input type="text" name="client" placeholder="Client" aria-label="Filtrer par client" value="<?= htmlspecialchars($filtres['client']) ?>"></span>
        <input type="date" name="du" aria-label="Du" title="Du" value="<?= htmlspecialchars($filtres['du']) ?>">
        <input type="date" name="au" aria-label="Au" title="Au" value="<?= htmlspecialchars($filtres['au']) ?>">

        <select name="retard" aria-label="Filtrer par retard">
            <option value="">Toutes les commandes</option>
            <option value="1" <?= $filtres['retard'] === '1' ? 'selected' : '' ?>>En retard (validées depuis plus de <?= \app\models\OrderModel::DELAI_RETARD_JOURS ?> jours)</option>
        </select>

        <select name="nb_par_page" aria-label="Commandes par page">
            <option value="5" <?= $nbParPage == 5 ? 'selected' : '' ?>>5</option>
            <option value="10" <?= $nbParPage == 10 ? 'selected' : '' ?>>10</option>
            <option value="20" <?= $nbParPage == 20 ? 'selected' : '' ?>>20</option>
        </select>
        <!-- <button type="submit" class="bouton">Valider</button>
        <a class="bouton bouton-discret" href="/factures"><i class="bi bi-x-circle"></i> Reinitialiser</a> -->
    </form>

    <?php if ($totalCommandes > 0) { ?>
        <p class="resultats"><?= $totalCommandes ?> commande<?= $totalCommandes > 1 ? 's' : '' ?> trouvée<?= $totalCommandes > 1 ? 's' : '' ?></p>
    <?php } ?>

    <?php if ($totalCommandes == 0) { ?>
        <?php if (implode('', $filtres) === '') {
            $this->render('partials/liste-vide', [
                'message'  => 'Aucune commande pour le moment.',
                'consigne' => $peutCreer
                    ? 'Créez une commande pour un client : elle apparaîtra ici.'
                    : 'Les commandes apparaîtront ici dès qu\'elles seront saisies.',
                'actions'  => $peutCreer ? [['Nouvelle commande', '/factures/new', 'bi-plus-lg']] : [],
            ]);
        } else {
            $criteres = [];
            if (trim($filtres['client']) !== '') {
                $criteres[] = 'client « ' . trim($filtres['client']) . ' »';
            }
            if ($filtres['du'] !== '' || $filtres['au'] !== '') {
                $criteres[] = 'période choisie';
            }
            $this->render('partials/liste-vide', [
                'icone'    => 'bi-search',
                'message'  => 'Aucune commande ne correspond à vos critères (' . implode(', ', $criteres) . ').',
                'consigne' => 'Élargissez la période ou vérifiez le nom du client.',
                'actions'  => [['Réinitialiser les filtres', '/factures', 'bi-x-lg', true]],
            ]);
        } ?>
    <?php } else { ?>
    <table>
        <tr>
            <th><?= $lienTri('id', 'N°') ?></th>
            <th><?= $lienTri('date', 'Date') ?></th>
            <th><?= $lienTri('client', 'Client') ?></th>
            <th>Statut</th>
            <th><?= $lienTri('total', 'Total') ?></th>
        </tr>

        <?php foreach ($commandes as $c) { ?>
            <tr>
                <td><a href="/factures/<?= (int) $c['id'] ?>">Facture n° <?= (int) $c['id'] ?></a></td>
                <td><?= date('d/m/Y H:i', strtotime($c['date'])) ?></td>
                <td>
                    <?php if ($c['client_supprime'] === null) { ?>
                        <a href="/clients/<?= (int) $c['customer_id'] ?>"><?= htmlspecialchars($c['client_nom']) ?></a>
                    <?php } else { ?>
                        <?= htmlspecialchars($c['client_nom']) ?> (client supprimé)
                    <?php } ?>
                </td>
                <td><?= htmlspecialchars(\app\models\OrderModel::STATUTS[$c['statut']]) ?></td>
                <td><?= $ar($c['prix_total']) ?></td>
            </tr>
        <?php } ?>
    </table>
    <?php } ?>

    <?php $filtresUrl = '&' . http_build_query($filtres) . '&tri=' . $tri . '&ordre=' . $ordre; ?>
    <?php if ($totalPages > 1) { ?>
        <nav class="pagination" aria-label="Pagination">
            <?php if ($pageActuelle > 1) { ?>
                <a href="/factures?page=<?= $pageActuelle - 1 ?>&nb_par_page=<?= $nbParPage ?><?= htmlspecialchars($filtresUrl) ?>"><i class="bi bi-chevron-left"></i> Précédent</a>
            <?php } ?>

            <?php for ($i = 1; $i <= $totalPages; $i++) { ?>
                <a href="/factures?page=<?= $i ?>&nb_par_page=<?= $nbParPage ?><?= htmlspecialchars($filtresUrl) ?>"<?= $i == $pageActuelle ? ' class="actif" aria-current="page"' : '' ?>><?= $i ?></a>
            <?php } ?>

            <?php if ($pageActuelle < $totalPages) { ?>
                <a href="/factures?page=<?= $pageActuelle + 1 ?>&nb_par_page=<?= $nbParPage ?><?= htmlspecialchars($filtresUrl) ?>">Suivant <i class="bi bi-chevron-right"></i></a>
            <?php } ?>
        </nav>
    <?php } ?>
</section>
