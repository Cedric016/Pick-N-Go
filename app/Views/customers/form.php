<?php
use App\Core\Csrf;
$breadcrumbs = $customer['id'] === null
    ? [[t('Clients'), '/customers'], [t('Nouveau client'), null]]
    : [[t('Clients'), '/customers'], [$customer['first_name'] . ' ' . $customer['last_name'], '/customers/' . (int) $customer['id']], [t('Modifier'), null]];
?>

<section class="page-heading">
    <p class="eyebrow"><?= te('Administration') ?></p>
    <h1><?= htmlspecialchars(t($title), ENT_QUOTES, 'UTF-8') ?></h1>
</section>

<?php require VIEW_PATH . DIRECTORY_SEPARATOR . 'customers' . DIRECTORY_SEPARATOR . '_flash.php'; ?>

<form class="form-card" method="<?= htmlspecialchars($method, ENT_QUOTES, 'UTF-8') ?>" action="<?= htmlspecialchars($action, ENT_QUOTES, 'UTF-8') ?>">
    <?php if (!empty($errors)): ?>
        <div class="notice error-notice form-error-summary" role="alert">
            <strong><?= te('Vérifiez les champs signalés :') ?></strong>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
    <?php if ($customer['id'] === null): ?>
        <input type="hidden" name="form_token" value="<?= \App\Models\FormSubmission::newToken() ?>" autocomplete="off">
    <?php endif; ?>

    <div class="form-grid">
        <div class="form-field">
            <label for="first_name"><?= te('Prénom') ?> <span aria-hidden="true">*</span></label>
            <input id="first_name" name="first_name" required minlength="2" maxlength="80" value="<?= htmlspecialchars($customer['first_name'], ENT_QUOTES, 'UTF-8') ?>" aria-describedby="first_name_error">
            <?php if (!empty($errors['first_name'])): ?>
                <small id="first_name_error" class="field-error"><?= htmlspecialchars($errors['first_name'], ENT_QUOTES, 'UTF-8') ?></small>
            <?php endif; ?>
        </div>

        <div class="form-field">
            <label for="last_name"><?= te('Nom') ?> <span aria-hidden="true">*</span></label>
            <input id="last_name" name="last_name" required minlength="2" maxlength="80" value="<?= htmlspecialchars($customer['last_name'], ENT_QUOTES, 'UTF-8') ?>" aria-describedby="last_name_error">
            <?php if (!empty($errors['last_name'])): ?>
                <small id="last_name_error" class="field-error"><?= htmlspecialchars($errors['last_name'], ENT_QUOTES, 'UTF-8') ?></small>
            <?php endif; ?>
        </div>

        <div class="form-field">
            <label for="email"><?= te('E-mail') ?></label>
            <input id="email" name="email" type="email" maxlength="180" value="<?= htmlspecialchars($customer['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" aria-describedby="email_error">
            <?php if (!empty($errors['email'])): ?>
                <small id="email_error" class="field-error"><?= htmlspecialchars($errors['email'], ENT_QUOTES, 'UTF-8') ?></small>
            <?php endif; ?>
        </div>

        <div class="form-field">
            <label for="phone"><?= te('Téléphone') ?></label>
            <input id="phone" name="phone" maxlength="30" value="<?= htmlspecialchars($customer['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>" aria-describedby="phone_error">
            <?php if (!empty($errors['phone'])): ?>
                <small id="phone_error" class="field-error"><?= htmlspecialchars($errors['phone'], ENT_QUOTES, 'UTF-8') ?></small>
            <?php endif; ?>
        </div>

        <div class="form-field form-field-full">
            <label for="address"><?= te('Adresse') ?></label>
            <textarea id="address" name="address" maxlength="255" rows="4" aria-describedby="address_error"><?= htmlspecialchars($customer['address'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
            <?php if (!empty($errors['address'])): ?>
                <small id="address_error" class="field-error"><?= htmlspecialchars($errors['address'], ENT_QUOTES, 'UTF-8') ?></small>
            <?php endif; ?>
        </div>
    </div>

    <div class="form-actions">
        <button class="button" type="submit"><?= $customer['id'] === null ? t('Créer le client') : t('Enregistrer') ?></button>
        <a class="button button-secondary" href="<?= $customer['id'] === null ? '/customers' : '/customers/' . (int) $customer['id'] ?>"><?= te('Annuler') ?></a>
    </div>
</form>
