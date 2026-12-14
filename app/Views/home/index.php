<?php
// Les six univers du catalogue, illustrés par une photo de produit réel.
$universes = [
    [t('Électronique'), '/assets/img/products/electronique-2.jpeg'],
    [t('Mode'), '/assets/img/products/mode-sweat.jpeg'],
    [t('Cuisine'), '/assets/img/products/cuisine-couteaux.jpeg'],
    [t('Beauté'), '/assets/img/products/beaute-parfum.jpeg'],
    [t('Fournitures'), '/assets/img/products/fournitures-sac-a-dos.jpeg'],
    [t('Sport et loisirs'), '/assets/img/products/sport-tapis-yoga.jpeg'],
];
?>
<section class="hero">
    <div class="hero-copy">
        <h1><?= te('Tout ce que vous cherchez,') ?><br><span><?= te('au même endroit.') ?></span></h1>
        <p class="hero-text">
            <?= te('Une sélection de produits dans six univers, de l\'électronique au sport. Parcourez le catalogue et passez commande en quelques clics avec PICK-N-GO.') ?>
        </p>
        <a class="button" href="/products"><?= te('Découvrir le catalogue') ?></a>
    </div>

    <ul class="hero-shelf" aria-label="<?= te('Univers du catalogue') ?>">
        <?php foreach ($universes as [$label, $image]): ?>
            <li class="shelf-item">
                <img src="<?= htmlspecialchars($image, ENT_QUOTES, 'UTF-8') ?>" alt="" loading="eager">
                <span><?= htmlspecialchars(t($label), ENT_QUOTES, 'UTF-8') ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
</section>

<section class="section">
    <div class="section-heading">
        <h2><?= te('Une boutique, plusieurs univers.') ?></h2>
    </div>
    <div class="info-grid">
        <article class="info-card">
            <h3><?= te('Des catégories variées') ?></h3>
            <p><?= te('Électronique, mode, cuisine, beauté, fournitures, sport et loisirs.') ?></p>
        </article>
        <article class="info-card">
            <h3><?= te('Un catalogue clair') ?></h3>
            <p><?= te('Chaque produit affiche sa catégorie, son prix et le stock disponible.') ?></p>
        </article>
        <article class="info-card">
            <h3><?= te('Des commandes suivies') ?></h3>
            <p><?= te('Créez une commande et suivez son statut, du brouillon à la livraison.') ?></p>
        </article>
    </div>
</section>
