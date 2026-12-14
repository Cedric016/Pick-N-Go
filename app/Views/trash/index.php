<?php
use App\Core\Csrf;
use App\Models\Trash;

$esc = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$hasFilters = $type !== '' || $search !== '';
$total = (int) $result['total'];
?>

<section class="page-heading">
    <p class="eyebrow">Administration</p>
    <h1>Corbeille</h1>
    <p><?= $total ?> élément<?= $total > 1 ? 's' : '' ?> supprimé<?= $total > 1 ? 's' : '' ?>. Un élément restauré retrouve sa place dans les listes.</p>
</section>

<?php require VIEW_PATH . DIRECTORY_SEPARATOR . 'partials' . DIRECTORY_SEPARATOR . 'flash.php'; ?>

<form class="filter-form" method="get" action="/corbeille">
    <div class="filter-grid">
        <div class="form-field">
            <label for="q">Recherche</label>
            <input id="q" type="search" name="q" value="<?= $esc($search) ?>" placeholder="Nom, e-mail ou catégorie">
        </div>
        <div class="form-field">
            <label for="type">Type</label>
            <select id="type" name="type">
                <option value="">Tous les types</option>
                <?php foreach (Trash::TYPES as $value => $label): ?>
                    <option value="<?= $esc($value) ?>" <?= $type === $value ? 'selected' : '' ?>><?= $esc($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="form-actions">
        <button class="button" type="submit">Filtrer</button>
        <?php if ($hasFilters): ?>
            <a class="button button-secondary" href="/corbeille">Effacer</a>
        <?php endif; ?>
    </div>
</form>

<?php if ($result['items'] === []): ?>
    <div class="empty-state">
        <h2><?= $hasFilters ? 'Aucun élément ne correspond' : 'La corbeille est vide' ?></h2>
        <p><?= $hasFilters ? 'Modifiez vos critères ou effacez les filtres.' : 'Les clients et les produits supprimés apparaîtront ici.' ?></p>
    </div>
<?php else: ?>
    <div class="table-wrapper">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Type</th>
                    <th>E-mail ou catégorie</th>
                    <th>Supprimé le (UTC)</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($result['items'] as $item): ?>
                    <?php $itemUrl = '/corbeille/' . $item['type'] . '/' . (int) $item['id']; ?>
                    <tr>
                        <td><?= $esc($item['label']) ?></td>
                        <td><?= $esc(Trash::TYPES[$item['type']]) ?></td>
                        <td><?= $item['detail'] !== '' ? $esc($item['detail']) : '—' ?></td>
                        <td class="cell-date"><?= $esc((new DateTimeImmutable($item['deleted_at']))->format('d/m/Y H:i')) ?></td>
                        <td>
                            <div class="trash-actions">
                                <form method="post" action="<?= $esc($itemUrl) ?>/restore">
                                    <input type="hidden" name="csrf_token" value="<?= $esc(Csrf::token()) ?>">
                                    <button class="button button-secondary" type="submit" aria-label="Restaurer <?= $esc($item['label']) ?>">Restaurer</button>
                                </form>
                                <?php if ((int) $item['in_orders'] === 1): ?>
                                    <span>Lié à des commandes : conservé</span>
                                <?php elseif ($canPurge): ?>
                                    <a class="button button-danger" href="<?= $esc($itemUrl) ?>/purge">Supprimer définitivement</a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($result['pages'] > 1): ?>
        <nav class="pagination" aria-label="Pagination de la corbeille">
            <?php for ($pageNumber = 1; $pageNumber <= $result['pages']; $pageNumber++): ?>
                <?php if ($pageNumber === $result['page']): ?>
                    <span aria-current="page"><?= $pageNumber ?></span>
                <?php else: ?>
                    <a href="/corbeille?<?= $esc(http_build_query(array_filter(['q' => $search, 'type' => $type, 'page' => $pageNumber], static fn ($value) => $value !== ''))) ?>"><?= $pageNumber ?></a>
                <?php endif; ?>
            <?php endfor; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
