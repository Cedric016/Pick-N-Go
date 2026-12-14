<?php
// Fil d'Ariane. $breadcrumbs = [[libellé, url ou null], ...] : le dernier élément (page courante) n'a pas de lien.
$esc = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>
<nav class="breadcrumb" aria-label="<?= te('Fil d\'Ariane') ?>">
    <ol>
        <li><a href="/"><?= te('Accueil') ?></a></li>
        <?php foreach ($breadcrumbs as [$label, $url]): ?>
            <li>
                <?php if ($url !== null): ?>
                    <a href="<?= $esc($url) ?>"><?= $esc($label) ?></a>
                <?php else: ?>
                    <span aria-current="page"><?= $esc($label) ?></span>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
</nav>
