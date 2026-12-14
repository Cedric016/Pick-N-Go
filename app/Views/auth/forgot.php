<?php use App\Core\Csrf; ?>

<section class="page-heading">
    <p class="eyebrow">Accès</p>
    <h1>Mot de passe oublié</h1>
    <p>Saisissez votre adresse e-mail. Si un compte existe, un lien de réinitialisation vous sera envoyé.</p>
</section>

<?php require VIEW_PATH . DIRECTORY_SEPARATOR . 'partials' . DIRECTORY_SEPARATOR . 'flash.php'; ?>

<?php if (!empty($errors['form'])): ?>
    <div class="notice error-notice" role="alert">
        <strong>Erreur :</strong>
        <?= htmlspecialchars($errors['form'], ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>

<form class="form-card" method="post" action="/password/forgot">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">

    <div class="form-grid">
        <div class="form-field form-field-full">
            <label for="email">E-mail <span aria-hidden="true">*</span></label>
            <input id="email" name="email" type="email" required maxlength="180" autocomplete="username" value="<?= htmlspecialchars($values['email'], ENT_QUOTES, 'UTF-8') ?>" aria-describedby="email_error">
            <?php if (!empty($errors['email'])): ?>
                <p class="field-error" id="email_error">Erreur : <?= htmlspecialchars($errors['email'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
        </div>
    </div>

    <div class="form-actions">
        <button class="button" type="submit">Envoyer le lien</button>
        <a class="button button-secondary" href="/login">Retour à la connexion</a>
    </div>
</form>
