<?php if (!empty($flash['message'])): ?>
    <?php $isError = ($flash['type'] ?? 'success') === 'error'; ?>
    <div class="notice <?= $isError ? 'error-notice' : 'success-notice' ?>" role="<?= $isError ? 'alert' : 'status' ?>">
        <strong><?= $isError ? 'Erreur :' : 'Succès :' ?></strong>
        <?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>
