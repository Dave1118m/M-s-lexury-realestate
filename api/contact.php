<?php
/**
 * Hawassa API - Contact & Property Lead Capture
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/mailer.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// 1. Status Update / Management Actions (Agent & Admin)
if (isset($_REQUEST['action'])) {
    if (!is_logged_in() || (!is_admin() && !is_agent())) {
        http_response_code(403);
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }

    require_csrf();
    $action = $_REQUEST['action'];
    $inquiry_id = (int)($_POST['inquiry_id'] ?? 0);

    // Verify agent ownership if agent
    if (is_agent()) {
        $chk = db()->prepare("
            SELECT i.agent_id, p.agent_id as prop_agent_id 
            FROM inquiries i 
            LEFT JOIN properties p ON i.property_id = p.id 
            WHERE i.id = ?
        ");
        $chk->execute([$inquiry_id]);
        $row = $chk->fetch();
        if (!$row || ($row['agent_id'] != $_SESSION['user_id'] && $row['prop_agent_id'] != $_SESSION['user_id'])) {
            http_response_code(403);
            echo json_encode(['error' => 'Unauthorized to manage this inquiry.']);
            exit;
        }
    }

    if ($action === 'update_status') {
        $new_status = $_POST['status'] ?? 'new';
        $valid_statuses = ['new', 'contacted', 'converted', 'closed'];
        if (!in_array($new_status, $valid_statuses)) {
            echo json_encode(['error' => 'Invalid status.']);
            exit;
        }

        $notes = trim($_POST['notes'] ?? '');

        if (!empty($notes)) {
            $stmt = db()->prepare("UPDATE inquiries SET status = ?, notes = ? WHERE id = ?");
            $stmt->execute([$new_status, $notes, $inquiry_id]);
        } else {
            $stmt = db()->prepare("UPDATE inquiries SET status = ? WHERE id = ?");
            $stmt->execute([$new_status, $inquiry_id]);
        }

        echo json_encode(['success' => true, 'message' => 'Inquiry updated successfully.', 'status' => $new_status]);
        exit;
    }

    if ($action === 'delete') {
        if (!is_admin()) {
            http_response_code(403);
            echo json_encode(['error' => 'Only administrators can delete inquiry records.']);
            exit;
        }
        $stmt = db()->prepare("DELETE FROM inquiries WHERE id = ?");
        $stmt->execute([$inquiry_id]);
        echo json_encode(['success' => true, 'message' => 'Inquiry deleted successfully.']);
        exit;
    }

    echo json_encode(['error' => 'Unknown action.']);
    exit;
}

// 2. CSRF Protection
require_csrf();

// 3. Anti-Spam Honeypot (silent fail if bot fills hidden field)
if (!empty($_POST['website']) || !empty($_POST['hp_field'])) {
    // Pretend success to bot
    echo json_encode(['success' => true, 'message' => 'Thank you for your inquiry. An agent will contact you shortly.']);
    exit;
}

// 3. Simple Rate Limiting (Session-based)
if (!isset($_SESSION['inquiry_submissions'])) {
    $_SESSION['inquiry_submissions'] = [];
}
// Purge timestamps older than 10 minutes
$now = time();
$_SESSION['inquiry_submissions'] = array_filter($_SESSION['inquiry_submissions'], function($timestamp) use ($now) {
    return ($now - $timestamp) < 600;
});
if (count($_SESSION['inquiry_submissions']) >= 5) {
    http_response_code(429);
    echo json_encode(['error' => 'Too many requests. Please wait a few minutes before submitting another inquiry.']);
    exit;
}

// 4. Input Sanitization & Validation
$property_id = !empty($_POST['property_id']) && is_numeric($_POST['property_id']) ? (int)$_POST['property_id'] : null;
$name = trim(sanitize($_POST['name'] ?? ''));
$email = trim(sanitize($_POST['email'] ?? ''));
$phone = trim(sanitize($_POST['phone'] ?? ''));
$preferred_time = trim(sanitize($_POST['preferred_time'] ?? 'Anytime'));
$message = trim(sanitize($_POST['message'] ?? ''));

if (empty($name) || empty($email) || empty($message)) {
    http_response_code(400);
    echo json_encode(['error' => 'Please fill in all required fields (Name, Email, Message).']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['error' => 'Please provide a valid email address.']);
    exit;
}

// Record submission timestamp for rate limiting
$_SESSION['inquiry_submissions'][] = $now;

// 5. Lookup Property & Assigned Agent Details
$agent_id = null;
$agent_name = ADMIN_NAME;
$agent_email = ADMIN_EMAIL;
$agent_phone = ADMIN_PHONE;
$property_title = 'General Inquiry';

if ($property_id) {
    $stmt_prop = db()->prepare("
        SELECT p.title, p.slug, p.price, p.agent_id, u.name as agent_name, u.email as agent_email, u.phone as agent_phone
        FROM properties p
        LEFT JOIN users u ON p.agent_id = u.id
        WHERE p.id = ?
    ");
    $stmt_prop->execute([$property_id]);
    $prop = $stmt_prop->fetch();

    if ($prop) {
        $property_title = $prop['title'];
        $agent_id = $prop['agent_id'] ?: null;
        if (!empty($prop['agent_email'])) {
            $agent_name = $prop['agent_name'];
            $agent_email = $prop['agent_email'];
            $agent_phone = $prop['agent_phone'] ?: ADMIN_PHONE;
        }
    }
}

// 6. Insert Lead into Inquiries Table
$stmt = db()->prepare("
    INSERT INTO inquiries (property_id, agent_id, name, email, phone, preferred_time, message, status) 
    VALUES (?, ?, ?, ?, ?, ?, ?, 'new')
");
$stmt->execute([$property_id, $agent_id, $name, $email, $phone, $preferred_time, $message]);
$inquiry_id = db()->lastInsertId();

// 7. Dispatch Branded HTML Email Notifications via PHPMailer

// A. Notification to Agent
$agent_email_body = "
    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; background-color: #0D0D0D; color: #ffffff; border-radius: 8px; overflow: hidden; border: 1px solid rgba(201, 169, 110, 0.3);'>
        <div style='background: linear-gradient(135deg, #1f2d3d 0%, #0D0D0D 100%); padding: 25px; text-align: center; border-bottom: 2px solid #C9A96E;'>
            <h1 style='color: #C9A96E; font-size: 22px; margin: 0; letter-spacing: 0.05em;'>NEW PROPERTY LEAD</h1>
            <p style='color: #cccccc; font-size: 13px; margin: 5px 0 0; text-transform: uppercase;'>Hawassa Luxury Real Estate CRM</p>
        </div>
        <div style='padding: 30px 25px;'>
            <p style='color: #ffffff; font-size: 15px;'>Hello <strong>" . htmlspecialchars($agent_name) . "</strong>,</p>
            <p style='color: #cccccc; font-size: 14px;'>A prospective client has submitted an inquiry regarding <strong>" . htmlspecialchars($property_title) . "</strong>.</p>
            
            <div style='background: rgba(255,255,255,0.04); border-left: 3px solid #C9A96E; padding: 15px 20px; border-radius: 4px; margin: 20px 0;'>
                <p style='margin: 0 0 10px; font-size: 14px;'><strong>Prospect Name:</strong> " . htmlspecialchars($name) . "</p>
                <p style='margin: 0 0 10px; font-size: 14px;'><strong>Email:</strong> <a href='mailto:" . htmlspecialchars($email) . "' style='color: #C9A96E;'>" . htmlspecialchars($email) . "</a></p>
                <p style='margin: 0 0 10px; font-size: 14px;'><strong>Phone / WhatsApp:</strong> " . htmlspecialchars($phone ?: 'Not provided') . "</p>
                <p style='margin: 0 0 10px; font-size: 14px;'><strong>Preferred Contact Time:</strong> " . htmlspecialchars($preferred_time) . "</p>
                <p style='margin: 0; font-size: 14px;'><strong>Inquiry Date:</strong> " . date('M j, Y - g:i A') . "</p>
            </div>

            <h4 style='color: #C9A96E; font-size: 14px; text-transform: uppercase; margin: 20px 0 8px;'>Client Message:</h4>
            <div style='background: #141414; padding: 15px; border-radius: 6px; font-size: 14px; line-height: 1.6; color: #e0e0e0; border: 1px solid rgba(255,255,255,0.08);'>
                " . nl2br(htmlspecialchars($message)) . "
            </div>

            <div style='text-align: center; margin-top: 30px;'>
                <a href='" . SITE_URL . "/pages/agent_dashboard.php#leads' style='background: linear-gradient(135deg, #C9A96E 0%, #B08D4C 100%); color: #0D0D0D; padding: 12px 25px; text-decoration: none; font-weight: bold; border-radius: 6px; display: inline-block; font-size: 14px;'>Open Agent CRM &rarr;</a>
            </div>
        </div>
        <div style='text-align: center; padding: 15px; background: #080808; color: #666; font-size: 12px;'>
            &copy; " . date('Y') . " " . htmlspecialchars(SITE_NAME) . " Lead Notification System
        </div>
    </div>
";
send_email($agent_email, "New Lead: " . $property_title . " - " . $name, $agent_email_body);

// B. Confirmation to Prospective Buyer
$client_email_body = "
    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; background-color: #0D0D0D; color: #ffffff; border-radius: 8px; overflow: hidden; border: 1px solid rgba(201, 169, 110, 0.3);'>
        <div style='background: linear-gradient(135deg, #141414 0%, #0D0D0D 100%); padding: 25px; text-align: center; border-bottom: 2px solid #C9A96E;'>
            <h1 style='color: #C9A96E; font-size: 24px; margin: 0; letter-spacing: 0.05em;'>HAWASSA LUXURY</h1>
            <p style='color: #888888; font-size: 12px; margin: 5px 0 0; text-transform: uppercase;'>Real Estate & Advisory</p>
        </div>
        <div style='padding: 30px 25px;'>
            <p style='color: #ffffff; font-size: 16px;'>Dear " . htmlspecialchars($name) . ",</p>
            <p style='color: #cccccc; font-size: 14px; line-height: 1.6;'>Thank you for your interest in <strong>" . htmlspecialchars($property_title) . "</strong>. We have received your inquiry and our designated luxury real estate specialist has been assigned to your request.</p>
            
            <div style='background: rgba(201, 169, 110, 0.08); border: 1px solid rgba(201, 169, 110, 0.3); border-radius: 8px; padding: 20px; margin: 25px 0;'>
                <h4 style='color: #C9A96E; margin: 0 0 10px; font-size: 14px; text-transform: uppercase;'>Your Assigned Luxury Specialist</h4>
                <p style='margin: 0 0 5px; font-size: 16px; font-weight: bold; color: #ffffff;'>" . htmlspecialchars($agent_name) . "</p>
                <p style='margin: 0 0 5px; font-size: 14px; color: #cccccc;'>Email: <a href='mailto:" . htmlspecialchars($agent_email) . "' style='color: #C9A96E;'>" . htmlspecialchars($agent_email) . "</a></p>
                <p style='margin: 0; font-size: 14px; color: #cccccc;'>Phone / WhatsApp: <strong style='color: #ffffff;'>" . htmlspecialchars($agent_phone) . "</strong></p>
            </div>

            <p style='color: #999999; font-size: 13px; line-height: 1.5;'>Your specialist will review the property availability and reach out to you within our standard advisory turnaround time (" . htmlspecialchars($preferred_time) . ").</p>
        </div>
        <div style='text-align: center; padding: 15px; background: #080808; color: #666; font-size: 12px;'>
            &copy; " . date('Y') . " " . htmlspecialchars(SITE_NAME) . ". All rights reserved.
        </div>
    </div>
";
send_email($email, "Thank You for Contacting " . SITE_NAME . " - " . $property_title, $client_email_body);

echo json_encode([
    'success' => true,
    'message' => 'Thank you! Your inquiry has been received. Our luxury specialist will contact you shortly.',
    'inquiry_id' => $inquiry_id
]);
exit;
