<?php
/**
 * Hawassa Luxury Real Estate - Authentication Functions
 */
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/functions.php';

function register_user($name, $email, $password) {
    try {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = db()->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
        $stmt->execute([$name, $email, $hash]);
        return db()->lastInsertId();
    } catch (PDOException $e) {
        // Duplicate email (error code 23000 = integrity constraint violation)
        if ($e->getCode() == 23000) {
            return false;
        }
        throw $e;
    }
}

function auto_login_user($user_id) {
    $stmt = db()->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    if ($user) {
        if (!headers_sent() && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_avatar'] = $user['avatar'];
        return true;
    }
    return false;
}

function login_user($email, $password) {
    $stmt = db()->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password'])) {
        // Regenerate session id on login for fixation prevention
        if (!headers_sent() && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_avatar'] = $user['avatar'];
        return true;
    }
    return false;
}

function verify_2fa_code($user_id, $code) {
    $stmt = db()->prepare("SELECT * FROM users WHERE id = ? AND verification_code = ? AND verification_expires > NOW()");
    $stmt->execute([$user_id, $code]);
    $user = $stmt->fetch();
    
    if ($user) {
        // Clear code
        $update = db()->prepare("UPDATE users SET verification_code = NULL, verification_expires = NULL WHERE id = ?");
        $update->execute([$user['id']]);
        
        // Log in
        unset($_SESSION['pending_2fa_user_id']);
        if (!headers_sent() && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_avatar'] = $user['avatar'];
        return true;
    }
    return false;
}

function logout_user() {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
    redirect(SITE_URL . '/index.php');
}

/**
 * Find a user by email. Returns user row or false.
 */
function find_user_by_email($email) {
    $stmt = db()->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    return $stmt->fetch();
}

/**
 * Login or register a user coming from OAuth (Google).
 * Returns true on success (user logged in), false on failure.
 */
function oauth_login_or_register($name, $email) {
    // Try find existing
    $user = find_user_by_email($email);
    if ($user) {
        return auto_login_user($user['id']);
    }

    // Create a random password for the account (user won't use it)
    try {
        $random_pass = bin2hex(random_bytes(8));
    } catch (Exception $e) {
        $random_pass = uniqid('', true);
    }

    $new_id = register_user($name, $email, $random_pass);
    if ($new_id) {
        return auto_login_user($new_id);
    }
    return false;
}
