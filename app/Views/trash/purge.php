<?php
use App\Core\Csrf;
$breadcrumbs = [[t('Corbeille'), '/corbeille'], [$item['label'], null], [t('Supprimer définitivement'), null]];
?>

<section class="page-heading">
    <p class="eyebrow"><?= te('Confirmation') ?></p>
    <h1><?= te('Supprimer définitivement ?') ?></h1>
</section>

<?php require VIEW_PATH . DIRECTORY_SEPARATOR . 'partials' . DIRECTORY_SEPARATOR . 'flash.php'; ?>

<div class="confirm-card">
    <p>
        <?= htmlspecialchars(t(\App\Models\Trash::TYPES[$item['type']]), ENT_QUOTES, 'UTF-8') ?> :
        <strong><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></strong>
    </p>
    <?php if ((int) $item['in_orders'] === 1): ?>
        <p><?= te('Cet élément est lié à des commandes : la suppression définitive est bloquée pour conserver l’historique.') ?></p>
        <div class="form-actions">
            <a class="button button-secondary" href="/corbeille"><?= te('Retour à la corbeille') ?></a>
        </div>
    <?php else: ?>
        <p><?= te('Les données seront effacées de la base. Cette action est irréversible.') ?></p>
        <form method="post" action="/corbeille/<?= htmlspecialchars($item['type'], ENT_QUOTES, 'UTF-8') ?>/<?= (int) $item['id'] ?>/purge">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
            <div class="form-actions">
                <button class="button button-danger" type="submit"><?= te('Supprimer définitivement') ?></button>
                <a class="button button-secondary" href="/corbeille"><?= te('Annuler') ?></a>
            </div>
        </form>
    <?php endif; ?>
</div>
