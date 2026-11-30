<?php
/**
 * Hawassa Luxury Real Estate - Master Configuration
 */

// ----------------------------------------------------
// 1. Environment (.env) Loader
// ----------------------------------------------------
if (!function_exists('load_env_file')) {
    function load_env_file($path) {
        if (!file_exists($path) || !is_readable($path)) {
            return;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line) || str_starts_with($line, '#')) {
                continue;
            }

            if (str_contains($line, '=')) {
                list($key, $val) = explode('=', $line, 2);
                $key = trim($key);
                $val = trim($val);

                // Strip quotes
                if ((str_starts_with($val, '"') && str_ends_with($val, '"')) ||
                    (str_starts_with($val, "'") && str_ends_with($val, "'"))) {
                    $val = substr($val, 1, -1);
                }

                if (!array_key_exists($key, $_SERVER) && !array_key_exists($key, $_ENV)) {
                    putenv("$key=$val");
                    $_ENV[$key] = $val;
                    $_SERVER[$key] = $val;
                }
            }
        }
    }
}

// Load .env from project root
load_env_file(dirname(__DIR__) . '/.env');

// Helper to read environment variables with fallback
if (!function_exists('env')) {
    function env($key, $default = null) {
        $value = getenv($key);
        if ($value === false) {
            $value = $_ENV[$key] ?? $_SERVER[$key] ?? $default;
        }
        
        if (is_string($value)) {
            switch (strtolower($value)) {
                case 'true':
                case '(true)':
                    return true;
                case 'false':
                case '(false)':
                    return false;
                case 'empty':
                case '(empty)':
                    return '';
                case 'null':
                case '(null)':
                    return null;
            }
        }
        return $value;
    }
}

// ----------------------------------------------------
// 2. Application Environment & Error Handling
// ----------------------------------------------------
define('APP_ENV', env('APP_ENV', 'development'));
define('APP_DEBUG', (bool)env('APP_DEBUG', true));
date_default_timezone_set(env('APP_TIMEZONE', 'Africa/Addis_Ababa'));

if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    $log_dir = dirname(__DIR__) . '/logs';
    if (!is_dir($log_dir)) {
        @mkdir($log_dir, 0755, true);
    }
    ini_set('error_log', $log_dir . '/app.log');
}

// ----------------------------------------------------
// 3. Application Constants
// ----------------------------------------------------
$auto_protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$auto_host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$auto_url = $auto_protocol . $auto_host;
$script_dir = dirname($_SERVER['SCRIPT_NAME'] ?? '');
if ($script_dir !== '/' && $script_dir !== '\\' && !empty($script_dir)) {
    $base_dir = preg_replace('#/(pages|admin|api|setup|scripts)$#', '', str_replace('\\', '/', $script_dir));
    $auto_url .= ($base_dir === '/' || empty($base_dir)) ? '' : $base_dir;
}
$configured_site_url = env('SITE_URL');
if (empty($configured_site_url) || ($configured_site_url === 'http://localhost/realstate' && $auto_host !== 'localhost' && $auto_host !== '127.0.0.1')) {
    define('SITE_URL', rtrim($auto_url, '/'));
} else {
    define('SITE_URL', rtrim($configured_site_url, '/'));
}
define('SITE_NAME', env('SITE_NAME', 'Hawassa Real Estate'));

// Database Constants
define('DB_HOST', env('DB_HOST', 'localhost'));
define('DB_NAME', env('DB_NAME', 'bhs_clone'));
define('DB_USER', env('DB_USER', 'root'));
define('DB_PASS', env('DB_PASS', 'mysql'));
define('DB_CHARSET', env('DB_CHARSET', 'utf8mb4'));

// SMTP Email Configuration
define('SMTP_HOST', env('SMTP_HOST', 'smtp.gmail.com'));
define('SMTP_PORT', (int)env('SMTP_PORT', 587));
define('SMTP_USER', env('SMTP_USER', ''));
define('SMTP_PASS', env('SMTP_PASS', ''));

// Google OAuth Configuration
define('GOOGLE_CLIENT_ID', env('GOOGLE_CLIENT_ID', ''));
define('GOOGLE_CLIENT_SECRET', env('GOOGLE_CLIENT_SECRET', ''));
define('GOOGLE_REDIRECT_URI', env('GOOGLE_REDIRECT_URI', SITE_URL . '/pages/oauth_callback.php'));

// Admin contact info
define('ADMIN_NAME', env('ADMIN_NAME', 'Hawassa Real Estate'));
define('ADMIN_EMAIL', env('ADMIN_EMAIL', ''));
define('ADMIN_PHONE', env('ADMIN_PHONE', ''));

// Chapa Payment Gateway Configuration
define('CHAPA_PUBLIC_KEY', env('CHAPA_PUBLIC_KEY', ''));
define('CHAPA_SECRET_KEY', env('CHAPA_SECRET_KEY', ''));
define('CHAPA_WEBHOOK_SECRET', env('CHAPA_WEBHOOK_SECRET', ''));
define('CHAPA_API_URL', rtrim(env('CHAPA_API_URL', 'https://api.chapa.co/v1'), '/'));

// Official Bank Escrow Accounts (Ethiopia)
define('ESCROW_BANK_NAME', env('ESCROW_BANK_NAME', 'Commercial Bank of Ethiopia (CBE)'));
define('ESCROW_ACCOUNT_NUMBER', env('ESCROW_ACCOUNT_NUMBER', '1000123456789'));
define('ESCROW_ACCOUNT_NAME', env('ESCROW_ACCOUNT_NAME', 'Hawassa Luxury Real Estate PLC'));
define('ESCROW_SWIFT_CODE', env('ESCROW_SWIFT_CODE', 'CBETETAA'));
define('ESCROW_AWASH_ACCOUNT', env('ESCROW_AWASH_ACCOUNT', '01320876543210'));
define('ESCROW_DASHEN_ACCOUNT', env('ESCROW_DASHEN_ACCOUNT', '5098765432100'));
define('ESCROW_TELEBIRR_MERCHANT', env('ESCROW_TELEBIRR_MERCHANT', '1000123456'));

// Financial & Reservation Rates
define('RESERVATION_HOLD_PERCENT', 0.02); // 2% Hold Deposit
define('RESERVATION_ADMIN_FEE', 7500.00); // 7,500 ETB Flat processing / escrow admin fee
define('RESERVATION_EXPIRY_HOURS', 48); // 48 Hours verification window

// Currency & Exchange Rates
define('DEFAULT_CURRENCY', env('DEFAULT_CURRENCY', 'ETB'));
define('ETB_USD_RATE', (float)env('ETB_USD_RATE', 125.0)); // 1 USD = 125 ETB (configurable)

// ----------------------------------------------------
// 4. Hardened Session Initialization
// ----------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    $is_secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
                 (!empty($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443) ||
                 (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
    
    session_name('HAWASSA_SESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $is_secure,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ----------------------------------------------------
// 5. Core Services
// ----------------------------------------------------
require_once __DIR__ . '/images.php';
require_once __DIR__ . '/csrf.php';
