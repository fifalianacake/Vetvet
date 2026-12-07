<?php
/** @var array<string,mixed> $user compte connecté */
?>
<section class="carte carte-large">
	<h1>Bonjour <?= htmlspecialchars($user['nom']) ?></h1>
	<p>Vous êtes connecté en tant que <strong><?= htmlspecialchars($user['role']) ?></strong>.</p>
</section>
