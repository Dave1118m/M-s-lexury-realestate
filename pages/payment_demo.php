<?php
/**
 * Hawassa Luxury Real Estate - Interactive Reservation & Payment Portal
 * Complete Multi-Gateway Support: Chapa, Official Ethiopian Bank Escrows (CBE, Awash, Dashen), Telebirr & Cards
 */
require_once '../includes/header.php';

if (!is_logged_in()) {
    redirect('login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
}

$property_id = $_GET['property_id'] ?? null;
if (!$property_id) {
    echo '<section style="padding:6rem 0; text-align:center; min-height:50vh;">
            <div class="container">
                <h2 style="font-family:\'Playfair Display\', serif; font-size:2rem; color:var(--color-black);">Property ID Missing</h2>
                <p style="margin-top:1rem;"><a href="search.php" class="btn btn-gold">Browse Properties</a></p>
            </div>
          </section>';
    require_once '../includes/footer.php';
    exit;
}

$property = get_property_by_id($property_id);
if (!$property) {
    echo '<section style="padding:6rem 0; text-align:center; min-height:50vh;">
            <div class="container">
                <h2 style="font-family:\'Playfair Display\', serif; font-size:2rem; color:var(--color-black);">Property Not Found</h2>
                <p style="margin-top:1rem;"><a href="search.php" class="btn btn-gold">Browse Properties</a></p>
            </div>
          </section>';
    require_once '../includes/footer.php';
    exit;
}

if ($property['status'] !== 'active') {
    echo '<section style="padding:6rem 0; text-align:center; min-height:50vh;">
            <div class="container">
                <h2 style="font-family:\'Playfair Display\', serif; font-size:2rem; color:#dc3545;">🔒 Property Not Available for Reservation</h2>
                <p style="color:var(--color-gray-500); margin:1rem 0 2rem;">This luxury property is currently <strong>' . htmlspecialchars(ucfirst($property['status'])) . '</strong>.</p>
                <p><a href="property.php?slug=' . urlencode($property['slug']) . '" class="btn btn-outline">Go to Property Details</a></p>
            </div>
          </section>';
    require_once '../includes/footer.php';
    exit;
}

// Server financial calculations
$price = (float)$property['price'];
$hold_rate = defined('RESERVATION_HOLD_PERCENT') ? RESERVATION_HOLD_PERCENT : 0.02;
$admin_fee = defined('RESERVATION_ADMIN_FEE') ? (float)RESERVATION_ADMIN_FEE : 7500.00;
$reservation_fee = round($price * $hold_rate, 2);
$total_due = round($reservation_fee + $admin_fee, 2);

// Escrow account constants
$cbe_acc = defined('ESCROW_ACCOUNT_NUMBER') ? ESCROW_ACCOUNT_NUMBER : '1000123456789';
$escrow_name = defined('ESCROW_ACCOUNT_NAME') ? ESCROW_ACCOUNT_NAME : 'Hawassa Luxury Real Estate PLC';
$escrow_swift = defined('ESCROW_SWIFT_CODE') ? ESCROW_SWIFT_CODE : 'CBETETAA';
$awash_acc = defined('ESCROW_AWASH_ACCOUNT') ? ESCROW_AWASH_ACCOUNT : '01320876543210';
$dashen_acc = defined('ESCROW_DASHEN_ACCOUNT') ? ESCROW_DASHEN_ACCOUNT : '5098765432100';
$telebirr_merchant = defined('ESCROW_TELEBIRR_MERCHANT') ? ESCROW_TELEBIRR_MERCHANT : '1000123456';
?>

<style>
/* Checkout Layout Styles */
.checkout-wrapper {
    display: grid;
    grid-template-columns: 1fr 1.25fr;
    gap: 3rem;
    padding: 3rem 0;
    align-items: start;
}

@media (max-width: 991px) {
    .checkout-wrapper {
        grid-template-columns: 1fr;
        gap: 2rem;
    }
}

.checkout-panel {
    background: var(--color-white);
    border: 1px solid var(--color-gray-200);
    border-radius: 12px;
    padding: 2.5rem;
    box-shadow: var(--shadow-lg);
}

[data-theme="dark"] .checkout-panel {
    background: rgba(30, 30, 30, 0.6);
    border-color: rgba(200, 169, 110, 0.15);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
}

/* Tab Selector */
.payment-tabs {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
    border-bottom: 2px solid var(--color-gray-200);
    margin-bottom: 2rem;
    padding-bottom: 0.5rem;
}

[data-theme="dark"] .payment-tabs {
    border-bottom-color: rgba(255, 255, 255, 0.1);
}

.payment-tab {
    flex: 1 1 auto;
    background: none;
    border: none;
    padding: 0.75rem 1rem;
    font-family: var(--font-body);
    font-weight: 600;
    font-size: 0.85rem;
    color: var(--color-gray-500);
    cursor: pointer;
    border-radius: var(--radius-sm);
    transition: all 0.3s ease;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    text-align: center;
}

.payment-tab.active {
    color: var(--color-gold);
    background: rgba(200, 169, 110, 0.12);
}

.payment-tab:hover:not(.active) {
    color: var(--color-gold);
    background: rgba(200, 169, 110, 0.04);
}

/* Inputs & Forms */
.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1.5rem;
}

.form-group {
    margin-bottom: 1.5rem;
}

.form-group.full-width {
    grid-column: span 2;
}

.form-group label {
    display: block;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    margin-bottom: 0.5rem;
    color: var(--color-gray-700);
}

