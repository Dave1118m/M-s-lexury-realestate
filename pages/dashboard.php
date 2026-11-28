<?php
/**
 * Hawassa Luxury Real Estate - User Dashboard & Profile Portal
 */
require_once '../includes/header.php';

if (!is_logged_in()) {
    redirect('login.php');
}

if (is_admin()) {
    redirect('../admin/dashboard.php');
}

if (is_agent()) {
    redirect('agent_dashboard.php');
}

$user_id = $_SESSION['user_id'];

// Handle Profile Updates
$alert_msg = '';
$alert_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $form_action = $_POST['action'] ?? '';

    // 1. Update Profile Info
    if ($form_action === 'update_profile') {
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        if (empty($name)) {
            $alert_msg = 'Display name cannot be empty.';
            $alert_type = 'error';
        } else {
            $avatar_path = null;

            // Handle Avatar Upload
            if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['avatar'];
                $max_size = 5 * 1024 * 1024; // 5 MB

                if ($file['size'] > $max_size) {
                    $alert_msg = 'Avatar image must be under 5MB.';
                    $alert_type = 'error';
                } else {
                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mime = $finfo->file($file['tmp_name']);
                    $allowed_types = [
                        'image/jpeg' => 'jpg',
                        'image/png'  => 'png',
                        'image/webp' => 'webp',
                        'image/gif'  => 'gif'
                    ];

                    if (!isset($allowed_types[$mime])) {
                        $alert_msg = 'Invalid image type. Please upload a JPG, PNG, WEBP, or GIF.';
                        $alert_type = 'error';
                    } else {
                        $ext = $allowed_types[$mime];
                        $filename = 'avatar_' . $user_id . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
                        $upload_dir = __DIR__ . '/../assets/images/uploads/avatars/';
                        if (!is_dir($upload_dir)) {
                            mkdir($upload_dir, 0755, true);
                        }
                        $dest = $upload_dir . $filename;
                        if (move_uploaded_file($file['tmp_name'], $dest)) {
                            $avatar_path = 'assets/images/uploads/avatars/' . $filename;
                        } else {
                            $alert_msg = 'Failed to save avatar image.';
                            $alert_type = 'error';
                        }
                    }
                }
            }

            if (empty($alert_type)) {
                if ($avatar_path) {
                    $stmt = db()->prepare("UPDATE users SET name = ?, phone = ?, avatar = ? WHERE id = ?");
                    $stmt->execute([$name, $phone, $avatar_path, $user_id]);
                } else {
                    $stmt = db()->prepare("UPDATE users SET name = ?, phone = ? WHERE id = ?");
                    $stmt->execute([$name, $phone, $user_id]);
                }
                $_SESSION['user_name'] = $name;
                $alert_msg = 'Profile information updated successfully.';
                $alert_type = 'success';
            }
        }
    }

    // 2. Change Password
    elseif ($form_action === 'change_password') {
        $current_pass = $_POST['current_password'] ?? '';
        $new_pass = $_POST['new_password'] ?? '';
        $confirm_pass = $_POST['confirm_password'] ?? '';

        $stmt = db()->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $stored_hash = $stmt->fetchColumn();

        if (!password_verify($current_pass, $stored_hash)) {
            $alert_msg = 'Incorrect current password.';
            $alert_type = 'error';
        } elseif (strlen($new_pass) < 8) {
            $alert_msg = 'New password must be at least 8 characters long.';
            $alert_type = 'error';
        } elseif ($new_pass !== $confirm_pass) {
            $alert_msg = 'New passwords do not match.';
            $alert_type = 'error';
        } else {
            $new_hash = password_hash($new_pass, PASSWORD_DEFAULT);
            $stmt = db()->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$new_hash, $user_id]);
            $alert_msg = 'Password changed successfully.';
            $alert_type = 'success';
        }
    }
}

// Fetch fresh user record
$stmt_u = db()->prepare("SELECT * FROM users WHERE id = ?");
$stmt_u->execute([$user_id]);
$current_user = $stmt_u->fetch();

$saved_properties = get_saved_properties($user_id);
$saved_searches = get_saved_searches($user_id);

