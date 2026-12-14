<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\AccountMails;
use App\Core\Csrf;
use App\Core\FormState;
use App\Core\Token;
use App\Core\View;
use App\Models\AuditLog;
use App\Models\PasswordReset;
use App\Models\User;

final class PasswordResetController
{
    private const PASSWORD_MIN = 8;
    private const PASSWORD_MAX_BYTES = 72;

    // Réponse identique que le compte existe ou non, et même si la limite est atteinte.
    private const GENERIC_MESSAGE = 'Si un compte existe pour cette adresse, un lien de réinitialisation vient de lui être envoyé. Il est valable 30 minutes.';

    public function showForgot(): void
    {
        $state = FormState::pull('forgot');

        View::render('auth/forgot', [
            'title' => 'Mot de passe oublié',
            'values' => ['email' => (string) ($state['values']['email'] ?? '')],
            'errors' => $state['errors'],
            'flash' => $this->consumeFlash(),
        ]);
    }

    public function sendLink(): void
    {
        if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
            FormState::redirect('forgot', '/password/forgot', [], ['form' => 'Jeton de sécurité invalide. Veuillez réessayer.']);
        }

        $email = trim((string) ($_POST['email'] ?? ''));

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 180) {
            FormState::redirect('forgot', '/password/forgot', ['email' => $email], ['email' => 'Saisissez une adresse e-mail valide.']);
        }

        $user = User::findByEmail($email);
        if ($user !== null && (int) $user['is_active'] !== 1) {
            $user = null;
        }

        AccountMails::sendPasswordReset($user, $email);

        $_SESSION['flash'] = self::GENERIC_MESSAGE;
        header('Location: /login');
        exit;
    }

    public function showReset(string $token): void
    {
        $valid = PasswordReset::findValid(Token::hash($token)) !== null;
        $state = FormState::pull('reset');

        View::render('auth/reset', [
            'title' => 'Nouveau mot de passe',
            'token' => $token,
            'valid' => $valid,
            'errors' => $state['errors'],
            'flash' => $this->consumeFlash(),
        ]);
    }

    public function reset(string $token): void
    {
        $resetUrl = '/password/reset/' . $token;

        if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
            FormState::redirect('reset', $resetUrl, [], ['form' => 'Jeton de sécurité invalide. Veuillez réessayer.']);
        }

        // Le jeton est revérifié à chaque envoi : il a pu expirer ou être utilisé entre-temps.
        $reset = PasswordReset::findValid(Token::hash($token));
        if ($reset === null) {
            FormState::redirect('reset', $resetUrl, [], ['form' => 'Ce lien n’est plus valable. Demandez-en un nouveau.']);
        }

        $password = (string) ($_POST['password'] ?? '');
        $confirmation = (string) ($_POST['password_confirmation'] ?? '');
        $errors = [];

        if (strlen($password) < self::PASSWORD_MIN) {
            $errors['password'] = 'Le mot de passe doit contenir au moins ' . self::PASSWORD_MIN . ' caractères.';
        } elseif (strlen($password) > self::PASSWORD_MAX_BYTES) {
            $errors['password'] = 'Le mot de passe ne doit pas dépasser ' . self::PASSWORD_MAX_BYTES . ' caractères.';
        }
        if ($password !== $confirmation) {
            $errors['password_confirmation'] = 'Les deux mots de passe ne correspondent pas.';
        }
        if ($errors !== []) {
            FormState::redirect('reset', $resetUrl, [], $errors);
        }

        $userId = (int) $reset['user_id'];
        User::updatePassword($userId, password_hash($password, PASSWORD_DEFAULT));
        PasswordReset::markUsed((int) $reset['id']);
        PasswordReset::invalidateOpenTokens($userId);

        $user = User::findAnyById($userId);
        AuditLog::record('password_reset_completed', $userId, $user['email'] ?? null, 'user', $userId);

        $_SESSION['flash'] = 'Votre mot de passe a été réinitialisé. Connectez-vous avec le nouveau.';
        header('Location: /login');
        exit;
    }

    private function consumeFlash(): mixed
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        return $flash;
    }
}
