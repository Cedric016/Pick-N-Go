<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\AccountMails;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\FormState;
use App\Core\View;
use App\Models\AuditLog;
use App\Models\User;

final class AuthController
{
    private const PASSWORD_MIN = 8;
    // bcrypt (PASSWORD_DEFAULT) ignore les octets au-delà de 72 : on refuse plutôt que de tronquer.
    private const PASSWORD_MAX_BYTES = 72;

    public function showLogin(): void
    {
        $state = FormState::pull('login');
        $this->renderLogin(
            ['email' => (string) ($state['values']['email'] ?? '')],
            $state['errors']['form'] ?? null
        );
    }

    public function login(): void
    {
        if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
            FormState::redirect('login', '/login', ['email' => ''], ['form' => 'Jeton de sécurité invalide. Veuillez réessayer.']);
        }

        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        $user = $email !== '' ? User::findByEmail($email) : null;
        $valid = $user !== null
            && $password !== ''
            && password_verify($password, $user['password_hash'])
            && (int) $user['is_active'] === 1;

        if (!$valid) {
            // Le mot de passe n'est jamais journalisé : seule la tentative (e-mail saisi) l'est.
            AuditLog::record('login_failed', $user['id'] ?? null, mb_strtolower($email));
            // Message volontairement générique : on ne révèle pas si l'e-mail existe.
            FormState::redirect('login', '/login', ['email' => $email], ['form' => 'E-mail ou mot de passe incorrect.']);
        }

        Auth::login($user);
        $_SESSION['flash'] = 'Bienvenue ! Vous êtes connecté.';
        header('Location: /customers');
        exit;
    }

    public function showRegister(): void
    {
        $state = FormState::pull('register');
        $this->renderRegister(
            ['email' => (string) ($state['values']['email'] ?? '')],
            $state['errors']
        );
    }

    public function register(): void
    {
        if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
            FormState::redirect('register', '/register', ['email' => ''], ['form' => 'Jeton de sécurité invalide. Veuillez réessayer.']);
        }

        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirmation = (string) ($_POST['password_confirmation'] ?? '');
        $errors = [];

        if ($email === '') {
            $errors['email'] = 'Saisissez votre adresse e-mail.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 180) {
            $errors['email'] = 'Saisissez une adresse e-mail valide (180 caractères maximum).';
        } elseif (User::emailExists($email)) {
            $errors['email'] = 'Un compte existe déjà avec cette adresse e-mail.';
        }

        if (strlen($password) < self::PASSWORD_MIN) {
            $errors['password'] = 'Le mot de passe doit contenir au moins ' . self::PASSWORD_MIN . ' caractères.';
        } elseif (strlen($password) > self::PASSWORD_MAX_BYTES) {
            $errors['password'] = 'Le mot de passe ne doit pas dépasser ' . self::PASSWORD_MAX_BYTES . ' caractères.';
        }

        if ($password !== $confirmation) {
            $errors['password_confirmation'] = 'Les deux mots de passe ne correspondent pas.';
        }

        if ($errors !== []) {
            FormState::redirect('register', '/register', ['email' => $email], $errors);
        }

        // Inscription publique : le rôle est toujours « utilisateur ». Le formulaire ne peut pas le choisir.
        $userId = User::create($email, password_hash($password, PASSWORD_DEFAULT), Auth::ROLE_USER);
        AuditLog::record('account_created', $userId, $email, 'user', $userId);
        AccountMails::sendVerification(User::findAnyById($userId));

        $_SESSION['flash'] = 'Votre compte a été créé. Un lien de confirmation vous a été envoyé : confirmez votre adresse pour modifier des données. Vous pouvez dès maintenant vous connecter.';
        header('Location: /login');
        exit;
    }

    public function logout(): void
    {
        if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
            header('Location: /customers');
            exit;
        }

        Auth::logout();
        $_SESSION['flash'] = 'Vous êtes déconnecté.';
        header('Location: /login');
        exit;
    }

    private function renderLogin(array $values, ?string $error): void
    {
        View::render('auth/login', [
            'title' => 'Connexion',
            'values' => $values,
            'error' => $error,
            'flash' => $_SESSION['flash'] ?? null,
        ]);

        unset($_SESSION['flash']);
    }

    private function renderRegister(array $values, array $errors): void
    {
        View::render('auth/register', [
            'title' => 'Créer un compte',
            'values' => $values,
            'errors' => $errors,
        ]);
    }
}
