<?php use App\Core\Csrf; ?>

<section class="page-heading">
    <p class="eyebrow">ACCÈS</p>
    <h1>Créer un compte</h1>
    <p>Le compte créé a le rôle « utilisateur ». Un administrateur peut ensuite modifier ce rôle.</p>
</section>

<?php if (!empty($errors['form'])): ?>
    <div class="notice error-notice" role="alert">
        <strong>Erreur :</strong>
        <?= htmlspecialchars($errors['form'], ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>

<form class="form-card" method="post" action="/register">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">

    <div class="form-grid">
        <div class="form-field form-field-full">
            <label for="email">E-mail <span aria-hidden="true">*</span></label>
            <input id="email" name="email" type="email" required maxlength="180" autocomplete="username" value="<?= htmlspecialchars($values['email'], ENT_QUOTES, 'UTF-8') ?>" aria-describedby="email_error">
            <?php if (!empty($errors['email'])): ?>
                <small id="email_error" class="field-error"><?= htmlspecialchars($errors['email'], ENT_QUOTES, 'UTF-8') ?></small>
            <?php endif; ?>
        </div>

        <div class="form-field">
            <label for="password">Mot de passe <span aria-hidden="true">*</span></label>
            <input id="password" name="password" type="password" required minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="password_help password_error">
            <small id="password_help">8 caractères minimum.</small>
            <?php if (!empty($errors['password'])): ?>
                <small id="password_error" class="field-error"><?= htmlspecialchars($errors['password'], ENT_QUOTES, 'UTF-8') ?></small>
            <?php endif; ?>
        </div>

        <div class="form-field">
            <label for="password_confirmation">Confirmer le mot de passe <span aria-hidden="true">*</span></label>
            <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="password_confirmation_error">
            <?php if (!empty($errors['password_confirmation'])): ?>
                <small id="password_confirmation_error" class="field-error"><?= htmlspecialchars($errors['password_confirmation'], ENT_QUOTES, 'UTF-8') ?></small>
            <?php endif; ?>
        </div>
    </div>

    <div class="form-actions">
        <button class="button" type="submit">Créer mon compte</button>
        <a class="button button-secondary" href="/login">J'ai déjà un compte</a>
    </div>
</form>
