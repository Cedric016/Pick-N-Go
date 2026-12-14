<?php
$esc = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$money = static fn(float $amount): string => number_format($amount, 0, ',', ' ') . ' Ar';

$count = count($series);
$max = max(array_column($series, 'amount'));
$hasRevenue = $max > 0;
// Une étiquette par jour jusqu'à 14 jours, puis une étiquette sur environ 10 jours.
$labelEvery = $count <= 14 ? 1 : (int) ceil($count / 10);
$plotBottom = 220;
$plotHeight = 200;
$width = 1000;
$slot = $width / $count;
$barWidth = $slot * 0.7;
?>

<section class="page-heading order-heading">
    <div>
        <p class="eyebrow"><?= te('Pilotage') ?></p>
        <h1><?= te('Tableau de bord') ?></h1>
        <p><?= te('Chiffres calculés à partir des commandes, du {from} au {to}.', ['from' => $period['from'], 'to' => $period['to']]) ?></p>
    </div>
</section>

<?php if ($period['error'] !== null): ?>
    <div class="notice error-notice" role="alert"><?= $esc($period['error']) ?></div>
<?php endif; ?>

<section class="dashboard-alerts" aria-labelledby="alerts-title">
    <h2 id="alerts-title"><?= te('Alertes') ?></h2>
    <?php if ($lowStock > 0): ?>
        <div class="notice alert-item">
            <svg class="alert-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M3 7.5 12 3l9 4.5v9L12 21l-9-4.5zM3 7.5l9 4.5 9-4.5M12 12v9"/></svg>
            <p>
                <strong><?= te('Stock bas :') ?></strong>
                <?= te($lowStock > 1 ? '{n} produits ont un stock inférieur à {threshold}.' : '{n} produit a un stock inférieur à {threshold}.', ['n' => $lowStock, 'threshold' => $lowStockThreshold]) ?>
            </p>
            <a class="kpi-link" href="/products?stock=bas"><?= te('Voir les produits en stock bas') ?></a>
        </div>
    <?php endif; ?>
    <?php if ($late > 0): ?>
        <div class="notice alert-item">
            <svg class="alert-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/></svg>
            <p>
                <strong><?= te('Commandes en retard :') ?></strong>
                <?= te($late > 1 ? '{n} commandes validées depuis plus de {days} jours, pas encore livrées.' : '{n} commande validée depuis plus de {days} jours, pas encore livrée.', ['n' => $late, 'days' => $lateAfterDays]) ?>
            </p>
            <a class="kpi-link" href="/orders?late=1"><?= te('Voir les commandes en retard') ?></a>
        </div>
    <?php endif; ?>
    <?php if ($lowStock === 0 && $late === 0): ?>
        <p class="kpi-caption"><?= te('Aucune alerte pour le moment.') ?></p>
    <?php endif; ?>
</section>

<form class="filter-form" method="get" action="/dashboard">
    <div class="period-grid">
        <div class="form-field">
            <label for="from"><?= te('Du') ?></label>
            <input id="from" type="date" name="from" value="<?= $esc($period['from']) ?>">
        </div>
        <div class="form-field">
            <label for="to"><?= te('Au') ?></label>
            <input id="to" type="date" name="to" value="<?= $esc($period['to']) ?>">
        </div>
        <div class="form-actions">
            <button class="button" type="submit"><?= te('Afficher') ?></button>
        </div>
    </div>
    <div class="period-presets" aria-label="<?= te('Périodes rapides') ?>">
        <?php foreach ($presets as $preset): ?>
            <a class="button button-secondary" href="/dashboard?from=<?= $esc($preset['from']) ?>&amp;to=<?= $esc($preset['to']) ?>"><?= $esc(t($preset['label'])) ?></a>
        <?php endforeach; ?>
    </div>
</form>

<section class="kpi-grid">
    <article class="kpi-card">
        <p class="kpi-label"><?= te('Commandes du jour') ?></p>
        <p class="kpi-value"><?= (int) $ordersToday ?></p>
        <p class="kpi-caption"><?= te('Créées le {date}, tous statuts.', ['date' => $today]) ?></p>
        <a class="kpi-link" href="/orders?from=<?= $esc($today) ?>&amp;to=<?= $esc($today) ?>"><?= te('Voir ces commandes') ?></a>
    </article>

    <article class="kpi-card">
        <p class="kpi-label"><?= te('Chiffre d\'affaires') ?></p>
        <p class="kpi-value"><?= $esc($money((float) $revenue)) ?></p>
        <p class="kpi-caption"><?= te('Commandes validées et livrées sur la période.') ?></p>
    </article>

    <article class="kpi-card">
        <p class="kpi-label"><?= te('Commandes en attente') ?></p>
        <p class="kpi-value"><?= (int) $pending ?></p>
        <p class="kpi-caption"><?= te('Validées, pas encore livrées (état actuel).') ?></p>
        <a class="kpi-link" href="/orders?status=validated"><?= te('Voir ces commandes') ?></a>
    </article>
</section>

<section class="chart-card">
    <h2><?= te('Chiffre d\'affaires par jour') ?></h2>

    <?php if (!$hasRevenue): ?>
        <p class="kpi-caption"><?= te('Aucune commande validée ou livrée sur cette période.') ?></p>
    <?php else: ?>
        <svg class="chart" viewBox="0 0 <?= $width ?> 260" role="img" aria-label="<?= te('Barres du chiffre d\'affaires par jour, du {from} au {to}', ['from' => $period['from'], 'to' => $period['to']]) ?>">
            <line class="chart-axis" x1="0" y1="<?= $plotBottom ?>" x2="<?= $width ?>" y2="<?= $plotBottom ?>"></line>
            <?php foreach ($series as $index => $point): ?>
                <?php
                    $barHeight = $point['amount'] / $max * $plotHeight;
                    $x = $index * $slot + ($slot - $barWidth) / 2;
                    $dayLabel = (new DateTimeImmutable($point['day']))->format('d/m');
                ?>
                <rect class="chart-bar" x="<?= round($x, 2) ?>" y="<?= round($plotBottom - $barHeight, 2) ?>" width="<?= round($barWidth, 2) ?>" height="<?= round($barHeight, 2) ?>">
                    <title><?= $esc($dayLabel) ?> : <?= $esc($money($point['amount'])) ?></title>
                </rect>
                <?php if ($index % $labelEvery === 0): ?>
                    <text class="chart-label" x="<?= round($x + $barWidth / 2, 2) ?>" y="248" text-anchor="middle"><?= $esc($dayLabel) ?></text>
                <?php endif; ?>
            <?php endforeach; ?>
        </svg>
    <?php endif; ?>

    <details class="chart-details">
        <summary><?= te('Voir les valeurs jour par jour') ?></summary>
        <div class="table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th><?= te('Jour') ?></th>
                        <th><?= te('Chiffre d\'affaires') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($series as $point): ?>
                        <tr>
                            <td><?= $esc((new DateTimeImmutable($point['day']))->format('d/m/Y')) ?></td>
                            <td><?= $esc($money($point['amount'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </details>
</section>
