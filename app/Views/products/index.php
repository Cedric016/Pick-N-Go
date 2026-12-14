<section class="page-heading product-heading">
    <div>
        <h1>Catalogue des produits</h1>
        <p>Les produits actifs avec leur catégorie.</p>
    </div>
    <?php if (!empty($canWrite)): ?>
        <a class="button" href="/products/create">Ajouter un produit</a>
    <?php endif; ?>
</section>

<?php require VIEW_PATH . DIRECTORY_SEPARATOR . 'partials' . DIRECTORY_SEPARATOR . 'flash.php'; ?>

<?php if ($lowStockOnly): ?>
    <p class="filter-active">
        <strong>Filtre actif :</strong> stock inférieur à <?= (int) $lowStockThreshold ?>.
        <a class="kpi-link" href="/products">Voir tous les produits</a>
    </p>
<?php endif; ?>

<?php if (empty($products) && $lowStockOnly): ?>
    <div class="empty-state">
        <h2>Aucun produit en stock bas</h2>
        <p>Tous les produits ont un stock d'au moins <?= (int) $lowStockThreshold ?>.</p>
    </div>
<?php elseif (empty($products)): ?>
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
                <?php if (!empty($product['image'])): ?>
                    <img class="product-image" src="<?= htmlspecialchars($product['image'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                <?php endif; ?>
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
