<?php
/**
 * @var list<array<string,mixed>> $lignes
 * @var list<string> $actions        actions présentes dans le journal
 * @var array{action:string,utilisateur:string,du:string,au:string} $filtres
 * @var int $total, $totalPages, $pageActuelle, $nbParPage
 */
use app\models\AuditLogModel;

$filtresActifs = array_filter($filtres, 'strlen');
$url = fn(int $page) => '/admin/journal?' . http_build_query(['page' => $page, 'nb_par_page' => $nbParPage] + $filtres);
?>
<section class="carte carte-large">
    <div class="titre-page">
        <h1>Journal des actions</h1>
    </div>

    <form action="/admin/journal" method="GET" class="filtres">
        <select name="action" aria-label="Filtrer par action">
            <option value="">Toutes les actions</option>
            <?php foreach ($actions as $a) { ?>
                <option value="<?= htmlspecialchars($a) ?>" <?= $a === $filtres['action'] ? 'selected' : '' ?>><?= htmlspecialchars(AuditLogModel::libelle($a)) ?></option>
            <?php } ?>
        </select>
        <span class="champ-recherche"><i class="bi bi-search"></i><input type="text" name="utilisateur" placeholder="Utilisateur ou e-mail" aria-label="Filtrer par utilisateur ou e-mail" value="<?= htmlspecialchars($filtres['utilisateur']) ?>"></span>
        <input type="date" name="du" aria-label="Du" title="Du" value="<?= htmlspecialchars($filtres['du']) ?>">
        <input type="date" name="au" aria-label="Au" title="Au" value="<?= htmlspecialchars($filtres['au']) ?>">
        <select name="nb_par_page" aria-label="Lignes par page">
            <?php foreach ([10, 20, 50] as $n) { ?>
                <option value="<?= $n ?>" <?= $nbParPage === $n ? 'selected' : '' ?>><?= $n ?></option>
            <?php } ?>
        </select>
        <button type="submit" class="bouton">Valider</button>
        <a class="bouton bouton-discret" href="/admin/journal"><i class="bi bi-x-circle"></i> Reinitialiser</a>
    </form>

    <?php if ($total > 0) { ?>
        <p class="resultats"><?= $total ?> entrée<?= $total > 1 ? 's' : '' ?> trouvée<?= $total > 1 ? 's' : '' ?></p>
    <?php } ?>

    <?php if ($total === 0) { ?>
        <?php if ($filtresActifs === []) {
            $this->render('partials/liste-vide', [
                'message' => 'Le journal est vide.',
                'consigne' => 'Les connexions échouées et les autres actions sensibles apparaîtront ici.',
            ]);
        } else {
            $this->render('partials/liste-vide', [
                'icone' => 'bi-search',
                'message' => 'Aucune entrée ne correspond à ces filtres.',
                'actions' => [['Réinitialiser les filtres', '/admin/journal', 'bi-x-lg', true]],
            ]);
        } ?>
    <?php } else { ?>
        <table>
            <tr>
                <th>Date</th>
                <th>Action</th>
                <th>Utilisateur</th>
                <th>E-mail saisi</th>
                <th>Détails</th>
            </tr>
            <?php foreach ($lignes as $l) { ?>
                <tr>
                    <td><?= htmlspecialchars(date('d/m/Y H:i:s', strtotime($l['date']))) ?></td>
                    <td><?= htmlspecialchars(AuditLogModel::libelle($l['action'])) ?></td>
                    <td><?= $l['utilisateur'] !== null ? htmlspecialchars($l['utilisateur']) : '—' ?></td>
                    <td><?= htmlspecialchars($l['email'] ?? '') ?></td>
                    <td><?= htmlspecialchars($l['details'] ?? '') ?></td>
                </tr>
            <?php } ?>
        </table>

        <?php if ($totalPages > 1) { ?>
            <nav class="pagination" aria-label="Pagination">
                <?php if ($pageActuelle > 1) { ?>
                    <a href="<?= htmlspecialchars($url($pageActuelle - 1)) ?>"><i class="bi bi-chevron-left"></i> Précédent</a>
                <?php } ?>
                <?php for ($i = 1; $i <= $totalPages; $i++) { ?>
                    <a href="<?= htmlspecialchars($url($i)) ?>"<?= $i === $pageActuelle ? ' class="actif" aria-current="page"' : '' ?>><?= $i ?></a>
                <?php } ?>
                <?php if ($pageActuelle < $totalPages) { ?>
                    <a href="<?= htmlspecialchars($url($pageActuelle + 1)) ?>">Suivant <i class="bi bi-chevron-right"></i></a>
                <?php } ?>
            </nav>
        <?php } ?>
    <?php } ?>
</section>
