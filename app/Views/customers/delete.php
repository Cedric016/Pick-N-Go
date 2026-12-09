<?php use App\Core\Csrf; ?>

<section class="page-heading">
    <p class="eyebrow">CONFIRMATION</p>
    <h1>Supprimer ce client ?</h1>
</section>

<?php require VIEW_PATH . DIRECTORY_SEPARATOR . 'customers' . DIRECTORY_SEPARATOR . '_flash.php'; ?>

<div class="confirm-card">
    <p>
        Voulez-vous supprimer
        <strong><?= htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name'], ENT_QUOTES, 'UTF-8') ?></strong> ?
    </p>
    <p>La suppression est logique : les données restent dans la base avec une date de suppression.</p>

    <form method="post" action="/customers/<?= (int) $customer['id'] ?>/delete">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
        <div class="form-actions">
            <button class="button button-danger" type="submit">Confirmer la suppression</button>
            <a class="button button-secondary" href="/customers/<?= (int) $customer['id'] ?>">Annuler</a>
        </div>
    </form>
</div>
