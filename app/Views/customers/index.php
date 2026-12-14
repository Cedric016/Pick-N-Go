<?php require VIEW_PATH . DIRECTORY_SEPARATOR . 'customers' . DIRECTORY_SEPARATOR . '_flash.php'; ?>

<section class="page-heading customer-heading">
    <div>
        <p class="eyebrow">Administration</p>
        <h1>Gestion des clients</h1>
        <?php if (!empty($showDeleted)): ?>
            <p><?= (int) $total ?> client<?= $total > 1 ? 's' : '' ?> supprimé<?= $total > 1 ? 's' : '' ?> logiquement.</p>
        <?php else: ?>
            <p><?= (int) $total ?> client<?= $total > 1 ? 's' : '' ?> actif<?= $total > 1 ? 's' : '' ?>.</p>
        <?php endif; ?>
    </div>
    <a class="button" href="/customers/create">Ajouter un client</a>
</section>

<?php if (!empty($canPurge)): ?>
    <p>
        <a href="<?= !empty($showDeleted) ? '/customers' : '/customers?deleted=1' ?>">
            <?= !empty($showDeleted) ? 'Voir les clients actifs' : 'Voir les clients supprimés (administrateur)' ?>
        </a>
    </p>
<?php endif; ?>

<form class="search-form" method="get" action="/customers">
    <label for="q">Rechercher un client</label>
    <?php if (!empty($showDeleted)): ?>
        <input type="hidden" name="deleted" value="1">
    <?php endif; ?>
    <div class="search-row">
        <input id="q" type="search" name="q" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" placeholder="Nom, e-mail ou téléphone">
        <button class="button" type="submit">Rechercher</button>
        <?php if ($search !== ''): ?>
            <a class="button button-secondary" href="/customers">Effacer</a>
        <?php endif; ?>
    </div>
</form>

<?php if (empty($customers)): ?>
    <div class="empty-state">
        <?php if ($search !== ''): ?>
            <h2>Aucun client ne correspond à cette recherche</h2>
            <p>Essayez un autre nom, une autre adresse e-mail ou un autre téléphone.</p>
            <a class="button button-secondary" href="/customers">Effacer la recherche</a>
        <?php else: ?>
            <h2>La liste des clients est vide</h2>
            <p>Ajoutez votre premier client pour commencer à gérer votre clientèle.</p>
            <a class="button" href="/customers/create">Ajouter le premier client</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="table-wrapper">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>E-mail</th>
                    <th>Téléphone</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($customers as $customer): ?>
                    <tr>
                        <td><?= htmlspecialchars($customer['last_name'] . ' ' . $customer['first_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($customer['email'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($customer['phone'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="table-actions">
                            <?php if (!empty($showDeleted)): ?>
                                <a href="/customers/<?= (int) $customer['id'] ?>/delete">Suppression définitive</a>
                            <?php else: ?>
                                <a href="/customers/<?= (int) $customer['id'] ?>">Voir</a>
                                <a href="/customers/<?= (int) $customer['id'] ?>/edit">Modifier</a>
                                <?php if (!empty($canDelete)): ?>
                                    <a class="danger-link" href="/customers/<?= (int) $customer['id'] ?>/delete">Supprimer</a>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($pages > 1): ?>
        <nav class="pagination" aria-label="Pagination des clients">
            <?php for ($pageNumber = 1; $pageNumber <= $pages; $pageNumber++): ?>
                <?php
                    $query = http_build_query(array_filter([
                        'q' => $search,
                        'deleted' => !empty($showDeleted) ? '1' : null,
                        'page' => $pageNumber,
                    ], static fn ($value) => $value !== null && $value !== ''));
                ?>
                <?php if ($pageNumber === $page): ?>
                    <span aria-current="page"><?= $pageNumber ?></span>
                <?php else: ?>
                    <a href="/customers?<?= htmlspecialchars($query, ENT_QUOTES, 'UTF-8') ?>"><?= $pageNumber ?></a>
                <?php endif; ?>
            <?php endfor; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
