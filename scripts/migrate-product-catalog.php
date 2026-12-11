<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit("Ce script s'exécute uniquement en ligne de commande.\n");
}

// Met à jour une base existante vers le catalogue « une image par produit » :
// - ajoute la colonne products.image ;
// - renomme la catégorie « Maison » en « Pack cuisine » ;
// - renomme les produits de départ et leur attache leur image ;
// - ajoute les produits manquants.
// Les prix et les stocks déjà saisis ne sont pas modifiés. Ne supprime aucune donnée.
// Le script peut être relancé sans effet supplémentaire.
$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';
require $root . '/app/Config/config.php';

use App\Core\Database;

// Même liste que la partie « products » de database/seed.sql.
// « previous » : ancien nom du produit de départ, renommé au lieu d'être dupliqué.
$catalog = [
    ['category' => 'Électronique', 'name' => 'Pack smartphone et audio noir', 'previous' => 'Écouteurs sans fil', 'description' => 'Smartphone, casque, écouteurs, montre connectée et batterie externe, en noir.', 'price' => 85000, 'stock' => 12, 'image' => 'electronique-1.png'],
    ['category' => 'Électronique', 'name' => 'Pack audio et connectés dorés', 'description' => 'Casque, montre, smartphone et enceinte dans une finition dorée.', 'price' => 120000, 'stock' => 8, 'image' => 'electronique-2.jpeg'],
    ['category' => 'Électronique', 'name' => 'Pack audio et montre connectée', 'description' => 'Casque, écouteurs et montre connectée en noir.', 'price' => 95000, 'stock' => 10, 'image' => 'electronique-3.jpeg'],
    ['category' => 'Mode', 'name' => 'Pack t-shirts', 'previous' => 'T-shirt en coton', 'description' => 'T-shirt uni, coton 100 %.', 'price' => 35000, 'stock' => 20, 'image' => 'mode-t-shirts.jpeg'],
    ['category' => 'Mode', 'name' => 'Pack sweat à capuche', 'description' => 'Sweat à capuche confortable pour toute la semaine.', 'price' => 55000, 'stock' => 12, 'image' => 'mode-sweat.jpeg'],
    ['category' => 'Mode', 'name' => 'Pack jogging', 'description' => 'Jogging confortable pour le sport et la détente.', 'price' => 42000, 'stock' => 16, 'image' => 'mode-jogging.jpeg'],
    ['category' => 'Pack cuisine', 'name' => 'Pack vaisselle de table', 'previous' => 'Lampe de chevet', 'description' => 'Assiettes, couverts et verres pour la table.', 'price' => 95000, 'stock' => 6, 'image' => 'cuisine-vaisselle.jpeg'],
    ['category' => 'Pack cuisine', 'name' => 'Pack couteaux de cuisine', 'description' => 'Couteaux de cuisine pour la préparation des repas.', 'price' => 35000, 'stock' => 9, 'image' => 'cuisine-couteaux.jpeg'],
    ['category' => 'Pack cuisine', 'name' => 'Pack spatules', 'description' => 'Spatules et ustensiles pour la cuisine.', 'price' => 12000, 'stock' => 25, 'image' => 'cuisine-spatules.jpeg'],
    ['category' => 'Beauté', 'name' => 'Pack maquillage', 'previous' => 'Savon artisanal', 'description' => 'Palette et produits de maquillage.', 'price' => 8000, 'stock' => 40, 'image' => 'beaute-maquillage.jpeg'],
    ['category' => 'Beauté', 'name' => 'Pack parfum', 'description' => 'Flacon de parfum pour un usage quotidien.', 'price' => 70000, 'stock' => 10, 'image' => 'beaute-parfum.jpeg'],
    ['category' => 'Beauté', 'name' => 'Pack vernis à ongles', 'description' => 'Vernis à ongles en plusieurs teintes.', 'price' => 15000, 'stock' => 25, 'image' => 'beaute-vernis.jpeg'],
    ['category' => 'Fournitures', 'name' => 'Pack carnets', 'previous' => 'Carnet classique', 'description' => 'Carnet pour les notes et le travail quotidien.', 'price' => 12000, 'stock' => 30, 'image' => 'fournitures-carnets.jpeg'],
    ['category' => 'Fournitures', 'name' => 'Pack sac à dos', 'description' => 'Sac à dos pour les cours et les déplacements.', 'price' => 45000, 'stock' => 15, 'image' => 'fournitures-sac-a-dos.jpeg'],
    ['category' => 'Fournitures', 'name' => 'Pack stylos', 'description' => 'Lot de stylos pour l’école et le bureau.', 'price' => 6000, 'stock' => 50, 'image' => 'fournitures-stylos.jpeg'],
    ['category' => 'Sport et loisirs', 'name' => 'Pack gourde de sport', 'previous' => 'Gourde réutilisable', 'description' => 'Gourde pratique pour les déplacements.', 'price' => 25000, 'stock' => 18, 'image' => 'sport-gourde.jpeg'],
    ['category' => 'Sport et loisirs', 'name' => 'Pack haltères', 'description' => 'Paire d’haltères pour le renforcement musculaire à domicile.', 'price' => 60000, 'stock' => 10, 'image' => 'sport-halteres.jpeg'],
    ['category' => 'Sport et loisirs', 'name' => 'Pack tapis de yoga', 'description' => 'Tapis antidérapant pour le yoga et les étirements.', 'price' => 40000, 'stock' => 14, 'image' => 'sport-tapis-yoga.jpeg'],
];

