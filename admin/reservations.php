<?php
/**
 * Hawassa Luxury Real Estate - Admin Reservations & Escrow Verification Desk
 * Verification, slip preview, approval/rejection pipeline & audit trail
 */
require_once '../includes/header.php';

if (!is_logged_in() || !is_admin()) {
    redirect('../pages/login.php');
}

$db = db();
$admin_id = (int)$_SESSION['user_id'];
$success_msg = '';
$error_msg = '';

// Run automatic expiration cleanup first
expire_stale_reservations();

// -------------------------------------------------------------
// POST Actions: Approve, Reject, Cancel, Mark Sold
// -------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $action = $_POST['action'] ?? '';
    $reservation_id = (int)($_POST['reservation_id'] ?? 0);
    $admin_notes = trim($_POST['admin_notes'] ?? '');

    if ($reservation_id <= 0) {
        $error_msg = 'Invalid reservation ID specified.';
    } else {
        // Fetch reservation and property details
        $stmt = $db->prepare("
            SELECT r.*, p.title as property_title, p.id as property_id, u.name as user_name, u.email as user_email 
            FROM reservations r
            JOIN properties p ON r.property_id = p.id
            JOIN users u ON r.user_id = u.id
            WHERE r.id = ?
        ");
        $stmt->execute([$reservation_id]);
        $res = $stmt->fetch();

        if (!$res) {
            $error_msg = 'Reservation record not found.';
        } else {
            try {
                if ($action === 'approve') {
                    $db->beginTransaction();

                    $stmt_app = $db->prepare("
                        UPDATE reservations 
                        SET status = 'active', 
                            verified_at = NOW(), 
                            verified_by = ?, 
                            admin_notes = CONCAT(IFNULL(admin_notes, ''), '\n[Approved by Admin ID ', ?, ' on ', NOW(), ']: ', ?)
                        WHERE id = ?
                    ");
                    $stmt_app->execute([$admin_id, $admin_id, $admin_notes ?: 'Escrow deposit verified and approved', $reservation_id]);

                    // Update payment status to success
                    $stmt_pay = $db->prepare("UPDATE payments SET status = 'success' WHERE reservation_id = ?");
                    $stmt_pay->execute([$reservation_id]);

                    // Property stays pending
                    $db->prepare("UPDATE properties SET status = 'pending' WHERE id = ?")->execute([$res['property_id']]);

                    $db->commit();
                    $success_msg = "Reservation #{$reservation_id} for '{$res['property_title']}' has been verified and approved!";

                    // Send approval email
                    if (!empty($res['user_email'])) {
                        $sub = "Reservation Approved [HW-RES-" . str_pad($reservation_id, 6, '0', STR_PAD_LEFT) . "] - " . $res['property_title'];
                        $body = "<p>Dear " . htmlspecialchars($res['user_name']) . ",</p><p>Your escrow deposit for <strong>" . htmlspecialchars($res['property_title']) . "</strong> has been verified and officially approved.</p><p>Our concierge will reach out to schedule deed transfer and contract signing.</p>";
                        @send_mail($res['user_email'], $sub, $body);
                    }

                } elseif ($action === 'reject') {
                    $db->beginTransaction();

                    $stmt_rej = $db->prepare("
                        UPDATE reservations 
                        SET status = 'rejected', 
                            verified_at = NOW(), 
                            verified_by = ?, 
                            admin_notes = CONCAT(IFNULL(admin_notes, ''), '\n[Rejected by Admin ID ', ?, ' on ', NOW(), ']: ', ?)
                        WHERE id = ?
                    ");
                    $stmt_rej->execute([$admin_id, $admin_id, $admin_notes ?: 'Bank slip could not be verified with issuing bank', $reservation_id]);

                    // Update payment status
                    $db->prepare("UPDATE payments SET status = 'rejected' WHERE reservation_id = ?")->execute([$reservation_id]);

                    // RELEASE PROPERTY BACK TO ACTIVE MARKET
                    $db->prepare("UPDATE properties SET status = 'active' WHERE id = ?")->execute([$res['property_id']]);

                    $db->commit();
                    $success_msg = "Reservation #{$reservation_id} was rejected, and '{$res['property_title']}' has been returned to the active market.";

                    // Send rejection email
                    if (!empty($res['user_email'])) {
                        $sub = "Reservation Status Update [HW-RES-" . str_pad($reservation_id, 6, '0', STR_PAD_LEFT) . "]";
                        $body = "<p>Dear " . htmlspecialchars($res['user_name']) . ",</p><p>We regret to inform you that your reservation hold for <strong>" . htmlspecialchars($res['property_title']) . "</strong> could not be verified.</p><p><strong>Reason:</strong> " . htmlspecialchars($admin_notes ?: 'Deposit slip verification failed.') . "</p><p>Please contact our accounting desk if you require assistance.</p>";
                        @send_mail($res['user_email'], $sub, $body);
                    }

                } elseif ($action === 'finalize_sale') {
                    $db->beginTransaction();

                    $db->prepare("UPDATE reservations SET status = 'completed' WHERE id = ?")->execute([$reservation_id]);
                    $db->prepare("UPDATE properties SET status = 'sold' WHERE id = ?")->execute([$res['property_id']]);

                    $db->commit();
                    $success_msg = "Property '{$res['property_title']}' successfully marked as SOLD!";

                } elseif ($action === 'cancel') {
                    $db->beginTransaction();

                    $db->prepare("UPDATE reservations SET status = 'cancelled' WHERE id = ?")->execute([$reservation_id]);
                    $db->prepare("UPDATE properties SET status = 'active' WHERE id = ?")->execute([$res['property_id']]);

                    $db->commit();
                    $success_msg = "Reservation #{$reservation_id} cancelled and property released to active inventory.";
                }
            } catch (Exception $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                $error_msg = "Database error: " . $e->getMessage();
            }
        }
    }
}

// -------------------------------------------------------------
// Fetch Reservation Lists
// -------------------------------------------------------------
// 1. Pending Verification
$stmt = $db->prepare("
    SELECT r.*, p.title, p.slug, p.price, p.status as property_status, 
           u.name as user_name, u.email as user_email, u.phone as user_phone,
           TIMESTAMPDIFF(HOUR, NOW(), r.expires_at) as hours_left
    FROM reservations r 
    JOIN properties p ON r.property_id = p.id 
    JOIN users u ON r.user_id = u.id 
    WHERE r.status = 'pending_verification'
    ORDER BY r.created_at ASC
");
$stmt->execute();
$pending_reservations = $stmt->fetchAll();

// 2. Active Approved Reservations
$stmt = $db->prepare("
    SELECT r.*, p.title, p.slug, p.price, p.status as property_status, 
           u.name as user_name, u.email as user_email, u.phone as user_phone,
           admin_u.name as verifier_name
    FROM reservations r 
    JOIN properties p ON r.property_id = p.id 
    JOIN users u ON r.user_id = u.id 
    LEFT JOIN users admin_u ON r.verified_by = admin_u.id
    WHERE r.status = 'active'
    ORDER BY r.created_at DESC
");
$stmt->execute();
$active_reservations = $stmt->fetchAll();

// 3. Completed / Sold
$stmt = $db->prepare("
    SELECT r.*, p.title, p.slug, p.price, 
           u.name as user_name, u.email as user_email
    FROM reservations r 
    JOIN properties p ON r.property_id = p.id 
    JOIN users u ON r.user_id = u.id 
    WHERE r.status = 'completed'
    ORDER BY r.updated_at DESC
    LIMIT 15
");
$stmt->execute();
$completed_reservations = $stmt->fetchAll();

// 4. Cancelled / Rejected
$stmt = $db->prepare("
    SELECT r.*, p.title, p.slug, p.price, 
           u.name as user_name, u.email as user_email
    FROM reservations r 
    JOIN properties p ON r.property_id = p.id 
    JOIN users u ON r.user_id = u.id 
    WHERE r.status IN ('cancelled', 'rejected')
    ORDER BY r.updated_at DESC
    LIMIT 15
");
$stmt->execute();
$archived_reservations = $stmt->fetchAll();

// Stats
$stmt = $db->query("SELECT status, COUNT(*) as count FROM properties GROUP BY status");
$property_summary = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
?>

<section style="padding: 2.5rem 0; min-height: 100vh; background: var(--color-cream);">
    <div class="container">
        
        <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-family: 'Playfair Display', serif; font-size: 2.4rem; margin-bottom: 0.5rem;">📊 Reservations & Escrow Desk</h1>
                <p style="color: var(--color-gray-500); margin: 0;">Verify bank wire transfer slips, manage 48-hour escrow holds, and finalize property sales.</p>
            </div>
            <div>
                <a href="../pages/search.php" class="btn btn-outline" style="padding: 0.6rem 1.25rem;">🔍 Browse Properties</a>
                <a href="dashboard.php" class="btn btn-gold" style="padding: 0.6rem 1.25rem;">Admin Overview</a>
            </div>
        </div>

        <?php if ($success_msg): ?>
            <div style="background: #d4edda; border-left: 4px solid #28a745; color: #155724; padding: 1rem 1.5rem; border-radius: 4px; margin-bottom: 2rem;">
                <strong>✓ Success:</strong> <?php echo htmlspecialchars($success_msg); ?>
            </div>
        <?php endif; ?>

        <?php if ($error_msg): ?>
            <div style="background: #f8d7da; border-left: 4px solid #dc3545; color: #721c24; padding: 1rem 1.5rem; border-radius: 4px; margin-bottom: 2rem;">
                <strong>✕ Error:</strong> <?php echo htmlspecialchars($error_msg); ?>
            </div>
        <?php endif; ?>

        <!-- Summary Metric Cards -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.5rem; margin-bottom: 2.5rem;">
            <div style="background: white; border-radius: 8px; padding: 1.5rem; border-left: 4px solid #ffc107; box-shadow: var(--shadow-sm);">
                <h3 style="color: #b78103; font-size: 0.85rem; text-transform: uppercase; margin-bottom: 0.5rem;">Pending Bank Review</h3>
                <p style="font-size: 2.2rem; font-weight: bold; margin: 0; color: #222;"><?php echo count($pending_reservations); ?></p>
                <small style="color: var(--color-gray-500);">Slips awaiting audit</small>
            </div>

            <div style="background: white; border-radius: 8px; padding: 1.5rem; border-left: 4px solid var(--color-gold); box-shadow: var(--shadow-sm);">
                <h3 style="color: var(--color-gold); font-size: 0.85rem; text-transform: uppercase; margin-bottom: 0.5rem;">Active Verified Holds</h3>
                <p style="font-size: 2.2rem; font-weight: bold; margin: 0; color: #222;"><?php echo count($active_reservations); ?></p>
                <small style="color: var(--color-gray-500);">Contract pending</small>
            </div>

            <div style="background: white; border-radius: 8px; padding: 1.5rem; border-left: 4px solid #28a745; box-shadow: var(--shadow-sm);">
                <h3 style="color: #28a745; font-size: 0.85rem; text-transform: uppercase; margin-bottom: 0.5rem;">Finalized Sales</h3>
                <p style="font-size: 2.2rem; font-weight: bold; margin: 0; color: #222;"><?php echo $property_summary['sold'] ?? count($completed_reservations); ?></p>
                <small style="color: var(--color-gray-500);">Completed acquisitions</small>
            </div>

            <div style="background: white; border-radius: 8px; padding: 1.5rem; border-left: 4px solid #6c757d; box-shadow: var(--shadow-sm);">
                <h3 style="color: #6c757d; font-size: 0.85rem; text-transform: uppercase; margin-bottom: 0.5rem;">Available Properties</h3>
                <p style="font-size: 2.2rem; font-weight: bold; margin: 0; color: #222;"><?php echo $property_summary['active'] ?? 0; ?></p>
                <small style="color: var(--color-gray-500);">Open on market</small>
            </div>
        </div>

        <!-- 1. PENDING VERIFICATION SECTION -->
        <div style="background: white; border-radius: 8px; padding: 2rem; margin-bottom: 2.5rem; box-shadow: var(--shadow-sm); border-top: 4px solid #ffc107;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.5rem; flex-wrap:wrap; gap:1rem;">
                <h2 style="font-family:'Playfair Display', serif; font-size:1.6rem; margin:0; display:flex; align-items:center; gap:0.5rem;">
                    ⏳ Bank Slips Awaiting Verification 
                    <span style="background:#ffc107; color:#000; font-size:0.8rem; font-family:sans-serif; padding:0.2rem 0.6rem; border-radius:12px; font-weight:bold;"><?php echo count($pending_reservations); ?></span>
                </h2>
                <small style="color:var(--color-gray-500);">Requires audit within 48-hour reservation window</small>
            </div>

            <?php if (!empty($pending_reservations)): ?>
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr style="background: var(--color-cream); border-bottom: 2px solid var(--color-gray-300); text-align: left; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.05em;">
                                <th style="padding: 1rem;">Property</th>
                                <th style="padding: 1rem;">Client Info</th>
                                <th style="padding: 1rem;">Bank / Method</th>
                                <th style="padding: 1rem;">Reference ID</th>
                                <th style="padding: 1rem;">Hold Deposit</th>
                                <th style="padding: 1rem;">Deposit Slip</th>
                                <th style="padding: 1rem;">Time Remaining</th>
                                <th style="padding: 1rem; text-align: right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pending_reservations as $res): ?>
                                <tr style="border-bottom: 1px solid var(--color-gray-200); font-size: 0.9rem;">
                                    <td style="padding: 1rem;">
                                        <strong><a href="../pages/property.php?slug=<?php echo urlencode($res['slug']); ?>" target="_blank" style="color:var(--color-black); text-decoration:underline;"><?php echo htmlspecialchars($res['title']); ?></a></strong><br>
                                        <small style="color: var(--color-gray-500);">ID: #<?php echo $res['property_id']; ?> &bull; HW-RES-<?php echo str_pad($res['id'], 6, '0', STR_PAD_LEFT); ?></small>
                                    </td>
                                    <td style="padding: 1rem;">
                                        <strong><?php echo htmlspecialchars($res['user_name']); ?></strong><br>
                                        <small style="color: var(--color-gray-500);"><?php echo htmlspecialchars($res['user_email']); ?></small><br>
                                        <small style="color: var(--color-gray-600);"><?php echo htmlspecialchars($res['user_phone'] ?: 'No phone'); ?></small>
                                    </td>
                                    <td style="padding: 1rem;">
                                        <span style="font-weight: 600;"><?php echo htmlspecialchars($res['bank_name'] ?: $res['payment_method']); ?></span><br>
                                        <small style="color: var(--color-gray-500);"><?php echo htmlspecialchars($res['payment_method']); ?></small>
                                    </td>
                                    <td style="padding: 1rem;">
                                        <code style="background: rgba(200,169,110,0.1); padding: 0.2rem 0.5rem; border-radius: 4px; font-weight: bold; color: var(--color-gold); font-size: 0.85rem;">
                                            <?php echo htmlspecialchars($res['transaction_reference']); ?>
                                        </code>
                                    </td>
                                    <td style="padding: 1rem; font-weight: bold; color: var(--color-gold);">
                                        <?php echo number_format((float)$res['hold_amount'], 2); ?> ETB
                                    </td>
                                    <td style="padding: 1rem;">
                                        <?php if (!empty($res['deposit_slip_url'])): ?>
                                            <button type="button" class="btn btn-outline btn-view-slip" 
                                                    data-slip="../<?php echo htmlspecialchars($res['deposit_slip_url']); ?>"
                                                    data-ref="<?php echo htmlspecialchars($res['transaction_reference']); ?>"
                                                    data-bank="<?php echo htmlspecialchars($res['bank_name']); ?>"
                                                    style="padding: 0.35rem 0.75rem; font-size: 0.8rem;">
                                                🔍 View Slip
                                            </button>
                                        <?php else: ?>
                                            <span style="color: var(--color-gray-500); font-size: 0.85rem;">No slip file</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="padding: 1rem;">
                                        <?php 
                                        $hrs = (int)$res['hours_left'];
                                        if ($hrs <= 0): ?>
                                            <span style="color: #dc3545; font-weight: bold;">Expired</span>
                                        <?php elseif ($hrs <= 12): ?>
                                            <span style="color: #dc3545; font-weight: bold;">🔥 <?php echo $hrs; ?>h left</span>
                                        <?php else: ?>
                                            <span style="color: #856404; font-weight: 600;">⏳ <?php echo $hrs; ?>h left</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="padding: 1rem; text-align: right; white-space: nowrap;">
                                        <button type="button" class="btn btn-gold btn-action-modal" 
                                                data-action="approve" 
                                                data-id="<?php echo $res['id']; ?>" 
                                                data-title="<?php echo htmlspecialchars($res['title']); ?>"
                                                data-user="<?php echo htmlspecialchars($res['user_name']); ?>"
                                                style="padding: 0.4rem 0.75rem; font-size: 0.8rem; margin-right: 0.25rem;">
                                            ✓ Approve
                                        </button>
                                        <button type="button" class="btn btn-outline btn-action-modal" 
                                                data-action="reject" 
                                                data-id="<?php echo $res['id']; ?>" 
                                                data-title="<?php echo htmlspecialchars($res['title']); ?>"
                                                data-user="<?php echo htmlspecialchars($res['user_name']); ?>"
                                                style="padding: 0.4rem 0.75rem; font-size: 0.8rem; border-color: #dc3545; color: #dc3545;">
                                            ✕ Reject
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 2.5rem; color: var(--color-gray-500);">
                    <span style="font-size: 2rem; display: block; margin-bottom: 0.5rem;">🎉</span>
                    All bank wire transfers and deposit slips have been audited. No pending verifications!
                </div>
            <?php endif; ?>
        </div>

        <!-- 2. ACTIVE VERIFIED RESERVATIONS SECTION -->
        <div style="background: white; border-radius: 8px; padding: 2rem; margin-bottom: 2.5rem; box-shadow: var(--shadow-sm); border-top: 4px solid var(--color-gold);">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.5rem; flex-wrap:wrap; gap:1rem;">
                <h2 style="font-family:'Playfair Display', serif; font-size:1.6rem; margin:0;">
                    🔒 Active Verified Reservations (<?php echo count($active_reservations); ?>)
                </h2>
                <small style="color:var(--color-gray-500);">Properties locked pending contract closing</small>
            </div>

            <?php if (!empty($active_reservations)): ?>
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr style="background: var(--color-cream); border-bottom: 2px solid var(--color-gray-300); text-align: left; font-size: 0.85rem; text-transform: uppercase;">
                                <th style="padding: 1rem;">Reservation Code</th>
                                <th style="padding: 1rem;">Property</th>
                                <th style="padding: 1rem;">Client</th>
                                <th style="padding: 1rem;">Hold Deposit</th>
                                <th style="padding: 1rem;">Payment Method</th>
                                <th style="padding: 1rem;">Verified By</th>
                                <th style="padding: 1rem; text-align: right;">Contract Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($active_reservations as $res): ?>
                                <tr style="border-bottom: 1px solid var(--color-gray-200); font-size: 0.9rem;">
                                    <td style="padding: 1rem;">
                                        <strong>HW-RES-<?php echo str_pad($res['id'], 6, '0', STR_PAD_LEFT); ?></strong><br>
                                        <small style="color: var(--color-gray-500);"><?php echo date('M d, Y', strtotime($res['created_at'])); ?></small>
                                    </td>
                                    <td style="padding: 1rem;">
                                        <strong><a href="../pages/property.php?slug=<?php echo urlencode($res['slug']); ?>" target="_blank" style="color:var(--color-black);"><?php echo htmlspecialchars($res['title']); ?></a></strong><br>
                                        <small style="color: var(--color-gray-500);">Value: <?php echo format_price($res['price']); ?></small>
                                    </td>
                                    <td style="padding: 1rem;">
                                        <?php echo htmlspecialchars($res['user_name']); ?><br>
                                        <small style="color: var(--color-gray-500);"><?php echo htmlspecialchars($res['user_email']); ?></small>
                                    </td>
                                    <td style="padding: 1rem; font-weight: bold; color: var(--color-gold);">
                                        <?php echo number_format((float)$res['hold_amount'], 2); ?> ETB
                                    </td>
                                    <td style="padding: 1rem;">
                                        <?php echo htmlspecialchars($res['payment_method']); ?><br>
                                        <code style="font-size: 0.75rem; color: var(--color-gray-600);"><?php echo htmlspecialchars($res['transaction_reference']); ?></code>
                                    </td>
                                    <td style="padding: 1rem;">
                                        <span style="color: #28a745; font-weight: 600;">✓ Verified</span><br>
                                        <small style="color: var(--color-gray-500);"><?php echo htmlspecialchars($res['verifier_name'] ?: 'System / Gateway'); ?></small>
                                    </td>
                                    <td style="padding: 1rem; text-align: right; white-space: nowrap;">
                                        <a href="../pages/receipt.php?id=<?php echo $res['id']; ?>" target="_blank" class="btn btn-outline" style="padding: 0.35rem 0.75rem; font-size: 0.8rem; margin-right: 0.25rem;">
                                            📄 Agreement
                                        </a>
                                        <button type="button" class="btn btn-gold btn-action-modal" 
                                                data-action="finalize_sale" 
                                                data-id="<?php echo $res['id']; ?>" 
                                                data-title="<?php echo htmlspecialchars($res['title']); ?>"
                                                data-user="<?php echo htmlspecialchars($res['user_name']); ?>"
                                                style="padding: 0.35rem 0.75rem; font-size: 0.8rem; margin-right: 0.25rem;">
                                            🏁 Mark Sold
                                        </button>
                                        <button type="button" class="btn btn-outline btn-action-modal" 
                                                data-action="cancel" 
                                                data-id="<?php echo $res['id']; ?>" 
                                                data-title="<?php echo htmlspecialchars($res['title']); ?>"
                                                data-user="<?php echo htmlspecialchars($res['user_name']); ?>"
                                                style="padding: 0.35rem 0.75rem; font-size: 0.8rem; border-color: #6c757d; color: #6c757d;">
                                            Release
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p style="color: var(--color-gray-500); text-align: center; padding: 2rem;">No active reservations currently under hold.</p>
            <?php endif; ?>
        </div>

        <!-- 3. COMPLETED & ARCHIVED AUDIT TRAIL -->
        <div style="background: white; border-radius: 8px; padding: 2rem; box-shadow: var(--shadow-sm);">
            <h2 style="font-family:'Playfair Display', serif; font-size:1.6rem; margin-bottom:1.5rem;">📜 Transaction Audit Log</h2>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
                <!-- Completed Sales -->
                <div>
                    <h3 style="font-size: 1.1rem; color: #28a745; margin-bottom: 1rem;">✓ Finalized Sales (Recent 15)</h3>
                    <?php if (!empty($completed_reservations)): ?>
                        <ul style="list-style: none; padding: 0; margin: 0; font-size: 0.85rem; line-height: 1.8;">
                            <?php foreach ($completed_reservations as $c): ?>
                                <li style="border-bottom: 1px solid var(--color-gray-200); padding: 0.5rem 0; display: flex; justify-content: space-between;">
                                    <span><strong><?php echo htmlspecialchars($c['title']); ?></strong> by <?php echo htmlspecialchars($c['user_name']); ?></span>
                                    <span style="color: var(--color-gold); font-weight: bold;"><?php echo number_format((float)$c['hold_amount'], 2); ?> ETB</span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p style="color: var(--color-gray-500); font-size: 0.85rem;">No finalized sales recorded yet.</p>
                    <?php endif; ?>
                </div>

                <!-- Cancelled / Rejected -->
                <div>
                    <h3 style="font-size: 1.1rem; color: #dc3545; margin-bottom: 1rem;">✕ Cancelled / Rejected Holds (Recent 15)</h3>
                    <?php if (!empty($archived_reservations)): ?>
                        <ul style="list-style: none; padding: 0; margin: 0; font-size: 0.85rem; line-height: 1.8;">
                            <?php foreach ($archived_reservations as $a): ?>
                                <li style="border-bottom: 1px solid var(--color-gray-200); padding: 0.5rem 0; display: flex; justify-content: space-between;">
                                    <span><strong><?php echo htmlspecialchars($a['title']); ?></strong> (<?php echo ucfirst($a['status']); ?>)</span>
                                    <span style="color: var(--color-gray-500);"><?php echo date('M d, Y', strtotime($a['updated_at'])); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p style="color: var(--color-gray-500); font-size: 0.85rem;">No cancelled reservations.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div>
</section>

<!-- Slip Preview Modal -->
<div id="slipModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.85); z-index:9999; align-items:center; justify-content:center; padding:1.5rem;">
    <div style="background:#fff; border-radius:8px; max-width:850px; width:100%; max-height:90vh; display:flex; flex-direction:column; overflow:hidden; box-shadow:0 10px 40px rgba(0,0,0,0.5);">
        <div style="padding:1rem 1.5rem; background:var(--color-cream); border-bottom:1px solid var(--color-gray-300); display:flex; justify-content:space-between; align-items:center;">
            <div>
                <strong style="font-family:'Playfair Display', serif; font-size:1.2rem; color:var(--color-gold);">Bank Deposit Slip Audit</strong><br>
                <small id="slipRefLabel" style="color:var(--color-gray-600);"></small>
            </div>
            <button type="button" id="closeSlipModal" style="background:none; border:none; font-size:1.5rem; cursor:pointer; color:var(--color-gray-600);">&times;</button>
        </div>
        <div style="padding:1.5rem; flex:1; overflow-y:auto; text-align:center;" id="slipContentContainer">
            <img id="slipModalImg" src="" alt="Deposit Slip" style="max-width:100%; max-height:70vh; border-radius:4px; box-shadow:0 4px 15px rgba(0,0,0,0.1);">
            <div id="slipPdfContainer" style="display:none; padding:2rem;">
                <p>PDF Deposit Slip Document</p>
                <a id="slipPdfLink" href="" target="_blank" class="btn btn-gold">Download / Open PDF Slip in New Window</a>
            </div>
        </div>
        <div style="padding:1rem 1.5rem; background:var(--color-cream); border-top:1px solid var(--color-gray-300); text-align:right;">
            <button type="button" id="closeSlipModalBtn" class="btn btn-outline" style="padding:0.5rem 1.5rem;">Close</button>
        </div>
    </div>
</div>

<!-- Action Confirmation Modal -->
<div id="actionModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.75); z-index:9999; align-items:center; justify-content:center; padding:1.5rem;">
    <div style="background:#fff; border-radius:8px; max-width:550px; width:100%; padding:2rem; box-shadow:0 10px 40px rgba(0,0,0,0.4);">
        <h3 id="actionModalTitle" style="font-family:'Playfair Display', serif; font-size:1.5rem; margin-top:0; margin-bottom:0.75rem;">Confirm Action</h3>
        <p id="actionModalDesc" style="color:var(--color-gray-600); font-size:0.95rem; margin-bottom:1.5rem;"></p>
        
        <form method="POST" action="reservations.php">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" id="actionInput" value="">
            <input type="hidden" name="reservation_id" id="resIdInput" value="">
            
            <div style="margin-bottom:1.5rem;">
                <label for="adminNotesInput" style="display:block; font-size:0.8rem; font-weight:600; text-transform:uppercase; margin-bottom:0.4rem;">Admin Audit Note / Rejection Reason</label>
                <textarea name="admin_notes" id="adminNotesInput" rows="3" style="width:100%; padding:0.75rem; border:1px solid var(--color-gray-300); border-radius:4px; font-family:sans-serif;" placeholder="Optional notes for record and buyer email notification..."></textarea>
            </div>
            
            <div style="display:flex; justify-content:flex-end; gap:1rem;">
                <button type="button" id="closeActionModalBtn" class="btn btn-outline" style="padding:0.6rem 1.25rem;">Cancel</button>
                <button type="submit" id="actionSubmitBtn" class="btn btn-gold" style="padding:0.6rem 1.5rem;">Confirm</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Slip Preview Modal
    const slipModal = document.getElementById('slipModal');
    const slipModalImg = document.getElementById('slipModalImg');
    const slipPdfContainer = document.getElementById('slipPdfContainer');
    const slipPdfLink = document.getElementById('slipPdfLink');
    const slipRefLabel = document.getElementById('slipRefLabel');

    document.querySelectorAll('.btn-view-slip').forEach(btn => {
        btn.addEventListener('click', function() {
            const url = this.getAttribute('data-slip');
            const ref = this.getAttribute('data-ref');
            const bank = this.getAttribute('data-bank');

            slipRefLabel.textContent = (bank ? bank + ' | ' : '') + 'Reference ID: ' + ref;

            if (url.toLowerCase().endsWith('.pdf')) {
                slipModalImg.style.display = 'none';
                slipPdfContainer.style.display = 'block';
                slipPdfLink.href = url;
            } else {
                slipPdfContainer.style.display = 'none';
                slipModalImg.style.display = 'inline-block';
                slipModalImg.src = url;
            }

            slipModal.style.display = 'flex';
        });
    });

    ['closeSlipModal', 'closeSlipModalBtn'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.addEventListener('click', () => slipModal.style.display = 'none');
    });

    // 2. Action Confirmation Modal
    const actionModal = document.getElementById('actionModal');
    const actionModalTitle = document.getElementById('actionModalTitle');
    const actionModalDesc = document.getElementById('actionModalDesc');
    const actionInput = document.getElementById('actionInput');
    const resIdInput = document.getElementById('resIdInput');
    const actionSubmitBtn = document.getElementById('actionSubmitBtn');

    document.querySelectorAll('.btn-action-modal').forEach(btn => {
        btn.addEventListener('click', function() {
            const action = this.getAttribute('data-action');
            const id = this.getAttribute('data-id');
            const title = this.getAttribute('data-title');
            const user = this.getAttribute('data-user');

            actionInput.value = action;
            resIdInput.value = id;

            if (action === 'approve') {
                actionModalTitle.textContent = 'Approve Bank Verification';
                actionModalDesc.textContent = 'Confirm that hold deposit funds have been successfully received in company escrow for ' + title + ' (Client: ' + user + '). The reservation will become active.';
                actionSubmitBtn.textContent = 'Approve Verification';
                actionSubmitBtn.style.background = '#28a745';
                actionSubmitBtn.style.borderColor = '#28a745';
            } else if (action === 'reject') {
                actionModalTitle.textContent = 'Reject Deposit & Release Property';
                actionModalDesc.textContent = 'Reject the reservation hold for ' + title + '. This will immediately return the property back to the active inventory market for other buyers.';
                actionSubmitBtn.textContent = 'Reject & Release';
                actionSubmitBtn.style.background = '#dc3545';
                actionSubmitBtn.style.borderColor = '#dc3545';
            } else if (action === 'finalize_sale') {
                actionModalTitle.textContent = 'Finalize Property Sale';
                actionModalDesc.textContent = 'Mark ' + title + ' as fully SOLD and close reservation #' + id + '.';
                actionSubmitBtn.textContent = 'Confirm Sale (Sold)';
                actionSubmitBtn.style.background = 'var(--color-gold)';
                actionSubmitBtn.style.borderColor = 'var(--color-gold)';
            } else if (action === 'cancel') {
                actionModalTitle.textContent = 'Cancel Reservation';
                actionModalDesc.textContent = 'Cancel reservation #' + id + ' and restore property status to active.';
                actionSubmitBtn.textContent = 'Cancel Reservation';
                actionSubmitBtn.style.background = '#6c757d';
                actionSubmitBtn.style.borderColor = '#6c757d';
            }

            actionModal.style.display = 'flex';
        });
    });

    document.getElementById('closeActionModalBtn')?.addEventListener('click', () => {
        actionModal.style.display = 'none';
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>
