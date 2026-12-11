<section class="page-heading product-heading">
    <div>
        <p class="eyebrow"><?= htmlspecialchars($product['category_name'], ENT_QUOTES, 'UTF-8') ?></p>
        <h1><?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?></h1>
    </div>
</section>

<?php if (!empty($flash)): ?>
    <div class="notice success-notice" role="status">
        <?= htmlspecialchars($flash, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>

<dl class="detail-card">
    <div><dt>Catégorie</dt><dd><?= htmlspecialchars($product['category_name'], ENT_QUOTES, 'UTF-8') ?></dd></div>
    <div><dt>Prix</dt><dd><?= number_format((float) $product['price'], 0, ',', ' ') ?> Ar</dd></div>
    <div><dt>Stock</dt><dd><?= (int) $product['stock_quantity'] ?></dd></div>
    <div><dt>Créé le</dt><dd><?= htmlspecialchars($product['created_at'], ENT_QUOTES, 'UTF-8') ?></dd></div>
    <div class="detail-card-full">
        <dt>Description</dt>
        <dd><?= nl2br(htmlspecialchars($product['description'] ?? 'Non renseignée', ENT_QUOTES, 'UTF-8')) ?></dd>
    </div>
</dl>

<div class="form-actions">
    <?php if (!empty($canWrite)): ?>
        <a class="button" href="/products/<?= (int) $product['id'] ?>/edit">Modifier</a>
        <a class="button button-danger" href="/products/<?= (int) $product['id'] ?>/delete">Supprimer</a>
    <?php endif; ?>
    <a class="button button-secondary" href="/products">Retour au catalogue</a>
</div>
