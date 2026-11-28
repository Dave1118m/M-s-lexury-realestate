<?php
require_once '../includes/bootstrap.php';

// Redirect if already logged in
if (is_logged_in()) {
    if (is_admin()) {
        redirect('../admin/dashboard.php');
    } elseif (is_agent()) {
        redirect('agent_dashboard.php');
    } else {
        redirect('dashboard.php');
    }
}

$message = '';
$message_type = '';
$dev_reset_url = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $email = trim($_POST['email'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Please provide a valid email address.';
        $message_type = 'error';
    } else {
        $user = find_user_by_email($email);

        if ($user) {
            // Invalidate any existing unused tokens for this user
            $stmt = db()->prepare("DELETE FROM password_resets WHERE email = ?");
            $stmt->execute([$email]);

            // Generate secure random token (64 hex characters)
            $token = bin2hex(random_bytes(32));
            $token_hash = hash('sha256', $token);
            // Store token hash in database (using MySQL DATE_ADD for atomic timezone sync)
            $stmt = db()->prepare("INSERT INTO password_resets (email, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))");
            $stmt->execute([$email, $token_hash]);

            $reset_link = SITE_URL . '/pages/reset_password.php?token=' . $token . '&email=' . urlencode($email);

            $email_body = "
                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; background-color: #0D0D0D; color: #ffffff; border-radius: 8px;'>
                    <div style='text-align: center; padding-bottom: 20px; border-bottom: 1px solid rgba(201, 169, 110, 0.3);'>
                        <h1 style='color: #C9A96E; font-size: 24px; margin: 0; letter-spacing: 0.05em;'>HAWASSA LUXURY</h1>
                        <p style='color: #888888; font-size: 12px; margin-top: 5px; text-transform: uppercase;'>Real Estate & Living</p>
                    </div>
                    <div style='padding: 30px 0;'>
                        <h2 style='color: #ffffff; font-size: 20px; margin-top: 0;'>Password Reset Request</h2>
                        <p style='color: #cccccc; font-size: 15px; line-height: 1.6;'>Hello " . htmlspecialchars($user['name']) . ",</p>
                        <p style='color: #cccccc; font-size: 15px; line-height: 1.6;'>We received a request to reset the password for your Hawassa Luxury account. Click the button below to choose a new password:</p>
                        <div style='text-align: center; margin: 30px 0;'>
                            <a href='{$reset_link}' style='background: linear-gradient(135deg, #C9A96E 0%, #B08D4C 100%); color: #0D0D0D; padding: 14px 28px; text-decoration: none; font-weight: bold; border-radius: 6px; display: inline-block; text-transform: uppercase; letter-spacing: 0.05em;'>Reset My Password</a>
                        </div>
                        <p style='color: #888888; font-size: 13px; line-height: 1.5;'>This link is valid for 1 hour. If you did not request this password reset, please ignore this email and your account will remain secure.</p>
                        <div style='word-break: break-all; margin-top: 20px; padding: 12px; background: rgba(255,255,255,0.05); border-radius: 4px; font-size: 12px; color: #999;'>
                            Fallback URL: <a href='{$reset_link}' style='color: #C9A96E;'>{$reset_link}</a>
                        </div>
                    </div>
                    <div style='text-align: center; padding-top: 20px; border-top: 1px solid rgba(255,255,255,0.1); color: #666666; font-size: 12px;'>
                        &copy; " . date('Y') . " " . htmlspecialchars(SITE_NAME) . ". All rights reserved.
                    </div>
                </div>
            ";

            $sent = send_email($email, "Password Reset - " . SITE_NAME, $email_body);
            if (!$sent && env('APP_DEBUG', false)) {
                $dev_reset_url = $reset_link;
            }
        }

        // Generic response to avoid email harvesting
        $message = 'If an account is associated with that email, a password reset link has been sent. Please check your inbox.';
        $message_type = 'success';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Hawassa Luxury Real Estate</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/luxury.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body { margin: 0; padding: 0; background-color: #0D0D0D; overflow-x: hidden; }

        .auth-page {
            display: flex;
            min-height: 100vh;
            font-family: 'Inter', sans-serif;
        }

        .auth-form-panel {
            flex: 0 0 500px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 3rem;
            background: #0D0D0D;
            position: relative;
            z-index: 10;
        }

        .auth-form-panel::before {
            content: '';
            position: absolute;
            top: -30%;
            left: -30%;
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, rgba(201, 169, 110, 0.08) 0%, transparent 70%);
            pointer-events: none;
        }

        .auth-form-wrapper {
            width: 100%;
            max-width: 380px;
            animation: fadeIn 0.8s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .form-header {
            margin-bottom: 2.5rem;
        }

        .form-header .back-link {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            color: rgba(255,255,255,0.5);
            font-size: 0.85rem;
            text-decoration: none;
            margin-bottom: 2rem;
            transition: color 0.3s;
        }

        .form-header .back-link:hover { color: #C9A96E; }

        .form-header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 2.2rem;
            font-weight: 600;
            color: #fff;
            margin-bottom: 0.5rem;
        }

        .form-header p {
            color: rgba(255,255,255,0.45);
            font-size: 0.95rem;
            line-height: 1.5;
        }

        .field {
            margin-bottom: 1.25rem;
        }

        .field label {
            display: block;
            font-size: 0.8rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: rgba(255,255,255,0.55);
            margin-bottom: 0.5rem;
        }

        .field input {
            width: 100%;
            padding: 1rem;
            background: rgba(255,255,255,0.04);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 8px;
            color: #fff;
            font-family: 'Inter', sans-serif;
            font-size: 1rem;
            transition: all 0.3s ease;
            outline: none;
        }

        .field input:focus {
            border-color: #C9A96E;
            background: rgba(201, 169, 110, 0.05);
            box-shadow: 0 0 0 3px rgba(201, 169, 110, 0.1);
        }

        .btn-auth {
            width: 100%;
            padding: 1rem;
            background: linear-gradient(135deg, #C9A96E 0%, #B08D4C 100%);
            color: #0D0D0D;
            border: none;
            border-radius: 8px;
            font-family: 'Inter', sans-serif;
            font-size: 0.95rem;
            font-weight: 600;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 1rem;
            display: inline-block;
            text-align: center;
            text-decoration: none;
        }

        .btn-auth:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(201, 169, 110, 0.35);
        }

        .auth-alert-error {
            padding: 0.85rem 1rem;
            border-radius: 8px;
            font-size: 0.9rem;
            margin-bottom: 1.5rem;
            background: rgba(220, 53, 69, 0.12);
            border: 1px solid rgba(220, 53, 69, 0.25);
            color: #f5a5a5;
        }

        .auth-alert-success {
            padding: 0.85rem 1rem;
            border-radius: 8px;
            font-size: 0.9rem;
            margin-bottom: 1.5rem;
            background: rgba(40, 167, 69, 0.12);
            border: 1px solid rgba(40, 167, 69, 0.25);
            color: #8ce196;
            line-height: 1.5;
        }

        .dev-box {
            background: rgba(201, 169, 110, 0.1);
            border: 1px solid #C9A96E;
            color: #E0C185;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            font-size: 0.85rem;
            word-break: break-all;
        }

        .dev-box a {
            color: #fff;
            text-decoration: underline;
            display: block;
            margin-top: 0.5rem;
            font-weight: bold;
        }

        .auth-footer {
            text-align: center;
            margin-top: 2rem;
            color: rgba(255,255,255,0.45);
            font-size: 0.9rem;
        }

        .auth-footer a {
            color: #C9A96E;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
        }

        .auth-footer a:hover { color: #E0C185; }

        .auth-image-panel {
            flex: 1;
            position: relative;
            overflow: hidden;
        }

        .auth-image-panel img {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            animation: slowPan 30s linear infinite alternate;
        }

        @keyframes slowPan {
            0% { transform: scale(1.05) translate(0, 0); }
            100% { transform: scale(1.1) translate(-2%, -2%); }
        }

        .auth-image-panel::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(90deg, #0D0D0D 0%, rgba(13,13,13,0.2) 40%, transparent 100%);
        }

        @media (max-width: 900px) {
            .auth-page { flex-direction: column-reverse; }
            .auth-image-panel { min-height: 30vh; flex: none; }
            .auth-image-panel::after { background: linear-gradient(0deg, #0D0D0D 0%, transparent 100%); }
            .auth-form-panel { flex: none; width: 100%; padding: 2rem; }
        }
    </style>
</head>
<body>
    <div class="auth-page">
        <!-- Left: Form Panel -->
        <div class="auth-form-panel">
            <div class="auth-form-wrapper">
                <div class="form-header">
                    <a href="login.php" class="back-link">← Back to Sign In</a>
                    <h1>Forgot Password</h1>
                    <p>Enter the email address registered with your account and we will send you a password reset link.</p>
                </div>

                <?php if ($message): ?>
                    <div class="<?php echo $message_type === 'error' ? 'auth-alert-error' : 'auth-alert-success'; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <?php if ($dev_reset_url): ?>
                    <div class="dev-box">
                        <strong>🛠️ Local Dev Simulation:</strong>
                        <span>Email sending is mocked in local environment. Click below to continue:</span>
                        <a href="<?php echo htmlspecialchars($dev_reset_url); ?>">Open Password Reset Page →</a>
                    </div>
                <?php endif; ?>

                <?php if ($message_type !== 'success'): ?>
                <form method="POST">
                    <?php echo csrf_field(); ?>
                    <div class="field">
                        <label>Email Address</label>
                        <input type="email" name="email" required placeholder="your@email.com" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                    </div>
                    <button type="submit" class="btn-auth">Send Reset Link</button>
                </form>
                <?php else: ?>
                <div style="margin-top: 1.5rem; text-align: center;">
                    <a href="login.php" class="btn-auth">Return to Sign In</a>
                </div>
                <?php endif; ?>

                <p class="auth-footer">Remembered your password? <a href="login.php">Sign In</a></p>
            </div>
        </div>

        <!-- Right: Image Panel -->
        <div class="auth-image-panel">
            <img src="https://images.unsplash.com/photo-1600585154340-be6161a56a0c?ixlib=rb-4.0.3&auto=format&fit=crop&w=2070&q=80" alt="Hawassa Luxury Villa">
        </div>
    </div>
</body>
</html>
