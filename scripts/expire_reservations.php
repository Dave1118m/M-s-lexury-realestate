<?php
/**
 * Hawassa Luxury Real Estate - Automated Reservation Expiry Engine
 * CLI / Cron Task: Releases expired holds (> 48 hours without verification)
 * Run command: php scripts/expire_reservations.php [--dry-run]
 */

// CLI only or Admin authentication
if (php_sapi_name() !== 'cli') {
    require_once dirname(__DIR__) . '/includes/bootstrap.php';
    if (!is_logged_in() || !is_admin()) {
        http_response_code(403);
        die("Access denied. CLI or Administrator only.");
    }
} else {
    require_once dirname(__DIR__) . '/includes/bootstrap.php';
}

$is_dry_run = in_array('--dry-run', $argv ?? []);

echo "\n=======================================================\n";
echo " Hawassa Luxury Real Estate - Hold Expiry Engine\n";
echo " Time: " . date('Y-m-d H:i:s T') . "\n";
echo " Mode: " . ($is_dry_run ? "DRY RUN (Simulated)" : "ACTIVE EXECUTION") . "\n";
echo "=======================================================\n\n";

try {
    $db = db();

    // Query expired reservations
    $stmt = $db->query("
        SELECT r.id, r.property_id, r.status, r.expires_at, r.hold_amount, r.payment_method,
               p.title as property_title, u.name as user_name, u.email as user_email
        FROM reservations r
        JOIN properties p ON r.property_id = p.id
        JOIN users u ON r.user_id = u.id
        WHERE r.status IN ('active', 'pending_verification')
          AND r.expires_at IS NOT NULL
          AND r.expires_at < NOW()
    ");
    $expired = $stmt->fetchAll();

    if (empty($expired)) {
        echo "✓ No expired reservations found. All active holds are within their valid window.\n\n";
        exit(0);
    }

    echo "Found " . count($expired) . " expired reservation(s) to process:\n";

    $released_count = 0;

    foreach ($expired as $row) {
        echo sprintf(
            "- [Res #%d] Property: %s | Client: %s | Method: %s | Expired: %s\n",
            $row['id'],
            $row['property_title'],
            $row['user_name'],
            $row['payment_method'],
            $row['expires_at']
        );

        if (!$is_dry_run) {
            $db->beginTransaction();

            // 1. Mark reservation as cancelled
            $stmt_cancel = $db->prepare("
                UPDATE reservations 
                SET status = 'cancelled', 
                    admin_notes = CONCAT(IFNULL(admin_notes, ''), '\n[Auto-Expired: 48h hold window elapsed at ', NOW(), ']')
                WHERE id = ? AND status IN ('active', 'pending_verification')
            ");
            $stmt_cancel->execute([$row['id']]);

            // 2. Release property back to active if no other active reservation exists
            $checkOther = $db->prepare("
                SELECT COUNT(*) FROM reservations 
                WHERE property_id = ? AND status IN ('active', 'pending_verification')
            ");
            $checkOther->execute([$row['property_id']]);
            if ((int)$checkOther->fetchColumn() === 0) {
                $db->prepare("UPDATE properties SET status = 'active' WHERE id = ? AND status = 'pending'")
                   ->execute([$row['property_id']]);
                echo "  -> Property #{$row['property_id']} ('{$row['property_title']}') released back to ACTIVE status.\n";
            }

            $db->commit();
            $released_count++;

            // Optional email notification to user
            if (!empty($row['user_email'])) {
                $sub = "Reservation Expired - " . $row['property_title'];
                $body = "<p>Dear " . htmlspecialchars($row['user_name']) . ",</p><p>Your temporary reservation hold for <strong>" . htmlspecialchars($row['property_title']) . "</strong> has elapsed its holding period and the property has been returned to the active market.</p><p>If you made a transfer that was delayed, please reach out to our concierge immediately with your bank transaction receipt.</p>";
                @send_mail($row['user_email'], $sub, $body);
            }
        }
    }

    echo "\n-------------------------------------------------------\n";
    if ($is_dry_run) {
        echo "Dry run complete. No database records were modified.\n";
    } else {
        echo "Successfully cancelled {$released_count} expired reservation(s) and restored property inventory.\n";
    }
    echo "=======================================================\n\n";

} catch (Exception $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    echo "✕ ERROR: " . $e->getMessage() . "\n\n";
    exit(1);
}