[data-theme="dark"] .form-group label {
    color: var(--color-gray-300);
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 0.85rem 1rem;
    border: 1px solid var(--color-gray-300);
    border-radius: var(--radius-sm);
    font-family: var(--font-body);
    font-size: 0.95rem;
    background: var(--color-white);
    color: var(--color-gray-900);
    transition: border-color 0.3s ease;
}

[data-theme="dark"] .form-group input,
[data-theme="dark"] .form-group select {
    background: rgba(255, 255, 255, 0.05);
    border-color: rgba(255, 255, 255, 0.2);
    color: #fff;
}

.form-group input:focus,
.form-group select:focus {
    border-color: var(--color-gold);
    outline: none;
}

/* Bank Escrow Box */
.escrow-box {
    background: rgba(200, 169, 110, 0.06);
    border: 1px solid rgba(200, 169, 110, 0.25);
    border-radius: 8px;
    padding: 1.25rem 1.5rem;
    margin-bottom: 1.5rem;
    font-size: 0.9rem;
}

.escrow-title {
    color: var(--color-gold);
    font-size: 0.95rem;
    font-weight: 700;
    text-transform: uppercase;
    margin-bottom: 0.75rem;
    letter-spacing: 0.05em;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.escrow-item {
    display: flex;
    justify-content: space-between;
    margin-bottom: 0.4rem;
    font-size: 0.88rem;
}

.escrow-item:last-child {
    margin-bottom: 0;
}

/* File Upload Zone */
.upload-zone {
    border: 2px dashed var(--color-gray-300);
    border-radius: 8px;
    padding: 1.5rem;
    text-align: center;
    background: var(--color-cream);
    cursor: pointer;
    transition: all 0.3s ease;
    position: relative;
}

[data-theme="dark"] .upload-zone {
    background: rgba(255, 255, 255, 0.02);
    border-color: rgba(255, 255, 255, 0.2);
}

.upload-zone:hover, .upload-zone.dragover {
    border-color: var(--color-gold);
    background: rgba(200, 169, 110, 0.08);
}

.preview-box {
    display: none;
    margin-top: 1rem;
    padding: 0.75rem;
    background: #fff;
    border: 1px solid var(--color-gray-200);
    border-radius: 6px;
    align-items: center;
    gap: 1rem;
}

[data-theme="dark"] .preview-box {
    background: rgba(40, 40, 40, 0.8);
    border-color: rgba(255, 255, 255, 0.1);
}

.preview-thumb {
    width: 60px;
    height: 60px;
    border-radius: 4px;
    object-fit: cover;
}

/* Virtual Credit Card Container */
.card-container {
    perspective: 1000px;
    width: 320px;
    height: 190px;
    margin: 0 auto 2rem;
}

.credit-card-preview {
    width: 100%;
    height: 100%;
    position: relative;
    transform-style: preserve-3d;
    transition: transform 0.8s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}

.credit-card-preview.flipped {
    transform: rotateY(180deg);
}

.card-face {
    position: absolute;
    width: 100%;
    height: 100%;
    backface-visibility: hidden;
    border-radius: 12px;
    padding: 1.5rem;
    color: #fff;
    font-family: 'Share Tech Mono', monospace, sans-serif;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.25);
    background: linear-gradient(135deg, #1e1b15 0%, #302619 50%, #15120e 100%);
    border: 1px solid rgba(200, 169, 110, 0.3);
}

.card-face-back {
    transform: rotateY(180deg);
    padding: 1.5rem 0;
}

.card-chip {
    width: 40px;
    height: 30px;
    background: linear-gradient(135deg, #c8a96e 0%, #a8884e 100%);
    border-radius: 4px;
    border: 1px solid rgba(255, 255, 255, 0.2);
}

.card-number-label {
    font-size: 1.2rem;
    letter-spacing: 0.12em;
    text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.6);
    margin-top: 1rem;
}

.card-bottom {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
}

.card-name-label {
    text-transform: uppercase;
    font-size: 0.8rem;
    letter-spacing: 0.05em;
    max-width: 190px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.card-expiry-label {
    font-size: 0.8rem;
}

.card-stripe {
    background: #000;
    height: 40px;
    width: 100%;
    margin-top: 0.5rem;
}

.card-signature-area {
    margin: 1rem 1.5rem 0;
    display: flex;
    justify-content: flex-end;
    align-items: center;
    background: #fff;
    height: 35px;
    border-radius: 3px;
    padding-right: 0.5rem;
}

.card-cvv-label {
    color: #000;
    font-weight: bold;
    font-size: 0.95rem;
    letter-spacing: 0.05em;
}

/* Overlay Loading */
.overlay-loading {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.85);
    z-index: 9999;
    align-items: center;
    justify-content: center;
    color: #fff;
    flex-direction: column;
}

.loading-spinner-wrapper {
    text-align: center;
    max-width: 450px;
    padding: 2rem;
}

.spinner-outer {
    position: relative;
    width: 80px;
    height: 80px;
    margin: 0 auto 2rem;
    border: 3px solid rgba(200, 169, 110, 0.1);
    border-top-color: var(--color-gold);
    border-radius: 50%;
    animation: loadingSpinner 1s linear infinite;
}

@keyframes loadingSpinner {
    to { transform: rotate(360deg); }
}

.loading-steps {
    list-style: none;
    padding: 0;
    margin-top: 1.5rem;
    font-size: 0.95rem;
    line-height: 2;
}

.loading-steps li {
    opacity: 0.3;
    transition: opacity 0.5s ease, color 0.5s ease;
}

.loading-steps li.active {
    opacity: 1;
    color: var(--color-gold);
    font-weight: 500;
}

.loading-steps li.done {
    opacity: 0.8;
    color: #28a745;
}

/* Success Card */
.success-card {
    display: none;
    max-width: 700px;
    margin: 3rem auto;
    text-align: center;
    background: #fff;
    border: 1px solid var(--color-gray-200);
    border-radius: 12px;
    padding: 3rem;
    box-shadow: var(--shadow-xl);
}

[data-theme="dark"] .success-card {
    background: rgba(30, 30, 30, 0.8);
    border-color: rgba(200, 169, 110, 0.2);
    backdrop-filter: blur(10px);
}

.success-badge {
    width: 70px;
    height: 70px;
    background: rgba(40, 167, 69, 0.1);
    color: #28a745;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2.25rem;
    margin: 0 auto 1.5rem;
    border: 2px solid #28a745;
}

.receipt-box {
    background: var(--color-cream);
    border: 1px dashed var(--color-gray-300);
    border-radius: 8px;
    padding: 1.5rem;
    margin: 2rem 0;
    text-align: left;
}

[data-theme="dark"] .receipt-box {
    background: rgba(255, 255, 255, 0.03);
    border-color: rgba(255, 255, 255, 0.15);
}

.receipt-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 0.75rem;
    font-size: 0.9rem;
}

