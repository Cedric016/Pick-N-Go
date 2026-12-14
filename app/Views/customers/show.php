<?php $breadcrumbs = [[t('Clients'), '/customers'], [$customer['first_name'] . ' ' . $customer['last_name'], null]]; ?>
<section class="page-heading">
    <p class="eyebrow"><?= te('Administration') ?></p>
    <h1><?= htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name'], ENT_QUOTES, 'UTF-8') ?></h1>
</section>

<?php require VIEW_PATH . DIRECTORY_SEPARATOR . 'customers' . DIRECTORY_SEPARATOR . '_flash.php'; ?>

<dl class="detail-card">
    <div><dt><?= te('Prénom') ?></dt><dd><?= htmlspecialchars($customer['first_name'], ENT_QUOTES, 'UTF-8') ?></dd></div>
    <div><dt><?= te('Nom') ?></dt><dd><?= htmlspecialchars($customer['last_name'], ENT_QUOTES, 'UTF-8') ?></dd></div>
    <div><dt><?= te('E-mail') ?></dt><dd><?= htmlspecialchars($customer['email'] ?? t('Non renseigné'), ENT_QUOTES, 'UTF-8') ?></dd></div>
    <div><dt><?= te('Téléphone') ?></dt><dd><?= htmlspecialchars($customer['phone'] ?? t('Non renseigné'), ENT_QUOTES, 'UTF-8') ?></dd></div>
    <div><dt><?= te('Adresse') ?></dt><dd><?= nl2br(htmlspecialchars($customer['address'] ?? t('Non renseignée'), ENT_QUOTES, 'UTF-8')) ?></dd></div>
    <div><dt><?= te('Créé le') ?></dt><dd><?= htmlspecialchars($customer['created_at'], ENT_QUOTES, 'UTF-8') ?></dd></div>
</dl>

<div class="form-actions">
    <a class="button" href="/customers/<?= (int) $customer['id'] ?>/edit"><?= te('Modifier') ?></a>
    <?php if (!empty($canDelete)): ?>
        <a class="button button-danger" href="/customers/<?= (int) $customer['id'] ?>/delete"><?= te('Supprimer') ?></a>
    <?php endif; ?>
    <a class="button button-secondary" href="/customers"><?= te('Retour à la liste') ?></a>
</div>
