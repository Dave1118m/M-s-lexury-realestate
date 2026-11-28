<?php
/**
 * Hawassa Luxury Real Estate - Official Escrow Reservation Agreement & Receipt
 * High-end printable agreement, digital verification seal & financial audit breakdown
 */
require_once '../includes/header.php';

if (!is_logged_in()) {
    redirect('login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
}

$db = db();
$current_user_id = (int)$_SESSION['user_id'];
$is_admin = is_admin();

$reservation_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$tx_ref = isset($_GET['tx_ref']) ? trim($_GET['tx_ref']) : '';
$is_simulated = isset($_GET['simulated']) && $_GET['simulated'] == '1';

// If Chapa simulated return, auto-complete simulation if pending
if ($is_simulated && !empty($tx_ref)) {
    $stmt_sim = $db->prepare("
        UPDATE reservations r
        JOIN payments p ON r.id = p.reservation_id
        SET r.status = 'active', 
            p.status = 'success', 
            r.verified_at = NOW(),
            r.expires_at = DATE_ADD(NOW(), INTERVAL 14 DAY)
        WHERE r.transaction_reference = ? AND r.status = 'pending_verification'
    ");
    $stmt_sim->execute([$tx_ref]);
}

// Fetch reservation
if ($reservation_id > 0) {
    $stmt = $db->prepare("
        SELECT r.*, 
               p.title as property_title, p.slug as property_slug, p.price as property_price, 
               p.address, p.city, p.property_type, p.bedrooms, p.bathrooms, p.area_sqft,
               u.name as buyer_name, u.email as buyer_email, u.phone as buyer_phone,
               admin_u.name as verifier_name
        FROM reservations r
        JOIN properties p ON r.property_id = p.id
        JOIN users u ON r.user_id = u.id
        LEFT JOIN users admin_u ON r.verified_by = admin_u.id
        WHERE r.id = ?
    ");
    $stmt->execute([$reservation_id]);
} elseif (!empty($tx_ref)) {
    $stmt = $db->prepare("
        SELECT r.*, 
               p.title as property_title, p.slug as property_slug, p.price as property_price, 
               p.address, p.city, p.property_type, p.bedrooms, p.bathrooms, p.area_sqft,
               u.name as buyer_name, u.email as buyer_email, u.phone as buyer_phone,
               admin_u.name as verifier_name
        FROM reservations r
        JOIN properties p ON r.property_id = p.id
        JOIN users u ON r.user_id = u.id
        LEFT JOIN users admin_u ON r.verified_by = admin_u.id
        WHERE r.transaction_reference = ?
    ");
    $stmt->execute([$tx_ref]);
} else {
    $stmt = null;
}

$reservation = $stmt ? $stmt->fetch() : null;

if (!$reservation) {
    echo '<section style="padding:6rem 0; text-align:center; min-height:50vh;">
            <div class="container">
                <h2 style="font-family:\'Playfair Display\', serif; font-size:2rem; color:var(--color-black);">Reservation Document Not Found</h2>
                <p style="color:var(--color-gray-500); margin:1rem 0 2rem;">No reservation agreement matches the reference provided.</p>
                <p><a href="dashboard.php" class="btn btn-gold">Go to Dashboard</a></p>
            </div>
          </section>';
    require_once '../includes/footer.php';
    exit;
}

// Access Control: Must be owner or admin/agent
if ($reservation['user_id'] != $current_user_id && !$is_admin && !is_agent()) {
    http_response_code(403);
    echo '<section style="padding:6rem 0; text-align:center; min-height:50vh;">
            <div class="container">
                <h2 style="font-family:\'Playfair Display\', serif; font-size:2rem; color:#dc3545;">Access Restricted</h2>
                <p style="color:var(--color-gray-500); margin:1rem 0 2rem;">You do not have authorization to view this private legal agreement.</p>
                <p><a href="dashboard.php" class="btn btn-gold">Return to My Dashboard</a></p>
            </div>
          </section>';
    require_once '../includes/footer.php';
    exit;
}

// Financial numbers
$price = (float)$reservation['property_price'];
$hold_amount = (float)$reservation['hold_amount'];
$admin_fee = defined('RESERVATION_ADMIN_FEE') ? (float)RESERVATION_ADMIN_FEE : 7500.00;
$deposit_portion = max(0, $hold_amount - $admin_fee);
$res_code = 'HW-RES-' . str_pad($reservation['id'], 6, '0', STR_PAD_LEFT);
?>

<style>
/* Printable Luxury Agreement Styles */
.agreement-container {
    max-width: 900px;
    margin: 3rem auto;
    background: #fff;
    border: 1px solid var(--color-gray-300);
    border-radius: 8px;
    padding: 3.5rem 4rem;
    box-shadow: var(--shadow-xl);
    position: relative;
    color: #1a1a1a;
    font-family: var(--font-body);
}

[data-theme="dark"] .agreement-container {
    background: #1c1a17;
    color: #eae5de;
    border-color: rgba(200, 169, 110, 0.3);
}

/* Watermark Seal */
.agreement-watermark {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%) rotate(-30deg);
    font-family: 'Playfair Display', serif;
    font-size: 6rem;
    font-weight: 700;
    color: rgba(200, 169, 110, 0.04);
    letter-spacing: 0.15em;
    pointer-events: none;
    text-transform: uppercase;
    user-select: none;
    white-space: nowrap;
}

.doc-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    border-bottom: 2px solid var(--color-gold);
    padding-bottom: 2rem;
    margin-bottom: 2.5rem;
}

.doc-brand h2 {
    font-family: 'Playfair Display', serif;
    font-size: 1.8rem;
    letter-spacing: 0.05em;
    margin: 0 0 0.25rem;
    color: var(--color-gold);
}

.doc-brand p {
    margin: 0;
    font-size: 0.85rem;
    color: var(--color-gray-500);
    letter-spacing: 0.02em;
}

.doc-meta {
    text-align: right;
    font-size: 0.85rem;
}

.doc-meta strong {
    font-size: 1.15rem;
    font-family: monospace;
    color: var(--color-gold);
    display: block;
    margin-bottom: 0.25rem;
}

.doc-status-badge {
    display: inline-block;
    padding: 0.35rem 0.85rem;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    margin-top: 0.5rem;
}

.status-active {
    background: rgba(40, 167, 69, 0.15);
    color: #28a745;
    border: 1px solid #28a745;
}

.status-pending {
    background: rgba(255, 193, 7, 0.15);
    color: #b78103;
    border: 1px solid #ffc107;
}

.status-completed {
    background: rgba(200, 169, 110, 0.15);
    color: var(--color-gold);
    border: 1px solid var(--color-gold);
}

.agreement-section {
    margin-bottom: 2rem;
}

.agreement-section h3 {
    font-family: 'Playfair Display', serif;
    font-size: 1.15rem;
    color: var(--color-gold);
    text-transform: uppercase;
    letter-spacing: 0.05em;
    margin-bottom: 1rem;
    border-bottom: 1px solid rgba(200, 169, 110, 0.2);
    padding-bottom: 0.4rem;
}

.detail-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1.25rem;
    font-size: 0.9rem;
}

.detail-item {
    display: flex;
    flex-direction: column;
}

.detail-label {
    font-size: 0.75rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--color-gray-500);
    margin-bottom: 0.2rem;
}

