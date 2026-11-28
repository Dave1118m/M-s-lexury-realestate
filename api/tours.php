<?php
/**
 * Hawassa API - Tour Scheduling Engine
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/mailer.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

// 1. Status Update / Management Actions (Agent & Admin)
if (isset($_REQUEST['action'])) {
    if (!is_logged_in() || (!is_admin() && !is_agent())) {
        http_response_code(403);
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }

    require_csrf();
    $action = $_REQUEST['action'];
    $tour_id = (int)($_POST['tour_id'] ?? 0);

    // Verify agent ownership if agent
    if (is_agent()) {
        $chk = db()->prepare("SELECT agent_id FROM tour_schedules WHERE id = ?");
        $chk->execute([$tour_id]);
        if ($chk->fetchColumn() != $_SESSION['user_id']) {
            http_response_code(403);
            echo json_encode(['error' => 'Unauthorized to manage this tour appointment.']);
            exit;
        }
    }

    if ($action === 'update_status') {
        $new_status = $_POST['status'] ?? 'pending';
        $valid_statuses = ['pending', 'approved', 'rejected', 'completed', 'cancelled'];
        if (!in_array($new_status, $valid_statuses)) {
            echo json_encode(['error' => 'Invalid status.']);
            exit;
        }

        $meeting_link = trim($_POST['meeting_link'] ?? '');
        $agent_notes = trim($_POST['agent_notes'] ?? '');

        $stmt = db()->prepare("
            UPDATE tour_schedules 
            SET status = ?, 
                meeting_link = COALESCE(NULLIF(?, ''), meeting_link), 
                agent_notes = COALESCE(NULLIF(?, ''), agent_notes)
            WHERE id = ?
        ");
        $stmt->execute([$new_status, $meeting_link, $agent_notes, $tour_id]);

        // Send status change email to buyer
        $stmt_buyer = db()->prepare("
            SELECT ts.*, p.title as property_title, u.name as member_name, u.email as member_email
            FROM tour_schedules ts
            JOIN properties p ON ts.property_id = p.id
            LEFT JOIN users u ON ts.user_id = u.id
            WHERE ts.id = ?
        ");
        $stmt_buyer->execute([$tour_id]);
        $tour_info = $stmt_buyer->fetch();

        if ($tour_info) {
            $buyer_email = $tour_info['guest_email'] ?: $tour_info['member_email'];
            $buyer_name = $tour_info['guest_name'] ?: ($tour_info['member_name'] ?: 'Valued Client');

            if ($buyer_email && in_array($new_status, ['approved', 'rejected'])) {
                $status_title = $new_status === 'approved' ? 'Tour Confirmed' : 'Tour Status Update';
                $status_desc = $new_status === 'approved' 
                    ? "Great news! Your tour request for <strong>" . htmlspecialchars($tour_info['property_title']) . "</strong> has been <strong>approved</strong> by our agent."
                    : "Your tour request for <strong>" . htmlspecialchars($tour_info['property_title']) . "</strong> could not be accommodated at the requested time. Please contact your agent or request an alternate time slot.";

                $link_html = '';
                if ($new_status === 'approved' && !empty($meeting_link)) {
                    $link_html = "
                        <div style='background: rgba(201, 169, 110, 0.15); border: 1px solid #C9A96E; padding: 15px; border-radius: 6px; margin: 20px 0;'>
                            <strong style='color: #C9A96E;'>🎥 Live Video Meeting Link:</strong>
                            <p style='margin: 8px 0 0;'><a href='" . htmlspecialchars($meeting_link) . "' target='_blank' style='color: #ffffff; text-decoration: underline; word-break: break-all;'>" . htmlspecialchars($meeting_link) . "</a></p>
                        </div>
                    ";
                }

                $status_body = "
                    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; background-color: #0D0D0D; color: #ffffff; border-radius: 8px; overflow: hidden; border: 1px solid rgba(201, 169, 110, 0.3);'>
                        <div style='background: linear-gradient(135deg, #141414 0%, #0D0D0D 100%); padding: 25px; text-align: center; border-bottom: 2px solid #C9A96E;'>
                            <h1 style='color: #C9A96E; font-size: 22px; margin: 0;'>HAWASSA LUXURY TOUR UPDATE</h1>
                        </div>
                        <div style='padding: 30px 25px;'>
                            <p>Dear " . htmlspecialchars($buyer_name) . ",</p>
                            <p style='color: #cccccc; line-height: 1.6;'>" . $status_desc . "</p>
                            
                            <div style='background: rgba(255,255,255,0.05); padding: 15px; border-radius: 6px; margin: 20px 0;'>
                                <p style='margin: 0 0 8px;'><strong>Date:</strong> " . date('l, F j, Y', strtotime($tour_info['tour_date'])) . "</p>
                                <p style='margin: 0 0 8px;'><strong>Time:</strong> " . date('g:i A', strtotime($tour_info['tour_time'])) . "</p>
                                <p style='margin: 0;'><strong>Type:</strong> " . ucfirst($tour_info['tour_type']) . " Walkthrough</p>
                            </div>

                            " . $link_html . "
                        </div>
                        <div style='text-align: center; padding: 15px; background: #080808; color: #666; font-size: 12px;'>
                            &copy; " . date('Y') . " " . htmlspecialchars(SITE_NAME) . ". All rights reserved.
                        </div>
                    </div>
                ";
                send_email($buyer_email, $status_title . " - " . $tour_info['property_title'], $status_body);
            }
        }

        echo json_encode(['success' => true]);
        exit;
    }

    if ($action === 'delete') {
        if (!is_admin()) {
            http_response_code(403);
            echo json_encode(['error' => 'Only administrators can delete tour appointments.']);
            exit;
        }
        $stmt = db()->prepare("DELETE FROM tour_schedules WHERE id = ?");
        $stmt->execute([$tour_id]);
        echo json_encode(['success' => true, 'message' => 'Tour appointment deleted successfully.']);
        exit;
    }
}

// 2. Schedule New Tour (Public / Client)
if ($method === 'POST') {
    require_csrf();

    // Honeypot check
    if (!empty($_POST['website']) || !empty($_POST['hp_field'])) {
        echo json_encode(['success' => true, 'message' => 'Tour appointment requested successfully.']);
        exit;
    }

    $property_id = (int)($_POST['property_id'] ?? 0);
    $raw_tour_type = str_replace('_', '-', $_POST['tour_type'] ?? '');
    $tour_type = in_array($raw_tour_type, ['in-person', 'video']) ? $raw_tour_type : 'in-person';
    $tour_date = trim($_POST['tour_date'] ?? '');
    $tour_time = trim($_POST['tour_time'] ?? '');
    $name = trim(sanitize($_POST['name'] ?? ''));
    $email = trim(sanitize($_POST['email'] ?? ''));
    $phone = trim(sanitize($_POST['phone'] ?? ''));
    $message = trim(sanitize($_POST['message'] ?? ''));

    if (!$property_id || empty($tour_date) || empty($tour_time) || empty($name) || empty($email)) {
        http_response_code(400);
        echo json_encode(['error' => 'Please provide property, date, time slot, name, and email.']);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode(['error' => 'Please enter a valid email address.']);
        exit;
    }

    // Date must be today or future
    if (strtotime($tour_date) < strtotime(date('Y-m-d'))) {
        http_response_code(400);
        echo json_encode(['error' => 'Tour date cannot be in the past.']);
        exit;
    }

    // Determine user ID if logged in
    $user_id = is_logged_in() ? $_SESSION['user_id'] : null;

    // Lookup property & agent
    $stmt_p = db()->prepare("
        SELECT p.title, p.agent_id, u.name as agent_name, u.email as agent_email, u.phone as agent_phone
        FROM properties p
        LEFT JOIN users u ON p.agent_id = u.id
        WHERE p.id = ?
    ");
    $stmt_p->execute([$property_id]);
    $prop = $stmt_p->fetch();

    if (!$prop) {
        http_response_code(404);
        echo json_encode(['error' => 'Property not found.']);
        exit;
    }

    $agent_id = $prop['agent_id'] ?: null;
    $agent_name = $prop['agent_name'] ?: ADMIN_NAME;
    $agent_email = $prop['agent_email'] ?: ADMIN_EMAIL;
    $agent_phone = $prop['agent_phone'] ?: ADMIN_PHONE;

    // Insert tour booking
    $stmt = db()->prepare("
        INSERT INTO tour_schedules (user_id, guest_name, guest_email, guest_phone, property_id, agent_id, tour_date, tour_time, tour_type, message, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')
    ");
    $stmt->execute([
        $user_id,
        $user_id ? null : $name,
        $user_id ? null : $email,
        $user_id ? null : $phone,
        $property_id,
        $agent_id,
        $tour_date,
        $tour_time,
        $tour_type,
        $message
    ]);
    $tour_id = db()->lastInsertId();

    // Send Branded Email Notifications
    // Agent Alert
    $agent_tour_body = "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; background-color: #0D0D0D; color: #ffffff; border-radius: 8px; overflow: hidden; border: 1px solid rgba(201, 169, 110, 0.3);'>
            <div style='background: linear-gradient(135deg, #1f2d3d 0%, #0D0D0D 100%); padding: 25px; text-align: center; border-bottom: 2px solid #C9A96E;'>
                <h1 style='color: #C9A96E; font-size: 22px; margin: 0;'>NEW TOUR BOOKING REQUEST</h1>
                <p style='color: #cccccc; font-size: 13px; margin: 5px 0 0; text-transform: uppercase;'>Hawassa Luxury Scheduling</p>
            </div>
            <div style='padding: 30px 25px;'>
                <p>Hello <strong>" . htmlspecialchars($agent_name) . "</strong>,</p>
                <p style='color: #cccccc;'>A prospective buyer has requested an <strong>" . strtoupper($tour_type) . " TOUR</strong> for <strong>" . htmlspecialchars($prop['title']) . "</strong>.</p>
                
                <div style='background: rgba(201, 169, 110, 0.1); border-left: 3px solid #C9A96E; padding: 15px 20px; border-radius: 4px; margin: 20px 0;'>
                    <p style='margin: 0 0 8px;'><strong>Requested Date:</strong> " . date('l, F j, Y', strtotime($tour_date)) . "</p>
                    <p style='margin: 0 0 8px;'><strong>Time Slot:</strong> " . date('g:i A', strtotime($tour_time)) . "</p>
                    <p style='margin: 0 0 8px;'><strong>Tour Type:</strong> " . ucfirst($tour_type) . "</p>
                    <p style='margin: 0 0 8px;'><strong>Client Name:</strong> " . htmlspecialchars($name) . "</p>
                    <p style='margin: 0 0 8px;'><strong>Client Email:</strong> " . htmlspecialchars($email) . "</p>
                    <p style='margin: 0;'><strong>Client Phone:</strong> " . htmlspecialchars($phone ?: 'Not provided') . "</p>
                </div>

                " . (!empty($message) ? "<p><strong>Notes:</strong> " . nl2br(htmlspecialchars($message)) . "</p>" : "") . "

                <div style='text-align: center; margin-top: 30px;'>
                    <a href='" . SITE_URL . "/pages/agent_dashboard.php#tours' style='background: linear-gradient(135deg, #C9A96E 0%, #B08D4C 100%); color: #0D0D0D; padding: 12px 25px; text-decoration: none; font-weight: bold; border-radius: 6px; display: inline-block;'>Review in Agent Dashboard &rarr;</a>
                </div>
            </div>
        </div>
    ";
    send_email($agent_email, "New Tour Request: " . $prop['title'] . " on " . date('M j', strtotime($tour_date)), $agent_tour_body);

    // Client Confirmation
    $client_tour_body = "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; background-color: #0D0D0D; color: #ffffff; border-radius: 8px; overflow: hidden; border: 1px solid rgba(201, 169, 110, 0.3);'>
            <div style='background: linear-gradient(135deg, #141414 0%, #0D0D0D 100%); padding: 25px; text-align: center; border-bottom: 2px solid #C9A96E;'>
                <h1 style='color: #C9A96E; font-size: 24px; margin: 0;'>TOUR REQUEST RECEIVED</h1>
            </div>
            <div style='padding: 30px 25px;'>
                <p>Dear " . htmlspecialchars($name) . ",</p>
                <p style='color: #cccccc;'>We have received your appointment request to tour <strong>" . htmlspecialchars($prop['title']) . "</strong>.</p>
                
                <div style='background: rgba(255,255,255,0.05); padding: 15px; border-radius: 6px; margin: 20px 0;'>
                    <p style='margin: 0 0 8px;'><strong>Appointment Date:</strong> " . date('l, F j, Y', strtotime($tour_date)) . "</p>
                    <p style='margin: 0 0 8px;'><strong>Time:</strong> " . date('g:i A', strtotime($tour_time)) . "</p>
                    <p style='margin: 0;'><strong>Format:</strong> " . ucfirst($tour_type) . " Walkthrough</p>
                </div>

                <p style='color: #999999; font-size: 13px;'>Your designated luxury specialist (<strong>" . htmlspecialchars($agent_name) . "</strong>, " . htmlspecialchars($agent_phone) . ") will confirm this schedule with you shortly.</p>
            </div>
            <div style='text-align: center; padding: 15px; background: #080808; color: #666; font-size: 12px;'>
                &copy; " . date('Y') . " " . htmlspecialchars(SITE_NAME) . ". All rights reserved.
            </div>
        </div>
    ";
    send_email($email, "Tour Request Received - " . $prop['title'], $client_tour_body);

    echo json_encode([
        'success' => true,
        'message' => 'Your tour request has been received! Our agent will confirm your appointment shortly.',
        'tour_id' => $tour_id
    ]);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed.']);
exit;
