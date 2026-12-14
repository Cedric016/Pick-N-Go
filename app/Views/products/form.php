<?php
use App\Core\Csrf;
$breadcrumbs = $product['id'] === null
    ? [[t('Catalogue'), '/products'], [t('Nouveau produit'), null]]
    : [[t('Catalogue'), '/products'], [$product['name'], '/products/' . (int) $product['id']], [t('Modifier'), null]];
?>

<section class="page-heading">
    <p class="eyebrow"><?= te('Catalogue') ?></p>
    <h1><?= htmlspecialchars(t($title), ENT_QUOTES, 'UTF-8') ?></h1>
</section>

<?php require VIEW_PATH . DIRECTORY_SEPARATOR . 'partials' . DIRECTORY_SEPARATOR . 'flash.php'; ?>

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
    <?php if ($product['id'] === null): ?>
        <input type="hidden" name="form_token" value="<?= \App\Models\FormSubmission::newToken() ?>" autocomplete="off">
    <?php endif; ?>

    <div class="form-grid">
        <div class="form-field form-field-full">
            <label for="category_id"><?= te('Catégorie') ?> <span aria-hidden="true">*</span></label>
            <select id="category_id" name="category_id" required aria-describedby="category_id_error">
                <option value=""><?= te('Choisissez une catégorie') ?></option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>" <?= (string) $category['id'] === (string) $product['category_id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (!empty($errors['category_id'])): ?>
                <small id="category_id_error" class="field-error"><?= htmlspecialchars($errors['category_id'], ENT_QUOTES, 'UTF-8') ?></small>
            <?php endif; ?>
        </div>

        <div class="form-field form-field-full">
            <label for="name"><?= te('Nom') ?> <span aria-hidden="true">*</span></label>
            <input id="name" name="name" required minlength="2" maxlength="120" value="<?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?>" aria-describedby="name_error">
            <?php if (!empty($errors['name'])): ?>
                <small id="name_error" class="field-error"><?= htmlspecialchars($errors['name'], ENT_QUOTES, 'UTF-8') ?></small>
            <?php endif; ?>
        </div>

        <div class="form-field form-field-full">
            <label for="description"><?= te('Description') ?></label>
            <textarea id="description" name="description" maxlength="1000" rows="5" aria-describedby="description_error"><?= htmlspecialchars($product['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
            <?php if (!empty($errors['description'])): ?>
                <small id="description_error" class="field-error"><?= htmlspecialchars($errors['description'], ENT_QUOTES, 'UTF-8') ?></small>
            <?php endif; ?>
        </div>

        <div class="form-field">
            <label for="price"><?= te('Prix (Ar)') ?> <span aria-hidden="true">*</span></label>
            <input id="price" name="price" type="number" required min="0" step="0.01" value="<?= htmlspecialchars((string) $product['price'], ENT_QUOTES, 'UTF-8') ?>" aria-describedby="price_error">
            <?php if (!empty($errors['price'])): ?>
                <small id="price_error" class="field-error"><?= htmlspecialchars($errors['price'], ENT_QUOTES, 'UTF-8') ?></small>
            <?php endif; ?>
        </div>

        <div class="form-field">
            <label for="stock_quantity"><?= te('Stock') ?> <span aria-hidden="true">*</span></label>
            <input id="stock_quantity" name="stock_quantity" type="number" required min="0" step="1" value="<?= htmlspecialchars((string) $product['stock_quantity'], ENT_QUOTES, 'UTF-8') ?>" aria-describedby="stock_quantity_error">
            <?php if (!empty($errors['stock_quantity'])): ?>
                <small id="stock_quantity_error" class="field-error"><?= htmlspecialchars($errors['stock_quantity'], ENT_QUOTES, 'UTF-8') ?></small>
            <?php endif; ?>
        </div>
    </div>

    <div class="form-actions">
        <button class="button" type="submit"><?= $product['id'] === null ? t('Créer le produit') : t('Enregistrer') ?></button>
        <a class="button button-secondary" href="<?= $product['id'] === null ? '/products' : '/products/' . (int) $product['id'] ?>"><?= te('Annuler') ?></a>
    </div>
</form>
