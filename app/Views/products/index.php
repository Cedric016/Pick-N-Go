<section class="page-heading product-heading">
    <div>
        <p class="eyebrow">PICK-N-GO</p>
        <h1>Catalogue des produits</h1>
        <p>Les produits actifs avec leur catégorie.</p>
    </div>
    <?php if (!empty($canWrite)): ?>
        <a class="button" href="/products/create">Ajouter un produit</a>
    <?php endif; ?>
</section>

<?php if (!empty($flash)): ?>
    <div class="notice success-notice" role="status">
        <?= htmlspecialchars($flash, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>

<?php if (empty($products)): ?>
    <div class="empty-state">
        <h2>Aucun produit pour le moment</h2>
        <p>Ajoutez des catégories et des produits pour remplir ce catalogue.</p>
        <?php if (!empty($canWrite)): ?>
            <a class="button" href="/products/create">Ajouter le premier produit</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="product-grid">
        <?php foreach ($products as $product): ?>
            <article class="product-card">
                <p class="product-category"><?= htmlspecialchars($product['category_name'], ENT_QUOTES, 'UTF-8') ?></p>
                <h2>
                    <a href="/products/<?= (int) $product['id'] ?>">
                        <?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?>
                    </a>
                </h2>
                <p><?= htmlspecialchars($product['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
                <div class="product-meta">
                    <strong><?= number_format((float) $product['price'], 0, ',', ' ') ?> Ar</strong>
                    <span>Stock : <?= (int) $product['stock_quantity'] ?></span>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
