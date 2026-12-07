<?php

use app\utils\Flash;

$icones = ['succes' => '✓', 'erreur' => '✕', 'avertissement' => '⚠'];
$libelles = ['succes' => 'Succès', 'erreur' => 'Erreur', 'avertissement' => 'Attention'];

foreach (Flash::lire() as $message) {
	$type = isset($icones[$message['type']]) ? $message['type'] : 'erreur';
	?>
	<p class="message message-<?= $type ?>" role="<?= $type === 'succes' ? 'status' : 'alert' ?>">
		<span aria-hidden="true"><?= $icones[$type] ?></span>
		<strong><?= $libelles[$type] ?> :</strong>
		<?= htmlspecialchars($message['texte']) ?>
	</p>
<?php } ?>
