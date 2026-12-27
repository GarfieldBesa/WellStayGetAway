<?php
declare(strict_types=1);

/**
 * WellStay GetAway — Browser-Based Setup Installer (No SSH / Terminal Required)
 *
 * Security:
 *  - Locked until you create `backend/.setup-token` via cPanel File Manager containing your chosen secret passcode.
 *  - Uses timing-safe token verification, PHP sessions, and CSRF tokens.
 *  - Delete this file using the built-in self-destruct button as soon as setup completes.
 */

session_start();
header('X-Robots-Tag: noindex, nofollow');

$backendDir = realpath(__DIR__.'/..') ?: dirname(__DIR__);
$tokenFile = $backendDir.'/.setup-token';
$envFile = $backendDir.'/.env';
$vendorAutoload = $backendDir.'/vendor/autoload.php';
$vendorZip = $backendDir.'/vendor.zip';

if (empty($_SESSION['setup_csrf'])) {
    $_SESSION['setup_csrf'] = bin2hex(random_bytes(24));
}
$csrfToken = $_SESSION['setup_csrf'];

$expectedToken = is_file($tokenFile) ? trim((string) file_get_contents($tokenFile)) : '';
$tokenConfigured = $expectedToken !== '' && strlen($expectedToken) >= 6;
$isAuthenticated = $tokenConfigured && ! empty($_SESSION['setup_authed']) && hash_equals($expectedToken, (string) ($_SESSION['setup_authed_token'] ?? ''));

$messages = [];
$errors = [];
$artisanOutput = '';

// Handle Logout
if (isset($_GET['logout'])) {
    $_SESSION['setup_authed'] = false;
    unset($_SESSION['setup_authed_token']);
    header('Location: setup.php');
    exit;
}

