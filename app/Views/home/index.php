<?php
// Les six univers du catalogue, illustrés par une photo de produit réel.
$universes = [
    ['Électronique', '/assets/img/products/electronique-2.jpeg'],
    ['Mode', '/assets/img/products/mode-sweat.jpeg'],
    ['Cuisine', '/assets/img/products/cuisine-couteaux.jpeg'],
    ['Beauté', '/assets/img/products/beaute-parfum.jpeg'],
    ['Fournitures', '/assets/img/products/fournitures-sac-a-dos.jpeg'],
    ['Sport et loisirs', '/assets/img/products/sport-tapis-yoga.jpeg'],
];
?>
<section class="hero">
    <div class="hero-copy">
        <h1>Tout ce que vous cherchez,<br><span>au même endroit.</span></h1>
        <p class="hero-text">
            Une sélection de produits dans six univers, de l'électronique au sport.
            Parcourez le catalogue et passez commande en quelques clics avec PICK-N-GO.
        </p>
        <a class="button" href="/products">Découvrir le catalogue</a>
    </div>

    <ul class="hero-shelf" aria-label="Univers du catalogue">
        <?php foreach ($universes as [$label, $image]): ?>
            <li class="shelf-item">
                <img src="<?= htmlspecialchars($image, ENT_QUOTES, 'UTF-8') ?>" alt="" loading="eager">
                <span><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
</section>

<section class="section">
    <div class="section-heading">
        <h2>Une boutique, plusieurs univers.</h2>
    </div>
    <div class="info-grid">
        <article class="info-card">
            <h3>Des catégories variées</h3>
            <p>Électronique, mode, cuisine, beauté, fournitures, sport et loisirs.</p>
        </article>
        <article class="info-card">
            <h3>Un catalogue clair</h3>
            <p>Chaque produit affiche sa catégorie, son prix et le stock disponible.</p>
        </article>
        <article class="info-card">
            <h3>Des commandes suivies</h3>
            <p>Créez une commande et suivez son statut, du brouillon à la livraison.</p>
        </article>
    </div>
</section>
