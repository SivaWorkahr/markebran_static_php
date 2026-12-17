<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!defined('SITE_NAME')) {
    define('SITE_NAME', 'MarkeBran');
}

if (!function_exists('e')) {
    function e($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('fail')) {
    function fail(string $message, bool $debug): void
    {
        error_log($message);
        http_response_code(500);
        exit($debug ? 'Error: ' . e($message) : 'Something went wrong. Please try again later.');
    }
}

$debug = false;

try {
    $file = __DIR__ . '/.env';

    if (!is_file($file)) {
        throw new RuntimeException('.env file not found. Create it in the project root.');
    }

    $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    if ($lines === false) {
        throw new RuntimeException('.env file could not be read. Check file permissions.');
    }

    $env = [];

    foreach ($lines as $line) {
        $line = trim($line);

        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue;
        }

        [$k, $v] = explode('=', $line, 2);
        $env[trim($k)] = trim($v, " \t\"'");
    }

    $debug = filter_var($env['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN);
    ini_set('display_errors', $debug ? '1' : '0');
    error_reporting(E_ALL);

    $required = ['DB_HOST', 'DB_USER', 'DB_NAME'];

    $missing = [];

    foreach ($required as $key) {
        if (!isset($env[$key]) || $env[$key] === '') {
            $missing[] = $key;
        }
    }

    if ($missing) {
        throw new RuntimeException('Missing in .env: ' . implode(', ', $missing));
    }

    $env['DB_PASS'] = $env['DB_PASS'] ?? '';

    if (!defined('VISITOR_HASH_KEY')) {
        define('VISITOR_HASH_KEY', $env['VISITOR_HASH_KEY'] ?? '');
    }

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    // $db already iruntha thirupi connect panna venaam
    if (empty($GLOBALS['db']) || !($GLOBALS['db'] instanceof mysqli)) {
        $db = new mysqli(
            $env['DB_HOST'],
            $env['DB_USER'],
            $env['DB_PASS'],
            $env['DB_NAME'],
            (int) ($env['DB_PORT'] ?? 3306)
        );
        $db->set_charset('utf8mb4');
        $GLOBALS['db'] = $db;
    } else {
        $db = $GLOBALS['db'];
    }

} catch (mysqli_sql_exception $ex) {
    fail('Database error: ' . $ex->getMessage(), $debug);
} catch (RuntimeException $ex) {
    fail($ex->getMessage(), $debug);
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

if (!function_exists('csrf_field')) {
    function csrf_field()
    {
        return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
    }
}

if (!function_exists('csrf_ok')) {
    function csrf_ok()
    {
        return hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '');
    }
}

if (!function_exists('ip_hash')) {
    function ip_hash()
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';

        if (
            !filter_var($ip, FILTER_VALIDATE_IP) ||
            empty(VISITOR_HASH_KEY)
        ) {
            return null;
        }

        return hash_hmac(
            'sha256',
            $ip,
            VISITOR_HASH_KEY
        );
    }
}

