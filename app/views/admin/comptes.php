
<section class="carte carte-large">
    <div class="titre-page">
        <h1>Comptes et rôles</h1>
    </div>
    <p class="resultats"><?= count($comptes) ?> compte<?= count($comptes) > 1 ? 's' : '' ?> actif<?= count($comptes) > 1 ? 's' : '' ?>. Le rôle prend effet à la prochaine page ouverte par la personne.</p>

    <table>
        <tr>
            <th>Nom</th>
            <th>E-mail</th>
            <th>Rôle</th>
        </tr>
        <?php foreach ($comptes as $c) { ?>
            <tr>
                <td><?= htmlspecialchars($c['nom']) ?><?= (int) $c['id'] === $moi ? ' <span class="aide">(vous)</span>' : '' ?></td>
                <td><?= htmlspecialchars($c['email']) ?></td>
                <td>
                    <?php if ((int) $c['id'] === $moi) { ?>
                        <?= htmlspecialchars($c['role']) ?>
                    <?php } else { ?>
                        <form action="/admin/comptes/<?= (int) $c['id'] ?>/role" method="POST" data-confirmer="<?= htmlspecialchars('Changer le rôle de ' . $c['nom'] . ' ?') ?>"><?= \app\utils\Csrf::champ() ?>
                            <div class="role-ligne">
                                <select name="id_role" aria-label="Rôle de <?= htmlspecialchars($c['nom']) ?>">
                                    <?php foreach ($roles as $r) { ?>
                                        <option value="<?= (int) $r['id'] ?>" <?= (int) $r['id'] === (int) $c['id_role'] ? 'selected' : '' ?>><?= htmlspecialchars($r['libelle']) ?></option>
                                    <?php } ?>
                                </select>
                                <button type="submit" class="bouton bouton-discret">Modifier</button>
                            </div>
                        </form>
                    <?php } ?>
                </td>
            </tr>
        <?php } ?>
    </table>
</section>
