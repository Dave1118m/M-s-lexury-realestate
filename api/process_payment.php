<?php
/**
 * Hawassa Luxury Real Estate - Process Reservation Payment
 * Server-Side Calculation, Escrow Verification, Slip Upload & Anti-Tamper Engine
 */
require_once dirname(__DIR__) . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

// 1. Authentication Check
if (!is_logged_in()) {
    echo json_encode(['success' => false, 'error' => 'Please log in to reserve properties.']);
    exit;
}

// 2. CSRF Protection
require_csrf();

$user_id = (int)$_SESSION['user_id'];

// 3. Extract Request Data (JSON or multipart/form-data)
$content_type = $_SERVER['CONTENT_TYPE'] ?? '';
$data = [];
if (stripos($content_type, 'application/json') !== false) {
    $raw_input = file_get_contents('php://input');
    $data = json_decode($raw_input, true) ?: [];
} else {
    $data = $_POST;
}

$property_id = isset($data['property_id']) ? (int)$data['property_id'] : 0;
$payment_method = isset($data['payment_method']) ? trim($data['payment_method']) : '';
$transaction_reference = isset($data['transaction_reference']) ? trim($data['transaction_reference']) : '';
$bank_name = isset($data['bank_name']) ? trim($data['bank_name']) : '';
$reservation_date = isset($data['reservation_date']) ? trim($data['reservation_date']) : '';

// 4. Initial Field Validation
$validation_errors = [];

if ($property_id <= 0) {
    $validation_errors[] = 'Valid Property ID is required.';
}

if (empty($payment_method)) {
    $validation_errors[] = 'Payment method is required.';
}

if (empty($reservation_date)) {
    $validation_errors[] = 'Intended reservation date is required.';
}

if (!empty($validation_errors)) {
    echo json_encode(['success' => false, 'error' => implode(' ', $validation_errors)]);
    exit;
}

