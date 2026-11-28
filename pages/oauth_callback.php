<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';

// Validate anti-forgery OAuth state token to block CSRF
if (empty($_GET['state']) || empty($_SESSION['oauth_state']) || !hash_equals($_SESSION['oauth_state'], $_GET['state'])) {
    http_response_code(403);
    die('Invalid or missing OAuth state token. Request rejected to prevent CSRF.');
}
unset($_SESSION['oauth_state']);

if (!isset($_GET['code'])) {
    // error or user denied
    redirect('login.php');
}

$code = $_GET['code'];

// Exchange code for tokens
$token_endpoint = 'https://oauth2.googleapis.com/token';
$post = [
    'code' => $code,
    'client_id' => GOOGLE_CLIENT_ID,
    'client_secret' => GOOGLE_CLIENT_SECRET,
    'redirect_uri' => GOOGLE_REDIRECT_URI,
    'grant_type' => 'authorization_code'
];

$ch = curl_init($token_endpoint);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
$resp = curl_exec($ch);
if ($resp === false) {
    curl_close($ch);
    die('Failed to exchange token');
}
$info = curl_getinfo($ch);
curl_close($ch);

$data = json_decode($resp, true);
if (empty($data['access_token'])) {
    die('No access token returned');
}

$access_token = $data['access_token'];

// Fetch userinfo
$userinfo_endpoint = 'https://www.googleapis.com/oauth2/v2/userinfo';
$ch = curl_init($userinfo_endpoint . '?access_token=' . urlencode($access_token));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$uresp = curl_exec($ch);
if ($uresp === false) {
    curl_close($ch);
    die('Failed to fetch user info');
}
curl_close($ch);
$u = json_decode($uresp, true);

if (empty($u['email'])) {
    die('Unable to retrieve email from Google account');
}

$name = $u['name'] ?? ($u['given_name'] ?? 'Google User');
$email = $u['email'];

// Create or login user
if (oauth_login_or_register($name, $email)) {
    // Redirect to appropriate dashboard
    if (is_admin()) {
        redirect('../admin/dashboard.php');
    } elseif (is_agent()) {
        redirect('agent_dashboard.php');
    } else {
        redirect('dashboard.php');
    }
} else {
    die('Failed to create or login user');
}
