<?php

$ar = fn($montant) => number_format((float) $montant, 0, ',', ' ') . ' Ar';

$lienTri = function ($colonne, $label) use ($tri, $ordre, $filtres, $nbParPage) {
    $nouvelOrdre = ($tri === $colonne && $ordre === 'ASC') ? 'DESC' : 'ASC';
    $fleche = $tri === $colonne ? ($ordre === 'ASC' ? ' ▲' : ' ▼') : '';
    $url = '/produits?page=1&nb_par_page=' . $nbParPage . '&tri=' . $colonne . '&ordre=' . $nouvelOrdre . '&' . http_build_query($filtres);
    return '<a href="' . htmlspecialchars($url) . '">' . $label . $fleche . '</a>';
};
?>
<section class="carte">
    <div class="titre-page">
        <h1>Produits</h1>
        <?php if ($peutModifier) { ?>
            <a class="bouton" href="/product/create"><i class="bi bi-plus-lg"></i> Nouveau produit</a>
        <?php } ?>
    </div>

    <form action="/produits" method="GET" class="filtres">
        <input type="hidden" name="page" value="1">
        <input type="hidden" name="tri" value="<?= $tri ?>">
        <input type="hidden" name="ordre" value="<?= $ordre ?>">

        <span class="champ-recherche"><i class="bi bi-search"></i><input type="text" name="libelle" placeholder="Libellé" aria-label="Filtrer par libellé" value="<?= htmlspecialchars($filtres['libelle']) ?>"></span>

        <select name="category_id" aria-label="Filtrer par catégorie">
            <option value="">Toutes les catégories</option>
            <?php foreach ($categories as $cat) { ?>
                <option value="<?= (int) $cat['id'] ?>" <?= (string) $cat['id'] === $filtres['category_id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['libelle']) ?></option>
            <?php } ?>
        </select>

        <select name="stock" aria-label="Filtrer par stock">
            <option value="">Tous les stocks</option>
            <option value="bas" <?= $filtres['stock'] === 'bas' ? 'selected' : '' ?>>Stock bas (<?= \app\models\ProductModel::SEUIL_STOCK_BAS ?> ou moins)</option>
        </select>

        <select name="nb_par_page" aria-label="Produits par page">
            <option value="5" <?= $nbParPage == 5 ? 'selected' : '' ?>>5</option>
            <option value="10" <?= $nbParPage == 10 ? 'selected' : '' ?>>10</option>
            <option value="20" <?= $nbParPage == 20 ? 'selected' : '' ?>>20</option>
        </select>
        <!-- <button type="submit" class="bouton">Valider</button>
        <a class="bouton bouton-discret" href="/produits"><i class="bi bi-x-circle"></i> Reinitialiser</a> -->
    </form>

    <?php if ($totalProduits > 0) { ?>
        <p class="resultats"><?= $totalProduits ?> produit<?= $totalProduits > 1 ? 's' : '' ?> trouvé<?= $totalProduits > 1 ? 's' : '' ?></p>
    <?php } ?>

    <?php if ($totalProduits == 0) { ?>
        <?php if (implode('', $filtres) === '') {
            $this->render('partials/liste-vide', [
                'message'  => 'Aucun produit pour le moment.',
                'consigne' => $peutModifier
                    ? 'Ajoutez le premier produit du catalogue.'
                    : 'Les produits apparaîtront ici dès qu\'un gestionnaire les aura ajoutés.',
                'actions'  => $peutModifier ? [['Nouveau produit', '/product/create', 'bi-plus-lg']] : [],
            ]);
        } else {
            $this->render('partials/liste-vide', [
                'icone'    => 'bi-search',
                'message'  => trim($filtres['libelle']) !== ''
                    ? 'Aucun produit ne correspond à « ' . trim($filtres['libelle']) . ' ».'
                    : ($filtres['stock'] === 'bas' ? 'Aucun produit en stock bas.' : 'Aucun produit dans cette catégorie.'),
                'consigne' => 'Vérifiez l\'orthographe ou choisissez une autre catégorie.',
                'actions'  => [['Réinitialiser les filtres', '/produits', 'bi-x-lg', true]],
            ]);
        } ?>
    <?php } else { ?>
    <table>
        <tr>
            <th><?= $lienTri('libelle', 'Libellé') ?></th>
            <th><?= $lienTri('categorie', 'Catégorie') ?></th>
            <th><?= $lienTri('pu', 'Prix unitaire') ?></th>
            <th><?= $lienTri('stock', 'Stock') ?></th>
            <?php if ($peutModifier) { ?>
                <th>Action</th>
            <?php } ?>
        </tr>

        <?php foreach ($produits as $p) { ?>
            <tr>
                <td><a href="/produits/<?= (int) $p['id'] ?>"><?= htmlspecialchars($p['libelle']) ?></a></td>
                <td><?= htmlspecialchars($p['categorie']) ?></td>
                <td><?= $ar($p['pu']) ?></td>
                <td>
                    <?php if ($p['stock'] === null) { ?>
                        <span title="Non suivi en stock">—</span>
                    <?php } elseif ((int) $p['stock'] === 0) { ?>
                        <i class="bi bi-exclamation-triangle" aria-hidden="true"></i> Rupture
                    <?php } else { ?>
                        <?= (int) $p['stock'] ?>
                    <?php } ?>
                </td>
                <?php if ($peutModifier) { ?>
                    <td class="actions-ligne">
                        <a href="/produits/<?= (int) $p['id'] ?>/edit"><i class="bi bi-pencil"></i> Modifier</a>
                    </td>
                <?php } ?>
            </tr>
        <?php } ?>
    </table>
    <?php } ?>

    <?php $filtresUrl = '&' . http_build_query($filtres) . '&tri=' . $tri . '&ordre=' . $ordre; ?>
    <?php if ($totalPages > 1) { ?>
        <nav class="pagination" aria-label="Pagination">
            <?php if ($pageActuelle > 1) { ?>
                <a href="/produits?page=<?= $pageActuelle - 1 ?>&nb_par_page=<?= $nbParPage ?><?= htmlspecialchars($filtresUrl) ?>"><i class="bi bi-chevron-left"></i> Précédent</a>
            <?php } ?>

            <?php for ($i = 1; $i <= $totalPages; $i++) { ?>
                <a href="/produits?page=<?= $i ?>&nb_par_page=<?= $nbParPage ?><?= htmlspecialchars($filtresUrl) ?>"<?= $i == $pageActuelle ? ' class="actif" aria-current="page"' : '' ?>><?= $i ?></a>
            <?php } ?>

            <?php if ($pageActuelle < $totalPages) { ?>
                <a href="/produits?page=<?= $pageActuelle + 1 ?>&nb_par_page=<?= $nbParPage ?><?= htmlspecialchars($filtresUrl) ?>">Suivant <i class="bi bi-chevron-right"></i></a>
            <?php } ?>
        </nav>
    <?php } ?>
</section>
