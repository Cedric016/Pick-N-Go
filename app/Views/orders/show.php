<?php $breadcrumbs = [[t('Commandes'), '/orders'], [$order['order_number'], null]]; ?>
<section class="page-heading order-heading">
    <div>
        <p class="eyebrow"><?= te('Commande') ?></p>
        <h1><?= htmlspecialchars($order['order_number'], ENT_QUOTES, 'UTF-8') ?></h1>
        <p><?= te('Client :') ?> <?= htmlspecialchars($order['first_name'] . ' ' . $order['last_name'], ENT_QUOTES, 'UTF-8') ?></p>
    </div>
</section>

<?php require VIEW_PATH . DIRECTORY_SEPARATOR . 'partials' . DIRECTORY_SEPARATOR . 'flash.php'; ?>

<dl class="detail-card">
    <div><dt><?= te('Statut') ?></dt><dd><span class="status status-<?= htmlspecialchars($order['status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(t(\App\Models\Order::STATUS_LABELS[$order['status']] ?? $order['status']), ENT_QUOTES, 'UTF-8') ?></span></dd></div>
    <div><dt><?= te('Total') ?></dt><dd><?= number_format((float) $order['total_amount'], 0, ',', ' ') ?> Ar</dd></div>
    <div><dt><?= te('Créée le') ?></dt><dd><?= htmlspecialchars($order['created_at'], ENT_QUOTES, 'UTF-8') ?></dd></div>
</dl>

<div class="table-wrapper order-lines">
    <table class="data-table">
        <thead>
            <tr><th><?= te('Produit') ?></th><th><?= te('Prix unitaire') ?></th><th><?= te('Quantité') ?></th><th><?= te('Sous-total') ?></th></tr>
        </thead>
        <tbody>
            <?php foreach ($order['lines'] as $line): ?>
                <tr>
                    <td><?= htmlspecialchars($line['product_name'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= number_format((float) $line['unit_price'], 0, ',', ' ') ?> Ar</td>
                    <td><?= (int) $line['quantity'] ?></td>
                    <td><?= number_format((float) $line['unit_price'] * (int) $line['quantity'], 0, ',', ' ') ?> Ar</td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<section class="detail-card" aria-labelledby="history-title">
    <h2 id="history-title"><?= te('Historique des statuts') ?></h2>
    <?php if (empty($history)): ?>
        <p><?= te('Aucun changement enregistré pour cette commande. Les commandes créées avant la mise en place de l’historique n’ont pas de trace.') ?></p>
    <?php else: ?>
        <ol class="history-list">
            <?php foreach ($history as $entry): ?>
                <li>
                    <time datetime="<?= htmlspecialchars((string) $entry['created_at'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $entry['created_at'], ENT_QUOTES, 'UTF-8') ?></time>
                    —
                    <?= $entry['old_status'] === null
                        ? te('Création :') . ' ' . htmlspecialchars(t(\App\Models\Order::STATUS_LABELS[$entry['new_status']] ?? $entry['new_status']), ENT_QUOTES, 'UTF-8')
                        : htmlspecialchars(t(\App\Models\Order::STATUS_LABELS[$entry['old_status']] ?? $entry['old_status']) . ' → ' . t(\App\Models\Order::STATUS_LABELS[$entry['new_status']] ?? $entry['new_status']), ENT_QUOTES, 'UTF-8') ?>
                    <?= $entry['user_email'] !== null ? te('(par {email})', ['email' => $entry['user_email']]) : '' ?>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>
</section>

<?php if (!empty($canManage)): ?>
    <form class="form-card status-form" method="post" action="/orders/<?= (int) $order['id'] ?>/status">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(\App\Core\Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
        <label for="status"><?= te('Changer le statut') ?></label>
        <select id="status" name="status" required>
            <?php foreach (\App\Models\Order::STATUSES as $status): ?>
                <option value="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>" <?= $status === $order['status'] ? 'selected' : '' ?>><?= htmlspecialchars(t(\App\Models\Order::STATUS_LABELS[$status] ?? $status), ENT_QUOTES, 'UTF-8') ?></option>
            <?php endforeach; ?>
        </select>
        <button class="button" type="submit"><?= te('Mettre à jour') ?></button>
    </form>
<?php endif; ?>

<div class="form-actions">
    <?php if ($order['status'] === 'draft'): ?>
        <a class="button" href="/orders/<?= (int) $order['id'] ?>/edit"><?= te('Modifier') ?></a>
    <?php endif; ?>
    <a class="button button-secondary" href="/orders"><?= te('Retour aux commandes') ?></a>
</div>
