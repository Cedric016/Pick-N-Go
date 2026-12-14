<?php
use App\Core\Csrf;
$breadcrumbs = $order['id'] === null
    ? [[t('Commandes'), '/orders'], [t('Nouvelle commande'), null]]
    : [[t('Commandes'), '/orders'], [$order['order_number'], '/orders/' . (int) $order['id']], [t('Modifier'), null]];
?>

<section class="page-heading">
    <p class="eyebrow"><?= te('Commande') ?></p>
    <h1><?= htmlspecialchars(t($title), ENT_QUOTES, 'UTF-8') ?></h1>
</section>

<?php require VIEW_PATH . DIRECTORY_SEPARATOR . 'partials' . DIRECTORY_SEPARATOR . 'flash.php'; ?>

<form class="form-card" method="<?= htmlspecialchars($method, ENT_QUOTES, 'UTF-8') ?>" action="<?= htmlspecialchars($action, ENT_QUOTES, 'UTF-8') ?>">
    <?php if (!empty($errors)): ?>
        <div class="notice error-notice form-error-summary" role="alert">
            <strong><?= te('Vérifiez les champs signalés :') ?></strong>
            <ul><?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
    <?php if ($order['id'] === null): ?>
        <input type="hidden" name="form_token" value="<?= \App\Models\FormSubmission::newToken() ?>" autocomplete="off">
    <?php endif; ?>

    <?php if (!empty($canManage)): ?>
        <div class="form-field">
            <label for="customer_id"><?= te('Client') ?> <span aria-hidden="true">*</span></label>
            <select id="customer_id" name="customer_id" required>
                <option value=""><?= te('Choisissez un client') ?></option>
                <?php foreach ($customers as $customer): ?>
                    <option value="<?= (int) $customer['id'] ?>" <?= (string) $customer['id'] === (string) $order['customer_id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($customer['last_name'] . ' ' . $customer['first_name'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (!empty($errors['customer_id'])): ?>
                <small id="customer_id_error" class="field-error"><?= htmlspecialchars($errors['customer_id'], ENT_QUOTES, 'UTF-8') ?></small>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="order-line-list">
        <?php foreach ($order['lines'] as $line): ?>
            <div class="order-line-row">
                <div class="form-field">
                    <label><?= te('Produit') ?></label>
                    <select name="product_id[]" required aria-label="<?= te('Produit') ?>">
                        <option value=""><?= te('Choisissez un produit') ?></option>
                        <?php foreach ($products as $product): ?>
                            <option value="<?= (int) $product['id'] ?>" <?= (string) $product['id'] === (string) $line['product_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($product['name'] . ' — ' . number_format((float) $product['price'], 0, ',', ' ') . ' Ar', ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-field">
                    <label><?= te('Quantité') ?></label>
                    <input type="number" name="quantity[]" aria-label="<?= te('Quantité') ?>" min="1" step="1" required value="<?= htmlspecialchars((string) $line['quantity'], ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <button class="button button-danger remove-order-line" type="button"><?= te('Retirer') ?></button>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if (!empty($errors['lines'])): ?>
        <small id="lines_error" class="field-error"><?= htmlspecialchars($errors['lines'], ENT_QUOTES, 'UTF-8') ?></small>
    <?php endif; ?>

    <button class="button button-secondary" id="add-order-line" type="button"><?= te('Ajouter une ligne') ?></button>

    <div class="form-actions">
        <button class="button" type="submit"><?= $order['id'] === null ? t('Créer la commande') : t('Enregistrer') ?></button>
        <a class="button button-secondary" href="/orders"><?= te('Annuler') ?></a>
    </div>
</form>

<template id="order-line-template">
    <div class="order-line-row">
        <div class="form-field">
            <label><?= te('Produit') ?></label>
            <select name="product_id[]" required aria-label="<?= te('Produit') ?>">
                <option value=""><?= te('Choisissez un produit') ?></option>
                <?php foreach ($products as $product): ?>
                    <option value="<?= (int) $product['id'] ?>"><?= htmlspecialchars($product['name'] . ' — ' . number_format((float) $product['price'], 0, ',', ' ') . ' Ar', ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-field">
            <label><?= te('Quantité') ?></label>
            <input type="number" name="quantity[]" aria-label="<?= te('Quantité') ?>" min="1" step="1" required value="1">
        </div>
        <button class="button button-danger remove-order-line" type="button"><?= te('Retirer') ?></button>
    </div>
</template>