.detail-val {
    font-weight: 600;
}

.financial-table {
    width: 100%;
    border-collapse: collapse;
    margin: 1.5rem 0;
    font-size: 0.9rem;
}

.financial-table th, 
.financial-table td {
    padding: 0.75rem 1rem;
    border-bottom: 1px solid var(--color-gray-200);
}

[data-theme="dark"] .financial-table th,
[data-theme="dark"] .financial-table td {
    border-bottom-color: rgba(255, 255, 255, 0.1);
}

.financial-table th {
    background: var(--color-cream);
    text-align: left;
    font-size: 0.8rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

[data-theme="dark"] .financial-table th {
    background: rgba(255, 255, 255, 0.05);
}

.financial-table tr.total-row td {
    border-top: 2px solid var(--color-gold);
    border-bottom: 2px solid var(--color-gold);
    font-size: 1.1rem;
    font-weight: bold;
    color: var(--color-gold);
}

.legal-clause {
    background: rgba(200, 169, 110, 0.04);
    border: 1px solid rgba(200, 169, 110, 0.2);
    border-radius: 6px;
    padding: 1.25rem;
    font-size: 0.8rem;
    line-height: 1.6;
    color: var(--color-gray-600);
}

[data-theme="dark"] .legal-clause {
    color: var(--color-gray-400);
}

.signature-row {
    display: flex;
    justify-content: space-between;
    margin-top: 3rem;
    padding-top: 1.5rem;
    border-top: 1px dashed var(--color-gray-300);
}

.signature-box {
    width: 42%;
    text-align: center;
}

.sig-line {
    border-bottom: 1px solid #000;
    margin-bottom: 0.5rem;
    height: 40px;
}

[data-theme="dark"] .sig-line {
    border-bottom-color: #eae5de;
}

/* Action Controls */
.actions-bar {
    max-width: 900px;
    margin: 0 auto 2rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
}

@media print {
    header, footer, .actions-bar, .theme-toggle, nav {
        display: none !important;
    }
    body {
        background: #fff !important;
        color: #000 !important;
    }
    .agreement-container {
        border: none !important;
        box-shadow: none !important;
        padding: 0 !important;
        margin: 0 !important;
        max-width: 100% !important;
    }
}
</style>

<div class="container">
    
    <!-- Top Action Bar -->
    <div class="actions-bar">
        <div>
            <a href="property.php?slug=<?php echo urlencode($reservation['property_slug']); ?>" class="btn btn-outline" style="padding:0.6rem 1.25rem;">← Back to Property</a>
            <a href="dashboard.php" class="btn btn-outline" style="padding:0.6rem 1.25rem;">👤 My Dashboard</a>
        </div>
        <div>
            <button type="button" onclick="window.print()" class="btn btn-gold" style="padding:0.6rem 1.5rem;">
                🖨️ Print / Download PDF Agreement
            </button>
        </div>
    </div>

    <!-- Official Printable Legal Voucher -->
    <div class="agreement-container">
        
        <div class="agreement-watermark">HAWASSA ESCROW</div>

        <!-- Document Header -->
        <div class="doc-header">
            <div class="doc-brand">
                <h2>HAWASSA LUXURY REAL ESTATE</h2>
                <p>Commercial Bank Escrow &bull; Lake View Boulevard, Hawassa, Ethiopia</p>
                <p>Tel: +251 975 882 554 &bull; Email: legal@hawassarealestate.com</p>
            </div>
            <div class="doc-meta">
                <span style="font-size:0.75rem; text-transform:uppercase; color:var(--color-gray-500); display:block;">Official Escrow Voucher</span>
                <strong><?php echo htmlspecialchars($res_code); ?></strong>
                <span>Date: <?php echo date('M d, Y', strtotime($reservation['created_at'])); ?></span>
                <div>
                    <?php if ($reservation['status'] === 'active'): ?>
                        <span class="doc-status-badge status-active">✓ Active Verified Hold</span>
                    <?php elseif ($reservation['status'] === 'pending_verification'): ?>
                        <span class="doc-status-badge status-pending">⏳ Bank Verification Pending</span>
                    <?php elseif ($reservation['status'] === 'completed'): ?>
                        <span class="doc-status-badge status-completed">🏁 Finalized Sale</span>
                    <?php else: ?>
                        <span class="doc-status-badge" style="background:#f8d7da; color:#721c24;"><?php echo ucfirst($reservation['status']); ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Section 1: Property Specifications -->
        <div class="agreement-section">
            <h3>1. Property Under Reservation</h3>
            <div class="detail-grid">
                <div class="detail-item">
                    <span class="detail-label">Property Title</span>
                    <span class="detail-val"><?php echo htmlspecialchars($reservation['property_title']); ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Location / Address</span>
                    <span class="detail-val"><?php echo htmlspecialchars($reservation['address'] . ', ' . $reservation['city']); ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Property Type & Specifications</span>
                    <span class="detail-val"><?php echo htmlspecialchars(ucfirst($reservation['property_type'] ?: 'Residential')); ?> &bull; <?php echo (int)$reservation['bedrooms']; ?> Beds, <?php echo (int)$reservation['bathrooms']; ?> Baths (<?php echo number_format((int)$reservation['area_sqft']); ?> sqft)</span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Agreed Acquisition Price</span>
                    <span class="detail-val" style="color:var(--color-gold); font-size:1.05rem;"><?php echo format_price($price); ?></span>
                </div>
            </div>
        </div>

        <!-- Section 2: Buyer & Representation -->
        <div class="agreement-section">
            <h3>2. Designated Client / Buyer</h3>
            <div class="detail-grid">
                <div class="detail-item">
                    <span class="detail-label">Full Name</span>
                    <span class="detail-val"><?php echo htmlspecialchars($reservation['buyer_name']); ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Registered Email</span>
                    <span class="detail-val"><?php echo htmlspecialchars($reservation['buyer_email']); ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Contact Phone</span>
                    <span class="detail-val"><?php echo htmlspecialchars($reservation['buyer_phone'] ?: 'Registered Client'); ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Intended Reservation Date</span>
                    <span class="detail-val"><?php echo date('F d, Y', strtotime($reservation['reservation_date'])); ?></span>
                </div>
            </div>
        </div>

        <!-- Section 3: Financial Escrow Breakdown -->
        <div class="agreement-section">
            <h3>3. Financial Escrow Hold Breakdown</h3>
            <table class="financial-table">
                <thead>
                    <tr>
                        <th>Description</th>
                        <th>Reference / Method</th>
                        <th style="text-align:right;">Amount (ETB)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong>Hold Deposit (2%)</strong><br><small style="color:var(--color-gray-500);">Exclusivity lock against third-party bids</small></td>
                        <td><?php echo htmlspecialchars($reservation['bank_name'] ?: $reservation['payment_method']); ?></td>
                        <td style="text-align:right; font-weight:600;"><?php echo number_format($deposit_portion, 2); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Escrow Legal & Administrative Fee</strong><br><small style="color:var(--color-gray-500);">Document processing & verification</small></td>
                        <td>Ref: <?php echo htmlspecialchars($reservation['transaction_reference']); ?></td>
                        <td style="text-align:right; font-weight:600;"><?php echo number_format($admin_fee, 2); ?></td>
                    </tr>
                    <tr class="total-row">
                        <td colspan="2">TOTAL HOLD DEPOSIT RECEIVED / REGISTERED</td>
                        <td style="text-align:right;"><?php echo number_format($hold_amount, 2); ?> ETB</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Section 4: Legal Terms & Exclusivity Clause -->
        <div class="agreement-section">
            <h3>4. Terms of Escrow Exclusivity</h3>
            <div class="legal-clause">
                1. <strong>Exclusive Hold:</strong> The Seller (Hawassa Luxury Real Estate PLC) warrants that upon logging of this deposit, the subject property has been taken off active availability and marked 'Pending'. No other prospective buyer bids shall be accepted during the effective hold window.<br>
                2. <strong>Verification Period:</strong> Bank transfer slips require up to 48 hours for clearing through the designated Ethiopian escrow account. Once cleared, the reservation status is elevated to active.<br>
                3. <strong>Title Transfer & Contract:</strong> The Buyer shall have 14 calendar days from verification to execute formal deed transfer paperwork at our Hawassa executive office or via designated legal counsel.<br>
                4. <strong>Refund Policy:</strong> If the transaction is declined due to Seller title deficiency, 100% of the hold deposit shall be refunded to the Buyer's issuing bank within 3 business days.
            </div>
        </div>

        <!-- Section 5: Official Signatures -->
        <div class="signature-row">
            <div class="signature-box">
                <div class="sig-line">
                    <span style="font-family:'Playfair Display', serif; font-style:italic; color:var(--color-gold); font-size:1.1rem;">Mihrete G.</span>
                </div>
                <strong style="font-size:0.85rem; display:block;">Hawassa Luxury Real Estate PLC</strong>
                <small style="color:var(--color-gray-500);">Authorized Escrow Officer</small>
            </div>
            <div class="signature-box">
                <div class="sig-line">
                    <span style="font-family:sans-serif; font-size:0.85rem; color:var(--color-gray-500); line-height:40px;">Digitally Executed by Client</span>
                </div>
                <strong style="font-size:0.85rem; display:block;"><?php echo htmlspecialchars($reservation['buyer_name']); ?></strong>
                <small style="color:var(--color-gray-500);">Designated Buyer / Hold Custodian</small>
            </div>
        </div>

    </div>

</div>

<?php require_once '../includes/footer.php'; ?>
