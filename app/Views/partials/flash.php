<?php
// Message après une action. Accepte une chaîne (succès) ou ['type' => 'success'|'error', 'message' => ...].
// Le libellé « Succès » ou « Erreur » est toujours écrit, pour ne pas dépendre de la seule couleur.
$flashMessage = $flash ?? null;
if (is_string($flashMessage) && $flashMessage !== '') {
    $flashMessage = ['type' => 'success', 'message' => $flashMessage];
}
$flashIsError = is_array($flashMessage) && ($flashMessage['type'] ?? 'success') === 'error';
?>
<?php if (is_array($flashMessage) && ($flashMessage['message'] ?? '') !== ''): ?>
    <div class="notice <?= $flashIsError ? 'error-notice' : 'success-notice' ?>" role="<?= $flashIsError ? 'alert' : 'status' ?>">
        <strong><?= $flashIsError ? t('Erreur :') : t('Succès :') ?></strong>
        <?= htmlspecialchars(t((string) $flashMessage['message']), ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>
