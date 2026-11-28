<?php
require_once __DIR__ . '/../includes/bootstrap.php';

// Build Google OAuth URL and redirect
if (!defined('GOOGLE_CLIENT_ID') || !GOOGLE_CLIENT_ID) {
    die('Google OAuth is not configured. Please set GOOGLE_CLIENT_ID in includes/config.php');
}

// Generate cryptographically secure state token to protect against OAuth CSRF
$state = bin2hex(random_bytes(16));
$_SESSION['oauth_state'] = $state;

$params = [
    'client_id' => GOOGLE_CLIENT_ID,
    'redirect_uri' => GOOGLE_REDIRECT_URI,
    'response_type' => 'code',
    'scope' => 'openid email profile',
    'access_type' => 'offline',
    'prompt' => 'select_account',
    'state' => $state
];

$auth_url = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
header('Location: ' . $auth_url);
exit;
