<?php
use App\Core\Csrf;
$breadcrumbs = [[t('Catalogue'), '/products'], [$product['name'], '/products/' . (int) $product['id']], [t('Supprimer'), null]];
?>

<section class="page-heading">
    <p class="eyebrow"><?= te('Confirmation') ?></p>
    <h1><?= te('Supprimer ce produit ?') ?></h1>
</section>

<?php require VIEW_PATH . DIRECTORY_SEPARATOR . 'partials' . DIRECTORY_SEPARATOR . 'flash.php'; ?>

<div class="confirm-card">
    <p>
        <?= te('Voulez-vous supprimer') ?>
        <strong><?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?></strong> ?
    </p>
    <p><?= te('Le produit sera placé dans la corbeille, d’où il pourra être restauré. Il reste lié aux commandes passées.') ?></p>

    <form method="post" action="/products/<?= (int) $product['id'] ?>/delete">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
        <div class="form-actions">
            <button class="button button-danger" type="submit"><?= te('Confirmer la suppression') ?></button>
            <a class="button button-secondary" href="/products/<?= (int) $product['id'] ?>"><?= te('Annuler') ?></a>
        </div>
    </form>
</div>

<?php if (!empty($canPurge)): ?>
    <div class="confirm-card">
        <h2><?= te('Suppression définitive (administrateur)') ?></h2>
        <?php if (!empty($inOrders)): ?>
            <p>
                <?= te('Ce produit figure dans des commandes : la suppression définitive est bloquée pour conserver l’historique. Utilisez la suppression logique ci-dessus.') ?>
            </p>
        <?php else: ?>
            <p>
                <?= te('La suppression définitive efface le produit de la base. Cette action est irréversible.') ?>
            </p>
            <form method="post" action="/products/<?= (int) $product['id'] ?>/purge">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
                <div class="form-actions">
                    <button class="button button-danger" type="submit"><?= te('Supprimer définitivement') ?></button>
                </div>
            </form>
        <?php endif; ?>
    </div>
<?php endif; ?>