// Handle POST Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedCsrf = (string) ($_POST['csrf'] ?? '');
    if (! hash_equals($csrfToken, $postedCsrf)) {
        $errors[] = 'Invalid security token. Please refresh the page and try again.';
    } else {
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'unlock') {
            $inputToken = trim((string) ($_POST['setup_token'] ?? ''));
            if (! $tokenConfigured) {
                $errors[] = 'Please create backend/.setup-token (at least 6 characters) in cPanel File Manager first.';
            } elseif (hash_equals($expectedToken, $inputToken)) {
                $_SESSION['setup_authed'] = true;
                $_SESSION['setup_authed_token'] = $expectedToken;
                $isAuthenticated = true;
                $messages[] = 'Setup unlocked successfully.';
            } else {
                $errors[] = 'Incorrect setup passcode. Check the contents of backend/.setup-token.';
            }
        } elseif (! $isAuthenticated) {
            $errors[] = 'Please unlock setup first.';
        } else {
            // Authenticated Actions
            if ($action === 'extract_vendor') {
                if (! is_file($vendorZip)) {
                    $errors[] = 'Could not find backend/vendor.zip. Upload vendor.zip into public_html/backend/ via cPanel File Manager first.';
                } elseif (! class_exists(ZipArchive::class)) {
                    $errors[] = 'PHP ZipArchive extension is not enabled. Use cPanel File Manager -> Extract on backend/vendor.zip instead.';
                } else {
                    @set_time_limit(300);
                    $zip = new ZipArchive();
                    if ($zip->open($vendorZip) === true) {
                        $firstEntry = (string) $zip->getNameIndex(0);
                        $extractTarget = str_starts_with($firstEntry, 'vendor/') ? $backendDir : $backendDir.'/vendor';
                        if (! is_dir($extractTarget)) {
                            @mkdir($extractTarget, 0755, true);
                        }
                        $zip->extractTo($extractTarget);
                        $zip->close();
                        if (is_file($vendorAutoload)) {
                            $messages[] = 'Extracted vendor.zip successfully! Composer dependencies are ready.';
                        } else {
                            $errors[] = 'Extracted vendor.zip, but backend/vendor/autoload.php was still not found. Make sure vendor.zip contains the vendor/ folder.';
                        }
                    } else {
                        $errors[] = 'Failed to open backend/vendor.zip.';
                    }
                }
            }

            if ($action === 'save_env') {
                $appUrl = rtrim(trim((string) ($_POST['app_url'] ?? 'https://wellstaygetaway.com')), '/');
                $dbHost = trim((string) ($_POST['db_host'] ?? 'localhost'));
                $dbPort = trim((string) ($_POST['db_port'] ?? '3306'));
                $dbName = trim((string) ($_POST['db_database'] ?? ''));
                $dbUser = trim((string) ($_POST['db_username'] ?? ''));
                $dbPass = (string) ($_POST['db_password'] ?? '');

                if ($dbName === '' || $dbUser === '') {
                    $errors[] = 'Database Name and Database Username are required.';
                } else {
                    // Test MySQL connection before writing .env
                    try {
                        $dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4";
                        new PDO($dsn, $dbUser, $dbPass, [
                            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                            PDO::ATTR_TIMEOUT => 6,
                        ]);

                        // Preserve existing APP_KEY if present, else generate a secure random 32-byte key
                        $appKey = 'base64:'.base64_encode(random_bytes(32));
                        if (is_file($envFile)) {
                            $existingEnv = (string) file_get_contents($envFile);
                            if (preg_match('/^APP_KEY=(base64:[A-Za-z0-9+\/=]+)$/m', $existingEnv, $m)) {
                                $appKey = $m[1];
                            }
                        }

                        $escapedPass = str_replace(['\\', '"', '$'], ['\\\\', '\\"', '\\$'], $dbPass);

                        $envContent = <<<ENV
APP_NAME="WellStay GetAway"
APP_ENV=production
APP_KEY={$appKey}
APP_DEBUG=false
APP_URL={$appUrl}
FRONTEND_URL={$appUrl}

APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=en_US

LOG_CHANNEL=stack
LOG_STACK=single
LOG_LEVEL=error

DB_CONNECTION=mysql
DB_HOST={$dbHost}
DB_PORT={$dbPort}
DB_DATABASE={$dbName}
DB_USERNAME={$dbUser}
DB_PASSWORD="{$escapedPass}"

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null

BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local
QUEUE_CONNECTION=database
CACHE_STORE=database

MAIL_MAILER=sendmail
MAIL_FROM_ADDRESS="no-reply@wellstaygetaway.com"
MAIL_FROM_NAME="\${APP_NAME}"
MAIL_INQUIRY_TO="maryann.mendoza@wellstaygetaway.com"

ENV;

                        if (file_put_contents($envFile, $envContent) === false) {
                            $errors[] = 'MySQL connected, but failed to write backend/.env. Check folder permissions on public_html/backend/.';
                        } else {
                            // Clear stale cached config so Laravel reads the new .env immediately
                            @unlink($backendDir.'/bootstrap/cache/config.php');
                            $messages[] = 'MySQL connection verified and backend/.env saved with a secure APP_KEY!';
                        }
                    } catch (Throwable $e) {
                        $errors[] = 'MySQL connection failed: '.$e->getMessage();
                    }
                }
            }

            if ($action === 'save_mail') {
                if (! is_file($envFile)) {
                    $errors[] = 'Cannot save mail settings yet: save Step 2 (MySQL .env) first.';
                } else {
                    $mailer = trim((string) ($_POST['mail_mailer'] ?? 'smtp'));
                    if (! in_array($mailer, ['smtp', 'sendmail', 'log'], true)) {
                        $mailer = 'smtp';
                    }
                    $mailScheme = trim((string) ($_POST['mail_scheme'] ?? ''));
                    $mailHost = trim((string) ($_POST['mail_host'] ?? ''));
                    $mailPort = trim((string) ($_POST['mail_port'] ?? '465'));
                    $mailUser = trim((string) ($_POST['mail_username'] ?? ''));
                    $mailPass = (string) ($_POST['mail_password'] ?? '');
                    $mailFrom = trim((string) ($_POST['mail_from_address'] ?? 'no-reply@wellstaygetaway.com'));
                    $mailInquiryTo = trim((string) ($_POST['mail_inquiry_to'] ?? 'maryann.mendoza@wellstaygetaway.com'));
                    $sendmailPath = trim((string) ($_POST['mail_sendmail_path'] ?? '/usr/sbin/sendmail -t -i'));

                    $raw = (string) file_get_contents($envFile);
                    $hasExistingPassword = (bool) preg_match('/^MAIL_PASSWORD=(?!null\s*$|""\s*$|\'\'\s*$).+$/m', $raw);

                    $esc = static function (string $v): string {
                        if (! str_contains($v, "'") && ! str_contains($v, "\n") && ! str_contains($v, "\r")) {
                            return "'".$v."'";
                        }

                        return '"'.str_replace(['\\', '"', '$'], ['\\\\', '\\"', '\\$'], $v).'"';
                    };

                    $updates = [
                        'MAIL_MAILER' => $mailer,
                        'MAIL_SCHEME' => $mailScheme === '' ? 'null' : $mailScheme,
                        'MAIL_HOST' => $mailHost === '' ? 'localhost' : $mailHost,
                        'MAIL_PORT' => $mailPort === '' ? '465' : $mailPort,
                        'MAIL_USERNAME' => $mailUser === '' ? 'null' : $esc($mailUser),
                        'MAIL_FROM_ADDRESS' => $esc($mailFrom),
                        'MAIL_INQUIRY_TO' => $esc($mailInquiryTo),
                        'MAIL_SENDMAIL_PATH' => $esc($sendmailPath !== '' ? $sendmailPath : '/usr/sbin/sendmail -t -i'),
                    ];

                    if ($mailPass !== '') {
                        $updates['MAIL_PASSWORD'] = $esc($mailPass);
                    } elseif (! $hasExistingPassword) {
                        $updates['MAIL_PASSWORD'] = 'null';
                    }

                    foreach ($updates as $k => $val) {
                        $pattern = '/^'.preg_quote($k, '/').'=.*$/m';
                        if (preg_match($pattern, $raw)) {
                            $raw = (string) preg_replace_callback($pattern, static fn (): string => $k.'='.$val, $raw);
                        } else {
                            $raw = rtrim($raw)."\n".$k.'='.$val."\n";
                        }
                    }

                    if (file_put_contents($envFile, $raw) === false) {
                        $errors[] = 'Failed to update backend/.env with mail settings.';
                    } else {
                        @unlink($backendDir.'/bootstrap/cache/config.php');
                        $messages[] = "Mail settings saved (MAIL_MAILER={$mailer}, recipient={$mailInquiryTo}) and config cache cleared! Click 'Send Test Email Now' below to verify delivery.";
                    }
                }
            }

            if ($action === 'test_mail') {
                if (! is_file($vendorAutoload)) {
                    $errors[] = 'Cannot send test email: backend/vendor/autoload.php is missing.';
                } elseif (! is_file($envFile)) {
                    $errors[] = 'Cannot send test email: backend/.env is missing.';
                } else {
                    try {
                        @unlink($backendDir.'/bootstrap/cache/config.php');
                        require_once $vendorAutoload;
                        $app = require $backendDir.'/bootstrap/app.php';
                        $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
                        $kernel->bootstrap();

                        $mailer = (string) config('mail.default');
                        $recipient = (string) config('mail.inquiry_recipient', 'maryann.mendoza@wellstaygetaway.com');
                        $from = (string) config('mail.from.address');

                        if ($mailer === 'log') {
                            $errors[] = 'MAIL_MAILER is currently set to "log" — emails are only written to storage/logs/laravel.log and NOT sent to an inbox. Change Mailer to "smtp" (or "sendmail") above and click Save Mail Settings first.';
                        } else {
                            Illuminate\Support\Facades\Mail::raw(
                                "This is a live test email from WellStay GetAway (https://wellstaygetaway.com/).\n\nMailer: {$mailer}\nFrom: {$from}\nRecipient: {$recipient}\nSent at: ".date('Y-m-d H:i:s T'),
                                function ($message) use ($recipient): void {
                                    $message->to($recipient)
                                        ->subject('WellStay GetAway — Test Inquiry Email');
                                }
                            );
                            $messages[] = "Test email handed off cleanly via '{$mailer}' from {$from} to {$recipient}! Check Mary Ann's inbox (and Spam/Junk folder).";
                        }
                    } catch (Throwable $e) {
                        $errors[] = 'Email sending FAILED: '.$e->getMessage();
                    }
                }
            }

            if (in_array($action, ['migrate_seed', 'optimize_caches', 'clear_caches'], true)) {
                if (! is_file($vendorAutoload)) {
                    $errors[] = 'Cannot run Artisan yet: backend/vendor/autoload.php is missing.';
                } elseif (! is_file($envFile)) {
                    $errors[] = 'Cannot run Artisan yet: save your MySQL configuration in Step 2 first.';
                } else {
                    try {
                        @set_time_limit(180);
                        require_once $vendorAutoload;
                        $app = require $backendDir.'/bootstrap/app.php';
                        $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
                        $kernel->bootstrap();

                        $logs = [];
                        if ($action === 'migrate_seed') {
                            $kernel->call('config:clear');
                            $kernel->call('migrate', ['--force' => true]);
                            $logs[] = "--- php artisan migrate --force ---\n".trim($kernel->output());

                            $kernel->call('db:seed', ['--force' => true]);
                            $logs[] = "--- php artisan db:seed --force ---\n".trim($kernel->output());

                            $kernel->call('config:cache');
                            $logs[] = "--- php artisan config:cache ---\n".trim($kernel->output());

                            $kernel->call('route:cache');
                            $logs[] = "--- php artisan route:cache ---\n".trim($kernel->output());

                            $kernel->call('view:cache');
                            $logs[] = "--- php artisan view:cache ---\n".trim($kernel->output());

                            $messages[] = 'Database migrated, Admin account seeded (MaryAnnMendoza), and caches optimized! Your site is ready.';
                        } elseif ($action === 'optimize_caches') {
                            $kernel->call('config:cache');
                            $logs[] = "--- config:cache ---\n".trim($kernel->output());
                            $kernel->call('route:cache');
                            $logs[] = "--- route:cache ---\n".trim($kernel->output());
                            $kernel->call('view:cache');
                            $logs[] = "--- view:cache ---\n".trim($kernel->output());
                            $messages[] = 'Laravel config, route, and view caches rebuilt.';
                        } elseif ($action === 'clear_caches') {
                            $kernel->call('optimize:clear');
                            $logs[] = "--- optimize:clear ---\n".trim($kernel->output());
                            $messages[] = 'All Laravel caches cleared.';
                        }

                        $artisanOutput = implode("\n\n", $logs);
                    } catch (Throwable $e) {
                        $errors[] = 'Artisan error: '.$e->getMessage();
                    }
                }
            }

            if ($action === 'self_destruct') {
                @unlink($tokenFile);
                @unlink($vendorZip);
                $deletedSelf = @unlink(__FILE__);
                $_SESSION['setup_authed'] = false;
                unset($_SESSION['setup_authed_token']);

                if ($deletedSelf) {
                    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>Setup Removed</title><style>body{font-family:system-ui,sans-serif;background:#faf9f6;color:#171717;display:grid;place-items:center;min-height:100vh;margin:0;padding:24px}.box{background:#fff;border:1px solid #eae7e0;border-radius:16px;padding:32px;max-width:480px;text-align:center}a{display:inline-block;margin:8px;padding:10px 18px;border-radius:999px;background:#171717;color:#fff;text-decoration:none;font-weight:600}</style></head><body><div class="box"><h2>Setup Installer Deleted</h2><p><code>setup.php</code> and <code>.setup-token</code> have been permanently removed for security.</p><a href="/">Open Public Website</a><a href="/admin">Open Admin Portal</a></div></body></html>';
                    exit;
                }
                $errors[] = 'Could not auto-delete setup.php. Please delete public_html/backend/public/setup.php manually in cPanel File Manager.';
            }
        }
    }
}

