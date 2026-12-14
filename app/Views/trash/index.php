<?php
use App\Core\Csrf;
use App\Models\Trash;

$esc = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$hasFilters = $type !== '' || $search !== '';
$total = (int) $result['total'];
?>

<section class="page-heading">
    <p class="eyebrow"><?= te('Administration') ?></p>
    <h1><?= te('Corbeille') ?></h1>
    <p><?= te($total > 1 ? '{n} éléments supprimés. Un élément restauré retrouve sa place dans les listes.' : '{n} élément supprimé. Un élément restauré retrouve sa place dans les listes.', ['n' => $total]) ?></p>
</section>

<?php require VIEW_PATH . DIRECTORY_SEPARATOR . 'partials' . DIRECTORY_SEPARATOR . 'flash.php'; ?>

<form class="filter-form" method="get" action="/corbeille">
    <div class="filter-grid">
        <div class="form-field">
            <label for="q"><?= te('Recherche') ?></label>
            <input id="q" type="search" name="q" value="<?= $esc($search) ?>" placeholder="<?= te('Nom, e-mail ou catégorie') ?>">
        </div>
        <div class="form-field">
            <label for="type"><?= te('Type') ?></label>
            <select id="type" name="type">
                <option value=""><?= te('Tous les types') ?></option>
                <?php foreach (Trash::TYPES as $value => $label): ?>
                    <option value="<?= $esc($value) ?>" <?= $type === $value ? 'selected' : '' ?>><?= $esc(t($label)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="form-actions">
        <button class="button" type="submit"><?= te('Filtrer') ?></button>
        <?php if ($hasFilters): ?>
            <a class="button button-secondary" href="/corbeille"><?= te('Effacer') ?></a>
        <?php endif; ?>
    </div>
</form>

<?php if ($result['items'] === []): ?>
    <div class="empty-state">
        <h2><?= $hasFilters ? t('Aucun élément ne correspond') : t('La corbeille est vide') ?></h2>
        <p><?= $hasFilters ? t('Modifiez vos critères ou effacez les filtres.') : t('Les clients et les produits supprimés apparaîtront ici.') ?></p>
    </div>
<?php else: ?>
    <div class="table-wrapper">
        <table class="data-table">
            <thead>
                <tr>
                    <th><?= te('Nom') ?></th>
                    <th><?= te('Type') ?></th>
                    <th><?= te('E-mail ou catégorie') ?></th>
                    <th><?= te('Supprimé le (UTC)') ?></th>
                    <th><?= te('Actions') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($result['items'] as $item): ?>
                    <?php $itemUrl = '/corbeille/' . $item['type'] . '/' . (int) $item['id']; ?>
                    <tr>
                        <td><?= $esc($item['label']) ?></td>
                        <td><?= $esc(t(Trash::TYPES[$item['type']])) ?></td>
                        <td><?= $item['detail'] !== '' ? $esc($item['detail']) : '—' ?></td>
                        <td class="cell-date"><?= $esc((new DateTimeImmutable($item['deleted_at']))->format('d/m/Y H:i')) ?></td>
                        <td>
                            <div class="trash-actions">
                                <form method="post" action="<?= $esc($itemUrl) ?>/restore">
                                    <input type="hidden" name="csrf_token" value="<?= $esc(Csrf::token()) ?>">
                                    <button class="button button-secondary" type="submit" aria-label="<?= te('Restaurer {name}', ['name' => $item['label']]) ?>"><?= te('Restaurer') ?></button>
                                </form>
                                <?php if ((int) $item['in_orders'] === 1): ?>
                                    <span><?= te('Lié à des commandes : conservé') ?></span>
                                <?php elseif ($canPurge): ?>
                                    <a class="button button-danger" href="<?= $esc($itemUrl) ?>/purge"><?= te('Supprimer définitivement') ?></a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($result['pages'] > 1): ?>
        <nav class="pagination" aria-label="<?= te('Pagination de la corbeille') ?>">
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
