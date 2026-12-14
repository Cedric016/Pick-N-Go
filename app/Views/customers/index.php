<?php require VIEW_PATH . DIRECTORY_SEPARATOR . 'customers' . DIRECTORY_SEPARATOR . '_flash.php'; ?>

<section class="page-heading customer-heading">
    <div>
        <p class="eyebrow"><?= te('Administration') ?></p>
        <h1><?= te('Gestion des clients') ?></h1>
        <p><?= te($total > 1 ? '{n} clients actifs.' : '{n} client actif.', ['n' => (int) $total]) ?></p>
    </div>
    <a class="button" href="/customers/create"><?= te('Ajouter un client') ?></a>
</section>

<form class="search-form" method="get" action="/customers">
    <label for="q"><?= te('Rechercher un client') ?></label>
    <div class="search-row">
        <input id="q" type="search" name="q" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" placeholder="<?= te('Nom, e-mail ou téléphone') ?>">
        <button class="button" type="submit"><?= te('Rechercher') ?></button>
        <?php if ($search !== ''): ?>
            <a class="button button-secondary" href="/customers"><?= te('Effacer') ?></a>
        <?php endif; ?>
    </div>
</form>

<?php if (empty($customers)): ?>
    <div class="empty-state">
        <?php if ($search !== ''): ?>
            <h2><?= te('Aucun client ne correspond à cette recherche') ?></h2>
            <p><?= te('Essayez un autre nom, une autre adresse e-mail ou un autre téléphone.') ?></p>
            <a class="button button-secondary" href="/customers"><?= te('Effacer la recherche') ?></a>
        <?php else: ?>
            <h2><?= te('La liste des clients est vide') ?></h2>
            <p><?= te('Ajoutez votre premier client pour commencer à gérer votre clientèle.') ?></p>
            <a class="button" href="/customers/create"><?= te('Ajouter le premier client') ?></a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="table-wrapper">
        <table class="data-table">
            <thead>
                <tr>
                    <th><?= te('Nom') ?></th>
                    <th><?= te('E-mail') ?></th>
                    <th><?= te('Téléphone') ?></th>
                    <th><?= te('Actions') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($customers as $customer): ?>
                    <tr>
                        <td><?= htmlspecialchars($customer['last_name'] . ' ' . $customer['first_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($customer['email'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($customer['phone'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="table-actions">
                            <a href="/customers/<?= (int) $customer['id'] ?>"><?= te('Voir') ?></a>
                            <a href="/customers/<?= (int) $customer['id'] ?>/edit"><?= te('Modifier') ?></a>
                            <?php if (!empty($canDelete)): ?>
                                <a class="danger-link" href="/customers/<?= (int) $customer['id'] ?>/delete"><?= te('Supprimer') ?></a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($pages > 1): ?>
        <nav class="pagination" aria-label="<?= te('Pagination des clients') ?>">
            <?php for ($pageNumber = 1; $pageNumber <= $pages; $pageNumber++): ?>
                <?php
                    $query = http_build_query(array_filter([
                        'q' => $search,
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
