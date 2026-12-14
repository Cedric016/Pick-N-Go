<?php $breadcrumbs = [[t('Catalogue'), '/products'], [$product['name'], null]]; ?>
<section class="page-heading product-heading">
    <div>
        <p class="eyebrow"><?= htmlspecialchars($product['category_name'], ENT_QUOTES, 'UTF-8') ?></p>
        <h1><?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?></h1>
    </div>
</section>

<?php require VIEW_PATH . DIRECTORY_SEPARATOR . 'partials' . DIRECTORY_SEPARATOR . 'flash.php'; ?>

<div class="product-detail<?= empty($product['image']) ? ' product-detail-no-image' : '' ?>">
<?php if (!empty($product['image'])): ?>
    <img class="product-image product-image-large" src="<?= htmlspecialchars($product['image'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?>">
<?php endif; ?>

<dl class="detail-card">
    <div><dt><?= te('Catégorie') ?></dt><dd><?= htmlspecialchars($product['category_name'], ENT_QUOTES, 'UTF-8') ?></dd></div>
    <div><dt><?= te('Prix') ?></dt><dd><?= number_format((float) $product['price'], 0, ',', ' ') ?> Ar</dd></div>
    <div><dt><?= te('Stock') ?></dt><dd><?= (int) $product['stock_quantity'] ?></dd></div>
    <div><dt><?= te('Créé le') ?></dt><dd><?= htmlspecialchars($product['created_at'], ENT_QUOTES, 'UTF-8') ?></dd></div>
    <div class="detail-card-full">
        <dt><?= te('Description') ?></dt>
        <dd><?= nl2br(htmlspecialchars($product['description'] ?? t('Non renseignée'), ENT_QUOTES, 'UTF-8')) ?></dd>
    </div>
</dl>
</div>

<div class="form-actions">
    <?php if (!empty($canWrite)): ?>
        <a class="button" href="/products/<?= (int) $product['id'] ?>/edit"><?= te('Modifier') ?></a>
        <a class="button button-danger" href="/products/<?= (int) $product['id'] ?>/delete"><?= te('Supprimer') ?></a>
    <?php endif; ?>
    <a class="button button-secondary" href="/products"><?= te('Retour au catalogue') ?></a>
</div>
