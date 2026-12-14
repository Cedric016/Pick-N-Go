<?php
use App\Core\Csrf;
use App\Models\AuditLog;

$query = static fn (array $extra): string => htmlspecialchars('/admin/journal?' . http_build_query(array_filter(array_merge([
    'action' => $filters['action'],
    'email' => $filters['email'],
    'from' => $filters['from'],
    'to' => $filters['to'],
], $extra), static fn ($value) => $value !== '' && $value !== null)), ENT_QUOTES, 'UTF-8');
?>

<section class="page-heading">
    <p class="eyebrow">Administration</p>
    <h1>Journal des actions</h1>
    <p><?= (int) $result['total'] ?> action<?= $result['total'] > 1 ? 's' : '' ?> enregistrée<?= $result['total'] > 1 ? 's' : '' ?>. Aucun mot de passe ni jeton n’est journalisé.</p>
</section>

<?php require VIEW_PATH . DIRECTORY_SEPARATOR . 'partials' . DIRECTORY_SEPARATOR . 'flash.php'; ?>

<form class="filter-form" method="get" action="/admin/journal">
    <div class="filter-grid">
        <div class="form-field">
            <label for="action">Action</label>
            <select id="action" name="action">
                <option value="">Toutes les actions</option>
                <?php foreach ($actions as $value => $label): ?>
                    <option value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>" <?= $filters['action'] === $value ? 'selected' : '' ?>>
                        <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-field">
            <label for="email">Utilisateur (e-mail)</label>
            <input id="email" type="search" name="email" value="<?= htmlspecialchars($filters['email'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Partie de l’adresse">
        </div>
        <div class="form-field">
            <label for="from">Depuis</label>
            <input id="from" type="date" name="from" value="<?= htmlspecialchars($filters['from'], ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <div class="form-field">
            <label for="to">Jusqu’au</label>
            <input id="to" type="date" name="to" value="<?= htmlspecialchars($filters['to'], ENT_QUOTES, 'UTF-8') ?>">
        </div>
    </div>
    <div class="form-actions">
        <button class="button" type="submit">Filtrer</button>
        <a class="button button-secondary" href="/admin/journal">Effacer les filtres</a>
    </div>
</form>

<?php if ($result['items'] === []): ?>
    <div class="empty-state">
        <h2>Aucune action ne correspond</h2>
        <p>Modifiez les filtres ou effacez-les pour voir tout le journal.</p>
    </div>
<?php else: ?>
    <div class="table-wrapper">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Date (UTC)</th>
                    <th>Action</th>
                    <th>Utilisateur</th>
                    <th>Cible</th>
                    <th>Détail</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($result['items'] as $item): ?>
                    <tr>
                        <td class="cell-date"><?= htmlspecialchars($item['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars(AuditLog::ACTIONS[$item['action']] ?? $item['action'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($item['user_email'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= $item['target_type'] !== null ? htmlspecialchars($item['target_type'] . ' #' . $item['target_id'], ENT_QUOTES, 'UTF-8') : '—' ?></td>
                        <td><?= htmlspecialchars($item['details'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($result['pages'] > 1): ?>
        <nav class="pagination" aria-label="Pagination du journal">
            <?php for ($pageNumber = 1; $pageNumber <= $result['pages']; $pageNumber++): ?>
                <?php if ($pageNumber === $result['page']): ?>
                    <span aria-current="page"><?= $pageNumber ?></span>
                <?php else: ?>
                    <a href="<?= $query(['page' => $pageNumber]) ?>"><?= $pageNumber ?></a>
                <?php endif; ?>
            <?php endfor; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
