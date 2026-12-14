<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Chiffres du tableau de bord. Les requêtes suivent les mêmes règles que la liste des commandes :
 * les commandes des clients supprimés sont exclues et la date de création est comparée par jour.
 */
final class Dashboard
{
    /** Nombre de commandes créées un jour donné (tous statuts, comme la liste). */
    public static function ordersOnDay(string $day): int
    {
        $statement = Database::connection()->prepare(
            'SELECT COUNT(*)
             FROM orders o
             WHERE date(o.created_at) = date(:day)'
        );
        $statement->execute(['day' => $day]);

        return (int) $statement->fetchColumn();
    }

    /** Commandes validées et pas encore livrées : état actuel, indépendant de la période. */
    public static function pendingCount(): int
    {
        $statement = Database::connection()->prepare(
            'SELECT COUNT(*)
             FROM orders o
             WHERE o.status = :status'
        );
        $statement->execute(['status' => Order::STATUS_VALIDATED]);

        return (int) $statement->fetchColumn();
    }

    /**
     * Produits du catalogue en stock bas (rupture comprise) : état actuel, indépendant de la période.
     * Comme dans le catalogue, les produits supprimés ou d'une catégorie supprimée sont exclus.
     */
    public static function lowStockCount(): int
    {
        return (int) Database::connection()->query(
            'SELECT COUNT(*)
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             WHERE p.deleted_at IS NULL
               AND c.deleted_at IS NULL
               AND ' . Product::LOW_STOCK_CONDITION
        )->fetchColumn();
    }

    /** Commandes validées depuis trop longtemps et pas encore livrées : état actuel. */
    public static function lateCount(): int
    {
        return (int) Database::connection()->query(
            'SELECT COUNT(*) FROM orders o WHERE ' . Order::LATE_CONDITION
        )->fetchColumn();
    }

    /** Chiffre d'affaires : commandes validées ou livrées. Les brouillons et annulées sont exclus. */
    public static function revenue(string $from, string $to): float
    {
        $statement = Database::connection()->prepare(
            'SELECT COALESCE(SUM(o.total_amount), 0)
             FROM orders o
             WHERE o.status IN (\'validated\', \'delivered\')
               AND date(o.created_at) BETWEEN date(:from) AND date(:to)'
        );
        $statement->execute(['from' => $from, 'to' => $to]);

        return (float) $statement->fetchColumn();
    }

    /**
     * Chiffre d'affaires par jour, indexé par date « Y-m-d ». Les jours sans vente sont absents :
     * c'est le contrôleur qui ajoute les zéros pour que le graphique montre chaque jour.
     *
     * @return array<string, float>
     */
    public static function revenueByDay(string $from, string $to): array
    {
        $statement = Database::connection()->prepare(
            'SELECT date(o.created_at) AS day, SUM(o.total_amount) AS amount
             FROM orders o
             WHERE o.status IN (\'validated\', \'delivered\')
               AND date(o.created_at) BETWEEN date(:from) AND date(:to)
             GROUP BY date(o.created_at)
             ORDER BY day ASC'
        );
        $statement->execute(['from' => $from, 'to' => $to]);

        $byDay = [];
        foreach ($statement->fetchAll() as $row) {
            $byDay[(string) $row['day']] = (float) $row['amount'];
        }

        return $byDay;
    }
}
