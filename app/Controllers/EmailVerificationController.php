<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\AccountMails;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Token;
use App\Models\AuditLog;
use App\Models\EmailToken;
use App\Models\User;

final class EmailVerificationController
{
    private const MEMBERS = [Auth::ROLE_USER, Auth::ROLE_MANAGER, Auth::ROLE_ADMIN];

    /** Lien reçu par e-mail : confirme la première adresse, ou la nouvelle adresse d'un changement. */
    public function verify(string $token): void
    {
        $hash = Token::hash($token);
        $verify = EmailToken::findValid($hash, 'verify');
        $change = $verify === null ? EmailToken::findValid($hash, 'change') : null;
        $row = $verify ?? $change;

        if ($row === null) {
            $this->finish('error', 'Ce lien n’est plus valable (expiré ou déjà utilisé). Demandez un nouveau lien depuis votre profil.');
        }

        $userId = (int) $row['user_id'];
        $user = User::findAnyById($userId);

        if ($user === null || (int) $user['is_active'] !== 1) {
            $this->finish('error', 'Ce lien ne correspond à aucun compte actif.');
        }

        if ($verify !== null) {
            User::markEmailVerified($userId, (string) $user['email']);
            AuditLog::record('email_verified', $userId, (string) $user['email'], 'user', $userId);
        } else {
            $newEmail = (string) $row['new_email'];

            if (User::emailExists($newEmail, $userId)) {
                $this->finish('error', 'Cette adresse est désormais utilisée par un autre compte. Votre adresse actuelle n’a pas été modifiée.');
            }

            // L'adresse n'est remplacée qu'ici, une fois la nouvelle adresse prouvée.
            User::markEmailVerified($userId, $newEmail);
            AuditLog::record('email_changed', $userId, $newEmail, 'user', $userId, 'Ancienne adresse remplacée après confirmation.');
        }

        EmailToken::markUsed((int) $row['id']);
        EmailToken::invalidateOpenTokens($userId, 'verify');
        EmailToken::invalidateOpenTokens($userId, 'change');

        if (Auth::user() !== null && (int) Auth::user()['id'] === $userId) {
            $_SESSION['user']['email'] = (string) User::findAnyById($userId)['email'];
        }

        $this->finish('success', $verify !== null
            ? 'Votre adresse e-mail est vérifiée. Vous pouvez modifier des données.'
            : 'Votre nouvelle adresse e-mail est confirmée et remplace l’ancienne.');
    }

    /** Renvoi du lien de vérification depuis le profil (limité, comme les autres envois). */
    public function resend(): void
    {
        Auth::requireRole(...self::MEMBERS);

        if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
            $this->redirectWithFlash('/profile', 'error', 'Jeton de sécurité invalide. Veuillez réessayer.');
        }

        $user = User::findAnyById((int) Auth::user()['id']);

        if ($user === null) {
            $this->redirectWithFlash('/login', 'error', 'Votre session a expiré. Veuillez vous reconnecter.');
        }
        if ($user['email_verified_at'] !== null) {
            $this->redirectWithFlash('/profile', 'success', 'Votre adresse est déjà vérifiée.');
        }
        if (!AccountMails::sendVerification($user)) {
            $this->redirectWithFlash('/profile', 'error', 'Trop de demandes. Réessayez dans 15 minutes.');
        }

        $this->redirectWithFlash('/profile', 'success', 'Un nouveau lien de vérification vous a été envoyé.');
    }

    private function finish(string $type, string $message): never
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
        header('Location: ' . (Auth::check() ? '/profile' : '/login'));
        exit;
    }

    private function redirectWithFlash(string $url, string $type, string $message): never
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
        header('Location: ' . $url);
        exit;
    }
}
