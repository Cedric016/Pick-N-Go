<?php use App\Core\Csrf; ?>

<section class="page-heading">
    <p class="eyebrow"><?= te('Compte') ?></p>
    <h1><?= te('Mon profil') ?></h1>
    <p><?= te('Rôle :') ?> <strong><?= te($role) ?></strong>. <?= te('Seul un administrateur peut modifier le rôle.') ?></p>
</section>

<?php require VIEW_PATH . DIRECTORY_SEPARATOR . 'partials' . DIRECTORY_SEPARATOR . 'flash.php'; ?>

<section class="confirm-card" aria-labelledby="email-status-title">
    <h2 id="email-status-title"><?= te('Adresse e-mail') ?></h2>
    <?php if (!empty($emailVerified)): ?>
        <p><?= te('Votre adresse est vérifiée. Vous pouvez modifier des données (clients, produits, commandes).') ?></p>
    <?php else: ?>
        <p><?= te('Votre adresse n’est pas encore vérifiée. Vous pouvez consulter le catalogue et votre profil, mais pas modifier de données.') ?></p>
        <form method="post" action="/verify/resend">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
            <button class="button button-secondary" type="submit"><?= te('Renvoyer le lien de vérification') ?></button>
        </form>
    <?php endif; ?>
    <?php if (!empty($pendingEmail)): ?>
        <p><?= te('Changement en attente : un lien de confirmation a été envoyé à {email}. Votre adresse actuelle reste active jusqu’à cette confirmation.', ['email' => $pendingEmail]) ?></p>
    <?php endif; ?>
</section>

<form class="form-card" method="post" action="/profile">
    <h2><?= te('Informations du compte') ?></h2>

    <?php if (!empty($profileErrors)): ?>
        <div class="notice error-notice form-error-summary" role="alert">
            <strong><?= te('Vérifiez les champs signalés :') ?></strong>
            <ul>
                <?php foreach ($profileErrors as $error): ?>
                    <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">

    <div class="form-grid">
        <div class="form-field">
            <label for="first_name"><?= te('Prénom') ?></label>
            <input id="first_name" name="first_name" maxlength="80" value="<?= htmlspecialchars($profile['first_name'], ENT_QUOTES, 'UTF-8') ?>" aria-describedby="first_name_error">
            <?php if (!empty($profileErrors['first_name'])): ?>
                <small id="first_name_error" class="field-error"><?= htmlspecialchars($profileErrors['first_name'], ENT_QUOTES, 'UTF-8') ?></small>
            <?php endif; ?>
        </div>

        <div class="form-field">
            <label for="last_name"><?= te('Nom') ?></label>
            <input id="last_name" name="last_name" maxlength="80" value="<?= htmlspecialchars($profile['last_name'], ENT_QUOTES, 'UTF-8') ?>" aria-describedby="last_name_error">
            <?php if (!empty($profileErrors['last_name'])): ?>
                <small id="last_name_error" class="field-error"><?= htmlspecialchars($profileErrors['last_name'], ENT_QUOTES, 'UTF-8') ?></small>
            <?php endif; ?>
        </div>

        <div class="form-field form-field-full">
            <label for="email"><?= te('E-mail') ?> <span aria-hidden="true">*</span></label>
            <input id="email" name="email" type="email" required maxlength="180" autocomplete="username" value="<?= htmlspecialchars($profile['email'], ENT_QUOTES, 'UTF-8') ?>" aria-describedby="email_error">
            <?php if (!empty($profileErrors['email'])): ?>
                <small id="email_error" class="field-error"><?= htmlspecialchars($profileErrors['email'], ENT_QUOTES, 'UTF-8') ?></small>
            <?php endif; ?>
        </div>
    </div>

    <div class="form-actions">
        <button class="button" type="submit"><?= te('Enregistrer le profil') ?></button>
    </div>
</form>

<form class="form-card" method="post" action="/profile/preferences">
    <h2><?= te('Préférences') ?></h2>
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">

    <div class="form-grid">
        <div class="form-field">
            <label for="language"><?= te('Langue de l’interface') ?></label>
            <select id="language" name="language" required>
                <?php foreach (\App\Core\Lang::AVAILABLE as $code => $name): ?>
                    <option value="<?= $code ?>" lang="<?= $code ?>" <?= $preferences['language'] === $code ? 'selected' : '' ?>><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-field-full">
            <label class="filter-check">
                <input type="checkbox" name="notifications" value="1" aria-describedby="notifications_help" <?= $preferences['notifications_enabled'] ? 'checked' : '' ?>>
                <span><?= te('Recevoir un e-mail quand le statut d’une de mes commandes change') ?></span>
            </label>
            <small id="notifications_help"><?= te('Les e-mails de sécurité (mot de passe, vérification d’adresse) sont toujours envoyés.') ?></small>
        </div>
    </div>

    <div class="form-actions">
        <button class="button" type="submit"><?= te('Enregistrer les préférences') ?></button>
    </div>
</form>

<form class="form-card" method="post" action="/profile/password">
    <h2><?= te('Changer le mot de passe') ?></h2>

    <?php if (!empty($passwordErrors)): ?>
        <div class="notice error-notice form-error-summary" role="alert">
            <strong><?= te('Vérifiez les champs signalés :') ?></strong>
            <ul>
                <?php foreach ($passwordErrors as $error): ?>
                    <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">

    <div class="form-grid">
        <div class="form-field form-field-full">
            <label for="current_password"><?= te('Mot de passe actuel') ?> <span aria-hidden="true">*</span></label>
            <input id="current_password" name="current_password" type="password" required autocomplete="current-password" aria-describedby="current_password_error">
            <?php if (!empty($passwordErrors['current_password'])): ?>
                <small id="current_password_error" class="field-error"><?= htmlspecialchars($passwordErrors['current_password'], ENT_QUOTES, 'UTF-8') ?></small>
            <?php endif; ?>
        </div>

        <div class="form-field">
            <label for="new_password"><?= te('Nouveau mot de passe') ?> <span aria-hidden="true">*</span></label>
            <input id="new_password" name="new_password" type="password" required minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="new_password_help new_password_error">
            <small id="new_password_help"><?= te('8 caractères minimum.') ?></small>
            <?php if (!empty($passwordErrors['new_password'])): ?>
                <small id="new_password_error" class="field-error"><?= htmlspecialchars($passwordErrors['new_password'], ENT_QUOTES, 'UTF-8') ?></small>
            <?php endif; ?>
        </div>

        <div class="form-field">
            <label for="new_password_confirmation"><?= te('Confirmer le nouveau mot de passe') ?> <span aria-hidden="true">*</span></label>
            <input id="new_password_confirmation" name="new_password_confirmation" type="password" required minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="new_password_confirmation_error">
            <?php if (!empty($passwordErrors['new_password_confirmation'])): ?>
                <small id="new_password_confirmation_error" class="field-error"><?= htmlspecialchars($passwordErrors['new_password_confirmation'], ENT_QUOTES, 'UTF-8') ?></small>
            <?php endif; ?>
        </div>
    </div>

    <div class="form-actions">
        <button class="button" type="submit"><?= te('Changer le mot de passe') ?></button>
    </div>
</form>
