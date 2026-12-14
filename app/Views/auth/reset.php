<?php use App\Core\Csrf; ?>

<section class="page-heading">
    <p class="eyebrow">Accès</p>
    <h1>Nouveau mot de passe</h1>
</section>

<?php require VIEW_PATH . DIRECTORY_SEPARATOR . 'partials' . DIRECTORY_SEPARATOR . 'flash.php'; ?>

<?php if (!$valid): ?>
    <div class="empty-state">
        <h2>Ce lien n’est plus valable</h2>
        <p>Il a expiré ou a déjà été utilisé. Demandez un nouveau lien de réinitialisation.</p>
        <a class="button" href="/password/forgot">Demander un nouveau lien</a>
    </div>
<?php else: ?>
    <?php if (!empty($errors['form'])): ?>
        <div class="notice error-notice" role="alert">
            <strong>Erreur :</strong>
            <?= htmlspecialchars($errors['form'], ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form class="form-card" method="post" action="/password/reset/<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">

        <div class="form-grid">
            <div class="form-field form-field-full">
                <label for="password">Nouveau mot de passe <span aria-hidden="true">*</span></label>
                <p class="field-help" id="password_help">8 à 72 caractères.</p>
                <input id="password" name="password" type="password" required minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="password_help password_error">
                <?php if (!empty($errors['password'])): ?>
                    <p class="field-error" id="password_error">Erreur : <?= htmlspecialchars($errors['password'], ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
            </div>

            <div class="form-field form-field-full">
                <label for="password_confirmation">Confirmer le mot de passe <span aria-hidden="true">*</span></label>
                <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="password_confirmation_error">
                <?php if (!empty($errors['password_confirmation'])): ?>
                    <p class="field-error" id="password_confirmation_error">Erreur : <?= htmlspecialchars($errors['password_confirmation'], ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-actions">
            <button class="button" type="submit">Enregistrer le mot de passe</button>
        </div>
    </form>
<?php endif; ?>
