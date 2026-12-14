<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\AuditLog;
use App\Models\EmailToken;
use App\Models\PasswordReset;

/**
 * Création des jetons et envoi des e-mails liés au compte (via Mailer, donc simulés).
 * Les limites de fréquence sont appliquées ici : au-delà, rien n'est envoyé.
 */
final class AccountMails
{
    /** Nombre maximal de demandes par adresse ou par compte sur la fenêtre de limitation. */
    public const MAX_REQUESTS = 3;
    public const RATE_WINDOW = '-15 minutes';

    /** Demande de réinitialisation. Renvoie false si la limite est atteinte (rien n'est envoyé). */
    public static function sendPasswordReset(?array $user, string $typedEmail): bool
    {
        $email = mb_strtolower(trim($typedEmail));
        $limited = AuditLog::countSince('password_reset_requested', self::RATE_WINDOW, null, $email) >= self::MAX_REQUESTS;

        AuditLog::record('password_reset_requested', $user['id'] ?? null, $email);

        if ($user === null || $limited) {
            // Même réponse dans les deux cas : on ne révèle pas si le compte existe.
            return false;
        }

        $token = Token::generate();
        PasswordReset::invalidateOpenTokens((int) $user['id']);
        PasswordReset::create((int) $user['id'], Token::hash($token));

        Mailer::send(
            (string) $user['email'],
            'PICK-N-GO : réinitialisation de votre mot de passe',
            "Bonjour,\n\nPour choisir un nouveau mot de passe, ouvrez ce lien (valable 30 minutes, une seule utilisation) :\n"
            . Mailer::url('/password/reset/' . $token) . "\n\nSi vous n'êtes pas à l'origine de cette demande, ignorez ce message."
        );

        return true;
    }

    /** Lien de confirmation (première vérification, ou renvoi). Renvoie false si la limite est atteinte. */
    public static function sendVerification(array $user): bool
    {
        if (AuditLog::countSince('verification_sent', self::RATE_WINDOW, (int) $user['id']) >= self::MAX_REQUESTS) {
            return false;
        }

        $token = Token::generate();
        EmailToken::invalidateOpenTokens((int) $user['id'], 'verify');
        EmailToken::create((int) $user['id'], 'verify', null, Token::hash($token));

        Mailer::send(
            (string) $user['email'],
            'PICK-N-GO : confirmez votre adresse e-mail',
            "Bonjour,\n\nConfirmez votre adresse e-mail en ouvrant ce lien (valable 24 heures) :\n"
            . Mailer::url('/verify/' . $token)
        );
        AuditLog::record('verification_sent', (int) $user['id'], (string) $user['email']);

        return true;
    }

    /** Confirmation d'une nouvelle adresse, envoyée à cette adresse. L'ancienne reste valable. */
    public static function sendEmailChange(array $user, string $newEmail): bool
    {
        if (AuditLog::countSince('email_change_requested', self::RATE_WINDOW, (int) $user['id']) >= self::MAX_REQUESTS) {
            return false;
        }

        $token = Token::generate();
        EmailToken::invalidateOpenTokens((int) $user['id'], 'change');
        EmailToken::create((int) $user['id'], 'change', $newEmail, Token::hash($token));

        Mailer::send(
            $newEmail,
            'PICK-N-GO : confirmez votre nouvelle adresse e-mail',
            "Bonjour,\n\nCette adresse a été indiquée pour votre compte PICK-N-GO. Ouvrez ce lien (valable 24 heures) pour la confirmer :\n"
            . Mailer::url('/verify/' . $token) . "\n\nSi vous n'êtes pas à l'origine de cette demande, ignorez ce message."
        );
        AuditLog::record('email_change_requested', (int) $user['id'], (string) $user['email'], 'user', (int) $user['id']);

        return true;
    }
}
