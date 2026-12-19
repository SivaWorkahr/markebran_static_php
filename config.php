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

    if (!defined('RECAPTCHA_SITE_KEY')) {
        define('RECAPTCHA_SITE_KEY', $env['RECAPTCHA_SITE_KEY'] ?? '');
    }

    if (!defined('RECAPTCHA_SECRET_KEY')) {
        define('RECAPTCHA_SECRET_KEY', $env['RECAPTCHA_SECRET_KEY'] ?? '');
    }

    if (!defined('RECAPTCHA_ALLOWED_HOSTS')) {
        define('RECAPTCHA_ALLOWED_HOSTS', array_values(array_filter(array_map(
            'trim',
            explode(',', $env['RECAPTCHA_ALLOWED_HOSTS'] ?? '127.0.0.1')
        ))));
    }

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);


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
        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            return null;
        }

        $secretKey = defined('VISITOR_HASH_KEY') ? VISITOR_HASH_KEY : '';
        if (empty($secretKey)) {
            return null;
        }

        $visitorHash = hash_hmac('sha256', $ip, $secretKey);
        return $visitorHash;
    }
}

if (!function_exists('verify_recaptcha')) {
    function verify_recaptcha(string $token): bool
    {
        if (RECAPTCHA_SECRET_KEY === '') {
            error_log('reCAPTCHA secret key missing in .env');
            $GLOBALS['recaptcha_debug'] = 'Secret key missing in .env';
            return false;
        }

        if ($token === '' || strlen($token) > 4096) {
            $GLOBALS['recaptcha_debug'] = 'Token empty or too long';
            return false;
        }

        $ch = curl_init('https://www.google.com/recaptcha/api/siteverify');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query([
                'secret'   => RECAPTCHA_SECRET_KEY,
                'response' => $token,
                'remoteip' => $_SERVER['REMOTE_ADDR'] ?? '',
            ]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $res = curl_exec($ch);

        if ($res === false) {
            $err = curl_error($ch);
            error_log('reCAPTCHA cURL error: ' . $err);
            curl_close($ch);
            $GLOBALS['recaptcha_debug'] = 'cURL: ' . $err;
            return false;
        }
        curl_close($ch);

        $data = json_decode($res, true);

        if (empty($data['success'])) {
            $codes = json_encode($data['error-codes'] ?? []);
            error_log('reCAPTCHA failed: ' . $codes);
            $GLOBALS['recaptcha_debug'] = 'Google: ' . $codes;
            return false;
        }

        if (!in_array($data['hostname'] ?? '', RECAPTCHA_ALLOWED_HOSTS, true)) {
            error_log('reCAPTCHA hostname mismatch: ' . ($data['hostname'] ?? 'none'));
            $GLOBALS['recaptcha_debug'] = 'Hostname: ' . ($data['hostname'] ?? 'none');
            return false;
        }

        return true;
    }
}

if (!function_exists('require_recaptcha')) {
    function require_recaptcha(): void
    {
        $fail = function (string $msg): void {
            http_response_code(400);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => $msg]);
            exit;
        };

        if (!empty($_POST['website'])) {
            $fail('Request rejected.');
        }

        if (!verify_recaptcha($_POST['g-recaptcha-response'] ?? '')) {
            $fail('Captcha failed. ' . ($GLOBALS['recaptcha_debug'] ?? 'unknown'));
        }
    }
}