<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Csrf;
use App\Core\Env;
use App\Core\Validator;

$lockFile = BASE_PATH . '/storage/installed.lock';
$isLocked = is_file($lockFile);
$errors = [];
$success = false;

$defaults = [
    'app_name' => (string) Env::get('APP_NAME', 'TaskFlow'),
    'app_url' => (string) (Env::get('APP_URL') ?: ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . base_path())),
    'timezone' => (string) Env::get('APP_TIMEZONE', 'UTC'),
    'db_host' => (string) Env::get('DB_HOST', '127.0.0.1'),
    'db_port' => (string) Env::get('DB_PORT', '3306'),
    'db_name' => (string) Env::get('DB_DATABASE', 'taskflow'),
    'db_user' => (string) Env::get('DB_USERNAME', 'root'),
    'db_pass' => '',
    'admin_name' => '',
    'admin_email' => '',
];

$values = $defaults;

if (!$isLocked && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!Csrf::verify($_POST['_csrf'] ?? null)) {
        $errors[] = 'Security token expired. Please reload and try again.';
    } else {
        $values['app_name'] = Validator::cleanString($_POST['app_name'] ?? 'TaskFlow', 80) ?: 'TaskFlow';
        $values['app_url'] = rtrim(Validator::cleanString($_POST['app_url'] ?? '', 255), '/');
        $values['timezone'] = Validator::cleanString($_POST['timezone'] ?? 'UTC', 64);
        $values['db_host'] = Validator::cleanString($_POST['db_host'] ?? '127.0.0.1', 120);
        $values['db_port'] = (string) max(1, min(65535, (int) ($_POST['db_port'] ?? 3306)));
        $values['db_name'] = Validator::cleanString($_POST['db_name'] ?? 'taskflow', 64);
        $values['db_user'] = Validator::cleanString($_POST['db_user'] ?? 'root', 64);
        $values['db_pass'] = (string) ($_POST['db_pass'] ?? '');
        $values['admin_name'] = Validator::cleanString($_POST['admin_name'] ?? '', 120);
        $values['admin_email'] = strtolower(Validator::cleanString($_POST['admin_email'] ?? '', 191));
        $adminPassword = (string) ($_POST['admin_password'] ?? '');
        $adminConfirm = (string) ($_POST['admin_password_confirm'] ?? '');

        if (!in_array($values['timezone'], timezone_identifiers_list(), true)) {
            $values['timezone'] = 'UTC';
        }
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $values['db_name'])) {
            $errors[] = 'Database name may only contain letters, numbers, and underscores.';
        }
        if ($values['admin_name'] === '' || mb_strlen($values['admin_name']) < 2) {
            $errors[] = 'Please enter your name (at least 2 characters).';
        }
        if (!Validator::validEmail($values['admin_email'])) {
            $errors[] = 'Please enter a valid account email address.';
        }
        if (strlen($adminPassword) < 8) {
            $errors[] = 'Account password must be at least 8 characters long.';
        }
        if ($adminPassword !== $adminConfirm) {
            $errors[] = 'Account passwords do not match.';
        }

        if ($errors === []) {
            try {
                // Connect without database first so we can create it if missing
                $dsnServer = sprintf(
                    'mysql:host=%s;port=%d;charset=utf8mb4',
                    $values['db_host'],
                    (int) $values['db_port']
                );
                $pdo = new PDO($dsnServer, $values['db_user'], $values['db_pass'], [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                ]);

                $dbNameEsc = str_replace('`', '', $values['db_name']);
                $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbNameEsc}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $pdo->exec("USE `{$dbNameEsc}`");

                $sqlFile = BASE_PATH . '/database/database.sql';
                if (!is_file($sqlFile)) {
                    throw new RuntimeException('database/database.sql file not found.');
                }
                $sql = (string) file_get_contents($sqlFile);
                $pdo->exec($sql);

                // Create initial user if none exists with this email
                $check = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
                $check->execute(['email' => $values['admin_email']]);
                if (!$check->fetchColumn()) {
                    $ins = $pdo->prepare(
                        'INSERT INTO users (name, email, password_hash, role, is_active) VALUES (:name, :email, :hash, :role, 1)'
                    );
                    $ins->execute([
                        'name' => $values['admin_name'],
                        'email' => $values['admin_email'],
                        'hash' => password_hash($adminPassword, PASSWORD_DEFAULT),
                        'role' => 'admin',
                    ]);
                    $newUserId = (int) $pdo->lastInsertId();
                    $setStmt = $pdo->prepare('INSERT IGNORE INTO user_settings (user_id) VALUES (:uid)');
                    $setStmt->execute(['uid' => $newUserId]);
                }

                // Write .env file
                $envPass = str_contains($values['db_pass'], ' ') || str_contains($values['db_pass'], '#')
                    ? '"' . addcslashes($values['db_pass'], '"\\') . '"'
                    : $values['db_pass'];

                $envContent = implode("\n", [
                    'APP_NAME=' . $values['app_name'],
                    'APP_ENV=production',
                    'APP_DEBUG=false',
                    'APP_URL=' . $values['app_url'],
                    'APP_TIMEZONE=' . $values['timezone'],
                    'SESSION_LIFETIME=7200',
                    'ALLOW_REGISTRATION=false',
                    '',
                    'DB_HOST=' . $values['db_host'],
                    'DB_PORT=' . $values['db_port'],
                    'DB_DATABASE=' . $values['db_name'],
                    'DB_USERNAME=' . $values['db_user'],
                    'DB_PASSWORD=' . $envPass,
                    'DB_CHARSET=utf8mb4',
                    '',
                    'MAIL_FROM=noreply@taskflow.local',
                    'MAIL_ENABLED=false',
                    '',
                ]);

                if (@file_put_contents(BASE_PATH . '/.env', $envContent) === false) {
                    $errors[] = 'Database installed successfully, but could not write .env. Please copy .env.example to .env manually.';
                } else {
                    @file_put_contents($lockFile, 'Installed on ' . date('c') . "\n");
                    $success = true;
                    $isLocked = true;
                }
            } catch (Throwable $e) {
                $errors[] = 'Installation failed: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Install TaskFlow</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: #F4F6F8; font-family: 'Inter', system-ui, -apple-system, sans-serif; color: #1E293B; }
        .install-card { max-width: 680px; margin: 40px auto; border: 0; border-radius: 18px; box-shadow: 0 12px 35px rgba(12, 56, 59, 0.08); }
        .brand-mark { width: 44px; height: 44px; border-radius: 12px; background: #0C383B; display: inline-flex; align-items: center; justify-content: center; color: #fff; font-size: 1.35rem; }
        .btn-teal { background: #0C383B; border-color: #0C383B; color: #fff; }
        .btn-teal:hover { background: #0F4A4E; border-color: #0F4A4E; color: #fff; }
    </style>
</head>
<body>
<div class="container py-4">
    <div class="card install-card">
        <div class="card-body p-4 p-md-5">
            <div class="d-flex align-items-center gap-3 mb-4">
                <span class="brand-mark"><i class="bi bi-check2-circle"></i></span>
                <div>
                    <h1 class="h4 mb-0 fw-bold">TaskFlow Installer</h1>
                    <p class="text-muted small mb-0">Set up your database connection and personal account</p>
                </div>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success rounded-3">
                    <h2 class="h6 fw-bold mb-1"><i class="bi bi-check-circle-fill me-2"></i>TaskFlow is installed!</h2>
                    <p class="small mb-2">Your database schema, <code>.env</code> configuration, and admin account have been created. The installer is now locked.</p>
                    <p class="small text-muted mb-0">Optional: you may delete <code>public/install.php</code> for extra security.</p>
                </div>
                <a href="<?= e(url('login')) ?>" class="btn btn-teal px-4 py-2 rounded-3 fw-medium">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Go to Sign In
                </a>
            <?php elseif ($isLocked): ?>
                <div class="alert alert-info rounded-3">
                    <i class="bi bi-shield-lock-fill me-2"></i>
                    TaskFlow is already installed. To re-run installation, remove <code>storage/installed.lock</code>.
                </div>
                <a href="<?= e(url('login')) ?>" class="btn btn-teal px-4 py-2 rounded-3 fw-medium">Go to Sign In</a>
            <?php else: ?>
                <?php if ($errors !== []): ?>
                    <div class="alert alert-danger rounded-3">
                        <ul class="mb-0 small ps-3">
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post" novalidate>
                    <?= Csrf::field() ?>
                    <h2 class="h6 fw-semibold text-uppercase text-muted mb-3">1. Database Connection (MySQL)</h2>
                    <div class="row g-3 mb-4">
                        <div class="col-md-8">
                            <label class="form-label small fw-medium">Host</label>
                            <input type="text" name="db_host" class="form-control" value="<?= e($values['db_host']) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-medium">Port</label>
                            <input type="number" name="db_port" class="form-control" value="<?= e($values['db_port']) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-medium">Database Name</label>
                            <input type="text" name="db_name" class="form-control" value="<?= e($values['db_name']) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-medium">Username</label>
                            <input type="text" name="db_user" class="form-control" value="<?= e($values['db_user']) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-medium">Password</label>
                            <input type="password" name="db_pass" class="form-control" placeholder="Optional">
                        </div>
                    </div>

                    <h2 class="h6 fw-semibold text-uppercase text-muted mb-3">2. Application Settings</h2>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label small fw-medium">Application Name</label>
                            <input type="text" name="app_name" class="form-control" value="<?= e($values['app_name']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-medium">Timezone</label>
                            <input type="text" name="timezone" class="form-control" value="<?= e($values['timezone']) ?>" placeholder="UTC">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-medium">Base URL</label>
                            <input type="url" name="app_url" class="form-control" value="<?= e($values['app_url']) ?>">
                        </div>
                    </div>

                    <h2 class="h6 fw-semibold text-uppercase text-muted mb-3">3. Create Your Account</h2>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label small fw-medium">Full Name</label>
                            <input type="text" name="admin_name" class="form-control" value="<?= e($values['admin_name']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-medium">Email Address</label>
                            <input type="email" name="admin_email" class="form-control" value="<?= e($values['admin_email']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-medium">Password (min 8 chars)</label>
                            <input type="password" name="admin_password" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-medium">Confirm Password</label>
                            <input type="password" name="admin_password_confirm" class="form-control" required>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-teal w-100 py-2 rounded-3 fw-semibold">
                        <i class="bi bi-database-check me-2"></i>Install TaskFlow
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