try {
    $db = db();

    // 5. Reservation Date Validation (Cannot be past date, max 1 year)
    $date_validation = validate_reservation_date($reservation_date);
    if (!$date_validation['valid']) {
        echo json_encode(['success' => false, 'error' => $date_validation['message']]);
        exit;
    }

    // 6. Property Availability & Database Pricing Verification
    $stmt = $db->prepare("SELECT id, title, slug, price, status, city, address FROM properties WHERE id = ? FOR UPDATE");
    $db->beginTransaction();
    $stmt->execute([$property_id]);
    $property = $stmt->fetch();

    if (!$property) {
        $db->rollBack();
        echo json_encode(['success' => false, 'error' => 'Property not found.']);
        exit;
    }

    if ($property['status'] !== 'active') {
        $db->rollBack();
        echo json_encode([
            'success' => false,
            'error' => 'This property is currently not available for reservation (Status: ' . htmlspecialchars($property['status']) . ').'
        ]);
        exit;
    }

    // 7. Prevent Duplicate Reservation by Same or Other Users
    if (user_has_active_reservation($user_id, $property_id)) {
        $db->rollBack();
        echo json_encode([
            'success' => false,
            'error' => 'You already hold an active or pending reservation for this property.'
        ]);
        exit;
    }

    $stmt_check = $db->prepare("
        SELECT id FROM reservations 
        WHERE property_id = ? AND status IN ('active', 'pending_verification')
    ");
    $stmt_check->execute([$property_id]);
    if ($stmt_check->fetch()) {
        $db->rollBack();
        echo json_encode([
            'success' => false,
            'error' => 'Another client has already placed a hold on this property.'
        ]);
        exit;
    }

    // 8. STRICT SERVER-SIDE FINANCIAL COMPUTATION
    // Client-supplied amounts are explicitly discarded to prevent client-side price tampering
    $property_price = (float)$property['price'];
    $hold_deposit_rate = defined('RESERVATION_HOLD_PERCENT') ? RESERVATION_HOLD_PERCENT : 0.02;
    $admin_fee = defined('RESERVATION_ADMIN_FEE') ? (float)RESERVATION_ADMIN_FEE : 7500.00;
    
    $hold_deposit = round($property_price * $hold_deposit_rate, 2);
    $total_required_amount = round($hold_deposit + $admin_fee, 2);

    // 9. Process Bank Deposit Slip File Upload (if provided)
    $deposit_slip_url = null;
    $is_bank_transfer = (
        stripos($payment_method, 'bank') !== false ||
        stripos($payment_method, 'cbe') !== false ||
        stripos($payment_method, 'wire') !== false ||
        stripos($payment_method, 'awash') !== false ||
        stripos($payment_method, 'dashen') !== false
    );

    if (isset($_FILES['deposit_slip']) && $_FILES['deposit_slip']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['deposit_slip'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $db->rollBack();
            echo json_encode(['success' => false, 'error' => 'Failed to upload bank deposit slip. Please try again.']);
            exit;
        }

        // Max 10MB
        if ($file['size'] > 10 * 1024 * 1024) {
            $db->rollBack();
            echo json_encode(['success' => false, 'error' => 'Deposit slip file exceeds maximum allowed size of 10MB.']);
            exit;
        }

        // Validate MIME type securely
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        $allowed_mimes = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            'application/pdf' => 'pdf'
        ];

        if (!array_key_exists($mime, $allowed_mimes)) {
            $db->rollBack();
            echo json_encode(['success' => false, 'error' => 'Invalid file format. Only JPG, PNG, WEBP, or PDF bank slips are accepted.']);
            exit;
        }

        $extension = $allowed_mimes[$mime];
        $upload_dir = dirname(__DIR__) . '/assets/images/uploads/slips';
        if (!is_dir($upload_dir)) {
            @mkdir($upload_dir, 0755, true);
        }

        $filename = 'slip_' . date('Ymd_His') . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
        $target_path = $upload_dir . '/' . $filename;

        $saved = is_uploaded_file($file['tmp_name']) 
            ? move_uploaded_file($file['tmp_name'], $target_path) 
            : copy($file['tmp_name'], $target_path);

        if (!$saved) {
            $db->rollBack();
            echo json_encode(['success' => false, 'error' => 'Failed to save uploaded deposit slip on server.']);
            exit;
        }

        $deposit_slip_url = 'assets/images/uploads/slips/' . $filename;
    }

    // 10. Determine Reservation Status and Expiration Window
    if ($is_bank_transfer || !empty($deposit_slip_url)) {
        $reservation_status = 'pending_verification';
        $payment_status = 'pending_verification';
        $expiry_hours = defined('RESERVATION_EXPIRY_HOURS') ? RESERVATION_EXPIRY_HOURS : 48;
        $expires_at = date('Y-m-d H:i:s', strtotime("+{$expiry_hours} hours"));

        if (empty($bank_name)) {
            $bank_name = defined('ESCROW_BANK_NAME') ? ESCROW_BANK_NAME : 'Commercial Bank of Ethiopia';
        }
    } else {
        $reservation_status = 'active';
        $payment_status = 'success';
        $expires_at = date('Y-m-d H:i:s', strtotime('+14 days'));
    }

    // Fallback transaction reference if not passed (e.g. Card simulated checkout)
    if (empty($transaction_reference)) {
        $transaction_reference = 'TXN-' . strtoupper(bin2hex(random_bytes(6)));
    }

    // 11. Create Reservation Record
    $stmt_res = $db->prepare("
        INSERT INTO reservations 
        (user_id, property_id, reservation_date, payment_method, bank_name, transaction_reference, hold_amount, deposit_slip_url, status, expires_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt_res->execute([
        $user_id,
        $property_id,
        $reservation_date,
        $payment_method,
        $bank_name ?: null,
        $transaction_reference,
        $total_required_amount,
        $deposit_slip_url,
        $reservation_status,
        $expires_at
    ]);
    $reservation_id = (int)$db->lastInsertId();

    // 12. Create Payment Record
    $stmt_pay = $db->prepare("
        INSERT INTO payments 
        (user_id, property_id, reservation_id, amount, currency, payment_method, transaction_reference, status)
        VALUES (?, ?, ?, ?, 'ETB', ?, ?, ?)
    ");
    $stmt_pay->execute([
        $user_id,
        $property_id,
        $reservation_id,
        $total_required_amount,
        $payment_method,
        $transaction_reference,
        $payment_status
    ]);

    // 13. Lock Property Status to 'pending'
    $stmt_prop = $db->prepare("UPDATE properties SET status = 'pending' WHERE id = ?");
    $stmt_prop->execute([$property_id]);

    $db->commit();

    // Generate Standard Reservation Code
    $reservation_code = 'HW-RES-' . str_pad($reservation_id, 6, '0', STR_PAD_LEFT);

    // 14. Dispatch Dual Notifications via Email
    try {
        $stmt_u = $db->prepare("SELECT name, email, phone FROM users WHERE id = ?");
        $stmt_u->execute([$user_id]);
        $user_info = $stmt_u->fetch() ?: ['name' => 'Valued Client', 'email' => $_SESSION['user_email'] ?? ''];

        $formatted_total = number_format($total_required_amount, 2) . ' ETB';
        $formatted_deposit = number_format($hold_deposit, 2) . ' ETB';
        $formatted_admin = number_format($admin_fee, 2) . ' ETB';

        // Email to Client
        if (!empty($user_info['email'])) {
            $client_subject = "Reservation Confirmation [{$reservation_code}] - {$property['title']}";
            $client_body = "
                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e0e0e0; border-radius: 8px;'>
                    <h2 style='color: #c8a96e; margin-top: 0;'>Hawassa Luxury Real Estate</h2>
                    <h3 style='color: #222;'>Reservation Confirmation</h3>
                    <p>Dear " . htmlspecialchars($user_info['name']) . ",</p>
                    <p>Thank you for placing a reservation hold on <strong>" . htmlspecialchars($property['title']) . "</strong>.</p>
                    <table style='width: 100%; border-collapse: collapse; margin: 20px 0;'>
                        <tr style='border-bottom: 1px solid #eee;'><td style='padding: 8px 0;'><strong>Reservation Code:</strong></td><td>{$reservation_code}</td></tr>
                        <tr style='border-bottom: 1px solid #eee;'><td style='padding: 8px 0;'><strong>Status:</strong></td><td>" . ucfirst(str_replace('_', ' ', $reservation_status)) . "</td></tr>
                        <tr style='border-bottom: 1px solid #eee;'><td style='padding: 8px 0;'><strong>Intended Date:</strong></td><td>" . htmlspecialchars($reservation_date) . "</td></tr>
                        <tr style='border-bottom: 1px solid #eee;'><td style='padding: 8px 0;'><strong>Payment Method:</strong></td><td>" . htmlspecialchars($payment_method) . "</td></tr>
                        <tr style='border-bottom: 1px solid #eee;'><td style='padding: 8px 0;'><strong>Transaction Ref:</strong></td><td>" . htmlspecialchars($transaction_reference) . "</td></tr>
                        <tr style='border-bottom: 1px solid #eee;'><td style='padding: 8px 0;'><strong>Hold Deposit (2%):</strong></td><td>{$formatted_deposit}</td></tr>
                        <tr style='border-bottom: 1px solid #eee;'><td style='padding: 8px 0;'><strong>Administrative Fee:</strong></td><td>{$formatted_admin}</td></tr>
                        <tr style='border-bottom: 2px solid #c8a96e;'><td style='padding: 8px 0; font-size: 1.1em;'><strong>Total Amount:</strong></td><td style='font-size: 1.1em; color: #c8a96e; font-weight: bold;'>{$formatted_total}</td></tr>
                    </table>
                    <p><strong>Next Steps:</strong> " . ($reservation_status === 'pending_verification' 
                        ? 'Our executive desk is reviewing your bank deposit slip. Verification will be finalized within 48 hours.' 
                        : 'Your reservation is active. Our sales concierge will contact you to coordinate legal agreement signing.') . "</p>
                    <p style='color: #888; font-size: 0.85em; margin-top: 30px;'>Hawassa Luxury Real Estate PLC &bull; Hawassa, Ethiopia</p>
                </div>
            ";
            @send_mail($user_info['email'], $client_subject, $client_body);
        }

        // Email to Admin
        if (defined('ADMIN_EMAIL') && ADMIN_EMAIL) {
            $admin_subject = "🔔 New Reservation [{$reservation_code}] - " . htmlspecialchars($property['title']);
            $admin_body = "
                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e0e0e0; border-radius: 8px;'>
                    <h2 style='color: #c8a96e;'>New Property Reservation Logged</h2>
                    <p>A new reservation hold has been submitted on the portal.</p>
                    <ul>
                        <li><strong>Property:</strong> " . htmlspecialchars($property['title']) . " (ID: {$property['id']})</li>
                        <li><strong>Client:</strong> " . htmlspecialchars($user_info['name']) . " (" . htmlspecialchars($user_info['email']) . ")</li>
                        <li><strong>Status:</strong> " . htmlspecialchars($reservation_status) . "</li>
                        <li><strong>Total Paid:</strong> {$formatted_total}</li>
                        <li><strong>Method:</strong> " . htmlspecialchars($payment_method) . "</li>
                        <li><strong>Reference:</strong> " . htmlspecialchars($transaction_reference) . "</li>
                        <li><strong>Slip Uploaded:</strong> " . ($deposit_slip_url ? 'Yes' : 'No') . "</li>
                        <li><strong>Expires At:</strong> {$expires_at}</li>
                    </ul>
                    <p><a href='" . SITE_URL . "/admin/reservations.php' style='background: #c8a96e; color: #fff; padding: 10px 20px; text-decoration: none; border-radius: 4px; display: inline-block;'>Review in Admin Desk</a></p>
                </div>
            ";
            @send_mail(ADMIN_EMAIL, $admin_subject, $admin_body);
        }
    } catch (Exception $mailEx) {
        // Mail failure should not block transaction completion
    }

    // 15. Send JSON Response
    echo json_encode([
        'success' => true,
        'message' => ($reservation_status === 'pending_verification') 
            ? 'Deposit submitted successfully! Our accounting desk is verifying your bank slip.'
            : 'Property reserved successfully! Your booking confirmation has been issued.',
        'reservation_id' => $reservation_id,
        'reservation_code' => $reservation_code,
        'status' => $reservation_status,
        'property_title' => $property['title'],
        'property_slug' => $property['slug'],
        'reservation_date' => $reservation_date,
        'amount' => $total_required_amount,
        'hold_amount' => $hold_deposit,
        'admin_fee' => $admin_fee,
        'currency' => 'ETB',
        'payment_method' => $payment_method,
        'bank_name' => $bank_name,
        'reference' => $transaction_reference,
        'deposit_slip_url' => $deposit_slip_url,
        'expires_at' => $expires_at,
        'date' => date('M d, Y H:i')
    ]);

} catch (Exception $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    echo json_encode([
        'success' => false,
        'error' => 'An unexpected error occurred while processing reservation: ' . $e->getMessage()
    ]);
}
