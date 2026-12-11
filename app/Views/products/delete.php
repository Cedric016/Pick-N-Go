<?php
use App\Core\Csrf;
$breadcrumbs = [['Catalogue', '/products'], [$product['name'], '/products/' . (int) $product['id']], ['Supprimer', null]];
?>

<section class="page-heading">
    <p class="eyebrow">CONFIRMATION</p>
    <h1>Supprimer ce produit ?</h1>
</section>

<?php require VIEW_PATH . DIRECTORY_SEPARATOR . 'partials' . DIRECTORY_SEPARATOR . 'flash.php'; ?>

<div class="confirm-card">
    <p>
        Voulez-vous supprimer
        <strong><?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?></strong> ?
    </p>
    <p>La suppression est logique : le produit disparaît du catalogue, mais reste lié aux commandes passées.</p>

    <form method="post" action="/products/<?= (int) $product['id'] ?>/delete">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
        <div class="form-actions">
            <button class="button button-danger" type="submit">Confirmer la suppression</button>
            <a class="button button-secondary" href="/products/<?= (int) $product['id'] ?>">Annuler</a>
        </div>
    </form>
</div>

<?php if (!empty($canPurge)): ?>
    <div class="confirm-card">
        <h2>Suppression définitive (administrateur)</h2>
        <?php if (!empty($inOrders)): ?>
            <p>
                Ce produit figure dans des commandes : la suppression définitive est bloquée pour conserver l’historique.
                Utilisez la suppression logique ci-dessus.
            </p>
        <?php else: ?>
            <p>
                La suppression définitive efface le produit de la base. Cette action est irréversible.
            </p>
            <form method="post" action="/products/<?= (int) $product['id'] ?>/purge">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
                <div class="form-actions">
                    <button class="button button-danger" type="submit">Supprimer définitivement</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
<?php endif; ?>
