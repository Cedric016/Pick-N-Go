<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Models\Dashboard;
use App\Models\Order;
use App\Models\Product;
use DateTimeImmutable;

final class DashboardController
{
    /** Chiffres de toutes les commandes : réservé au gestionnaire et à l'administrateur. */
    private const VIEWERS = [Auth::ROLE_MANAGER, Auth::ROLE_ADMIN];
    private const DEFAULT_DAYS = 7;
    private const MAX_DAYS = 366;

    public function index(): void
    {
        Auth::requireRole(...self::VIEWERS);

        $today = new DateTimeImmutable('today');
        $period = $this->parsePeriod($today);

        View::render('dashboard/index', [
            'title' => 'Tableau de bord',
            'today' => $today->format('Y-m-d'),
            'period' => $period,
            'presets' => $this->presets($today),
            'ordersToday' => Dashboard::ordersOnDay($today->format('Y-m-d')),
            'revenue' => Dashboard::revenue($period['from'], $period['to']),
            'pending' => Dashboard::pendingCount(),
            'lowStock' => Dashboard::lowStockCount(),
            'lowStockThreshold' => Product::LOW_STOCK_THRESHOLD,
            'late' => Dashboard::lateCount(),
            'lateAfterDays' => Order::LATE_AFTER_DAYS,
            'series' => $this->buildSeries(
                $period['from'],
                $period['to'],
                Dashboard::revenueByDay($period['from'], $period['to'])
            ),
        ]);
    }

    /**
     * Lit la période dans l'adresse. En cas de saisie incorrecte, la période par défaut
     * (les 7 derniers jours) est utilisée et un message explique pourquoi.
     *
     * @return array{from: string, to: string, error: ?string}
     */
    private function parsePeriod(DateTimeImmutable $today): array
    {
        $defaultTo = $today->format('Y-m-d');
        $defaultFrom = $today->modify('-' . (self::DEFAULT_DAYS - 1) . ' days')->format('Y-m-d');

        $rawFrom = (string) ($_GET['from'] ?? '');
        $rawTo = (string) ($_GET['to'] ?? '');

        if ($rawFrom === '' && $rawTo === '') {
            return ['from' => $defaultFrom, 'to' => $defaultTo, 'error' => null];
        }

        $from = $rawFrom === '' ? $defaultFrom : $this->validDate($rawFrom);
        $to = $rawTo === '' ? $defaultTo : $this->validDate($rawTo);

        if ($from === null || $to === null) {
            return [
                'from' => $defaultFrom,
                'to' => $defaultTo,
                'error' => 'Une des dates saisies n’est pas valide. Les 7 derniers jours sont affichés.',
            ];
        }

        if ($from > $to) {
            return [
                'from' => $defaultFrom,
                'to' => $defaultTo,
                'error' => 'La date de début doit être antérieure ou égale à la date de fin. Les 7 derniers jours sont affichés.',
            ];
        }

        $days = (new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days + 1;
        if ($days > self::MAX_DAYS) {
            return [
                'from' => $defaultFrom,
                'to' => $defaultTo,
                'error' => 'La période ne peut pas dépasser ' . self::MAX_DAYS . ' jours. Les 7 derniers jours sont affichés.',
            ];
        }

        return ['from' => $from, 'to' => $to, 'error' => null];
    }

    private function validDate(string $value): ?string
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value ? $value : null;
    }

    /** @return list<array{label: string, from: string, to: string}> */
    private function presets(DateTimeImmutable $today): array
    {
        $now = $today->format('Y-m-d');

        return [
            ['label' => 'Aujourd’hui', 'from' => $now, 'to' => $now],
            ['label' => '7 derniers jours', 'from' => $today->modify('-6 days')->format('Y-m-d'), 'to' => $now],
            ['label' => '30 derniers jours', 'from' => $today->modify('-29 days')->format('Y-m-d'), 'to' => $now],
            ['label' => 'Ce mois-ci', 'from' => $today->modify('first day of this month')->format('Y-m-d'), 'to' => $now],
        ];
    }

    /**
     * Un point par jour de la période, y compris les jours sans vente (montant 0).
     *
     * @param array<string, float> $revenueByDay
     * @return list<array{day: string, amount: float}>
     */
    private function buildSeries(string $from, string $to, array $revenueByDay): array
    {
        $series = [];
        $cursor = new DateTimeImmutable($from);
        $end = new DateTimeImmutable($to);

        while ($cursor <= $end) {
            $day = $cursor->format('Y-m-d');
            $series[] = ['day' => $day, 'amount' => $revenueByDay[$day] ?? 0.0];
            $cursor = $cursor->modify('+1 day');
        }

        return $series;
    }
}
