<?php
/**
 * Google OAuth Configuration Verification
 * Run this to verify your Google OAuth setup is correct
 */

require_once __DIR__ . '/../includes/config.php';

echo "=== Google OAuth Configuration Verification ===\n\n";

// Check 1: Credentials defined
echo "1. Checking credentials...\n";
if (defined('GOOGLE_CLIENT_ID') && GOOGLE_CLIENT_ID) {
    echo "   ✓ GOOGLE_CLIENT_ID is set\n";
} else {
    echo "   ✗ GOOGLE_CLIENT_ID is NOT set\n";
    exit(1);
}

if (defined('GOOGLE_CLIENT_SECRET') && GOOGLE_CLIENT_SECRET) {
    echo "   ✓ GOOGLE_CLIENT_SECRET is set\n";
} else {
    echo "   ✗ GOOGLE_CLIENT_SECRET is NOT set\n";
    exit(1);
}

// Check 2: Redirect URI
echo "\n2. Checking Redirect URI...\n";
if (defined('GOOGLE_REDIRECT_URI') && GOOGLE_REDIRECT_URI) {
    echo "   ✓ GOOGLE_REDIRECT_URI: " . GOOGLE_REDIRECT_URI . "\n";
} else {
    echo "   ✗ GOOGLE_REDIRECT_URI is NOT set\n";
    exit(1);
}

// Check 3: Verify callback page exists
echo "\n3. Checking callback page...\n";
$callback_file = __DIR__ . '/../pages/oauth_callback.php';
if (file_exists($callback_file)) {
    echo "   ✓ oauth_callback.php exists\n";
} else {
    echo "   ✗ oauth_callback.php NOT found at $callback_file\n";
    exit(1);
}

// Check 4: Verify login page button exists
echo "\n4. Checking login page...\n";
$login_file = __DIR__ . '/../pages/login.php';
if (file_exists($login_file)) {
    $content = file_get_contents($login_file);
    if (strpos($content, 'Continue with Google') !== false || strpos($content, 'google_login.php') !== false) {
        echo "   ✓ 'Continue with Google' button found on login page\n";
    } else {
        echo "   ✗ 'Continue with Google' button NOT found on login page\n";
    }
} else {
    echo "   ✗ login.php NOT found\n";
    exit(1);
}

// Check 5: Verify google_login.php exists
echo "\n5. Checking Google login initiator...\n";
$google_login = __DIR__ . '/../pages/google_login.php';
if (file_exists($google_login)) {
    echo "   ✓ google_login.php exists\n";
} else {
    echo "   ✗ google_login.php NOT found\n";
    exit(1);
}

// Check 6: cURL extension
echo "\n6. Checking cURL support...\n";
if (extension_loaded('curl')) {
    echo "   ✓ cURL extension is enabled\n";
} else {
    echo "   ✗ cURL extension is NOT enabled (required for OAuth)\n";
    exit(1);
}

// Check 7: Admin config
echo "\n7. Checking Admin Configuration...\n";
if (defined('ADMIN_NAME') && ADMIN_NAME) {
    echo "   ✓ ADMIN_NAME: " . ADMIN_NAME . "\n";
} else {
    echo "   ✗ ADMIN_NAME is NOT set\n";
}

if (defined('ADMIN_PHONE') && ADMIN_PHONE) {
    echo "   ✓ ADMIN_PHONE: " . ADMIN_PHONE . "\n";
} else {
    echo "   ✗ ADMIN_PHONE is NOT set\n";
}

echo "\n=== All checks passed! ✓ ===\n";
echo "\nNext steps:\n";
echo "1. Go to Google Cloud Console (console.cloud.google.com)\n";
echo "2. Create OAuth 2.0 credentials (Web application)\n";
echo "3. Add Authorized redirect URIs:\n";
echo "   - " . GOOGLE_REDIRECT_URI . "\n";
echo "4. Copy the Client ID and Secret into includes/config.php\n";
echo "5. Test the login flow\n";
?>
