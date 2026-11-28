<?php
/**
 * Hawassa Luxury Real Estate - Reservation Receipt JSON API
 */
require_once dirname(__DIR__) . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if (!is_logged_in()) {
    echo json_encode(['success' => false, 'error' => 'Authentication required']);
    exit;
}

$current_user_id = (int)$_SESSION['user_id'];
$is_admin = is_admin();

$reservation_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$tx_ref = isset($_GET['tx_ref']) ? trim($_GET['tx_ref']) : '';

if ($reservation_id <= 0 && empty($tx_ref)) {
    echo json_encode(['success' => false, 'error' => 'Reservation reference required']);
    exit;
}

try {
    $db = db();
    if ($reservation_id > 0) {
        $stmt = $db->prepare("
            SELECT r.*, p.title as property_title, p.slug as property_slug, p.price as property_price,
                   u.name as buyer_name, u.email as buyer_email
            FROM reservations r
            JOIN properties p ON r.property_id = p.id
            JOIN users u ON r.user_id = u.id
            WHERE r.id = ?
        ");
        $stmt->execute([$reservation_id]);
    } else {
        $stmt = $db->prepare("
            SELECT r.*, p.title as property_title, p.slug as property_slug, p.price as property_price,
                   u.name as buyer_name, u.email as buyer_email
            FROM reservations r
            JOIN properties p ON r.property_id = p.id
            JOIN users u ON r.user_id = u.id
            WHERE r.transaction_reference = ?
        ");
        $stmt->execute([$tx_ref]);
    }

    $res = $stmt->fetch();
    if (!$res) {
        echo json_encode(['success' => false, 'error' => 'Reservation not found']);
        exit;
    }

    if ($res['user_id'] != $current_user_id && !$is_admin && !is_agent()) {
        echo json_encode(['success' => false, 'error' => 'Access denied']);
        exit;
    }

    echo json_encode([
        'success' => true,
        'reservation' => [
            'id' => (int)$res['id'],
            'code' => 'HW-RES-' . str_pad($res['id'], 6, '0', STR_PAD_LEFT),
            'status' => $res['status'],
            'property_title' => $res['property_title'],
            'property_slug' => $res['property_slug'],
            'buyer_name' => $res['buyer_name'],
            'buyer_email' => $res['buyer_email'],
            'hold_amount' => (float)$res['hold_amount'],
            'payment_method' => $res['payment_method'],
            'transaction_reference' => $res['transaction_reference'],
            'deposit_slip_url' => $res['deposit_slip_url'],
            'expires_at' => $res['expires_at'],
            'created_at' => $res['created_at']
        ]
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