// Gather environment checks
$checks = [
    ['label' => 'PHP Version >= 8.2 (Current: '.PHP_VERSION.')', 'ok' => version_compare(PHP_VERSION, '8.2.0', '>=')],
    ['label' => 'PHP Extension: pdo_mysql', 'ok' => extension_loaded('pdo_mysql')],
    ['label' => 'PHP Extension: mbstring', 'ok' => extension_loaded('mbstring')],
    ['label' => 'PHP Extension: openssl', 'ok' => extension_loaded('openssl')],
    ['label' => 'PHP Extension: fileinfo', 'ok' => extension_loaded('fileinfo')],
    ['label' => 'PHP Extension: curl', 'ok' => extension_loaded('curl')],
    ['label' => 'PHP Extension: zip', 'ok' => extension_loaded('zip')],
    ['label' => 'Writable: backend/storage', 'ok' => is_writable($backendDir.'/storage')],
    ['label' => 'Writable: backend/bootstrap/cache', 'ok' => is_writable($backendDir.'/bootstrap/cache')],
    ['label' => 'Vue Production SPA (backend/public/spa/index.html)', 'ok' => is_file(__DIR__.'/spa/index.html')],
    ['label' => 'Composer Dependencies (backend/vendor/autoload.php)', 'ok' => is_file($vendorAutoload)],
    ['label' => 'Production Config (backend/.env)', 'ok' => is_file($envFile)],
];

