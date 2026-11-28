<?php
/**
 * Hawassa Luxury Real Estate - CSRF Protection Service
 */

if (!function_exists('generate_csrf_token')) {
    function generate_csrf_token() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('get_csrf_token')) {
    function get_csrf_token() {
        return generate_csrf_token();
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token() {
        return generate_csrf_token();
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field() {
        $token = htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8');
        return '<input type="hidden" name="csrf_token" value="' . $token . '">';
    }
}

if (!function_exists('verify_csrf_token')) {
    function verify_csrf_token($token = null) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $session_token = $_SESSION['csrf_token'] ?? '';
        if (empty($session_token)) {
            return false;
        }

        if ($token === null) {
            // Check POST parameter
            $token = $_POST['csrf_token'] ?? null;
            
            // Check headers if not in POST (e.g. AJAX JSON requests)
            if ($token === null) {
                $headers = function_exists('getallheaders') ? getallheaders() : [];
                $token = $headers['X-CSRF-Token'] ?? $headers['x-csrf-token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
            }
        }

        if (empty($token) || !is_string($token)) {
            return false;
        }

        return hash_equals($session_token, $token);
    }
}

if (!function_exists('require_csrf')) {
    function require_csrf() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' || $_SERVER['REQUEST_METHOD'] === 'DELETE' || $_SERVER['REQUEST_METHOD'] === 'PUT') {
            if (!verify_csrf_token()) {
                $is_ajax = (!empty($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) ||
                           (!empty($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false) ||
                           (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');
                
                if ($is_ajax) {
                    http_response_code(403);
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'error' => 'Security token expired or invalid. Please refresh the page and try again.']);
                    exit;
                }
                
                http_response_code(403);
                die('<!DOCTYPE html><html><head><title>403 - Forbidden</title><style>body{font-family:sans-serif;padding:3rem;text-align:center;background:#f8f9fa;color:#333;}.card{background:#fff;padding:2rem;border-radius:8px;max-width:500px;margin:auto;box-shadow:0 4px 12px rgba(0,0,0,0.1);}</style></head><body><div class="card"><h2>403 - Security Token Expired</h2><p>Your session security token has expired or is invalid. Please go back, refresh the page, and try again.</p><p><a href="javascript:history.back()" style="color:#c8a96e;font-weight:bold;">← Go Back</a></p></div></body></html>');
            }
        }
    }
}
