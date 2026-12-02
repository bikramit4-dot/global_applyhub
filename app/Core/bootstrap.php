<?php

declare(strict_types=1);

/**
 * Apply Hub Educational Network - application bootstrap.
 *
 * Loaded by public/index.php and public/admin/index.php.
 * Responsibilities: paths, environment, autoloading, error handling,
 * helper loading, session configuration.
 */

define('BASE_PATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
define('PUBLIC_PATH', BASE_PATH . 'public' . DIRECTORY_SEPARATOR);
define('STORAGE_PATH', BASE_PATH . 'storage' . DIRECTORY_SEPARATOR);

/* ------------------------------------------------------------------
 | Environment (.env)
 * ------------------------------------------------------------------ */

$envFile = BASE_PATH . '.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        if (strlen($value) >= 2 && (($value[0] === '"' && str_ends_with($value, '"'))
            || ($value[0] === "'" && str_ends_with($value, "'")))) {
            $value = substr($value, 1, -1);
        }
        $_ENV[$key] = $value;
        putenv("$key=$value");
    }
}

if (!function_exists('env')) {
    function env(string $key, mixed $default = null): mixed
    {
        $value = $_ENV[$key] ?? getenv($key);
        if ($value === false || $value === null || $value === '') {
            return $default;
        }
        return match (strtolower((string) $value)) {
            'true', '(true)' => true,
            'false', '(false)' => false,
            'null', '(null)' => null,
            default => $value,
        };
    }
}

/* ------------------------------------------------------------------
 | Error handling
 * ------------------------------------------------------------------ */

header_remove('X-Powered-By');

$debug = filter_var(env('APP_DEBUG', false), FILTER_VALIDATE_BOOLEAN);
error_reporting(E_ALL);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');

$logDir = STORAGE_PATH . 'logs';
$logFile = $logDir . '/php-error.log';

if (!is_dir($logDir)) {
    @mkdir($logDir, 0775, true);
}

$logWritable = is_dir($logDir) && (is_file($logFile) ? is_writable($logFile) : is_writable($logDir));

if ($logWritable) {
    ini_set('error_log', $logFile);
} elseif (PHP_SAPI !== 'cli') {
    ini_set('error_log', 'syslog');
    error_log('[ApplyHub] storage/logs is not writable by the web server. PHP errors will go to the server error log instead. chmod 755 storage/logs and make the web server user the owner.');
}

set_exception_handler(static function (Throwable $e) use ($debug): void {
    error_log((string) $e);

    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $e->getMessage() . PHP_EOL);
        exit(1);
    }

    http_response_code(500);

    if ($debug) {
        echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Application error</title>';
        echo '<style>body{font-family:system-ui,sans-serif;background:#123B65;color:#fff;padding:40px;max-width:960px;margin:auto}pre{background:#0d2a49;padding:16px;border-radius:8px;overflow:auto;white-space:pre-wrap}a{color:#F4B942}</style></head><body>';
        echo '<h1>Application error</h1><pre>' . htmlspecialchars($e->getMessage() . "\n\n" . $e->getTraceAsString(), ENT_QUOTES, 'UTF-8') . '</pre></body></html>';
    } else {
        echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Something went wrong</title>';
        echo '<style>body{font-family:system-ui,sans-serif;background:#F5F8FC;color:#263445;padding:60px 24px;text-align:center}h1{color:#123B65}</style></head><body>';
        echo '<h1>Something went wrong</h1><p>Please try again in a moment, or contact us if the problem continues.</p>';
        echo '<p><a href="/">Return to the home page</a></p></body></html>';
    }

    exit;
});

/* ------------------------------------------------------------------
 | Autoloading
 * ------------------------------------------------------------------ */

spl_autoload_register(static function (string $class): void {
    $prefixes = [
        'ApplyHub\\Controllers\\Admin\\' => BASE_PATH . 'app/Controllers/Admin/',
        'ApplyHub\\Controllers\\' => BASE_PATH . 'app/Controllers/',
        'ApplyHub\\Models\\' => BASE_PATH . 'app/Models/',
        'ApplyHub\\Middleware\\' => BASE_PATH . 'app/Middleware/',
        'ApplyHub\\Services\\' => BASE_PATH . 'app/Services/',
        'ApplyHub\\Core\\' => BASE_PATH . 'app/Core/',
    ];

    foreach ($prefixes as $prefix => $dir) {
        if (!str_starts_with($class, $prefix)) {
            continue;
        }
        $relative = substr($class, strlen($prefix));
        $file = $dir . str_replace('\\', '/', $relative) . '.php';
        if (is_file($file)) {
            require $file;
            return;
        }
    }
});

/* ------------------------------------------------------------------
 | Helpers
 * ------------------------------------------------------------------ */

foreach (glob(BASE_PATH . 'app/Helpers/*.php') ?: [] as $helperFile) {
    require_once $helperFile;
}

/* ------------------------------------------------------------------
 | Session
 * ------------------------------------------------------------------ */

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => $secure,
    ]);
    session_name('applyhub_session');
    session_start();
}

/* ------------------------------------------------------------------
 | Timezone
 * ------------------------------------------------------------------ */

date_default_timezone_set((string) env('APP_TIMEZONE', 'Asia/Kathmandu'));

/* ------------------------------------------------------------------
 | Remember-me and idle timeout
 * ------------------------------------------------------------------ */

if (PHP_SAPI !== 'cli') {
    if (!\ApplyHub\Core\Auth::check()) {
        \ApplyHub\Core\Auth::attemptRememberedLogin();
    }
    \ApplyHub\Core\Auth::enforceIdleTimeout();
}
