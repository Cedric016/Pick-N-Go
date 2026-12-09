<section class="page-heading">
    <p class="eyebrow">PICK-N-GO</p>
    <h1>Catalogue des produits</h1>
    <p>Première lecture des produits enregistrés dans la base SQLite.</p>
</section>

<?php if (empty($products)): ?>
    <div class="empty-state">
        <h2>Aucun produit pour le moment</h2>
        <p>Ajoutez des catégories et des produits dans la base de données pour remplir ce catalogue.</p>
    </div>
<?php else: ?>
    <div class="product-grid">
        <?php foreach ($products as $product): ?>
            <article class="product-card">
                <p class="product-category"><?= htmlspecialchars($product['category_name'], ENT_QUOTES, 'UTF-8') ?></p>
                <h2><?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?></h2>
                <p><?= htmlspecialchars($product['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
                <div class="product-meta">
                    <strong><?= number_format((float) $product['price'], 0, ',', ' ') ?> Ar</strong>
                    <span>Stock : <?= (int) $product['stock_quantity'] ?></span>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
