<?php
require_once __DIR__ . '/config.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Require PHPMailer classes
require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';

/**
 * Send an email using Gmail SMTP via PHPMailer
 * 
 * @param string $to Recipient email address
 * @param string $subject Email subject
 * @param string $body HTML Email body
 * @return bool True if sent, false otherwise
 */
function send_email($to, $subject, $body) {
    if (empty(SMTP_USER) || SMTP_USER === 'your-email@gmail.com') {
        error_log("Email sending bypassed: SMTP credentials not configured.");
        return false;
    }

    // Quick non-blocking socket check to prevent 30s hang if outbound SMTP port is blocked by firewall/ISP
    $port = defined('SMTP_PORT') ? (int)SMTP_PORT : 587;
    $fp = @fsockopen(SMTP_HOST, $port, $errno, $errstr, 2);
    if (!$fp) {
        error_log("SMTP server unreachable (" . SMTP_HOST . ":{$port}): {$errstr}. Bypassing email send.");
        return false;
    }
    fclose($fp);

    $mail = new PHPMailer(true);
    $mail->SMTPDebug = 0; // Disable debug output to standard output

    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->Timeout    = 3; // Fast 3-second connect timeout
        $mail->getSMTPInstance()->Timelimit = 3; // Fast 3-second stream read timeout
        $port = defined('SMTP_PORT') ? (int)SMTP_PORT : 587;
        $mail->Port = $port;
        if ($port === 465) {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } else {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        }
        $mail->SMTPOptions = [
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            ]
        ];

        // Recipients
        $mail->setFrom(SMTP_USER, SITE_NAME);
        $mail->addAddress($to);

        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = strip_tags($body);

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Message could not be sent. Mailer Error: {$mail->ErrorInfo}");
        return false;
    }
}

if (!function_exists('send_mail')) {
    function send_mail($to, $subject, $body) {
        return send_email($to, $subject, $body);
    }
}
