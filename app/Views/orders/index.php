<section class="page-heading order-heading">
    <div>
        <p class="eyebrow"><?= te('Ventes') ?></p>
        <h1><?= te('Commandes') ?></h1>
        <p><?= !empty($canManage) ? t('Toutes les commandes.') : t('Vos commandes.') ?></p>
    </div>
    <a class="button" href="/orders/create"><?= te('Créer une commande') ?></a>
</section>

<?php require VIEW_PATH . DIRECTORY_SEPARATOR . 'partials' . DIRECTORY_SEPARATOR . 'flash.php'; ?>

<form class="filter-form" method="get" action="/orders" id="order-filter-form">
    <div class="filter-grid">
        <div class="form-field filter-search">
            <label for="q"><?= te('Recherche') ?></label>
            <input id="q" type="search" name="q" value="<?= htmlspecialchars($filters['q'], ENT_QUOTES, 'UTF-8') ?>" placeholder="<?= te('Numéro, client ou e-mail') ?>">
        </div>
        <div class="form-field">
            <label for="status"><?= te('Statut') ?></label>
            <select id="status" name="status">
                <option value=""><?= te('Tous les statuts') ?></option>
                <?php foreach (\App\Models\Order::STATUSES as $status): ?>
                    <option value="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>" <?= $filters['status'] === $status ? 'selected' : '' ?>><?= htmlspecialchars(t(\App\Models\Order::STATUS_LABELS[$status] ?? $status), ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-field">
            <label for="category_id"><?= te('Catégorie') ?></label>
            <select id="category_id" name="category_id">
                <option value=""><?= te('Toutes les catégories') ?></option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>" <?= $filters['category_id'] === (int) $category['id'] ? 'selected' : '' ?>><?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-field">
            <label for="from"><?= te('Depuis') ?></label>
            <input id="from" type="date" name="from" value="<?= htmlspecialchars($filters['from'], ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <div class="form-field">
            <label for="to"><?= te('Jusqu’au') ?></label>
            <input id="to" type="date" name="to" value="<?= htmlspecialchars($filters['to'], ENT_QUOTES, 'UTF-8') ?>">
        </div>
    </div>
    <label class="filter-check">
        <input type="checkbox" name="late" value="1" <?= $filters['late'] === '1' ? 'checked' : '' ?>>
        <?= te('En retard seulement (validées depuis plus de {days} jours, pas encore livrées)', ['days' => \App\Models\Order::LATE_AFTER_DAYS]) ?>
    </label>
    <input type="hidden" name="sort" value="<?= htmlspecialchars($filters['sort'], ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="direction" value="<?= htmlspecialchars($filters['direction'], ENT_QUOTES, 'UTF-8') ?>">
    <div class="form-actions">
        <button class="button" type="submit"><?= te('Appliquer') ?></button>
        <?php if ($hasFilters): ?>
            <a class="button button-secondary" href="/orders"><?= te('Effacer') ?></a>
        <?php endif; ?>
    </div>
</form>

<?php if (empty($orders)): ?>
    <div class="empty-state">
        <h2><?= $hasFilters ? t('Aucune commande ne correspond aux filtres') : t('Aucune commande pour le moment') ?></h2>
        <p><?= $hasFilters ? t('Modifiez vos critères ou effacez les filtres.') : t('Créez une première commande pour commencer.') ?></p>
    </div>
<?php else: ?>
    <div class="table-wrapper">
        <table class="data-table">
            <thead>
                <tr>
                    <?php
                        $sortLabels = [
                            'order_number' => t('Numéro'),
                            'customer' => t('Client'),
                            'status' => t('Statut'),
                            'total' => t('Total'),
                            'created_at' => t('Date'),
                        ];
                    ?>
                    <?php foreach ($sortLabels as $column => $label): ?>
                        <?php
                            $nextDirection = $filters['sort'] === $column && $filters['direction'] === 'asc' ? 'desc' : 'asc';
                            $query = array_merge($filters, ['sort' => $column, 'direction' => $nextDirection]);
                        ?>
                        <th>
                            <a href="/orders?<?= htmlspecialchars(http_build_query($query), ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                                <?= $filters['sort'] === $column ? ($filters['direction'] === 'asc' ? '▲' : '▼') : '' ?>
                            </a>
                        </th>
                    <?php endforeach; ?>
                    <th><?= te('Actions') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <td><?= htmlspecialchars($order['order_number'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($order['first_name'] . ' ' . $order['last_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><span class="status status-<?= htmlspecialchars($order['status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(t(\App\Models\Order::STATUS_LABELS[$order['status']] ?? $order['status']), ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td class="cell-number"><?= number_format((float) $order['total_amount'], 0, ',', ' ') ?> Ar</td>
                        <td class="cell-date"><?= htmlspecialchars((new DateTimeImmutable($order['created_at']))->format('d/m/Y H:i'), ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="table-actions">
                            <a href="/orders/<?= (int) $order['id'] ?>"><?= te('Voir') ?></a>
                            <?php if ($order['status'] === 'draft'): ?>
                                <a href="/orders/<?= (int) $order['id'] ?>/edit"><?= te('Modifier') ?></a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
