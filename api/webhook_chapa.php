<?php
/**
 * Hawassa Luxury Real Estate - Chapa Payment Webhook Handler
 * Secure HMAC-SHA256 signature verification & automated state fulfillment
 */
require_once dirname(__DIR__) . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

$raw_payload = file_get_contents('php://input');
if (empty($raw_payload)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Empty payload']);
    exit;
}

$webhook_secret = defined('CHAPA_WEBHOOK_SECRET') ? CHAPA_WEBHOOK_SECRET : '';
$signature = $_SERVER['HTTP_X_CHAPA_SIGNATURE'] ?? '';

// Validate HMAC-SHA256 signature if secret is configured and not empty
if (!empty($webhook_secret) && !empty($signature)) {
    $expected_signature = hash_hmac('sha256', $raw_payload, $webhook_secret);
    if (!hash_equals($expected_signature, $signature)) {
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'Invalid signature']);
        exit;
    }
}

$event = json_decode($raw_payload, true);
if (!$event) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Malformed JSON']);
    exit;
}

$tx_ref = $event['tx_ref'] ?? $event['data']['tx_ref'] ?? '';
$status = strtolower($event['status'] ?? $event['data']['status'] ?? '');
$gateway_ref = $event['reference'] ?? $event['data']['reference'] ?? $tx_ref;

if (empty($tx_ref)) {
    http_response_code(422);
    echo json_encode(['status' => 'error', 'message' => 'Missing tx_ref']);
    exit;
}

try {
    $db = db();

    // Find reservation by transaction_reference
    $stmt = $db->prepare("
        SELECT r.*, p.title as property_title, p.id as property_id, u.name as user_name, u.email as user_email
        FROM reservations r
        JOIN properties p ON r.property_id = p.id
        JOIN users u ON r.user_id = u.id
        WHERE r.transaction_reference = ?
    ");
    $stmt->execute([$tx_ref]);
    $reservation = $stmt->fetch();

    if (!$reservation) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Reservation not found for given tx_ref']);
        exit;
    }

    if ($status === 'success' || $status === 'completed') {
        $db->beginTransaction();

        // 1. Update reservation to active
        $stmt_upd_res = $db->prepare("
            UPDATE reservations 
            SET status = 'active', 
                verified_at = NOW(),
                expires_at = DATE_ADD(NOW(), INTERVAL 14 DAY),
                admin_notes = CONCAT(IFNULL(admin_notes, ''), '\n[Chapa Webhook Verified: ', NOW(), ' | Ref: ', ?, ']')
            WHERE id = ?
        ");
        $stmt_upd_res->execute([$gateway_ref, $reservation['id']]);

        // 2. Update payment to success
        $stmt_upd_pay = $db->prepare("
            UPDATE payments 
            SET status = 'success', 
                gateway_reference = ?, 
                raw_response = ? 
            WHERE reservation_id = ?
        ");
        $stmt_upd_pay->execute([$gateway_ref, $raw_payload, $reservation['id']]);

        // 3. Ensure property status is 'pending'
        $stmt_upd_prop = $db->prepare("UPDATE properties SET status = 'pending' WHERE id = ?");
        $stmt_upd_prop->execute([$reservation['property_id']]);

        $db->commit();

        // Dual email notifications
        $res_code = 'HW-RES-' . str_pad($reservation['id'], 6, '0', STR_PAD_LEFT);
        $total_formatted = number_format((float)$reservation['hold_amount'], 2) . ' ETB';

        if (!empty($reservation['user_email'])) {
            $subject = "Chapa Payment Successful [{$res_code}] - " . $reservation['property_title'];
            $body = "
                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #c8a96e; border-radius: 8px;'>
                    <h2 style='color: #c8a96e;'>Payment Successful</h2>
                    <p>Dear " . htmlspecialchars($reservation['user_name']) . ",</p>
                    <p>Your electronic payment of <strong>{$total_formatted}</strong> via Chapa has been confirmed.</p>
                    <p><strong>Reservation Code:</strong> {$res_code}</p>
                    <p><strong>Property:</strong> " . htmlspecialchars($reservation['property_title']) . "</p>
                    <p><strong>Chapa Gateway Reference:</strong> " . htmlspecialchars($gateway_ref) . "</p>
                    <p style='margin-top: 20px;'><a href='" . SITE_URL . "/pages/receipt.php?tx_ref=" . urlencode($tx_ref) . "' style='background: #c8a96e; color: #fff; padding: 10px 20px; text-decoration: none; border-radius: 4px; display: inline-block;'>View Official Reservation Agreement</a></p>
                </div>
            ";
            @send_mail($reservation['user_email'], $subject, $body);
        }

        if (defined('ADMIN_EMAIL') && ADMIN_EMAIL) {
            $admin_sub = "💰 Chapa Payment Verified [{$res_code}] - " . $reservation['property_title'];
            $admin_body = "
                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e0e0e0; border-radius: 8px;'>
                    <h2 style='color: #28a745;'>Electronic Payment Verified</h2>
                    <p>Chapa has processed a payment hold for <strong>" . htmlspecialchars($reservation['property_title']) . "</strong>.</p>
                    <ul>
                        <li><strong>Buyer:</strong> " . htmlspecialchars($reservation['user_name']) . " (" . htmlspecialchars($reservation['user_email']) . ")</li>
                        <li><strong>Amount:</strong> {$total_formatted}</li>
                        <li><strong>Tx Ref:</strong> {$tx_ref}</li>
                        <li><strong>Gateway Ref:</strong> {$gateway_ref}</li>
                    </ul>
                </div>
            ";
            @send_mail(ADMIN_EMAIL, $admin_sub, $admin_body);
        }

        echo json_encode(['status' => 'success', 'message' => 'Fulfillment completed']);
    } else {
        echo json_encode(['status' => 'ignored', 'message' => 'Payment status is ' . $status]);
    }

} catch (Exception $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
