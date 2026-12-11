<section class="page-heading order-heading">
    <div>
        <p class="eyebrow">VENTES</p>
        <h1>Commandes</h1>
        <p><?= !empty($canManage) ? 'Toutes les commandes.' : 'Vos commandes.' ?></p>
    </div>
    <a class="button" href="/orders/create">Créer une commande</a>
</section>

<?php if (!empty($flash)): ?>
    <div class="notice success-notice" role="status">
        <?= htmlspecialchars($flash, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>

<?php if (empty($orders)): ?>
    <div class="empty-state">
        <h2>Aucune commande pour le moment</h2>
        <p>Créez une première commande pour commencer.</p>
    </div>
<?php else: ?>
    <div class="table-wrapper">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Numéro</th>
                    <th>Client</th>
                    <th>Statut</th>
                    <th>Total</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <td><?= htmlspecialchars($order['order_number'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($order['first_name'] . ' ' . $order['last_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><span class="status status-<?= htmlspecialchars($order['status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($order['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td><?= number_format((float) $order['total_amount'], 0, ',', ' ') ?> Ar</td>
                        <td class="table-actions">
                            <a href="/orders/<?= (int) $order['id'] ?>">Voir</a>
                            <?php if ($order['status'] === 'draft'): ?>
                                <a href="/orders/<?= (int) $order['id'] ?>/edit">Modifier</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
