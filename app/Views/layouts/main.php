<?php
$currentPath = parse_url($_SERVER["REQUEST_URI"] ?? "/", PHP_URL_PATH) ?: "/";
// Repère la section affichée : "page" sur la page exacte, "true" dans ses sous-pages.
$navCurrent = static function (string $href) use ($currentPath): string {
    if ($currentPath === $href) {
        return " aria-current=\"page\"";
    }
    return $href !== "/" && str_starts_with($currentPath, $href . "/") ? " aria-current=\"true\"" : "";
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="PICK-N-GO, votre boutique en ligne.">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?> | PICK-N-GO</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600..800&family=Instrument+Sans:wght@400..700&display=swap">
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <header class="site-header">
        <div class="container nav">
            <a class="brand" href="/">PICK<span>-N-</span>GO</a>
            <nav aria-label="Navigation principale">
                <a href="/"<?= $navCurrent("/") ?>>Accueil</a>
                <a href="/products"<?= $navCurrent("/products") ?>>Produits</a>
                <?php if (\App\Core\Auth::check()): ?>
                    <a href="/orders"<?= $navCurrent("/orders") ?>>Commandes</a>
                    <a href="/customers"<?= $navCurrent("/customers") ?>>Clients</a>
                    <a href="/profile"<?= $navCurrent("/profile") ?>>Mon profil</a>
                    <?php if (\App\Core\Auth::hasRole(\App\Core\Auth::ROLE_MANAGER, \App\Core\Auth::ROLE_ADMIN)): ?>
                        <a href="/dashboard"<?= $navCurrent("/dashboard") ?>>Tableau de bord</a>
                        <a href="/corbeille"<?= $navCurrent("/corbeille") ?>>Corbeille</a>
                    <?php endif; ?>
                    <?php if (\App\Core\Auth::hasRole(\App\Core\Auth::ROLE_ADMIN)): ?>
                        <a href="/admin/journal"<?= $navCurrent("/admin/journal") ?>>Journal</a>
                        <a href="/admin/utilisateurs"<?= $navCurrent("/admin/utilisateurs") ?>>Rôles</a>
                    <?php endif; ?>
                    <span class="nav-user"><?= htmlspecialchars(\App\Core\Auth::user()['email'], ENT_QUOTES, 'UTF-8') ?></span>
                    <form class="nav-logout" method="post" action="/logout">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(\App\Core\Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
                        <button type="submit" class="link-button">Déconnexion</button>
                    </form>
                <?php else: ?>
                    <a href="/login"<?= $navCurrent("/login") ?>>Connexion</a>
                    <a href="/register"<?= $navCurrent("/register") ?>>Créer un compte</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="container page">
        <?php if (!empty($breadcrumbs)): ?>
            <?php require VIEW_PATH . DIRECTORY_SEPARATOR . 'partials' . DIRECTORY_SEPARATOR . 'breadcrumb.php'; ?>
        <?php endif; ?>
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
