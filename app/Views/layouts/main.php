<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="PICK-N-GO, votre boutique en ligne.">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?> | PICK-N-GO</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <header class="site-header">
        <div class="container nav">
            <a class="brand" href="/">PICK<span>-N-</span>GO</a>
            <nav aria-label="Navigation principale">
                <a href="/">Accueil</a>
                <a href="/products">Produits</a>
                <a href="/customers">Clients</a>
            </nav>
        </div>
    </header>

    <main class="container page">
        <?= $content ?>
    </main>

    <footer class="site-footer">
        <div class="container">
            <p>&copy; <?= date('Y') ?> PICK-N-GO — Projet académique.</p>
        </div>
    </footer>
    <script src="/assets/js/app.js"></script>
</body>
</html>