$pdo = Database::connection();
$imagePath = '/assets/img/products/';
$messages = [];

// 1. Colonne image.
$columns = array_column($pdo->query('PRAGMA table_info(products)')->fetchAll(), 'name');
if (!in_array('image', $columns, true)) {
    $pdo->exec('ALTER TABLE products ADD COLUMN image TEXT');
    $messages[] = 'Colonne products.image ajoutée.';
}

// 2. Catégorie « Maison » renommée en « Pack cuisine ».
$findCategory = $pdo->prepare('SELECT id FROM categories WHERE name = :name');
$findCategory->execute(['name' => 'Maison']);
$maisonId = $findCategory->fetchColumn();
$findCategory->execute(['name' => 'Pack cuisine']);
$packCuisineId = $findCategory->fetchColumn();

if ($maisonId !== false && $packCuisineId === false) {
    $pdo->prepare('UPDATE categories SET name = :name, description = :description WHERE id = :id')->execute([
        'name' => 'Pack cuisine',
        'description' => 'Vaisselle, couteaux et ustensiles de cuisine',
        'id' => $maisonId,
    ]);
    $messages[] = 'Catégorie « Maison » renommée en « Pack cuisine ».';
} elseif ($maisonId !== false && $packCuisineId !== false) {
    // Les deux existent déjà : on ne fusionne rien automatiquement.
    fwrite(STDERR, "Les catégories « Maison » et « Pack cuisine » existent toutes les deux. Corrigez-les à la main, puis relancez le script.\n");
    exit(1);
}

$findCategory->execute(['name' => 'Pack cuisine']);
$categoryIds = [];
$categoryNames = array_unique(array_column($catalog, 'category'));
foreach ($categoryNames as $categoryName) {
    $findCategory->execute(['name' => $categoryName]);
    $categoryIds[$categoryName] = $findCategory->fetchColumn();
}

$findProduct = $pdo->prepare('SELECT id FROM products WHERE category_id = :category_id AND name = :name');
$renameProduct = $pdo->prepare(
    'UPDATE products SET name = :name, description = :description, image = :image, updated_at = CURRENT_TIMESTAMP
     WHERE id = :id'
);
$setImage = $pdo->prepare('UPDATE products SET image = :image, updated_at = CURRENT_TIMESTAMP WHERE id = :id');
$insertProduct = $pdo->prepare(
    'INSERT INTO products (category_id, name, description, price, stock_quantity, image)
     VALUES (:category_id, :name, :description, :price, :stock, :image)'
);

foreach ($catalog as $item) {
    $categoryId = $categoryIds[$item['category']] ?: null;
    if ($categoryId === null) {
        $messages[] = "Catégorie « {$item['category']} » introuvable : produit « {$item['name']} » ignoré.";
        continue;
    }

    $image = $imagePath . $item['image'];
    $findProduct->execute(['category_id' => $categoryId, 'name' => $item['name']]);
    $existingId = $findProduct->fetchColumn();

    if ($existingId !== false) {
        $setImage->execute(['image' => $image, 'id' => $existingId]);
        continue;
    }

    if (isset($item['previous'])) {
        $findProduct->execute(['category_id' => $categoryId, 'name' => $item['previous']]);
        $previousId = $findProduct->fetchColumn();
        if ($previousId !== false) {
            $renameProduct->execute([
                'name' => $item['name'],
                'description' => $item['description'],
                'image' => $image,
                'id' => $previousId,
            ]);
            $messages[] = "Produit « {$item['previous']} » renommé en « {$item['name']} ».";
            continue;
        }
    }

    $insertProduct->execute([
        'category_id' => $categoryId,
        'name' => $item['name'],
        'description' => $item['description'],
        'price' => $item['price'],
        'stock' => $item['stock'],
        'image' => $image,
    ]);
    $messages[] = "Produit « {$item['name']} » ajouté.";
}

echo $messages === []
    ? "Le catalogue est déjà à jour.\n"
    : implode("\n", $messages) . "\n";
