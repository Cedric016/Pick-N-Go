<?php

declare(strict_types=1);

// Tests automatisés des droits et des parcours critiques.
// Usage : composer test (ou php tests/run.php)
// La base et les e-mails sont créés dans un dossier temporaire : storage/ n'est jamais touché.

if (PHP_SAPI !== 'cli') {
    exit("Ce script s'exécute uniquement en ligne de commande.\n");
}

const PORT = 8799;
const PASSWORD = 'Test-12345';

$root = dirname(__DIR__);
$storage = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'pickngo-test-' . bin2hex(random_bytes(4));
mkdir($storage);
putenv('PICKNGO_STORAGE=' . $storage);
$databaseFile = $storage . DIRECTORY_SEPARATOR . 'pickngo.sqlite';

/** Navigateur minimal : garde ses cookies et ne suit pas les redirections. */
final class Browser
{
    public int $status = 0;
    public string $location = '';
    public string $body = '';
    /** @var array<string, string> */
    private array $cookies = [];

    public function request(string $method, string $path, array $data = []): self
    {
        $headers = ['Connection: close'];
        if ($this->cookies !== []) {
            $headers[] = 'Cookie: ' . implode('; ', array_map(
                static fn (string $name, string $value): string => $name . '=' . $value,
                array_keys($this->cookies),
                $this->cookies
            ));
        }
        if ($method === 'POST') {
            $headers[] = 'Content-Type: application/x-www-form-urlencoded';
        }

        $stream = @fopen('http://127.0.0.1:' . PORT . $path, 'r', false, stream_context_create(['http' => [
            'method' => $method,
            'header' => implode("\r\n", $headers),
            'content' => $method === 'POST' ? http_build_query($data) : '',
            'follow_location' => 0,
            'ignore_errors' => true,
            'timeout' => 20,
        ]]));
        if ($stream === false) {
            throw new RuntimeException('Le serveur de test ne répond pas : ' . $method . ' ' . $path);
        }

        $this->body = (string) stream_get_contents($stream);
        $this->location = '';
        foreach (stream_get_meta_data($stream)['wrapper_data'] as $header) {
            if (preg_match('~^HTTP/\S+ (\d+)~', $header, $match) === 1) {
                $this->status = (int) $match[1];
            } elseif (preg_match('~^Location: (.+)$~i', $header, $match) === 1) {
                $this->location = trim($match[1]);
            } elseif (preg_match('~^Set-Cookie: ([^=]+)=([^;]*)~i', $header, $match) === 1) {
                $this->cookies[$match[1]] = $match[2];
            }
        }
        fclose($stream);

        return $this;
    }

    public function get(string $path): self
    {
        return $this->request('GET', $path);
    }

    /** Envoie un formulaire avec le jeton CSRF de la session, puis ouvre la page de destination. */
    public function submit(string $path, array $data = []): self
    {
        $page = $this->get('/profile')->status === 200 ? '/profile' : '/login';
        $this->request('POST', $path, ['csrf_token' => $this->field($page, 'csrf_token')] + $data);

        return $this->location !== '' ? $this->get($this->location) : $this;
    }

    public function field(string $page, string $name): string
    {
        preg_match('~name="' . $name . '" value="([^"]*)"~', $this->get($page)->body, $match);

        return $match[1] ?? '';
    }

    public function login(string $email, string $password = PASSWORD): self
    {
        return $this->submit('/login', ['email' => $email, 'password' => $password]);
    }

    public function sees(string $text): bool
    {
        return str_contains(html_entity_decode($this->body, ENT_QUOTES, 'UTF-8'), $text);
    }
}

$failures = 0;
$total = 0;
function check(string $label, bool $success, string $detail = ''): void
{
    global $failures, $total;
    $total++;
    if (!$success) {
        $failures++;
    }
    echo ($success ? '  OK     ' : '  ÉCHEC  ') . $label . ($success || $detail === '' ? '' : ' : ' . $detail) . "\n";
}

$server = null;

