<?php use App\Core\Csrf; ?>

<section class="page-heading">
    <p class="eyebrow">Accès</p>
    <h1>Connexion</h1>
    <p>Connectez-vous pour gérer les clients et les commandes.</p>
</section>

<?php require VIEW_PATH . DIRECTORY_SEPARATOR . 'partials' . DIRECTORY_SEPARATOR . 'flash.php'; ?>

<?php if (!empty($error)): ?>
    <div class="notice error-notice" role="alert">
        <strong>Erreur :</strong>
        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>

<form class="form-card" method="post" action="/login">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">

    <div class="form-grid">
        <div class="form-field form-field-full">
            <label for="email">E-mail <span aria-hidden="true">*</span></label>
            <input id="email" name="email" type="email" required maxlength="180" autocomplete="username" value="<?= htmlspecialchars($values['email'], ENT_QUOTES, 'UTF-8') ?>">
        </div>

        <div class="form-field form-field-full">
            <label for="password">Mot de passe <span aria-hidden="true">*</span></label>
            <input id="password" name="password" type="password" required autocomplete="current-password">
        </div>
    </div>

    <div class="form-actions">
        <button class="button" type="submit">Se connecter</button>
        <a class="button button-secondary" href="/register">Créer un compte</a>
    </div>
    <p><a href="/password/forgot">Mot de passe oublié ?</a></p>
</form>