$my_reservations = [];
try {
    $stmt = db()->prepare("
        SELECT p.*, pay.amount as amount_paid, pay.created_at as payment_date, pay.transaction_reference, pay.payment_method
        FROM properties p
        JOIN payments pay ON p.id = pay.property_id
        WHERE pay.user_id = ?
        ORDER BY pay.created_at DESC
    ");
    $stmt->execute([$user_id]);
    $my_reservations = $stmt->fetchAll();
} catch (PDOException $e) {
    // payments fallback
}

$avatar_src = !empty($current_user['avatar']) ? SITE_URL . '/' . ltrim($current_user['avatar'], '/') : '../assets/images/placeholder.jpg';
?>

<section class="dashboard-header" style="background: linear-gradient(135deg, var(--color-dark) 0%, #1a1a1a 100%); padding: 3.5rem 0 2rem; color: #fff;">
    <div class="container">
        <div style="display: flex; align-items: center; gap: 1.5rem; flex-wrap: wrap;">
            <img src="<?php echo htmlspecialchars($avatar_src); ?>" alt="<?php echo htmlspecialchars($current_user['name']); ?>" style="width: 80px; height: 80px; border-radius: 50%; object-fit: cover; border: 3px solid var(--color-gold); box-shadow: 0 4px 15px rgba(0,0,0,0.3);">
            <div>
                <h1 style="font-family: 'Playfair Display', serif; font-size: 2.3rem; margin-bottom: 0.25rem;">Welcome, <?php echo htmlspecialchars($current_user['name']); ?></h1>
                <p style="color: var(--color-gold); font-size: 0.95rem; letter-spacing: 0.08em; text-transform: uppercase;">Hawassa Luxury Member</p>
            </div>
        </div>
    </div>
</section>

<section class="dashboard-content" style="padding: 3rem 0; background-color: #f8f9fa; min-height: 55vh;">
    <div class="container">

        <?php if ($alert_msg): ?>
            <div style="padding: 1rem 1.25rem; border-radius: 8px; margin-bottom: 2rem; font-size: 0.95rem; display: flex; align-items: center; gap: 0.75rem; <?php echo $alert_type === 'success' ? 'background: #d4edda; color: #155724; border: 1px solid #c3e6cb;' : 'background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb;'; ?>">
                <span><?php echo $alert_type === 'success' ? '✓' : '⚠'; ?></span>
                <span><?php echo htmlspecialchars($alert_msg); ?></span>
            </div>
        <?php endif; ?>

        <div class="grid-2 dashboard-layout" style="gap: 2rem; align-items: start;">
            
            <!-- Left Sidebar Navigation -->
            <div class="dashboard-card" style="background: #fff; padding: 2rem; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.06);">
                <div style="text-align: center; margin-bottom: 2rem; padding-bottom: 1.5rem; border-bottom: 1px solid var(--color-gray-200);">
                    <img src="<?php echo htmlspecialchars($avatar_src); ?>" alt="<?php echo htmlspecialchars($current_user['name']); ?>" style="width: 90px; height: 90px; border-radius: 50%; object-fit: cover; border: 2px solid var(--color-gold); margin-bottom: 1rem;">
                    <h3 style="margin: 0 0 0.25rem; font-size: 1.25rem;"><?php echo htmlspecialchars($current_user['name']); ?></h3>
                    <p style="color: var(--color-gray-500); font-size: 0.85rem; margin: 0;"><?php echo htmlspecialchars($current_user['email']); ?></p>
                    <?php if (!empty($current_user['phone'])): ?>
                        <p style="color: var(--color-gold); font-size: 0.85rem; margin-top: 0.25rem;">📞 <?php echo htmlspecialchars($current_user['phone']); ?></p>
                    <?php endif; ?>
                </div>

                <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                    <a href="#portfolio" onclick="showTab('portfolio')" id="tab-btn-portfolio" class="dash-nav-tab active-tab" style="display: block; padding: 0.75rem 1rem; border-radius: 6px; text-decoration: none; font-weight: 500; font-size: 0.95rem; transition: all 0.2s;">💼 My Portfolio</a>
                    <a href="#profile" onclick="showTab('profile')" id="tab-btn-profile" class="dash-nav-tab" style="display: block; padding: 0.75rem 1rem; border-radius: 6px; text-decoration: none; font-weight: 500; font-size: 0.95rem; transition: all 0.2s;">👤 Profile & Settings</a>
                    <a href="#security" onclick="showTab('security')" id="tab-btn-security" class="dash-nav-tab" style="display: block; padding: 0.75rem 1rem; border-radius: 6px; text-decoration: none; font-weight: 500; font-size: 0.95rem; transition: all 0.2s;">🔒 Password & Security</a>
                </div>

                <div style="margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid var(--color-gray-200);">
                    <a href="logout.php" class="btn btn-outline" style="border-color: #dc3545; color: #dc3545; width: 100%; text-align: center; display: block; border-radius: 6px; padding: 0.6rem 0;">Log Out</a>
                </div>
            </div>

            <!-- Right Content Panels -->
            <div>
                <!-- TAB 1: PORTFOLIO -->
                <div id="tab-content-portfolio" class="tab-panel">
                    <!-- Reserved Properties -->
                    <?php if (!empty($my_reservations)): ?>
                    <div class="dashboard-card" style="background: #fff; padding: 2rem; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.06); margin-bottom: 2rem; border-left: 4px solid var(--color-gold);">
                        <h3 style="margin-bottom: 1.5rem; border-bottom: 1px solid var(--color-gray-200); padding-bottom: 0.75rem; display: flex; align-items: center; gap: 0.5rem;">
                            <span>🔒 My Reserved Properties</span>
                        </h3>
                        <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                            <?php foreach ($my_reservations as $res): ?>
                                <div style="display: flex; gap: 1.5rem; border: 1px solid rgba(200, 169, 110, 0.25); padding: 1.25rem; border-radius: 8px; position: relative; background: rgba(200, 169, 110, 0.02); flex-wrap: wrap;">
                                    <img src="../api/image.php?id=<?php echo $res['id']; ?>&size=medium" alt="<?php echo $res['title']; ?>" style="width: 120px; height: 90px; object-fit: cover; border-radius: 6px;">
                                    <div style="flex: 1; min-width: 200px;">
                                        <h4 style="margin: 0 0 0.5rem; font-size: 1.1rem;"><a href="property.php?slug=<?php echo $res['slug']; ?>" style="color: var(--color-dark); text-decoration: none;"><?php echo htmlspecialchars($res['title']); ?></a></h4>
                                        <p style="color: var(--color-gray-500); font-size: 0.85rem; margin-bottom: 0.5rem;"><?php echo htmlspecialchars($res['address'] . ', ' . $res['city']); ?></p>
                                        
                                        <div style="display: flex; gap: 1.5rem; font-size: 0.85rem; flex-wrap: wrap;">
                                            <span>Hold Deposit: <strong style="color: var(--color-gold);"><?php echo format_price($res['amount_paid']); ?></strong></span>
                                            <span>Method: <strong><?php echo htmlspecialchars($res['payment_method']); ?></strong></span>
                                            <span>Reference: <code style="background: var(--color-gray-100); padding: 0.15rem 0.35rem; border-radius: 3px; font-size: 0.8rem;"><?php echo htmlspecialchars($res['transaction_reference']); ?></code></span>
                                        </div>
                                    </div>
                                    <div style="display: flex; flex-direction: column; justify-content: space-between; align-items: flex-end;">
                                        <span style="background: rgba(40, 167, 69, 0.1); color: #28a745; padding: 0.25rem 0.75rem; border-radius: 50px; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; border: 1px solid rgba(40, 167, 69, 0.2); letter-spacing: 0.05em;">Reserved</span>
                                        <span style="font-size: 0.8rem; color: var(--color-gray-500); margin-top: 0.5rem;"><?php echo date('M d, Y', strtotime($res['payment_date'])); ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Saved Properties -->
                    <div class="dashboard-card" style="background: #fff; padding: 2rem; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.06); margin-bottom: 2rem;">
                        <h3 style="margin-bottom: 1.5rem; border-bottom: 1px solid var(--color-gray-200); padding-bottom: 0.75rem;">❤️ My Saved Properties</h3>
                        <?php if (empty($saved_properties)): ?>
                            <p style="color: var(--color-gray-500); margin-bottom: 1rem;">You haven't saved any properties yet.</p>
                            <a href="search.php" class="btn btn-outline">Browse Properties</a>
                        <?php else: ?>
                            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 1.5rem;">
                                <?php foreach ($saved_properties as $prop): ?>
                                    <div style="display: flex; gap: 1rem; align-items: center; border: 1px solid var(--color-gray-200); padding: 1rem; border-radius: 8px;">
                                        <img src="../api/image.php?id=<?php echo $prop['id']; ?>&size=small" alt="<?php echo $prop['title']; ?>" style="width: 80px; height: 80px; object-fit: cover; border-radius: 6px;">
                                        <div>
                                            <h4 style="margin: 0 0 0.25rem; font-size: 0.95rem;"><a href="property.php?slug=<?php echo $prop['slug']; ?>" style="color: var(--color-dark); text-decoration: none;"><?php echo htmlspecialchars($prop['title']); ?></a></h4>
                                            <div style="color: var(--color-gold); font-weight: 600; font-size: 0.9rem;"><?php echo format_price($prop['price']); ?></div>
                                            <span style="font-size: 0.8rem; color: var(--color-gray-500);"><?php echo htmlspecialchars($prop['city']); ?></span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Saved Searches -->
                    <div class="dashboard-card" style="background: #fff; padding: 2rem; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.06);">
                        <h3 style="margin-bottom: 1.5rem; border-bottom: 1px solid var(--color-gray-200); padding-bottom: 0.75rem;">🔔 My Saved Searches</h3>
                        <?php if (empty($saved_searches)): ?>
                            <p style="color: var(--color-gray-500);">You have no saved searches configured.</p>
                        <?php else: ?>
                            <div style="display: flex; flex-direction: column; gap: 1rem;">
                                <?php foreach ($saved_searches as $search): 
                                    $criteria = json_decode($search['criteria'], true);
                                    $query_string = http_build_query($criteria);
                                ?>
                                    <div style="border: 1px solid var(--color-gray-200); padding: 1rem; border-radius: 8px; display: flex; justify-content: space-between; align-items: center;">
                                        <div>
                                            <strong style="display: block;"><?php echo htmlspecialchars($search['search_name']); ?></strong>
                                            <span style="color: var(--color-gray-500); font-size: 0.85rem;">Saved on <?php echo date('M d, Y', strtotime($search['created_at'])); ?></span>
                                        </div>
                                        <a href="search.php?<?php echo $query_string; ?>" class="btn btn-outline" style="padding: 0.35rem 1rem; font-size: 0.85rem;">View Results</a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- TAB 2: PROFILE SETTINGS -->
                <div id="tab-content-profile" class="tab-panel" style="display: none;">
                    <div class="dashboard-card" style="background: #fff; padding: 2.5rem; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.06);">
                        <h3 style="margin-bottom: 1.5rem; border-bottom: 1px solid var(--color-gray-200); padding-bottom: 0.75rem;">Personal Information & Avatar</h3>
                        
                        <form method="POST" enctype="multipart/form-data">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="update_profile">

                            <div style="display: flex; align-items: center; gap: 2rem; margin-bottom: 2rem; flex-wrap: wrap;">
                                <img id="avatarPreview" src="<?php echo htmlspecialchars($avatar_src); ?>" alt="Preview" style="width: 100px; height: 100px; border-radius: 50%; object-fit: cover; border: 3px solid var(--color-gold);">
                                <div>
                                    <label style="display: block; font-weight: 600; font-size: 0.9rem; margin-bottom: 0.5rem;">Update Profile Photo</label>
                                    <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif" onchange="previewImage(this)" style="font-size: 0.85rem;">
                                    <small style="display: block; color: var(--color-gray-500); margin-top: 0.25rem;">Allowed: JPG, PNG, WEBP, GIF. Max 5MB.</small>
                                </div>
                            </div>

                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">
                                <div>
                                    <label style="display: block; font-weight: 500; font-size: 0.85rem; text-transform: uppercase; margin-bottom: 0.5rem; color: var(--color-gray-600);">Full Name</label>
                                    <input type="text" name="name" required value="<?php echo htmlspecialchars($current_user['name']); ?>" style="width: 100%; padding: 0.75rem 1rem; border: 1px solid var(--color-gray-300); border-radius: 6px; font-size: 0.95rem;">
                                </div>
                                <div>
                                    <label style="display: block; font-weight: 500; font-size: 0.85rem; text-transform: uppercase; margin-bottom: 0.5rem; color: var(--color-gray-600);">Phone Number</label>
                                    <input type="tel" name="phone" placeholder="+251 911 234 567" value="<?php echo htmlspecialchars($current_user['phone'] ?? ''); ?>" style="width: 100%; padding: 0.75rem 1rem; border: 1px solid var(--color-gray-300); border-radius: 6px; font-size: 0.95rem;">
                                </div>
                            </div>

                            <div style="margin-bottom: 2rem;">
                                <label style="display: block; font-weight: 500; font-size: 0.85rem; text-transform: uppercase; margin-bottom: 0.5rem; color: var(--color-gray-600);">Email Address</label>
                                <input type="email" disabled value="<?php echo htmlspecialchars($current_user['email']); ?>" style="width: 100%; padding: 0.75rem 1rem; border: 1px solid var(--color-gray-300); border-radius: 6px; font-size: 0.95rem; background: #e9ecef; cursor: not-allowed;">
                                <small style="color: var(--color-gray-500);">Email address is tied to your account identity.</small>
                            </div>

                            <button type="submit" class="btn btn-gold" style="padding: 0.85rem 2rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; border: none; cursor: pointer;">Save Profile Changes</button>
                        </form>
                    </div>
                </div>

                <!-- TAB 3: SECURITY & PASSWORD -->
                <div id="tab-content-security" class="tab-panel" style="display: none;">
                    <div class="dashboard-card" style="background: #fff; padding: 2.5rem; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.06);">
                        <h3 style="margin-bottom: 1.5rem; border-bottom: 1px solid var(--color-gray-200); padding-bottom: 0.75rem;">Change Password</h3>
                        
                        <form method="POST">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="change_password">

                            <div style="margin-bottom: 1.5rem; max-width: 480px;">
                                <label style="display: block; font-weight: 500; font-size: 0.85rem; text-transform: uppercase; margin-bottom: 0.5rem; color: var(--color-gray-600);">Current Password</label>
                                <input type="password" name="current_password" required placeholder="Enter current password" style="width: 100%; padding: 0.75rem 1rem; border: 1px solid var(--color-gray-300); border-radius: 6px; font-size: 0.95rem;">
                            </div>

                            <div style="margin-bottom: 1.5rem; max-width: 480px;">
                                <label style="display: block; font-weight: 500; font-size: 0.85rem; text-transform: uppercase; margin-bottom: 0.5rem; color: var(--color-gray-600);">New Password (Min 8 Characters)</label>
                                <input type="password" name="new_password" required minlength="8" placeholder="Enter new password" style="width: 100%; padding: 0.75rem 1rem; border: 1px solid var(--color-gray-300); border-radius: 6px; font-size: 0.95rem;">
                            </div>

                            <div style="margin-bottom: 2rem; max-width: 480px;">
                                <label style="display: block; font-weight: 500; font-size: 0.85rem; text-transform: uppercase; margin-bottom: 0.5rem; color: var(--color-gray-600);">Confirm New Password</label>
                                <input type="password" name="confirm_password" required minlength="8" placeholder="Confirm new password" style="width: 100%; padding: 0.75rem 1rem; border: 1px solid var(--color-gray-300); border-radius: 6px; font-size: 0.95rem;">
                            </div>

                            <button type="submit" class="btn btn-gold" style="padding: 0.85rem 2rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; border: none; cursor: pointer;">Update Password</button>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </div>
</section>

<style>
    .dash-nav-tab {
        color: var(--color-gray-700);
        background: transparent;
    }
    .dash-nav-tab:hover {
        background: #f1f3f5;
        color: var(--color-gold);
    }
    .dash-nav-tab.active-tab {
        background: linear-gradient(135deg, var(--color-gold) 0%, #b08d4c 100%);
        color: #fff !important;
    }
</style>

<script>
function showTab(tabId) {
    document.querySelectorAll('.tab-panel').forEach(panel => panel.style.display = 'none');
    document.querySelectorAll('.dash-nav-tab').forEach(btn => btn.classList.remove('active-tab'));

    const activePanel = document.getElementById('tab-content-' + tabId);
    const activeBtn = document.getElementById('tab-btn-' + tabId);
    if (activePanel) activePanel.style.display = 'block';
    if (activeBtn) activeBtn.classList.add('active-tab');
}

function previewImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('avatarPreview').src = e.target.result;
        }
        reader.readAsDataURL(input.files[0]);
    }
}

// Auto open tab from URL hash if present
window.addEventListener('DOMContentLoaded', () => {
    const hash = window.location.hash.replace('#', '');
    if (hash && ['portfolio', 'profile', 'security'].includes(hash)) {
        showTab(hash);
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>