try {
    echo "Base recréée de zéro\n";
    $output = [];
    exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($root . '/scripts/init-db.php') . ' 2>&1', $output, $code);
    check('schema.sql et seed.sql s’exécutent sans erreur', $code === 0, implode(' ', $output));
    exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($root . '/scripts/init-db.php') . ' 2>&1', $output, $code);
    check('Le script peut être relancé', $code === 0, implode(' ', $output));

    $pdo = new PDO('sqlite:' . $databaseFile, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $value = static fn (string $sql): string => (string) $pdo->query($sql)->fetchColumn();
    check('Intégrité de la base et clés étrangères', $value('PRAGMA integrity_check') === 'ok' && $pdo->query('PRAGMA foreign_key_check')->fetch() === false);
    check('18 produits, 3 clients et 3 commandes de départ', $value('SELECT (SELECT COUNT(*) FROM products) || "-" || (SELECT COUNT(*) FROM customers) || "-" || (SELECT COUNT(*) FROM orders)') === '18-3-3');

    // Comptes de test : un par rôle, un non vérifié, un lié à un autre client.
    $insert = $pdo->prepare('INSERT INTO users (email, password_hash, role, customer_id, email_verified_at) VALUES (?, ?, ?, ?, ?)');
    $hash = password_hash(PASSWORD, PASSWORD_DEFAULT);
    $now = gmdate('Y-m-d H:i:s');
    foreach ([
        ['admin@example.com', 'administrateur', null, $now],
        ['gestion@example.com', 'gestionnaire', null, $now],
        ['client1@example.com', 'utilisateur', 1, $now],
        ['client2@example.com', 'utilisateur', 2, $now],
        ['nonverifie@example.com', 'utilisateur', null, null],
    ] as [$email, $role, $customerId, $verifiedAt]) {
        $insert->execute([$email, $hash, $role, $customerId, $verifiedAt]);
    }
    $pdo->exec('UPDATE products SET deleted_at = CURRENT_TIMESTAMP WHERE id = 18');

    $server = proc_open(
        [PHP_BINARY, '-S', '127.0.0.1:' . PORT, '-t', $root . '/public', $root . '/public/index.php'],
        [0 => ['pipe', 'r'], 1 => ['file', $storage . '/server.log', 'a'], 2 => ['file', $storage . '/server.log', 'a']],
        $pipes
    );
    for ($attempt = 0; $attempt < 50; $attempt++) {
        usleep(100000);
        if (!proc_get_status($server)['running']) {
            throw new RuntimeException('Le port ' . PORT . ' est occupé ou le serveur n’a pas démarré.');
        }
        $socket = @fsockopen('127.0.0.1', PORT, $errorCode, $errorMessage, 1);
        if ($socket !== false) {
            fclose($socket);
            break;
        }
    }

    $visitor = new Browser();
    $admin = (new Browser())->login('admin@example.com');
    $manager = (new Browser())->login('gestion@example.com');
    $user = (new Browser())->login('client1@example.com');

    echo "\nDroits sur chaque route\n";
    // Niveau minimal attendu : 0 visiteur, 1 utilisateur, 2 gestionnaire, 3 administrateur.
    $expected = [
        'GET /' => 0, 'GET /health' => 0, 'GET /login' => 0, 'POST /login' => 0, 'GET /register' => 0, 'POST /register' => 0,
        'POST /logout' => 0, 'GET /password/forgot' => 0, 'POST /password/forgot' => 0, 'GET /password/reset/@token' => 0,
        'POST /password/reset/@token' => 0, 'GET /verify/@token' => 0, 'POST /verify/resend' => 1,
        'GET /products' => 1, 'GET /products/@id' => 1, 'GET /products/create' => 2, 'POST /products' => 2, 'GET /products/@id/edit' => 2,
        'POST /products/@id' => 2, 'GET /products/@id/delete' => 2, 'POST /products/@id/delete' => 2, 'POST /products/@id/purge' => 3,
        'GET /orders' => 1, 'GET /orders/create' => 1, 'POST /orders' => 1, 'GET /orders/@id' => 1, 'GET /orders/@id/edit' => 1,
        'POST /orders/@id' => 1, 'POST /orders/@id/status' => 2,
        'GET /customers' => 1, 'GET /customers/create' => 1, 'POST /customers' => 1, 'GET /customers/@id' => 1, 'GET /customers/@id/edit' => 1,
        'POST /customers/@id' => 1, 'GET /customers/@id/delete' => 2, 'POST /customers/@id/delete' => 2, 'POST /customers/@id/purge' => 3,
        'GET /corbeille' => 2, 'POST /corbeille/@type/@id/restore' => 2, 'GET /corbeille/@type/@id/purge' => 3, 'POST /corbeille/@type/@id/purge' => 3,
        'GET /dashboard' => 2, 'GET /profile' => 1, 'POST /profile' => 1, 'POST /profile/password' => 1, 'POST /profile/preferences' => 1,
        'GET /admin/journal' => 3, 'GET /admin/utilisateurs' => 3, 'POST /admin/utilisateurs/@id/role' => 3,
    ];
    preg_match_all("~Flight::route\\('((?:GET|POST) [^']+)'~", (string) file_get_contents($root . '/app/Routes.php'), $routes);
    $missing = array_diff($routes[1], array_keys($expected));
    check(count($routes[1]) . ' routes déclarées, toutes présentes dans ce test', $missing === [], implode(', ', $missing));

    // Empreinte de toutes les données : les envois refusés ne doivent rien modifier.
    $fingerprint = static function () use ($pdo): string {
        $content = '';
        foreach ($pdo->query("SELECT name FROM sqlite_master WHERE type = 'table' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN) as $table) {
            $content .= $table . json_encode($pdo->query('SELECT * FROM "' . $table . '"')->fetchAll(PDO::FETCH_NUM));
        }

        return md5($content);
    };
    $before = $fingerprint();

    foreach ($expected as $route => $level) {
        [$method, $pattern] = explode(' ', $route);
        $id = str_starts_with($pattern, '/orders') ? 3 : (str_starts_with($pattern, '/corbeille') ? 18 : 1);
        $path = strtr($pattern, ['@type' => 'product', '@id' => (string) $id, '@token' => 'jeton-inconnu']);
        $problems = [];
        foreach (['visiteur' => $visitor, 'utilisateur' => $user, 'gestionnaire' => $manager, 'administrateur' => $admin] as $name => $browser) {
            $rank = array_search($name, ['visiteur', 'utilisateur', 'gestionnaire', 'administrateur'], true);
            // Les POST partent avec un faux jeton CSRF : le rôle est contrôlé, mais rien ne doit être modifié.
            $browser->request($method, $path, ['csrf_token' => 'faux', 'status' => 'validated', 'role' => 'utilisateur', 'language' => 'en']);
            if ($rank >= $level) {
                $correct = in_array($browser->status, [200, 302, 303], true) && ($level === 0 || $browser->location !== '/login');
            } else {
                $correct = $rank === 0 ? $browser->location === '/login' : $browser->status === 403;
            }
            if (!$correct) {
                $problems[] = $name . ' reçoit ' . $browser->status . ' ' . $browser->location;
            }
        }
        check($route, $problems === [], implode(', ', $problems));
    }
    check('Aucune donnée modifiée avec un faux jeton CSRF', $before === $fingerprint());

    echo "\nAccès aux données et comptes\n";
    $other = (new Browser())->login('client2@example.com');
    check('Un utilisateur ne voit pas la commande d’un autre client', $other->get('/orders/3')->status === 403 && $other->get('/orders/3/edit')->status === 403);
    check('Sa liste ne contient que ses commandes', $other->get('/orders')->sees('CMD-2026-0002') && !$other->sees('CMD-2026-0001'));
    $unverified = (new Browser())->login('nonverifie@example.com');
    $count = $value('SELECT COUNT(*) FROM customers');
    $unverified->submit('/customers', ['first_name' => 'Non', 'last_name' => 'Vérifié']);
    check('Un compte non vérifié ne peut pas créer de client', $value('SELECT COUNT(*) FROM customers') === $count && $unverified->sees('Vérifiez votre adresse'));
    check('Mauvais mot de passe refusé', (new Browser())->login('admin@example.com', 'mauvais')->get('/profile')->location === '/login');

    $lastMail = static function () use ($storage): string {
        $files = glob($storage . '/mails/*.txt') ?: [];
        usort($files, static fn (string $a, string $b): int => filemtime($a) <=> filemtime($b));

        return $files === [] ? '' : (string) file_get_contents((string) end($files));
    };
    $clearMails = static fn () => array_map('unlink', glob($storage . '/mails/*.txt') ?: []);

    echo "\nParcours critiques\n";
    $newcomer = new Browser();
    $newcomer->submit('/register', ['email' => 'nouveau@example.com', 'password' => PASSWORD, 'password_confirmation' => PASSWORD, 'role' => 'administrateur']);
    check('Inscription : rôle utilisateur, même si le formulaire demande administrateur', $value("SELECT role FROM users WHERE email = 'nouveau@example.com'") === 'utilisateur');
    preg_match('~/verify/\S+~', $lastMail(), $link);
    $newcomer->get($link[0] ?? '/');
    check('Vérification de l’adresse par le lien reçu', $value("SELECT email_verified_at IS NOT NULL FROM users WHERE email = 'nouveau@example.com'") === '1');

    $clearMails();
    $newcomer->submit('/password/forgot', ['email' => 'nouveau@example.com']);
    preg_match('~/password/reset/\S+~', $lastMail(), $link);
    $newcomer->submit($link[0] ?? '/', ['password' => 'Nouveau-12345', 'password_confirmation' => 'Nouveau-12345']);
    check('Mot de passe réinitialisé par le lien', (new Browser())->login('nouveau@example.com', 'Nouveau-12345')->get('/profile')->status === 200);
    $newcomer->submit($link[0] ?? '/', ['password' => 'Encore-12345', 'password_confirmation' => 'Encore-12345']);
    check('Le lien ne sert qu’une fois', (new Browser())->login('nouveau@example.com', 'Encore-12345')->get('/profile')->location === '/login');

    $formToken = $manager->field('/orders/create', 'form_token');
    $order = ['form_token' => $formToken, 'customer_id' => 1, 'product_id' => [4, 5], 'quantity' => [2, 1]];
    $count = (int) $value('SELECT COUNT(*) FROM orders');
    $manager->submit('/orders', $order);
    $orderId = (int) $value('SELECT MAX(id) FROM orders');
    check('Commande créée avec le bon total (2 × 35 000 + 55 000)', (int) $value('SELECT COUNT(*) FROM orders') === $count + 1 && (float) $value("SELECT total_amount FROM orders WHERE id = {$orderId}") === 125000.0);
    $manager->submit('/orders', $order);
    check('Second envoi du même formulaire : pas de doublon', (int) $value('SELECT COUNT(*) FROM orders') === $count + 1 && $manager->sees('aucun doublon'));

    $clearMails();
    $admin->submit("/orders/{$orderId}/status", ['status' => 'validated']);
    check('Changement de statut écrit dans l’historique', $value("SELECT GROUP_CONCAT(new_status) FROM order_status_history WHERE order_id = {$orderId}") === 'draft,validated');
    $recipients = implode("\n", array_map('file_get_contents', glob($storage . '/mails/*.txt') ?: []));
    check('Créateur de la commande et client lié prévenus, pas l’auteur du changement', str_contains($recipients, 'To: gestion@example.com') && str_contains($recipients, 'To: client1@example.com') && !str_contains($recipients, 'To: admin@example.com'));
    $admin->submit("/orders/{$orderId}/status", ['status' => 'draft']);
    check('Retour en brouillon refusé', $value("SELECT status FROM orders WHERE id = {$orderId}") === 'validated');

    check('Alerte de stock bas et liste filtrée : 3 produits', $manager->get('/dashboard')->sees('3 produits ont un stock inférieur à 10') && substr_count($manager->get('/products?stock=bas')->body, 'class="product-card"') === 3);
    $pdo->exec("UPDATE order_status_history SET created_at = datetime('now', '-4 days') WHERE order_id = {$orderId}");
    check('Alerte de commande en retard', $manager->get('/dashboard')->sees('1 commande validée depuis plus de 3 jours'));

    $manager->submit('/customers/3/delete');
    check('Client supprimé : absent de la liste, présent dans la corbeille', $manager->get('/customers/3')->status === 404 && $manager->get('/corbeille')->sees('Andriamanana'));
    $manager->submit('/corbeille/customer/3/restore');
    check('Client restauré', $manager->get('/customers/3')->status === 200);
    $admin->submit('/customers/1/purge');
    check('Suppression définitive d’un client ayant des commandes refusée', $value('SELECT COUNT(*) FROM customers WHERE id = 1') === '1');

    $user->submit('/profile/preferences', ['language' => 'en']);
    check('Langue retrouvée depuis un autre navigateur', (new Browser())->login('client1@example.com')->get('/orders')->sees('Your orders.'));

    $admin->get('/admin/journal');
    check('Journal : suppression et restauration présentes', $value("SELECT COUNT(DISTINCT action) FROM audit_logs WHERE action IN ('customer_deleted', 'customer_restored')") === '2' && $admin->sees('gestion@example.com'));
    check('Journal : aucun mot de passe', $value("SELECT COUNT(*) FROM audit_logs WHERE details LIKE '%12345%' OR user_email LIKE '%12345%'") === '0');
    check('Page inconnue : 404', $visitor->get('/inexistante')->status === 404);

    $log = (string) file_get_contents($storage . '/server.log');
    check('Aucune erreur PHP pendant les tests', preg_match('~PHP (Warning|Fatal|Deprecated|Notice)|Exception|Error:~', $log) === 0, substr($log, (int) strpos($log, 'PHP '), 300));
} catch (Throwable $exception) {
    $failures++;
    echo '  ÉCHEC  Tests interrompus : ' . $exception->getMessage() . "\n";
} finally {
    if (is_resource($server)) {
        proc_terminate($server);
        proc_close($server);
    }
    $pdo = null;
    $value = $fingerprint = $insert = null;
    foreach (array_merge(glob($storage . '/mails/*') ?: [], glob($storage . '/*.*') ?: []) as $file) {
        @unlink($file);
    }
    @rmdir($storage . '/mails');
    @rmdir($storage);
}

echo "\n" . ($failures === 0 ? "Tous les tests sont réussis ({$total}).\n" : "{$failures} échec(s) sur {$total}.\n");
exit($failures === 0 ? 0 : 1);