// Prefill current .env values if present (excluding password)
$envDefaults = [
    'app_url' => 'https://wellstaygetaway.com',
    'db_host' => 'localhost',
    'db_port' => '3306',
    'db_database' => '',
    'db_username' => '',
    'mail_mailer' => 'log',
    'mail_scheme' => 'smtps',
    'mail_host' => 'localhost',
    'mail_port' => '465',
    'mail_username' => '',
    'mail_from_address' => 'no-reply@wellstaygetaway.com',
    'mail_inquiry_to' => 'maryann.mendoza@wellstaygetaway.com',
    'mail_sendmail_path' => '/usr/sbin/sendmail -t -i',
];
if (is_file($envFile)) {
    $rawEnv = (string) file_get_contents($envFile);
    $map = [
        'APP_URL' => 'app_url',
        'DB_HOST' => 'db_host',
        'DB_PORT' => 'db_port',
        'DB_DATABASE' => 'db_database',
        'DB_USERNAME' => 'db_username',
        'MAIL_MAILER' => 'mail_mailer',
        'MAIL_SCHEME' => 'mail_scheme',
        'MAIL_HOST' => 'mail_host',
        'MAIL_PORT' => 'mail_port',
        'MAIL_USERNAME' => 'mail_username',
        'MAIL_FROM_ADDRESS' => 'mail_from_address',
        'MAIL_INQUIRY_TO' => 'mail_inquiry_to',
        'MAIL_SENDMAIL_PATH' => 'mail_sendmail_path',
    ];
    foreach ($map as $k => $field) {
        if (preg_match('/^'.$k.'=(.*)$/m', $rawEnv, $m)) {
            $val = trim($m[1], " \t\n\r\0\x0B\"'");
            $envDefaults[$field] = $val === 'null' ? '' : $val;
        }
    }
}

