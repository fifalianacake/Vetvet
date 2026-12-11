<?php
/**
 * @var list<array{id:int,nom:string,email:string,id_role:int,role:string}> $comptes
 * @var list<array{id:int,libelle:string}> $roles
 * @var int    $moi       identifiant de l'administrateur connecté
 * @var string $dureeLien validité d'un lien de réinitialisation envoyé par l'administrateur
 */
use app\utils\Csrf;

// Un seul jeton pour toute la page : un seul formulaire peut être envoyé, et Csrf n'en garde que 20 par session
// (deux formulaires par ligne en consommeraient trop dès une dizaine de comptes).
$jeton = '<input type="hidden" name="' . Csrf::CHAMP . '" value="' . Csrf::generer() . '">';
?>
<section class="carte carte-large">
    <div class="titre-page">
        <h1>Comptes et rôles</h1>
    </div>
    <p class="resultats"><?= count($comptes) ?> compte<?= count($comptes) > 1 ? 's' : '' ?> actif<?= count($comptes) > 1 ? 's' : '' ?>. Le rôle prend effet à la prochaine page ouverte par la personne.</p>
    <p>« Réinitialiser » envoie à la personne un lien pour choisir elle-même un nouveau mot de passe (valable <?= htmlspecialchars($dureeLien) ?>). Vous ne voyez jamais son mot de passe.</p>

    <table>
        <tr>
            <th>Nom</th>
            <th>E-mail</th>
            <th>Rôle</th>
            <th>Mot de passe</th>
        </tr>
        <?php foreach ($comptes as $c) { ?>
            <tr>
                <td><?= htmlspecialchars($c['nom']) ?><?= (int) $c['id'] === $moi ? ' <span class="aide">(vous)</span>' : '' ?></td>
                <td><?= htmlspecialchars($c['email']) ?></td>
                <td>
                    <?php if ((int) $c['id'] === $moi) { ?>
                        <?= htmlspecialchars($c['role']) ?>
                    <?php } else { ?>
                        <form action="/admin/comptes/<?= (int) $c['id'] ?>/role" method="POST" data-confirmer="<?= htmlspecialchars('Changer le rôle de ' . $c['nom'] . ' ?') ?>"><?= $jeton ?>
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
                <td class="actions-ligne">
                    <form action="/admin/comptes/<?= (int) $c['id'] ?>/reinitialiser" method="POST" data-confirmer="<?= htmlspecialchars('Envoyer un lien de réinitialisation à ' . $c['email'] . ' ?') ?>"><?= $jeton ?>
                        <button type="submit" class="bouton bouton-discret"><i class="bi bi-key"></i> Réinitialiser</button>
                    </form>
                </td>
            </tr>
        <?php } ?>
    </table>
</section>