.receipt-row:last-child {
    margin-bottom: 0;
    padding-top: 0.75rem;
    border-top: 1px solid var(--color-gray-300);
    font-weight: bold;
}
</style>

<div class="container">
    <div id="checkoutPortal" class="checkout-wrapper">
        
        <!-- Left: Summary Panel -->
        <div class="checkout-panel">
            <h3 style="font-family:'Playfair Display', serif; font-size:1.75rem; margin-bottom:1.5rem;">Reservation Summary</h3>
            <div style="border-radius:8px; overflow:hidden; margin-bottom:1.5rem; position:relative; height:180px;">
                <img src="../api/image.php?id=<?php echo $property['id']; ?>&size=large" alt="<?php echo htmlspecialchars($property['title']); ?>" style="width:100%; height:100%; object-fit:cover;">
                <span class="property-badge" style="position:absolute; top:0.75rem; left:0.75rem; background:var(--color-black);"><?php echo htmlspecialchars(ucfirst($property['type'])); ?></span>
            </div>
            
            <h4 style="font-size:1.15rem; margin-bottom:0.25rem; font-family:'Playfair Display', serif;"><?php echo htmlspecialchars($property['title']); ?></h4>
            <p style="color:var(--color-gray-500); font-size:0.85rem; margin-bottom:1.5rem;"><?php echo htmlspecialchars($property['address'] . ', ' . $property['city']); ?></p>
            
            <div style="border-top:1px solid var(--color-gray-200); padding-top:1rem; margin-top:1rem;">
                <div style="display:flex; justify-content:space-between; margin-bottom:0.75rem;">
                    <span>Property Value:</span>
                    <strong><?php echo format_price($price); ?></strong>
                </div>
                <div style="display:flex; justify-content:space-between; margin-bottom:0.75rem; color:var(--color-gold);">
                    <span>Hold Deposit (2%):</span>
                    <strong><?php echo format_price($reservation_fee); ?></strong>
                </div>
                <div style="display:flex; justify-content:space-between; margin-bottom:0.75rem; color:var(--color-gray-500); font-size:0.85rem;">
                    <span>Escrow Processing Fee:</span>
                    <span><?php echo format_price($admin_fee); ?></span>
                </div>
                <div style="display:flex; justify-content:space-between; margin-top:1rem; padding-top:1rem; border-top:1px solid var(--color-gray-200); font-size:1.2rem; font-family:'Playfair Display', serif;">
                    <span>Total Deposit Due:</span>
                    <strong style="color:var(--color-gold);"><?php echo format_price($total_due); ?></strong>
                </div>
            </div>
            
            <div style="margin-top:2rem; padding:1rem; background:rgba(200, 169, 110, 0.05); border:1px solid rgba(200, 169, 110, 0.2); border-radius:6px; font-size:0.8rem; color:var(--color-gray-600); display:flex; gap:0.75rem; align-items:flex-start;">
                <span style="font-size:1.2rem;">🛡️</span>
                <span><strong>48-Hour Reservation Guarantee:</strong> Upon deposit submission, this property is locked under pending status for 48 hours while documents and bank transfers are finalized.</span>
            </div>
        </div>

        <!-- Right: Payment Portal Form -->
        <div class="checkout-panel">
            <div class="payment-tabs">
                <button type="button" class="payment-tab active" data-target="cbePanel">🏛️ CBE Bank</button>
                <button type="button" class="payment-tab" data-target="privateBankPanel">🏦 Awash / Dashen</button>
                <button type="button" class="payment-tab" data-target="chapaPanel">⚡ Chapa Pay</button>
                <button type="button" class="payment-tab" data-target="telePanel">📱 Telebirr</button>
                <button type="button" class="payment-tab" data-target="cardPanel">💳 Card</button>
            </div>

            <!-- Form Panels Container -->
            <form id="paymentForm" autocomplete="off" enctype="multipart/form-data">
                <input type="hidden" name="property_id" value="<?php echo $property['id']; ?>">
                <input type="hidden" id="selectedMethod" name="payment_method" value="Bank Wire / CBE">
                <input type="hidden" id="selectedBank" name="bank_name" value="<?php echo htmlspecialchars($escrow_name); ?>">

                <!-- Reservation Date -->
                <div class="form-group full-width">
                    <label for="reservationDate">Intended Reservation Date *</label>
                    <input type="date" id="reservationDate" name="reservation_date" required 
                           min="<?php echo date('Y-m-d'); ?>" 
                           value="<?php echo date('Y-m-d'); ?>">
                    <small style="display: block; margin-top: 0.35rem; color: var(--color-gray-500); font-size: 0.8rem;">Select the effective date for the hold agreement.</small>
                </div>

                <!-- 1. CBE Panel -->
                <div id="cbePanel" class="tab-panel">
                    <div class="escrow-box">
                        <div class="escrow-title">🏛️ Commercial Bank of Ethiopia (CBE) Official Escrow</div>
                        <div class="escrow-item"><span>Beneficiary:</span> <strong><?php echo htmlspecialchars($escrow_name); ?></strong></div>
                        <div class="escrow-item"><span>Account Number:</span> <strong style="font-size:1.05rem; letter-spacing:0.05em; color:var(--color-gold);"><?php echo htmlspecialchars($cbe_acc); ?></strong></div>
                        <div class="escrow-item"><span>Branch / SWIFT:</span> <span><?php echo htmlspecialchars($escrow_swift); ?> &bull; Main Branch</span></div>
                    </div>
                    <div class="form-group">
                        <label for="cbeRef">CBE Transaction / FT Reference ID *</label>
                        <input type="text" id="cbeRef" name="transaction_reference" placeholder="e.g. FT26145XYZ7" style="text-transform:uppercase;">
                    </div>
                    <div class="form-group">
                        <label>Upload CBE Deposit Slip / Mobile Screenshot (Optional but speeds up verification)</label>
                        <div class="upload-zone" id="cbeUploadZone">
                            <input type="file" id="cbeSlipInput" name="deposit_slip" accept="image/*,application/pdf" style="display:none;">
                            <div id="cbeUploadPrompt">
                                <span style="font-size:2rem; display:block; margin-bottom:0.5rem;">📄</span>
                                <strong>Click to browse</strong> or drag & drop bank transfer slip<br>
                                <small style="color:var(--color-gray-500);">Supported: JPG, PNG, WEBP, PDF (Max 10MB)</small>
                            </div>
                            <div class="preview-box" id="cbePreviewBox">
                                <img src="" alt="Slip Preview" class="preview-thumb" id="cbeThumb">
                                <div style="text-align:left; flex:1;">
                                    <strong id="cbeFileName" style="font-size:0.85rem; display:block; word-break:break-all;"></strong>
                                    <small id="cbeFileSize" style="color:var(--color-gray-500);"></small>
                                </div>
                                <button type="button" class="btn btn-outline" style="padding:0.25rem 0.5rem; font-size:0.75rem;" id="cbeRemoveSlip">✕</button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. Awash / Dashen Private Bank Panel -->
                <div id="privateBankPanel" class="tab-panel" style="display:none;">
                    <div class="form-group">
                        <label for="privateBankSelect">Select Commercial Bank *</label>
                        <select id="privateBankSelect">
                            <option value="Awash Bank">Awash Bank (Escrow: <?php echo htmlspecialchars($awash_acc); ?>)</option>
                            <option value="Dashen Bank">Dashen Bank (Escrow: <?php echo htmlspecialchars($dashen_acc); ?>)</option>
                        </select>
                    </div>
                    <div class="escrow-box">
                        <div class="escrow-title" id="privateEscrowTitle">🏦 Awash Bank Official Escrow</div>
                        <div class="escrow-item"><span>Beneficiary:</span> <strong><?php echo htmlspecialchars($escrow_name); ?></strong></div>
                        <div class="escrow-item"><span>Account Number:</span> <strong id="privateEscrowAcc" style="font-size:1.05rem; letter-spacing:0.05em; color:var(--color-gold);"><?php echo htmlspecialchars($awash_acc); ?></strong></div>
                    </div>
                    <div class="form-group">
                        <label for="privateRef">Bank Transaction Reference ID *</label>
                        <input type="text" id="privateRef" placeholder="e.g. AW26098124 or DSH9871" style="text-transform:uppercase;">
                    </div>
                    <div class="form-group">
                        <label>Upload Deposit Slip / Transfer Confirmation</label>
                        <div class="upload-zone" id="privateUploadZone">
                            <input type="file" id="privateSlipInput" accept="image/*,application/pdf" style="display:none;">
                            <div id="privateUploadPrompt">
                                <span style="font-size:2rem; display:block; margin-bottom:0.5rem;">📄</span>
                                <strong>Click to browse</strong> transfer slip (JPG, PNG, PDF)
                            </div>
                            <div class="preview-box" id="privatePreviewBox">
                                <img src="" alt="Slip Preview" class="preview-thumb" id="privateThumb">
                                <div style="text-align:left; flex:1;">
                                    <strong id="privateFileName" style="font-size:0.85rem; display:block; word-break:break-all;"></strong>
                                    <small id="privateFileSize" style="color:var(--color-gray-500);"></small>
                                </div>
                                <button type="button" class="btn btn-outline" style="padding:0.25rem 0.5rem; font-size:0.75rem;" id="privateRemoveSlip">✕</button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3. Chapa Online Checkout Panel -->
                <div id="chapaPanel" class="tab-panel" style="display:none;">
                    <div style="text-align:center; padding:1.5rem; background:rgba(200, 169, 110, 0.05); border:1px solid rgba(200, 169, 110, 0.25); border-radius:8px; margin-bottom:1.5rem;">
                        <span style="font-size:2.5rem; display:block; margin-bottom:0.5rem;">⚡</span>
                        <h4 style="font-family:'Playfair Display', serif; font-size:1.25rem; margin-bottom:0.5rem;">Chapa Instant Digital Gateway</h4>
                        <p style="font-size:0.85rem; color:var(--color-gray-500); max-width:380px; margin:0 auto 1rem;">
                            Pay directly via Telebirr, CBEBirr, AwashBirr, or Ethiopian/International debit cards with instant automated hold verification.
                        </p>
                        <div style="display:flex; justify-content:center; gap:0.5rem; flex-wrap:wrap; font-size:0.8rem; font-weight:600; color:var(--color-gray-600);">
                            <span style="background:#fff; border:1px solid #ddd; padding:0.25rem 0.5rem; border-radius:4px;">Telebirr</span>
                            <span style="background:#fff; border:1px solid #ddd; padding:0.25rem 0.5rem; border-radius:4px;">CBEBirr</span>
                            <span style="background:#fff; border:1px solid #ddd; padding:0.25rem 0.5rem; border-radius:4px;">AwashBirr</span>
                            <span style="background:#fff; border:1px solid #ddd; padding:0.25rem 0.5rem; border-radius:4px;">Visa / Mastercard</span>
                        </div>
                    </div>
                    <button type="button" id="btnInitiateChapa" class="btn btn-gold" style="width:100%; padding:1rem; font-size:1rem; text-transform:uppercase; font-weight:600;">
                        Proceed to Chapa Secure Checkout (<?php echo format_price($total_due); ?>)
                    </button>
                </div>

                <!-- 4. Telebirr Direct Merchant Panel -->
                <div id="telePanel" class="tab-panel" style="display:none;">
                    <div class="escrow-box">
                        <div class="escrow-title">📱 Telebirr Official Merchant Till</div>
                        <div class="escrow-item"><span>Merchant Name:</span> <strong><?php echo htmlspecialchars($escrow_name); ?></strong></div>
                        <div class="escrow-item"><span>Merchant / Till Code:</span> <strong style="font-size:1.1rem; color:var(--color-gold);"><?php echo htmlspecialchars($telebirr_merchant); ?></strong></div>
                        <div class="escrow-item"><span>USSD Quick Pay:</span> <span>*127*<?php echo htmlspecialchars($telebirr_merchant); ?>*<?php echo round($total_due); ?>#</span></div>
                    </div>
                    <div class="form-group">
                        <label for="teleRef">Telebirr Transaction Reference ID *</label>
                        <input type="text" id="teleRef" placeholder="e.g. TB26895123" style="text-transform:uppercase;">
                    </div>
                    <div class="form-group">
                        <label for="teleMobile">Your Telebirr Account Mobile Number</label>
                        <input type="tel" id="teleMobile" placeholder="Enter mobile number">
                    </div>
                </div>

                <!-- 5. Card Panel -->
                <div id="cardPanel" class="tab-panel" style="display:none;">
                    <div class="card-container">
                        <div id="cardPreview" class="credit-card-preview">
                            <div class="card-face">
                                <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                                    <div class="card-chip"></div>
                                    <span style="font-family:'Playfair Display', serif; font-style:italic; font-weight:bold; font-size:1rem; color:var(--color-gold);">HAWASSA</span>
                                </div>
                                <div id="cardNumLabel" class="card-number-label">•••• •••• •••• ••••</div>
                                <div class="card-bottom">
                                    <div>
                                        <div style="font-size:0.5rem; text-transform:uppercase; color:rgba(255,255,255,0.4); margin-bottom:0.15rem;">Cardholder</div>
                                        <div id="cardNameLabel" class="card-name-label">YOUR NAME</div>
                                    </div>
                                    <div style="text-align:right;">
                                        <div style="font-size:0.5rem; text-transform:uppercase; color:rgba(255,255,255,0.4); margin-bottom:0.15rem;">Expires</div>
                                        <div id="cardExpiryLabel" class="card-expiry-label">MM/YY</div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-face card-face-back">
                                <div class="card-stripe"></div>
                                <div>
                                    <div style="font-size:0.5rem; text-transform:uppercase; color:rgba(255,255,255,0.4); margin-bottom:0.15rem; margin-right:1.5rem; text-align:right;">CVV</div>
                                    <div class="card-signature-area">
                                        <div id="cardCvvLabel" class="card-cvv-label">•••</div>
                                    </div>
                                </div>
                                <div style="padding:0 1.5rem; text-align:right; font-size:0.6rem; color:rgba(255,255,255,0.4); font-family:sans-serif;">Hawassa Escrow Protection</div>
                            </div>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group full-width">
                            <label for="ccName">Cardholder Name</label>
                            <input type="text" id="ccName" placeholder="JOHN DOE">
                        </div>
                        <div class="form-group full-width">
                            <label for="ccNum">Card Number</label>
                            <input type="text" id="ccNum" placeholder="4111 2222 3333 4444" maxlength="19">
                        </div>
                        <div class="form-group">
                            <label for="ccExpiry">Expiration Date</label>
                            <input type="text" id="ccExpiry" placeholder="MM/YY" maxlength="5">
                        </div>
                        <div class="form-group">
                            <label for="ccCvv">CVV / CVC</label>
                            <input type="text" id="ccCvv" placeholder="123" maxlength="4">
                        </div>
                    </div>
                </div>

                <!-- Submit Button (Hidden on Chapa panel which has its own button) -->
                <button type="submit" id="submitPaymentBtn" class="btn btn-gold" style="width:100%; padding:1rem; font-size:1rem; font-weight:600; letter-spacing:0.05em; text-transform:uppercase; margin-top:1.5rem;">
                    Confirm & Submit Deposit (<?php echo format_price($total_due); ?>)
                </button>
            </form>
        </div>
    </div>

    <!-- Success Confirmation Interface -->
    <div id="successPortal" class="success-card">
        <div class="success-badge">✓</div>
        <h2 id="successTitle" style="font-family:'Playfair Display', serif; font-size:2.25rem; color:#28a745; margin-bottom:0.5rem;">Reservation Logged!</h2>
        <p id="successSubtitle" style="color:var(--color-gray-500); font-size:1.05rem;">The property has been placed under temporary hold in your name.</p>
        
        <!-- Receipt -->
        <div class="receipt-box">
            <h4 style="font-family:'Playfair Display', serif; font-size:1.15rem; margin-bottom:1.25rem; border-bottom:1px solid rgba(0,0,0,0.1); padding-bottom:0.5rem; color:var(--color-gold);">Official Reservation Hold Voucher</h4>
            
            <div class="receipt-row">
                <span>Reservation Reference:</span>
                <span id="rCode" style="font-weight:600; font-family:monospace; font-size:1.1rem; color:var(--color-gold);">HW-RES-000001</span>
            </div>
            <div class="receipt-row">
                <span>Property:</span>
                <span id="rProperty" style="max-width:320px; text-align:right; font-weight:600;">-</span>
            </div>
            <div class="receipt-row">
                <span>Reservation Status:</span>
                <span id="rStatus" style="font-weight:600; text-transform:uppercase;">-</span>
            </div>
            <div class="receipt-row">
                <span>Hold Period:</span>
                <span id="rExpires">48 Hours (Verification Pending)</span>
            </div>
            <div class="receipt-row">
                <span>Payment Method:</span>
                <span id="rMethod">-</span>
            </div>
            <div class="receipt-row">
                <span>Transaction Ref:</span>
                <span id="rReference" style="font-family:monospace;">-</span>
            </div>
            <div class="receipt-row">
                <span>Total Hold Amount:</span>
                <span id="rAmount" style="color:var(--color-gold); font-size:1.15rem; font-weight:bold;">-</span>
            </div>
        </div>

        <div style="background:rgba(200,169,110,0.06); border:1px solid rgba(200,169,110,0.25); border-radius:8px; padding:1.25rem; margin-bottom:2rem; text-align:left; font-size:0.85rem; line-height:1.6;">
            <strong style="color:var(--color-gold); display:block; margin-bottom:0.25rem;">Next Steps & Formal Agreement</strong>
            Our sales concierge has received your reservation. You may immediately inspect or print your legal Reservation Hold Agreement below.
        </div>

        <div style="display:flex; justify-content:center; gap:1.5rem; flex-wrap:wrap;">
            <a id="btnViewReceipt" href="receipt.php" class="btn btn-gold" style="padding:0.85rem 1.75rem;">📄 View & Print Official Agreement</a>
            <a href="dashboard.php" class="btn btn-outline" style="padding:0.85rem 1.75rem;">👤 Go to My Dashboard</a>
        </div>
    </div>
