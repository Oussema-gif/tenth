<?php

declare(strict_types=1);
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;

$root = dirname(__DIR__, 2);
$storage = $root.'/storage';
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'none'; style-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
$secure = ($_SERVER['HTTPS'] ?? '') === 'on';
if (! $secure && ! in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('HTTPS is required.');
}
$tokenFile = $storage.'/installer.token';
$keyData = is_file($tokenFile) ? json_decode((string) file_get_contents($tokenFile), true) : [];
if (is_file($root.'/.env') || is_file($storage.'/installed.lock') || ($keyData['expires'] ?? 0) < time()) {
    http_response_code(404);
    exit('Setup is closed.');
}
session_name('tenth_installer');
session_set_cookie_params(['httponly' => true, 'secure' => $secure, 'samesite' => 'Strict', 'path' => '/install/']);
session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(24));
$requirements = ['PHP 8.3+' => version_compare(PHP_VERSION, '8.3', '>='), 'Composer dependencies' => is_file($root.'/vendor/autoload.php'), 'Compiled interface' => is_file($root.'/public/build/manifest.json')];
foreach (['pdo_mysql', 'mbstring', 'openssl', 'dom', 'curl', 'fileinfo', 'xml', 'session', 'tokenizer'] as $ext) {
    $requirements[$ext] = extension_loaded($ext);
}
foreach ([$root, $storage, $root.'/bootstrap/cache'] as $folder) {
    $requirements['Writable '.basename($folder)] = is_writable($folder);
}
$error = '';
$completed = false;
function field(string $key): string
{
    return (string) ($_POST[$key] ?? '');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (! hash_equals($_SESSION['csrf'], field('csrf'))) {
            throw new DomainException('Reload this page and try again.');
        }
        if (! hash_equals((string) $keyData['hash'], hash('sha256', field('setup_key')))) {
            throw new DomainException('The setup key is invalid.');
        }
        if (in_array(false, $requirements, true)) {
            throw new DomainException('Resolve the system requirements before continuing.');
        }
        $host = field('host');
        $port = filter_var(field('port'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);
        $db = field('database');
        $email = trim(field('email'));
        $url = rtrim(field('url'), '/');
        if (! preg_match('/^[a-zA-Z0-9.:-]{1,253}$/D', $host) || ! $port || ! preg_match('/^\w{1,64}$/D', $db)) {
            throw new DomainException('Check the database host, port and name.');
        }
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen(field('password')) < 12 || strlen(field('password')) > 72 || ! trim(field('name'))) {
            throw new DomainException('Enter a name, valid email and a 12–72 byte administrator password.');
        }
        if (! filter_var($url, FILTER_VALIDATE_URL) || ! in_array(parse_url($url, PHP_URL_SCHEME), $secure ? ['https'] : ['http', 'https'], true) || parse_url($url, PHP_URL_USER) || parse_url($url, PHP_URL_QUERY) || parse_url($url, PHP_URL_FRAGMENT)) {
            throw new DomainException('Enter the full application URL.');
        }
        $lock = fopen($storage.'/setup.lock', 'c');
        if (! flock($lock, LOCK_EX | LOCK_NB) || is_file($root.'/.env')) {
            throw new DomainException('Another installation has started.');
        }
        $pdo = new PDO("mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4", field('username'), field('db_password'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]);
        if ($pdo->query('SHOW TABLES')->fetchColumn() !== false) {
            throw new DomainException('Select an empty, dedicated database. Existing tables are protected.');
        }
        if (field('action') === 'test') {
            $notice = 'Connected. The database is empty and ready for installation.';
        } else {
            if (field('action') !== 'install') {
                throw new DomainException('Choose a supported setup action.');
            }
            $values = ['APP_NAME' => 'Tenth', 'APP_ENV' => 'production', 'APP_DEBUG' => 'false', 'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)), 'APP_URL' => $url,
                'DB_CONNECTION' => 'mysql', 'DB_HOST' => $host, 'DB_PORT' => (string) $port, 'DB_DATABASE' => $db, 'DB_USERNAME' => field('username'), 'DB_PASSWORD' => field('db_password'),
                'SESSION_DRIVER' => 'database', 'SESSION_SECURE_COOKIE' => str_starts_with($url, 'https://') ? 'true' : 'false', 'QUEUE_CONNECTION' => 'database', 'CACHE_STORE' => 'database', 'MAIL_MAILER' => 'log', 'LOG_LEVEL' => 'warning', 'TENTH_DEMO' => field('demo') === '1' ? 'true' : 'false'];
            $env = '';
            foreach ($values as $k => $v) {
                if (preg_match('/[\x00-\x1f]/', $v)) {
                    throw new DomainException('Configuration values must use a single line.');
                }
                $env .= $k.'="'.addcslashes($v, '\\"$')."\"\n";
            }
            umask(0077);
            $tmp = tempnam($root, '.setup-');
            file_put_contents($tmp, $env);
            if (! link($tmp, $root.'/.env')) {
                unlink($tmp);
                throw new DomainException('Configuration already exists.');
            }
            unlink($tmp);
            require $root.'/vendor/autoload.php';
            $app = require $root.'/bootstrap/app.php';
            $kernel = $app->make(Kernel::class);
            $kernel->bootstrap();
            if ($kernel->call('migrate', ['--force' => true]) !== 0) {
                throw new RuntimeException('Migration failed');
            }
            $admin = new User(['name' => trim(field('name')), 'email' => $email, 'password' => field('password')]);
            $admin->role = 'admin';
            $admin->email_verified_at = now();
            $admin->saveOrFail();
            file_put_contents($storage.'/installed.lock', gmdate('c'));
            unlink($tokenFile);
            session_destroy();
            $completed = true;
        }
    } catch (DomainException $e) {
        $error = $e->getMessage();
    } catch (Throwable $e) {
        $error = is_file($root.'/.env') ? 'Setup stopped after configuration. Keep the database and configuration, review the server log and follow the manual recovery guide.' : 'Connection or setup failed. Check the database credentials and server permissions.';
        error_log('Tenth installer: '.get_class($e).' (details withheld)');
    }
}
?>
<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Install Tenth</title><link rel="stylesheet" href="/operations/desk.css"><main class="sheet">
<p class="eyebrow">Tenth / Installation</p>
<?php if ($completed) { ?><h1>Your installation is ready.</h1><p>Sign in with your operator account to configure the platform.</p><a href="/login">Open Tenth</a>
<?php } else { ?><h1>Set up Tenth.</h1><p>Connect a dedicated database and create the first operator account.</p>
<details><summary>System requirements</summary><ul><?php foreach ($requirements as $label => $ok) { ?><li><?= htmlspecialchars($label)?> — <?= $ok ? 'Ready' : 'Action required'?></li><?php } ?></ul></details>
<?php if ($error) { ?><p role="alert"><?= htmlspecialchars($error)?></p><?php } ?>
<?php if (isset($notice)) { ?><p role="status"><?= $notice?></p><?php } ?>
<form method="post"><input type="hidden" name="csrf" value="<?= $_SESSION['csrf']?>"><?php
foreach (['setup_key' => ['Setup key', 'password', ''], 'url' => ['Application URL', 'url', ''], 'host' => ['Database host', 'text', 'localhost'], 'port' => ['Database port', 'number', '3306'], 'database' => ['Database name', 'text', ''], 'username' => ['Database username', 'text', ''], 'db_password' => ['Database password', 'password', ''], 'name' => ['Operator name', 'text', ''], 'email' => ['Operator email', 'email', ''], 'password' => ['Operator password', 'password', '']] as $k => [$label,$type,$default]) { ?>
<label><?= $label ?><input name="<?= $k?>" type="<?= $type?>" <?= $k === 'db_password' ? '' : 'required' ?> value="<?= htmlspecialchars($type === 'password' ? '' : ($_POST[$k] ?? $default), ENT_QUOTES)?>"></label>
<?php } ?><label><span><input type="checkbox" name="demo" value="1"> Enable isolated visitor demo workspaces on this installation</span></label><button name="action" value="test">Test connection</button> <button name="action" value="install">Install Tenth</button></form><?php } ?></main></html>
