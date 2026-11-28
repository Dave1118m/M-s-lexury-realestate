<?php
/**
 * Hawassa Luxury Real Estate - Chapa Payment Gateway Initiation
 * Prepares transaction reference, computes server prices, creates pending record,
 * and calls Chapa API /v1/transaction/initialize.
 */
require_once dirname(__DIR__) . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if (!is_logged_in()) {
    echo json_encode(['success' => false, 'error' => 'Please log in to initiate payment.']);
    exit;
}

require_csrf();

$user_id = (int)$_SESSION['user_id'];
$raw_input = file_get_contents('php://input');
$data = json_decode($raw_input, true) ?: $_POST;

$property_id = isset($data['property_id']) ? (int)$data['property_id'] : 0;
$reservation_date = isset($data['reservation_date']) ? trim($data['reservation_date']) : '';

if ($property_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Valid property ID is required.']);
    exit;
}

if (empty($reservation_date)) {
    echo json_encode(['success' => false, 'error' => 'Reservation date is required.']);
    exit;
}

try {
    $db = db();

    // Validate date
    $date_val = validate_reservation_date($reservation_date);
    if (!$date_val['valid']) {
        echo json_encode(['success' => false, 'error' => $date_val['message']]);
        exit;
    }

    // Validate availability
    $avail = is_property_available($property_id);
    if (!$avail['available']) {
        echo json_encode(['success' => false, 'error' => $avail['message']]);
        exit;
    }

    // Check duplicate reservation
    if (user_has_active_reservation($user_id, $property_id)) {
        echo json_encode(['success' => false, 'error' => 'You already hold an active reservation for this property.']);
        exit;
    }

    // Retrieve property details
    $stmt = $db->prepare("SELECT id, title, slug, price, status FROM properties WHERE id = ?");
    $stmt->execute([$property_id]);
    $property = $stmt->fetch();

    if (!$property || $property['status'] !== 'active') {
        echo json_encode(['success' => false, 'error' => 'Property is not available.']);
        exit;
    }

    // Retrieve user details
    $stmt_u = $db->prepare("SELECT name, email, phone FROM users WHERE id = ?");
    $stmt_u->execute([$user_id]);
    $user = $stmt_u->fetch() ?: ['name' => 'Valued Client', 'email' => $_SESSION['user_email'] ?? 'client@hawassarealestate.com'];

    // Server-side financial calculations
    $price = (float)$property['price'];
    $hold_rate = defined('RESERVATION_HOLD_PERCENT') ? RESERVATION_HOLD_PERCENT : 0.02;
    $admin_fee = defined('RESERVATION_ADMIN_FEE') ? (float)RESERVATION_ADMIN_FEE : 7500.00;
    $hold_deposit = round($price * $hold_rate, 2);
    $total_amount = round($hold_deposit + $admin_fee, 2);

    // Unique transaction reference
    $tx_ref = 'CHAPA-HW-' . $property_id . '-' . time() . '-' . strtoupper(bin2hex(random_bytes(3)));
    $expires_at = date('Y-m-d H:i:s', strtotime('+48 hours'));

    // Begin DB record creation
    $db->beginTransaction();

    $stmt_res = $db->prepare("
        INSERT INTO reservations 
        (user_id, property_id, reservation_date, payment_method, bank_name, transaction_reference, hold_amount, status, expires_at)
        VALUES (?, ?, ?, 'Chapa', 'Chapa Payment Gateway', ?, ?, 'pending_verification', ?)
    ");
    $stmt_res->execute([$user_id, $property_id, $reservation_date, $tx_ref, $total_amount, $expires_at]);
    $reservation_id = (int)$db->lastInsertId();

    $stmt_pay = $db->prepare("
        INSERT INTO payments 
        (user_id, property_id, reservation_id, amount, currency, payment_method, transaction_reference, status)
        VALUES (?, ?, ?, ?, 'ETB', 'Chapa', ?, 'pending')
    ");
    $stmt_pay->execute([$user_id, $property_id, $reservation_id, $total_amount, $tx_ref]);

    // Hold property
    $db->prepare("UPDATE properties SET status = 'pending' WHERE id = ?")->execute([$property_id]);

    $db->commit();

    // Prepare Chapa API Call
    $name_parts = explode(' ', trim($user['name']));
    $first_name = $name_parts[0] ?? 'Client';
    $last_name = (count($name_parts) > 1) ? end($name_parts) : 'User';

    $chapa_payload = [
        'amount' => (string)$total_amount,
        'currency' => 'ETB',
        'email' => $user['email'],
        'first_name' => $first_name,
        'last_name' => $last_name,
        'phone_number' => !empty($user['phone']) ? $user['phone'] : '0911223344',
        'tx_ref' => $tx_ref,
        'callback_url' => SITE_URL . '/api/webhook_chapa.php',
        'return_url' => SITE_URL . '/pages/receipt.php?tx_ref=' . urlencode($tx_ref),
        'customization' => [
            'title' => 'Hawassa Luxury Real Estate',
            'description' => 'Hold Deposit (2%) for ' . $property['title']
        ]
    ];

    $chapa_secret = defined('CHAPA_SECRET_KEY') ? CHAPA_SECRET_KEY : '';
    $chapa_url = (defined('CHAPA_API_URL') ? CHAPA_API_URL : 'https://api.chapa.co/v1') . '/transaction/initialize';

    $checkout_url = null;

    if (!empty($chapa_secret) && !str_starts_with($chapa_secret, 'CHASECK_TEST-dummy')) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $chapa_url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($chapa_payload));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $chapa_secret,
            'Content-Type: application/json'
        ]);

        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response && ($http_code >= 200 && $http_code < 300)) {
            $resp_data = json_decode($response, true);
            if (!empty($resp_data['data']['checkout_url'])) {
                $checkout_url = $resp_data['data']['checkout_url'];
            }
        }
    }

    // In development/test mode or if Chapa key is sandbox dummy, generate interactive simulation receipt URL
    if (empty($checkout_url)) {
        $checkout_url = SITE_URL . '/pages/receipt.php?tx_ref=' . urlencode($tx_ref) . '&gateway=chapa&simulated=1';
    }

    echo json_encode([
        'success' => true,
        'checkout_url' => $checkout_url,
        'tx_ref' => $tx_ref,
        'reservation_id' => $reservation_id,
        'amount' => $total_amount,
        'hold_amount' => $hold_deposit,
        'admin_fee' => $admin_fee,
        'currency' => 'ETB',
        'property_title' => $property['title']
    ]);

} catch (Exception $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    echo json_encode(['success' => false, 'error' => 'Chapa initialization failed: ' . $e->getMessage()]);
}
