<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\AccountMails;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\FormState;
use App\Core\Lang;
use App\Core\View;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\UserPreference;
use RuntimeException;

final class ProfileController
{
    /** Tout compte connecté peut consulter et modifier son propre profil. */
    private const MEMBERS = [Auth::ROLE_USER, Auth::ROLE_MANAGER, Auth::ROLE_ADMIN];
    private const PASSWORD_MIN = 8;
    // bcrypt ignore les octets au-delà de 72 : on refuse plutôt que de tronquer (même règle que l'inscription).
    private const PASSWORD_MAX_BYTES = 72;

    public function show(): void
    {
        Auth::requireRole(...self::MEMBERS);
        $user = $this->currentUser();

        $profileState = FormState::pull('profile');
        $passwordState = FormState::pull('password');

        $this->render(
            $user,
            $profileState['values'] !== [] ? $profileState['values'] : $this->profileValues($user),
            $profileState['errors'],
            $passwordState['errors'],
            $this->consumeFlash()
        );
    }

    public function update(): void
    {
        Auth::requireRole(...self::MEMBERS);
        $user = $this->currentUser();

        if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
            $this->redirectWithFlash('/profile', 'error', 'Jeton de sécurité invalide. Veuillez réessayer.');
        }

        // Seuls nom, prénom et e-mail sont lus. Le rôle et le client lié ne viennent jamais du formulaire.
        $values = [
            'first_name' => trim((string) ($_POST['first_name'] ?? '')),
            'last_name' => trim((string) ($_POST['last_name'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
        ];
        $errors = [];

        foreach (['first_name' => 'Le prénom', 'last_name' => 'Le nom'] as $field => $label) {
            $length = mb_strlen($values[$field]);
            if ($length > 80) {
                $errors[$field] = $label . ' ne doit pas dépasser 80 caractères.';
            } elseif ($length > 0 && $length < 2) {
                $errors[$field] = $label . ' doit contenir au moins 2 caractères.';
            }
        }

        if ($values['email'] === '') {
            $errors['email'] = 'Saisissez votre adresse e-mail.';
        } elseif (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($values['email']) > 180) {
            $errors['email'] = 'Saisissez une adresse e-mail valide (180 caractères maximum).';
        } elseif (User::emailExists($values['email'], (int) $user['id'])) {
            $errors['email'] = 'Un autre compte utilise déjà cette adresse e-mail.';
        }

        if ($errors !== []) {
            FormState::redirect('profile', '/profile', $values, $errors);
        }

        // L'adresse actuelle reste en place : la nouvelle n'est remplacée qu'après confirmation par lien.
        User::updateProfile(
            (int) $user['id'],
            $values['first_name'] !== '' ? $values['first_name'] : null,
            $values['last_name'] !== '' ? $values['last_name'] : null,
            (string) $user['email']
        );

        if ($values['email'] === $user['email']) {
            $this->redirectWithFlash('/profile', 'success', 'Votre profil a été mis à jour.');
        }

        if (!AccountMails::sendEmailChange($user, $values['email'])) {
            $this->redirectWithFlash('/profile', 'error', 'Trop de demandes de changement d’adresse. Réessayez dans 15 minutes.');
        }

        User::setPendingEmail((int) $user['id'], $values['email']);
        $this->redirectWithFlash(
            '/profile',
            'success',
            'Votre profil a été mis à jour. Un lien de confirmation a été envoyé à la nouvelle adresse : votre adresse actuelle reste active jusqu’à cette confirmation.'
        );
    }

    public function updatePreferences(): void
    {
        Auth::requireRole(...self::MEMBERS);

        if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
            $this->redirectWithFlash('/profile', 'error', 'Jeton de sécurité invalide. Veuillez réessayer.');
        }

        $language = $_POST['language'] ?? null;
        if (!is_string($language) || !isset(Lang::AVAILABLE[$language])) {
            $this->redirectWithFlash('/profile', 'error', 'Choisissez une langue proposée dans la liste.');
        }

        // Une case non cochée n'est pas envoyée par le navigateur : son absence désactive les notifications.
        UserPreference::save((int) Auth::user()['id'], $language, ($_POST['notifications'] ?? '') === '1');
        $this->redirectWithFlash('/profile', 'success', 'Vos préférences ont été enregistrées.');
    }

    public function changePassword(): void
    {
        Auth::requireRole(...self::MEMBERS);
        $user = $this->currentUser();

        if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
            $this->redirectWithFlash('/profile', 'error', 'Jeton de sécurité invalide. Veuillez réessayer.');
        }

        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirmation = (string) ($_POST['new_password_confirmation'] ?? '');
        $errors = [];

        if ($current === '' || !password_verify($current, $user['password_hash'])) {
            $errors['current_password'] = 'Mot de passe actuel incorrect.';
        }

        if (strlen($new) < self::PASSWORD_MIN) {
            $errors['new_password'] = 'Le nouveau mot de passe doit contenir au moins ' . self::PASSWORD_MIN . ' caractères.';
        } elseif (strlen($new) > self::PASSWORD_MAX_BYTES) {
            $errors['new_password'] = 'Le nouveau mot de passe ne doit pas dépasser ' . self::PASSWORD_MAX_BYTES . ' caractères.';
        } elseif ($new === $current) {
            $errors['new_password'] = 'Le nouveau mot de passe doit être différent de l’ancien.';
        }

        if ($new !== $confirmation) {
            $errors['new_password_confirmation'] = 'Les deux mots de passe ne correspondent pas.';
        }

        if ($errors !== []) {
            FormState::redirect('password', '/profile', [], $errors);
        }

        User::updatePassword((int) $user['id'], password_hash($new, PASSWORD_DEFAULT));
        AuditLog::record('password_changed', (int) $user['id'], (string) $user['email'], 'user', (int) $user['id']);

        $this->redirectWithFlash('/profile', 'success', 'Votre mot de passe a été modifié.');
    }

    private function currentUser(): array
    {
        $user = User::findById((int) Auth::user()['id']);

        if ($user === null) {
            throw new RuntimeException('Compte introuvable pour la session courante.');
        }

        return $user;
    }

    private function profileValues(array $user): array
    {
        return [
            'first_name' => (string) ($user['first_name'] ?? ''),
            'last_name' => (string) ($user['last_name'] ?? ''),
            'email' => (string) $user['email'],
        ];
    }

    private function render(array $user, array $profile, array $profileErrors, array $passwordErrors, ?array $flash): void
    {
        View::render('profile/index', [
            'title' => 'Mon profil',
            'role' => $user['role'],
            'emailVerified' => $user['email_verified_at'] !== null,
            'pendingEmail' => $user['pending_email'] ?? null,
            'preferences' => UserPreference::forUser((int) $user['id']),
            'profile' => $profile,
            'profileErrors' => $profileErrors,
            'passwordErrors' => $passwordErrors,
            'flash' => $flash,
        ]);
    }

    private function redirectWithFlash(string $url, string $type, string $message): never
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
        header('Location: ' . $url);
        exit;
    }

    private function consumeFlash(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        if (is_string($flash) && $flash !== '') {
            return ['type' => 'success', 'message' => $flash];
        }

        if (
            is_array($flash)
            && in_array($flash['type'] ?? null, ['success', 'error'], true)
            && is_string($flash['message'] ?? null)
        ) {
            return $flash;
        }

        return null;
    }
}