$recentMailErrors = '';
$logFile = $backendDir.'/storage/logs/laravel.log';
if ($isAuthenticated && is_file($logFile)) {
    $tail = @file_get_contents($logFile, false, null, max(0, (int) @filesize($logFile) - 16384));
    if (is_string($tail) && $tail !== '') {
        $lines = preg_split("/\r\n|\n|\r/", $tail) ?: [];
        $matched = array_values(array_filter($lines, static fn (string $l): bool => stripos($l, 'mail') !== false || stripos($l, 'inquiry') !== false || stripos($l, 'smtp') !== false || stripos($l, 'sendmail') !== false));
        if ($matched !== []) {
            $recentMailErrors = implode("\n", array_slice($matched, -8));
        }
    }
}

function h(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>WellStay GetAway — GoDaddy Browser Setup</title>
    <style>
        :root { --bg:#faf9f6; --surface:#fff; --ink:#171717; --muted:#5c584f; --border:#eae7e0; --gold:#f4df6d; --ok:#059669; --err:#dc2626; }
        * { box-sizing: border-box; }
        body { margin:0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, sans-serif; background:var(--bg); color:var(--ink); line-height:1.5; padding: 28px 16px 64px; }
        .wrap { max-width: 820px; margin: 0 auto; display: flex; flex-direction: column; gap: 20px; }
        .head { display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; }
        .brand { display:flex; align-items:center; gap:12px; }
        .mark { width:40px; height:40px; border-radius:10px; background:var(--gold); color:var(--ink); display:grid; place-items:center; font-weight:800; }
        .card { background:var(--surface); border:1px solid var(--border); border-radius:16px; padding:24px; box-shadow:0 2px 10px rgba(0,0,0,.04); }
        h1 { margin:0; font-size:20px; }
        h2 { margin:0 0 8px; font-size:16px; }
        p { margin:0 0 14px; font-size:13.5px; color:var(--muted); }
        .alert { padding:12px 16px; border-radius:10px; font-size:13.5px; }
        .alert-ok { background:#ecfdf5; border:1px solid #a7f3d0; color:#065f46; }
        .alert-err { background:#fef2f2; border:1px solid #fecaca; color:#991b1b; }
        .checks { display:grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap:8px; }
        .chk { display:flex; align-items:center; gap:8px; font-size:13px; padding:8px 10px; border-radius:8px; background:#f8f7f3; border:1px solid var(--border); }
        .dot-ok { color:var(--ok); font-weight:800; }
        .dot-no { color:var(--err); font-weight:800; }
        .grid { display:grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap:12px; }
        .col-2 { grid-column: span 2; }
        label { display:block; font-size:12.5px; font-weight:600; margin-bottom:5px; }
        input, select { width:100%; padding:10px 12px; border:1px solid #d6d2c7; border-radius:8px; font-size:14px; font-family:inherit; background:#fff; }
        .btn { display:inline-flex; align-items:center; gap:8px; padding:10px 18px; border-radius:999px; border:1px solid transparent; font-size:13.5px; font-weight:600; cursor:pointer; font-family:inherit; text-decoration:none; }
        .btn-dark { background:#171717; color:#fff; }
        .btn-outline { background:#fff; color:#171717; border-color:#d6d2c7; }
        .btn-danger { background:#fef2f2; color:#dc2626; border-color:#fecaca; }
        .row { display:flex; flex-wrap:wrap; gap:10px; align-items:center; }
        pre { background:#171717; color:#e5e7eb; padding:14px; border-radius:10px; font-size:12px; overflow-x:auto; margin:14px 0 0; }
        code { background:#f4f3ef; padding:2px 6px; border-radius:4px; font-size:12.5px; }
        @media (max-width:680px) { .checks, .grid { grid-template-columns: 1fr; } .col-2 { grid-column: span 1; } }
    </style>
</head>
<body>
<div class="wrap">
    <div class="head">
        <div class="brand">
            <div class="mark">WS</div>
            <div>
                <h1>WellStay GetAway &mdash; Browser Setup</h1>
                <div style="font-size:12px; color:var(--muted);">GoDaddy cPanel Installer (No SSH / Terminal Required)</div>
            </div>
        </div>
        <?php if ($isAuthenticated): ?>
            <div class="row">
                <a href="/" target="_blank" class="btn btn-outline">Public Website &#8599;</a>
                <a href="/admin" target="_blank" class="btn btn-outline">Admin Portal &#8599;</a>
                <a href="?logout=1" class="btn btn-outline">Lock</a>
            </div>
        <?php endif; ?>
    </div>

    <?php foreach ($messages as $m): ?>
        <div class="alert alert-ok"><?= h($m) ?></div>
    <?php endforeach; ?>
    <?php foreach ($errors as $e): ?>
        <div class="alert alert-err"><?= h($e) ?></div>
    <?php endforeach; ?>

    <?php if (! $isAuthenticated): ?>
        <div class="card">
            <h2>Unlock Setup Installer</h2>
            <?php if (! $tokenConfigured): ?>
                <p>For security, this browser installer is locked until you set your own secret passcode inside cPanel File Manager:</p>
                <ol style="font-size:13.5px; color:var(--muted); padding-left:20px; margin:0 0 18px;">
                    <li>Open <strong>cPanel &rarr; File Manager</strong> and navigate to <code>public_html/backend/</code>.</li>
                    <li>Click <strong>+ File</strong> and name it <code>.setup-token</code>.</li>
                    <li>Edit <code>.setup-token</code> and type any secret passcode (at least 6 characters), then Save.</li>
                    <li>Refresh this page and enter that passcode below.</li>
                </ol>
            <?php else: ?>
                <p>Enter the secret passcode you placed in <code>public_html/backend/.setup-token</code>.</p>
                <form method="POST" style="display:flex; gap:10px; max-width:440px;">
                    <input type="hidden" name="csrf" value="<?= h($csrfToken) ?>">
                    <input type="hidden" name="action" value="unlock">
                    <input type="password" name="setup_token" placeholder="Enter your .setup-token passcode" required autofocus>
                    <button type="submit" class="btn btn-dark">Unlock</button>
                </form>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <!-- Step 1: System Checks & vendor/ -->
        <div class="card">
            <h2>Step 1. Server &amp; Dependencies Check</h2>
            <p>Verify PHP 8.2+, extensions, writable folders, and Composer <code>vendor/</code>.</p>
            <div class="checks">
                <?php foreach ($checks as $c): ?>
                    <div class="chk">
                        <span class="<?= $c['ok'] ? 'dot-ok' : 'dot-no' ?>"><?= $c['ok'] ? '&#10003;' : '&#10007;' ?></span>
                        <span><?= h($c['label']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if (! is_file($vendorAutoload)): ?>
                <div class="alert alert-err" style="margin-top:16px;">
                    <strong>Composer <code>vendor/</code> not found yet.</strong> Since GoDaddy cPanel has no Terminal, upload <code>vendor.zip</code> into <code>public_html/backend/</code> via cPanel File Manager, then click <strong>Extract vendor.zip</strong> below (or use File Manager's Extract button).
                </div>
                <?php if (is_file($vendorZip)): ?>
                    <form method="POST" style="margin-top:12px;">
                        <input type="hidden" name="csrf" value="<?= h($csrfToken) ?>">
                        <input type="hidden" name="action" value="extract_vendor">
                        <button type="submit" class="btn btn-dark">Extract backend/vendor.zip Now</button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <!-- Step 2: MySQL Configuration -->
        <div class="card">
            <h2>Step 2. Connect GoDaddy MySQL Database</h2>
            <p>Enter the MySQL database, username, and password you created in <strong>cPanel &rarr; MySQL Databases</strong>. This tests the connection and automatically generates <code>backend/.env</code> + <code>APP_KEY</code>.</p>
            <form method="POST" class="grid">
                <input type="hidden" name="csrf" value="<?= h($csrfToken) ?>">
                <input type="hidden" name="action" value="save_env">

                <div class="col-2">
                    <label for="app_url">Website URL</label>
                    <input id="app_url" type="url" name="app_url" value="<?= h($envDefaults['app_url']) ?>" required>
                </div>
                <div>
                    <label for="db_host">MySQL Host (usually <code>localhost</code> on GoDaddy)</label>
                    <input id="db_host" type="text" name="db_host" value="<?= h($envDefaults['db_host']) ?>" required>
                </div>
                <div>
                    <label for="db_port">MySQL Port</label>
                    <input id="db_port" type="text" name="db_port" value="<?= h($envDefaults['db_port']) ?>" required>
                </div>
                <div>
                    <label for="db_database">MySQL Database Name *</label>
                    <input id="db_database" type="text" name="db_database" value="<?= h($envDefaults['db_database']) ?>" placeholder="cpaneluser_wellstay" required>
                </div>
                <div>
                    <label for="db_username">MySQL Username *</label>
                    <input id="db_username" type="text" name="db_username" value="<?= h($envDefaults['db_username']) ?>" placeholder="cpaneluser_dbuser" required>
                </div>
                <div class="col-2">
                    <label for="db_password">MySQL Password *</label>
                    <input id="db_password" type="password" name="db_password" placeholder="Enter your MySQL user password" required>
                </div>
                <div class="col-2">
                    <button type="submit" class="btn btn-dark">Test MySQL &amp; Save .env</button>
                </div>
            </form>
        </div>

        <!-- Step 2B: Email & Inquiry Delivery -->
        <div class="card">
            <h2>Step 2B. Email &amp; Inquiry Delivery (SMTP / GoDaddy Mail)</h2>
            <p>
                Current Mailer in <code>backend/.env</code>: <strong><code><?= h($envDefaults['mail_mailer']) ?></code></strong>
                <?php if ($envDefaults['mail_mailer'] === 'log'): ?>
                    &mdash; <span style="color:var(--err); font-weight:600;">Emails are NOT being sent (log-only mode). Switch to <code>smtp</code> below!</span>
                <?php endif; ?>
            </p>
            <p style="font-size:12.5px; background:#f8f7f3; border:1px solid var(--border); border-radius:8px; padding:10px 12px;">
                <strong>GoDaddy cPanel Tips:</strong><br>
                &bull; <strong>Option A (cPanel Email Account):</strong> Mailer = <code>smtp</code>, Host = <code>localhost</code> (or <code>mail.wellstaygetaway.com</code>), Port = <code>465</code>, Scheme = <code>smtps</code>, Username &amp; Password = your cPanel email mailbox.<br>
                &bull; <strong>Option B (GoDaddy Shared Relay — no password):</strong> Mailer = <code>smtp</code>, Host = <code>relay-hosting.secureserver.net</code>, Port = <code>25</code>, Scheme = <em>(blank)</em>, Username/Password = <em>(blank)</em>.<br>
                &bull; <strong>Microsoft 365 / Google Workspace:</strong> Also check <strong>cPanel &rarr; Email Routing</strong> is set to <strong>Remote Mail Exchanger</strong> so emails to <code>@wellstaygetaway.com</code> route outside cPanel.
            </p>
            <form method="POST" class="grid">
                <input type="hidden" name="csrf" value="<?= h($csrfToken) ?>">
                <input type="hidden" name="action" value="save_mail">

                <div>
                    <label for="mail_mailer">Mailer Driver *</label>
                    <select id="mail_mailer" name="mail_mailer">
                        <option value="smtp" <?= $envDefaults['mail_mailer'] === 'smtp' ? 'selected' : '' ?>>SMTP (Recommended)</option>
                        <option value="sendmail" <?= $envDefaults['mail_mailer'] === 'sendmail' ? 'selected' : '' ?>>Sendmail (Server Local)</option>
                        <option value="log" <?= $envDefaults['mail_mailer'] === 'log' ? 'selected' : '' ?>>Log Only (No real emails)</option>
                    </select>
                </div>
                <div>
                    <label for="mail_scheme">Encryption / Scheme</label>
                    <select id="mail_scheme" name="mail_scheme">
                        <option value="smtps" <?= $envDefaults['mail_scheme'] === 'smtps' ? 'selected' : '' ?>>smtps (SSL — Port 465)</option>
                        <option value="smtp" <?= $envDefaults['mail_scheme'] === 'smtp' ? 'selected' : '' ?>>smtp (STARTTLS — Port 587)</option>
                        <option value="" <?= $envDefaults['mail_scheme'] === '' ? 'selected' : '' ?>>None (Unencrypted — Port 25 Relay)</option>
                    </select>
                </div>
                <div>
                    <label for="mail_host">SMTP Host</label>
                    <input id="mail_host" type="text" name="mail_host" value="<?= h($envDefaults['mail_host']) ?>" placeholder="localhost or relay-hosting.secureserver.net">
                </div>
                <div>
                    <label for="mail_port">SMTP Port</label>
                    <input id="mail_port" type="text" name="mail_port" value="<?= h($envDefaults['mail_port']) ?>" placeholder="465, 587, or 25">
                </div>
                <div>
                    <label for="mail_username">SMTP Username (optional for port 25 relay)</label>
                    <input id="mail_username" type="text" name="mail_username" value="<?= h($envDefaults['mail_username']) ?>" placeholder="no-reply@wellstaygetaway.com">
                </div>
                <div>
                    <label for="mail_password">SMTP Password (leave blank to keep existing)</label>
                    <input id="mail_password" type="password" name="mail_password" placeholder="Mailbox or SMTP password">
                </div>
                <div>
                    <label for="mail_from_address">From Email Address *</label>
                    <input id="mail_from_address" type="email" name="mail_from_address" value="<?= h($envDefaults['mail_from_address']) ?>" required>
                </div>
                <div>
                    <label for="mail_inquiry_to">Inquiry Recipient Email *</label>
                    <input id="mail_inquiry_to" type="email" name="mail_inquiry_to" value="<?= h($envDefaults['mail_inquiry_to']) ?>" required>
                </div>
                <div class="col-2 row">
                    <button type="submit" class="btn btn-dark">Save Mail Settings</button>
                </div>
            </form>

            <form method="POST" style="margin-top:12px;">
                <input type="hidden" name="csrf" value="<?= h($csrfToken) ?>">
                <input type="hidden" name="action" value="test_mail">
                <button type="submit" class="btn btn-outline">Send Test Email Now &rarr; <?= h($envDefaults['mail_inquiry_to']) ?></button>
            </form>

            <?php if ($recentMailErrors !== ''): ?>
                <div style="margin-top:12px;">
                    <div style="font-size:12px; font-weight:600; color:var(--muted);">Recent mail-related lines from <code>storage/logs/laravel.log</code>:</div>
                    <pre><?= h($recentMailErrors) ?></pre>
                </div>
            <?php endif; ?>
        </div>

        <!-- Step 3: Migrate, Seed & Cache -->
        <div class="card">
            <h2>Step 3. Initialize Database &amp; Optimize Laravel</h2>
            <p>Creates all MySQL tables, creates your Admin account (<code>MaryAnnMendoza</code> / <code>12345</code>), and caches routes, config, and views.</p>
            <div class="row">
                <form method="POST">
                    <input type="hidden" name="csrf" value="<?= h($csrfToken) ?>">
                    <input type="hidden" name="action" value="migrate_seed">
                    <button type="submit" class="btn btn-dark">Run Migrations, Seed Admin &amp; Cache</button>
                </form>
                <form method="POST">
                    <input type="hidden" name="csrf" value="<?= h($csrfToken) ?>">
                    <input type="hidden" name="action" value="optimize_caches">
                    <button type="submit" class="btn btn-outline">Rebuild Caches Only</button>
                </form>
                <form method="POST">
                    <input type="hidden" name="csrf" value="<?= h($csrfToken) ?>">
                    <input type="hidden" name="action" value="clear_caches">
                    <button type="submit" class="btn btn-outline">Clear All Caches</button>
                </form>
            </div>
            <?php if ($artisanOutput !== ''): ?>
                <pre><?= h($artisanOutput) ?></pre>
            <?php endif; ?>
        </div>

        <!-- Step 4: Self-Destruct -->
        <div class="card" style="border-color:#fecaca; background:#fffafa;">
            <h2>Step 4. Security Lockdown (Important!)</h2>
            <p>Once <strong>https://wellstaygetaway.com/</strong> and <strong>/admin</strong> load cleanly, delete this setup script immediately so nobody else can access it.</p>
            <form method="POST" onsubmit="return confirm('Permanently delete setup.php and .setup-token?');">
                <input type="hidden" name="csrf" value="<?= h($csrfToken) ?>">
                <input type="hidden" name="action" value="self_destruct">
                <button type="submit" class="btn btn-danger">Delete setup.php &amp; .setup-token Now</button>
            </form>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
