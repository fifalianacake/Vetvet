<?php
/**
 * Liste vide : message, consigne et actions possibles (maquette 04-liste-vide).
 *
 * @var string                     $message  ce qui se passe (« Aucun client ne correspond à « Razafy ». »)
 * @var string|null                $consigne ce que l'utilisateur peut faire ensuite
 * @var list<array{0:string,1:string,2:string,3?:bool}> $actions [libellé, url, icône Bootstrap, discret ?]
 * @var string|null                $icone    icône Bootstrap du message (bi-search, bi-inbox…)
 */
$consigne = $consigne ?? null;
$actions = $actions ?? [];
$icone = $icone ?? 'bi-inbox';
?>
<div class="liste-vide" role="status">
	<i class="bi <?= htmlspecialchars($icone) ?>" aria-hidden="true"></i>
	<p class="liste-vide-message"><?= htmlspecialchars($message) ?></p>
	<?php if ($consigne !== null) { ?>
		<p class="liste-vide-consigne"><?= htmlspecialchars($consigne) ?></p>
	<?php } ?>
	<?php if ($actions !== []) { ?>
		<p class="actions">
			<?php foreach ($actions as $action) { ?>
				<a class="bouton<?= !empty($action[3]) ? ' bouton-discret' : '' ?>" href="<?= htmlspecialchars($action[1]) ?>"><i class="bi <?= htmlspecialchars($action[2]) ?>" aria-hidden="true"></i> <?= htmlspecialchars($action[0]) ?></a>
			<?php } ?>
		</p>
	<?php } ?>
</div>
