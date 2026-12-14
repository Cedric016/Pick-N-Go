<?php
use App\Core\Csrf;
$customerUrl = '/customers/' . (int) $customer['id'];
$breadcrumbs = [['Clients', '/customers'], [$customer['first_name'] . ' ' . $customer['last_name'], $customerUrl], ['Supprimer', null]];
?>

<section class="page-heading">
    <p class="eyebrow">Confirmation</p>
    <h1>Supprimer ce client ?</h1>
</section>

<?php require VIEW_PATH . DIRECTORY_SEPARATOR . 'customers' . DIRECTORY_SEPARATOR . '_flash.php'; ?>

<div class="confirm-card">
    <p>
        Voulez-vous supprimer
        <strong><?= htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name'], ENT_QUOTES, 'UTF-8') ?></strong> ?
    </p>
    <p>Le client sera placé dans la corbeille, d’où il pourra être restauré. Ses commandes restent consultables.</p>

    <form method="post" action="<?= $customerUrl ?>/delete">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
        <div class="form-actions">
            <button class="button button-danger" type="submit">Confirmer la suppression</button>
            <a class="button button-secondary" href="<?= $customerUrl ?>">Annuler</a>
        </div>
    </form>
</div>

<?php if (!empty($canPurge)): ?>
    <div class="confirm-card">
        <h2>Suppression définitive (administrateur)</h2>
        <?php if (!empty($hasOrders)): ?>
            <p>
                Ce client a des commandes : la suppression définitive est bloquée pour conserver l’historique.
                Utilisez la suppression logique ci-dessus.
            </p>
        <?php else: ?>
            <p>
                La suppression définitive efface le client de la base. Cette action est irréversible.
            </p>
            <form method="post" action="<?= $customerUrl ?>/purge">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
                <div class="form-actions">
                    <button class="button button-danger" type="submit">Supprimer définitivement</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
<?php endif; ?>
