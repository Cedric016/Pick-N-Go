<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\Order;
use App\Models\UserPreference;

/**
 * Notifications des commandes (e-mails simulés par Mailer). Elles suivent la préférence du destinataire.
 * Les e-mails de sécurité (AccountMails) sont toujours envoyés : ils ne dépendent pas de cette préférence.
 */
final class OrderMails
{
    /** Prévient les personnes concernées, chacune dans sa langue. Un échec d'envoi n'annule pas le changement. */
    public static function statusChanged(int $orderId, string $orderNumber, string $status, int $actorId): void
    {
        try {
            foreach (UserPreference::orderRecipients($orderId, $actorId) as $recipient) {
                $language = (string) $recipient['language'];
                $parameters = [
                    'number' => $orderNumber,
                    'status' => Lang::get(Order::STATUS_LABELS[$status] ?? $status, [], $language),
                    'url' => Mailer::url('/orders/' . $orderId),
                    'profile' => Mailer::url('/profile'),
                ];

                Mailer::send(
                    (string) $recipient['email'],
                    Lang::get('PICK-N-GO : commande {number}, nouveau statut', $parameters, $language),
                    Lang::get("Bonjour,\n\nLa commande {number} a maintenant le statut : {status}.\n{url}\n\nPour ne plus recevoir ces messages, désactivez les notifications dans votre profil :\n{profile}", $parameters, $language)
                );
            }
        } catch (\Throwable $exception) {
            error_log((string) $exception);
        }
    }
}
