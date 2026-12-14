<?php

declare(strict_types=1);

// Crée le premier compte administrateur. Le mot de passe est saisi à la demande,
// il n'est écrit ni dans le code ni dans database/seed.sql.
// Usage : php scripts/create-admin.php

if (PHP_SAPI !== 'cli') {
    exit("Ce script s'exécute uniquement en ligne de commande.\n");
}

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';
require $root . '/app/Config/config.php';

use App\Core\Auth;
use App\Core\Database;
use App\Models\User;

const PASSWORD_MIN = 8;
const PASSWORD_MAX_BYTES = 72;

fwrite(STDOUT, "E-mail de l'administrateur : ");
$email = trim((string) fgets(STDIN));

if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || mb_strlen($email) > 180) {
    fwrite(STDERR, "Erreur : adresse e-mail invalide.\n");
    exit(1);
}

if (User::emailExists($email)) {
    fwrite(STDERR, "Erreur : un compte existe déjà avec cette adresse e-mail.\n");
    exit(1);
}

fwrite(STDOUT, 'Mot de passe (' . PASSWORD_MIN . ' à ' . PASSWORD_MAX_BYTES . " caractères) : ");
$password = rtrim((string) fgets(STDIN), "\r\n");

if (strlen($password) < PASSWORD_MIN || strlen($password) > PASSWORD_MAX_BYTES) {
    fwrite(STDERR, "Erreur : le mot de passe doit contenir entre " . PASSWORD_MIN . ' et ' . PASSWORD_MAX_BYTES . " caractères.\n");
    exit(1);
}

$adminId = User::create($email, password_hash($password, PASSWORD_DEFAULT), Auth::ROLE_ADMIN);
// Le compte administrateur est créé en ligne de commande : son adresse est considérée comme vérifiée.
Database::connection()->prepare('UPDATE users SET email_verified_at = CURRENT_TIMESTAMP WHERE id = :id')->execute(['id' => $adminId]);

echo "Administrateur créé : {$email}\n";