</div>

<!-- Loading Overlay -->
<div id="loadingOverlay" class="overlay-loading">
    <div class="loading-spinner-wrapper">
        <div class="spinner-outer"></div>
        <h3 id="loadingTitle" style="font-family:'Playfair Display', serif; font-size:1.6rem; color:var(--color-gold); margin-bottom:0.5rem;">Securing Reservation Hold</h3>
        <p id="loadingSubtitle" style="color:var(--color-gray-300); font-size:0.9rem;">Encrypting bank transaction & locking property...</p>
        
        <ul class="loading-steps">
            <li id="step1" class="active">● Connecting to escrow verification desk...</li>
            <li id="step2">● Validating transaction reference & bank slip...</li>
            <li id="step3">● Registering reservation and placing hold...</li>
            <li id="step4">● Issuing legal reservation voucher...</li>
        </ul>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const tabs = document.querySelectorAll('.payment-tab');
    const panels = document.querySelectorAll('.tab-panel');
    const methodInput = document.getElementById('selectedMethod');
    const bankInput = document.getElementById('selectedBank');
    const submitBtn = document.getElementById('submitPaymentBtn');

    // Escrow Accounts Mapping
    const awashAcc = '<?php echo $awash_acc; ?>';
    const dashenAcc = '<?php echo $dashen_acc; ?>';

    // 1. Tab Switching
    tabs.forEach(tab => {
        tab.addEventListener('click', function() {
            tabs.forEach(t => t.classList.remove('active'));
            panels.forEach(p => p.style.display = 'none');

            this.classList.add('active');
            const targetId = this.getAttribute('data-target');
            document.getElementById(targetId).style.display = 'block';

            if (targetId === 'cbePanel') {
                methodInput.value = 'Bank Wire / CBE';
                bankInput.value = 'Commercial Bank of Ethiopia';
                submitBtn.style.display = 'block';
            } else if (targetId === 'privateBankPanel') {
                const sel = document.getElementById('privateBankSelect').value;
                methodInput.value = 'Bank Wire / ' + sel;
                bankInput.value = sel;
                submitBtn.style.display = 'block';
            } else if (targetId === 'chapaPanel') {
                methodInput.value = 'Chapa Online';
                bankInput.value = 'Chapa Gateway';
                submitBtn.style.display = 'none'; // Chapa has its own action button
            } else if (targetId === 'telePanel') {
                methodInput.value = 'Telebirr Mobile';
                bankInput.value = 'Telebirr';
                submitBtn.style.display = 'block';
            } else if (targetId === 'cardPanel') {
                methodInput.value = 'Credit/Debit Card';
                bankInput.value = 'Direct Card';
                submitBtn.style.display = 'block';
            }
        });
    });

    // 2. Private Bank Selector
    const privateBankSelect = document.getElementById('privateBankSelect');
    if (privateBankSelect) {
        privateBankSelect.addEventListener('change', function() {
            const val = this.value;
            const title = document.getElementById('privateEscrowTitle');
            const acc = document.getElementById('privateEscrowAcc');
            if (val === 'Dashen Bank') {
                title.textContent = '🏦 Dashen Bank Official Escrow';
                acc.textContent = dashenAcc;
            } else {
                title.textContent = '🏦 Awash Bank Official Escrow';
                acc.textContent = awashAcc;
            }
            methodInput.value = 'Bank Wire / ' + val;
            bankInput.value = val;
        });
    }

    // 3. File Upload & Preview Handlers
    function setupFileUploader(zoneId, inputId, promptId, previewId, thumbId, nameId, sizeId, removeId) {
        const zone = document.getElementById(zoneId);
        const input = document.getElementById(inputId);
        const prompt = document.getElementById(promptId);
        const preview = document.getElementById(previewId);
        const thumb = document.getElementById(thumbId);
        const nameEl = document.getElementById(nameId);
        const sizeEl = document.getElementById(sizeId);
        const removeBtn = document.getElementById(removeId);

        if (!zone || !input) return;

        zone.addEventListener('click', (e) => {
            if (e.target !== removeBtn) input.click();
        });

        zone.addEventListener('dragover', (e) => {
            e.preventDefault();
            zone.classList.add('dragover');
        });

        zone.addEventListener('dragleave', () => zone.classList.remove('dragover'));

        zone.addEventListener('drop', (e) => {
            e.preventDefault();
            zone.classList.remove('dragover');
            if (e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                input.files = e.dataTransfer.files;
                handleFile(input.files[0]);
            }
        });

        input.addEventListener('change', () => {
            if (input.files && input.files[0]) {
                handleFile(input.files[0]);
            }
        });

        removeBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            input.value = '';
            preview.style.display = 'none';
            prompt.style.display = 'block';
        });

        function handleFile(file) {
            nameEl.textContent = file.name;
            sizeEl.textContent = (file.size / (1024 * 1024)).toFixed(2) + ' MB';

            if (file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = (e) => {
                    thumb.src = e.target.result;
                    thumb.style.display = 'block';
                };
                reader.readAsDataURL(file);
            } else {
                thumb.src = 'data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" width="60" height="60" fill="%23c8a96e" viewBox="0 0 16 16"><path d="M14 14V4.5L9.5 0H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2zM9.5 3A1.5 1.5 0 0 0 11 4.5h2V14a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1h5.5v2z"/></svg>';
            }

            prompt.style.display = 'none';
            preview.style.display = 'flex';
        }
    }

    setupFileUploader('cbeUploadZone', 'cbeSlipInput', 'cbeUploadPrompt', 'cbePreviewBox', 'cbeThumb', 'cbeFileName', 'cbeFileSize', 'cbeRemoveSlip');
    setupFileUploader('privateUploadZone', 'privateSlipInput', 'privateUploadPrompt', 'privatePreviewBox', 'privateThumb', 'privateFileName', 'privateFileSize', 'privateRemoveSlip');

    // 4. Card Flip & Formatting
    const cardPreview = document.getElementById('cardPreview');
    const ccCvv = document.getElementById('ccCvv');
    const ccName = document.getElementById('ccName');
    const ccNum = document.getElementById('ccNum');
    const ccExpiry = document.getElementById('ccExpiry');

    if (ccCvv && cardPreview) {
        ccCvv.addEventListener('focus', () => cardPreview.classList.add('flipped'));
        ccCvv.addEventListener('blur', () => cardPreview.classList.remove('flipped'));

        ccName.addEventListener('input', (e) => {
            document.getElementById('cardNameLabel').textContent = e.target.value.trim() ? e.target.value.toUpperCase() : 'YOUR NAME';
        });

        ccNum.addEventListener('input', (e) => {
            let val = e.target.value.replace(/\s+/g, '').replace(/[^0-9]/gi, '');
            let formatted = '';
            for (let i = 0; i < val.length; i++) {
                if (i > 0 && i % 4 === 0) formatted += ' ';
                formatted += val[i];
            }
            e.target.value = formatted;
            document.getElementById('cardNumLabel').textContent = formatted || '•••• •••• •••• ••••';
        });

        ccExpiry.addEventListener('input', (e) => {
            let val = e.target.value.replace(/\s+/g, '').replace(/[^0-9]/gi, '');
            if (val.length > 2) val = val.substr(0, 2) + '/' + val.substr(2, 2);
            e.target.value = val;
            document.getElementById('cardExpiryLabel').textContent = val || 'MM/YY';
        });

        ccCvv.addEventListener('input', (e) => {
            let val = e.target.value.replace(/\s+/g, '').replace(/[^0-9]/gi, '');
            e.target.value = val;
            document.getElementById('cardCvvLabel').textContent = val || '•••';
        });
    }

    // 5. Chapa Direct Button
    const btnInitiateChapa = document.getElementById('btnInitiateChapa');
    if (btnInitiateChapa) {
        btnInitiateChapa.addEventListener('click', function() {
            const resDate = document.getElementById('reservationDate').value;
            if (!resDate) {
                alert('Please select an intended reservation date.');
                return;
            }

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const loadingOverlay = document.getElementById('loadingOverlay');
            loadingOverlay.style.display = 'flex';

            fetch('../api/initiate_chapa.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken
                },
                body: JSON.stringify({
                    property_id: '<?php echo $property['id']; ?>',
                    reservation_date: resDate
                })
            })
            .then(res => res.json())
            .then(data => {
                loadingOverlay.style.display = 'none';
                if (data.success && data.checkout_url) {
                    window.location.href = data.checkout_url;
                } else {
                    alert('Chapa initialization failed: ' + (data.error || 'Unknown error'));
                }
            })
            .catch(err => {
                loadingOverlay.style.display = 'none';
                alert('Connection error connecting to Chapa gateway.');
                console.error(err);
            });
        });
    }

    // 6. Form Submission (CBE, Awash/Dashen, Telebirr, Card)
    const paymentForm = document.getElementById('paymentForm');
    const loadingOverlay = document.getElementById('loadingOverlay');

    paymentForm.addEventListener('submit', function(e) {
        e.preventDefault();

        const method = methodInput.value;
        const formData = new FormData();
        formData.append('property_id', '<?php echo $property['id']; ?>');
        formData.append('payment_method', method);
        formData.append('bank_name', bankInput.value);
        formData.append('reservation_date', document.getElementById('reservationDate').value);

        let refVal = '';
        if (method.includes('CBE')) {
            refVal = document.getElementById('cbeRef').value.trim();
            const slipFile = document.getElementById('cbeSlipInput').files[0];
            if (slipFile) formData.append('deposit_slip', slipFile);
        } else if (method.includes('Awash') || method.includes('Dashen')) {
            refVal = document.getElementById('privateRef').value.trim();
            const slipFile = document.getElementById('privateSlipInput').files[0];
            if (slipFile) formData.append('deposit_slip', slipFile);
        } else if (method.includes('Telebirr')) {
            refVal = document.getElementById('teleRef').value.trim();
        } else if (method.includes('Card')) {
            refVal = 'CC-' + Math.floor(Math.random() * 899999 + 100000);
        }

        if (!refVal && !method.includes('Card')) {
            alert('Please enter your transaction reference ID.');
            return;
        }

        formData.append('transaction_reference', refVal);

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        // Show animation
        loadingOverlay.style.display = 'flex';
        resetLoadingSteps();

        setTimeout(() => {
            setStepActive('step1', false, true);
            setStepActive('step2', true);

            fetch('../api/process_payment.php', {
                method: 'POST',
                headers: {
                    'X-CSRF-Token': csrfToken
                },
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    setStepActive('step2', false, true);
                    setStepActive('step3', true);

                    setTimeout(() => {
                        setStepActive('step3', false, true);
                        setStepActive('step4', true);

                        setTimeout(() => {
                            setStepActive('step4', false, true);
                            loadingOverlay.style.display = 'none';

                            // Populate success card
                            document.getElementById('rCode').textContent = data.reservation_code;
                            document.getElementById('rProperty').textContent = data.property_title;
                            document.getElementById('rStatus').textContent = data.status === 'pending_verification' 
                                ? '⏳ Pending Bank Verification' 
                                : '✓ Active Reservation';
                            document.getElementById('rMethod').textContent = data.payment_method;
                            document.getElementById('rReference').textContent = data.reference;
                            document.getElementById('rAmount').textContent = Number(data.amount).toLocaleString('en-US', { minimumFractionDigits: 2 }) + ' ' + data.currency;

                            if (data.expires_at) {
                                document.getElementById('rExpires').textContent = 'Hold valid until ' + new Date(data.expires_at).toLocaleString();
                            }

                            document.getElementById('btnViewReceipt').href = 'receipt.php?id=' + data.reservation_id;

                            // Switch screens
                            document.getElementById('checkoutPortal').style.display = 'none';
                            document.getElementById('successPortal').style.display = 'block';
                            window.scrollTo({ top: 0, behavior: 'smooth' });

                        }, 800);
                    }, 800);
                } else {
                    loadingOverlay.style.display = 'none';
                    alert('Reservation error: ' + (data.error || 'Failed to submit'));
                }
            })
            .catch(err => {
                loadingOverlay.style.display = 'none';
                alert('A network connection error occurred while submitting.');
                console.error(err);
            });
        }, 800);
    });

    function setStepActive(id, isActive, isDone = false) {
        const el = document.getElementById(id);
        if (!el) return;
        if (isActive) el.classList.add('active');
        else el.classList.remove('active');
        if (isDone) {
            el.classList.add('done');
            el.innerHTML = el.innerHTML.replace('●', '✓');
        }
    }

    function resetLoadingSteps() {
        ['step1', 'step2', 'step3', 'step4'].forEach(id => {
            const el = document.getElementById(id);
            if (el) {
                el.classList.remove('active', 'done');
                el.innerHTML = el.innerHTML.replace('✓', '●');
            }
        });
        document.getElementById('step1').classList.add('active');
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>
