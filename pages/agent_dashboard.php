<?php
/**
 * Hawassa Luxury Real Estate - Agent CRM & Profile Portal
 */
require_once '../includes/agent_header.php';

if (!is_logged_in()) {
    redirect('login.php');
}

if (is_admin()) {
    redirect('../admin/dashboard.php');
}

if (!is_agent()) {
    redirect('dashboard.php');
}

$agent_id = $_SESSION['user_id'];

// Handle Agent Profile & Password Updates
$alert_msg = '';
$alert_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $form_action = $_POST['action'] ?? '';

    // 1. Update Agent Profile & Bio
    if ($form_action === 'update_agent_profile') {
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $bio = trim($_POST['bio'] ?? '');

        if (empty($name)) {
            $alert_msg = 'Name cannot be empty.';
            $alert_type = 'error';
        } else {
            $avatar_path = null;

            if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['avatar'];
                $max_size = 5 * 1024 * 1024;

                if ($file['size'] > $max_size) {
                    $alert_msg = 'Headshot image must be under 5MB.';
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
                        $filename = 'agent_' . $agent_id . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
                        $upload_dir = __DIR__ . '/../assets/images/uploads/avatars/';
                        if (!is_dir($upload_dir)) {
                            mkdir($upload_dir, 0755, true);
                        }
                        $dest = $upload_dir . $filename;
                        if (move_uploaded_file($file['tmp_name'], $dest)) {
                            $avatar_path = 'assets/images/uploads/avatars/' . $filename;
                        } else {
                            $alert_msg = 'Failed to save headshot image.';
                            $alert_type = 'error';
                        }
                    }
                }
            }

            if (empty($alert_type)) {
                if ($avatar_path) {
                    $stmt = db()->prepare("UPDATE users SET name = ?, phone = ?, bio = ?, avatar = ? WHERE id = ?");
                    $stmt->execute([$name, $phone, $bio, $avatar_path, $agent_id]);
                } else {
                    $stmt = db()->prepare("UPDATE users SET name = ?, phone = ?, bio = ? WHERE id = ?");
                    $stmt->execute([$name, $phone, $bio, $agent_id]);
                }
                $_SESSION['user_name'] = $name;
                $alert_msg = 'Agent profile updated successfully.';
                $alert_type = 'success';
            }
        }
    }

    // 2. Change Agent Password
    elseif ($form_action === 'change_agent_password') {
        $current_pass = $_POST['current_password'] ?? '';
        $new_pass = $_POST['new_password'] ?? '';
        $confirm_pass = $_POST['confirm_password'] ?? '';

        $stmt = db()->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$agent_id]);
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
            $stmt->execute([$new_hash, $agent_id]);
            $alert_msg = 'Password changed successfully.';
            $alert_type = 'success';
        }
    }
}

// Fetch fresh agent record
$stmt_agent = db()->prepare("SELECT * FROM users WHERE id = ?");
$stmt_agent->execute([$agent_id]);
$current_agent = $stmt_agent->fetch();

// Fetch properties managed by this agent
$stmt_props = db()->prepare("SELECT * FROM properties WHERE agent_id = ? ORDER BY created_at DESC");
$stmt_props->execute([$agent_id]);
$agent_properties = $stmt_props->fetchAll();

// Fetch leads & inquiries for this agent
$stmt_inquiries = db()->prepare("
    SELECT i.*, p.title as property_title, p.slug as property_slug 
    FROM inquiries i 
    LEFT JOIN properties p ON i.property_id = p.id 
    WHERE i.agent_id = ? OR (i.agent_id IS NULL AND p.agent_id = ?) 
    ORDER BY i.created_at DESC
");
$stmt_inquiries->execute([$agent_id, $agent_id]);
$agent_inquiries = $stmt_inquiries->fetchAll();

// Fetch tour schedule appointments for this agent
$stmt_tours = db()->prepare("
    SELECT ts.*, p.title as property_title, p.slug as property_slug,
           u.name as member_name, u.email as member_email, u.phone as member_phone 
    FROM tour_schedules ts 
    JOIN properties p ON ts.property_id = p.id 
    LEFT JOIN users u ON ts.user_id = u.id 
    WHERE ts.agent_id = ? OR p.agent_id = ? 
    ORDER BY ts.tour_date DESC, ts.tour_time DESC
");
$stmt_tours->execute([$agent_id, $agent_id]);
$agent_tours = $stmt_tours->fetchAll();

// Fetch unique users who have chatted with this agent
$stmt_chats = db()->prepare("
    SELECT DISTINCT session_id, sender_id, u.name as user_name
    FROM chat_messages cm
    LEFT JOIN users u ON cm.sender_id = u.id
    WHERE agent_id = ?
");
$stmt_chats->execute([$agent_id]);
$chat_sessions = $stmt_chats->fetchAll();

$agent_avatar_src = !empty($current_agent['avatar']) ? SITE_URL . '/' . ltrim($current_agent['avatar'], '/') : '../assets/images/placeholder.jpg';
?>

<section class="dashboard-header" style="background: linear-gradient(135deg, #1f2d3d 0%, #2c3e50 100%); padding: 3.5rem 0 2rem; color: #fff;">
    <div class="container">
        <div style="display: flex; align-items: center; gap: 1.5rem; flex-wrap: wrap;">
            <img src="<?php echo htmlspecialchars($agent_avatar_src); ?>" alt="<?php echo htmlspecialchars($current_agent['name']); ?>" style="width: 80px; height: 80px; border-radius: 50%; object-fit: cover; border: 3px solid var(--color-gold); box-shadow: 0 4px 15px rgba(0,0,0,0.3);">
            <div>
                <h1 style="font-family: 'Playfair Display', serif; font-size: 2.3rem; margin-bottom: 0.25rem;">Agent Portal</h1>
                <p style="color: var(--color-gold); font-size: 0.95rem; letter-spacing: 0.08em; text-transform: uppercase;">Licensed Agent: <?php echo htmlspecialchars($current_agent['name']); ?></p>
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
            
            <!-- Sidebar Navigation -->
            <div class="dashboard-card" style="background: #fff; padding: 2rem; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.06);">
                <div style="text-align: center; margin-bottom: 2rem; padding-bottom: 1.5rem; border-bottom: 1px solid var(--color-gray-200);">
                    <img src="<?php echo htmlspecialchars($agent_avatar_src); ?>" alt="<?php echo htmlspecialchars($current_agent['name']); ?>" style="width: 90px; height: 90px; border-radius: 50%; object-fit: cover; border: 2px solid var(--color-gold); margin-bottom: 1rem;">
                    <h3 style="margin: 0 0 0.25rem; font-size: 1.25rem;"><?php echo htmlspecialchars($current_agent['name']); ?></h3>
                    <p style="color: var(--color-gray-500); font-size: 0.85rem; margin: 0;"><?php echo htmlspecialchars($current_agent['email']); ?></p>
                    <?php if (!empty($current_agent['phone'])): ?>
                        <p style="color: var(--color-gold); font-size: 0.85rem; margin-top: 0.25rem;">📞 <?php echo htmlspecialchars($current_agent['phone']); ?></p>
                    <?php endif; ?>
                </div>

                <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                    <a href="#listings" onclick="showAgentTab('listings')" id="agent-tab-btn-listings" class="agent-nav-tab active-agent-tab" style="display: block; padding: 0.75rem 1rem; border-radius: 6px; text-decoration: none; font-weight: 500; font-size: 0.95rem;">🏠 My Listings (<?php echo count($agent_properties); ?>)</a>
                    <a href="#leads" onclick="showAgentTab('leads')" id="agent-tab-btn-leads" class="agent-nav-tab" style="display: block; padding: 0.75rem 1rem; border-radius: 6px; text-decoration: none; font-weight: 500; font-size: 0.95rem;">📋 Leads & Inquiries (<?php echo count($agent_inquiries); ?>)</a>
                    <a href="#tours" onclick="showAgentTab('tours')" id="agent-tab-btn-tours" class="agent-nav-tab" style="display: block; padding: 0.75rem 1rem; border-radius: 6px; text-decoration: none; font-weight: 500; font-size: 0.95rem;">📅 Tour Schedules (<?php echo count($agent_tours); ?>)</a>
                    <a href="#messages" onclick="showAgentTab('messages')" id="agent-tab-btn-messages" class="agent-nav-tab" style="display: block; padding: 0.75rem 1rem; border-radius: 6px; text-decoration: none; font-weight: 500; font-size: 0.95rem;">💬 Active Chats (<?php echo count($chat_sessions); ?>)</a>
                    <a href="#profile" onclick="showAgentTab('profile')" id="agent-tab-btn-profile" class="agent-nav-tab" style="display: block; padding: 0.75rem 1rem; border-radius: 6px; text-decoration: none; font-weight: 500; font-size: 0.95rem;">👤 Agent Profile & Bio</a>
                    <a href="#security" onclick="showAgentTab('security')" id="agent-tab-btn-security" class="agent-nav-tab" style="display: block; padding: 0.75rem 1rem; border-radius: 6px; text-decoration: none; font-weight: 500; font-size: 0.95rem;">🔒 Password & Security</a>
                </div>

                <div style="margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid var(--color-gray-200); display: flex; flex-direction: column; gap: 0.75rem;">
                    <a href="../admin/dashboard.php" class="btn btn-gold" style="width: 100%; text-align: center; display: block; border-radius: 6px; padding: 0.65rem 0; font-size: 0.9rem;">Go to Advanced Portal</a>
                    <a href="../admin/blog_form.php" class="btn btn-outline" style="width: 100%; text-align: center; display: block; border-radius: 6px; padding: 0.65rem 0; font-size: 0.9rem;">+ Add Blog Post</a>
                    <a href="logout.php" class="btn btn-outline" style="border-color: #dc3545; color: #dc3545; width: 100%; text-align: center; display: block; border-radius: 6px; padding: 0.65rem 0; font-size: 0.9rem; margin-top: 0.5rem;">Log Out</a>
                </div>
            </div>

            <!-- Content Area -->
            <div>
                <!-- TAB 1: LISTINGS -->
                <div id="agent-content-listings" class="agent-tab-panel">
                    <div class="dashboard-card" style="background: #fff; padding: 2rem; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.06);">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; border-bottom: 1px solid var(--color-gray-200); padding-bottom: 0.75rem;">
                            <h3 style="margin: 0;">My Assigned Listings</h3>
                            <a href="../admin/property_form.php" class="btn btn-gold btn-sm">+ Create Listing</a>
                        </div>
                        <?php if (empty($agent_properties)): ?>
                            <p style="color: var(--color-gray-500);">You have no properties assigned to you currently.</p>
                        <?php else: ?>
                            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 1.5rem;">
                                <?php foreach ($agent_properties as $prop): ?>
                                    <div style="border: 1px solid var(--color-gray-200); border-radius: 8px; overflow: hidden; background: #fff;">
                                        <img src="../api/image.php?id=<?php echo $prop['id']; ?>&size=medium" alt="<?php echo $prop['title']; ?>" style="width: 100%; height: 160px; object-fit: cover;">
                                        <div style="padding: 1.25rem;">
                                            <h4 style="margin: 0 0 0.5rem; font-size: 1.05rem;"><a href="property.php?slug=<?php echo $prop['slug']; ?>" style="color: var(--color-dark); text-decoration: none;"><?php echo htmlspecialchars($prop['title']); ?></a></h4>
                                            <div style="color: var(--color-gold); font-weight: 700; font-size: 1.1rem; margin-bottom: 0.5rem;"><?php echo format_price($prop['price']); ?></div>
                                            <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.85rem; color: var(--color-gray-600);">
                                                <span>Status: <strong style="text-transform: capitalize; color: #28a745;"><?php echo htmlspecialchars($prop['status']); ?></strong></span>
                                                <a href="../admin/property_form.php?id=<?php echo $prop['id']; ?>" style="color: var(--color-gold); text-decoration: none; font-weight: 600;">Edit &rarr;</a>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- TAB 2: LEADS & INQUIRIES -->
                <div id="agent-content-leads" class="agent-tab-panel" style="display: none;">
                    <div class="dashboard-card" style="background: #fff; padding: 2rem; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.06);">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; border-bottom: 1px solid var(--color-gray-200); padding-bottom: 0.75rem; flex-wrap: wrap; gap: 1rem;">
                            <div>
                                <h3 style="margin: 0 0 0.25rem;">Leads & Inquiries</h3>
                                <p style="color: var(--color-gray-500); font-size: 0.85rem; margin: 0;">Track incoming property leads, update contact milestones, and save client notes.</p>
                            </div>
                            <span style="font-size: 0.85rem; background: #fdfaf4; border: 1px solid var(--color-gold); color: #8a6d3b; padding: 0.4rem 0.85rem; border-radius: 20px; font-weight: 600;">
                                <?php echo count($agent_inquiries); ?> Total Inquiries
                            </span>
                        </div>

                        <div id="leadStatusAlert" style="display: none; padding: 0.75rem 1rem; border-radius: 6px; font-size: 0.9rem; margin-bottom: 1.5rem;"></div>

                        <?php if (empty($agent_inquiries)): ?>
                            <div style="text-align: center; padding: 3rem 1rem; color: var(--color-gray-500);">
                                <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">📬</div>
                                <h4 style="margin: 0 0 0.5rem; color: #333;">No Inquiries Yet</h4>
                                <p style="margin: 0; font-size: 0.9rem;">When clients request details on your listings, their inquiries will appear here in real time.</p>
                            </div>
                        <?php else: ?>
                            <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                                <?php foreach ($agent_inquiries as $inq): 
                                    $status_colors = [
                                        'new' => ['bg' => '#e8f4fd', 'color' => '#1976d2', 'border' => '#bbdefb', 'label' => 'New Lead'],
                                        'contacted' => ['bg' => '#f3e5f5', 'color' => '#7b1fa2', 'border' => '#e1bee7', 'label' => 'Contacted'],
                                        'converted' => ['bg' => '#e8f5e9', 'color' => '#2e7d32', 'border' => '#c8e6c9', 'label' => 'Converted / Deal'],
                                        'closed' => ['bg' => '#f5f5f5', 'color' => '#616161', 'border' => '#e0e0e0', 'label' => 'Closed']
                                    ];
                                    $s = $status_colors[$inq['status']] ?? $status_colors['new'];
                                ?>
                                    <div style="border: 1px solid var(--color-gray-200); border-radius: 10px; padding: 1.5rem; background: #fff; transition: box-shadow 0.2s;" onmouseover="this.style.boxShadow='0 4px 15px rgba(0,0,0,0.05)'" onmouseout="this.style.boxShadow='none'">
                                        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem; margin-bottom: 1rem;">
                                            <div>
                                                <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                                                    <h4 style="margin: 0; font-size: 1.15rem; color: var(--color-dark);"><?php echo htmlspecialchars($inq['name']); ?></h4>
                                                    <span id="inquiry-badge-<?php echo $inq['id']; ?>" style="font-size: 0.75rem; text-transform: uppercase; font-weight: 700; letter-spacing: 0.05em; padding: 0.25rem 0.65rem; border-radius: 4px; background: <?php echo $s['bg']; ?>; color: <?php echo $s['color']; ?>; border: 1px solid <?php echo $s['border']; ?>;">
                                                        <?php echo $s['label']; ?>
                                                    </span>
                                                </div>
                                                <div style="color: var(--color-gray-600); font-size: 0.88rem; margin-top: 0.35rem; display: flex; gap: 1rem; flex-wrap: wrap;">
                                                    <span>📧 <a href="mailto:<?php echo htmlspecialchars($inq['email']); ?>" style="color: var(--color-gold); text-decoration: none;"><?php echo htmlspecialchars($inq['email']); ?></a></span>
                                                    <?php if (!empty($inq['phone'])): ?>
                                                        <span>📞 <a href="tel:<?php echo htmlspecialchars($inq['phone']); ?>" style="color: #333; text-decoration: none;"><?php echo htmlspecialchars($inq['phone']); ?></a></span>
                                                        <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $inq['phone']); ?>" target="_blank" style="color: #25d366; text-decoration: none; font-weight: 600;">WhatsApp 💬</a>
                                                    <?php endif; ?>
                                                </div>
                                            </div>

                                            <div style="text-align: right;">
                                                <span style="font-size: 0.8rem; color: var(--color-gray-500); display: block;">Received: <?php echo date('M j, Y - g:i A', strtotime($inq['created_at'])); ?></span>
                                                <span style="font-size: 0.8rem; color: #555; display: block; margin-top: 0.2rem;">Preferred Time: <strong><?php echo htmlspecialchars($inq['preferred_time'] ?? 'Anytime'); ?></strong></span>
                                            </div>
                                        </div>

                                        <div style="background: #fdfaf4; border-left: 3px solid var(--color-gold); padding: 0.85rem 1.25rem; border-radius: 4px; margin-bottom: 1.25rem; font-size: 0.92rem; color: #333;">
                                            <div style="font-weight: 600; font-size: 0.8rem; text-transform: uppercase; color: var(--color-gold); margin-bottom: 0.35rem;">
                                                Property: <?php echo $inq['property_title'] ? '<a href="property.php?slug=' . htmlspecialchars($inq['property_slug']) . '" target="_blank" style="color: #2c3e50; text-decoration: underline;">' . htmlspecialchars($inq['property_title']) . '</a>' : 'General Inquiry'; ?>
                                            </div>
                                            <div style="line-height: 1.5; color: #444;"><?php echo nl2br(htmlspecialchars($inq['message'])); ?></div>
                                        </div>

                                        <!-- Milestone & Notes Controller -->
                                        <div style="display: grid; grid-template-columns: 200px 1fr auto; gap: 1rem; align-items: center; background: #f9f9f9; padding: 0.85rem 1rem; border-radius: 6px;">
                                            <div>
                                                <label style="display: block; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: #666; margin-bottom: 0.25rem;">Milestone Status</label>
                                                <select id="inquiry-status-<?php echo $inq['id']; ?>" onchange="updateInquiryStatus(<?php echo $inq['id']; ?>, this.value)" style="width: 100%; padding: 0.45rem 0.65rem; border: 1px solid #ccc; border-radius: 4px; font-size: 0.85rem; font-weight: 600; background: #fff;">
                                                    <option value="new" <?php echo $inq['status'] === 'new' ? 'selected' : ''; ?>>🔵 New Lead</option>
                                                    <option value="contacted" <?php echo $inq['status'] === 'contacted' ? 'selected' : ''; ?>>🟣 Contacted</option>
                                                    <option value="converted" <?php echo $inq['status'] === 'converted' ? 'selected' : ''; ?>>🟢 Converted</option>
                                                    <option value="closed" <?php echo $inq['status'] === 'closed' ? 'selected' : ''; ?>>⚫ Closed</option>
                                                </select>
                                            </div>

                                            <div>
                                                <label style="display: block; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: #666; margin-bottom: 0.25rem;">Private Agent Notes</label>
                                                <input type="text" id="inquiry-notes-<?php echo $inq['id']; ?>" value="<?php echo htmlspecialchars($inq['notes'] ?? ''); ?>" placeholder="Add follow-up notes or client preferences..." style="width: 100%; padding: 0.45rem 0.75rem; border: 1px solid #ccc; border-radius: 4px; font-size: 0.85rem;">
                                            </div>

                                            <div style="align-self: flex-end;">
                                                <button type="button" onclick="saveInquiryNotes(<?php echo $inq['id']; ?>)" class="btn btn-outline" style="padding: 0.45rem 0.85rem; font-size: 0.82rem; font-weight: 600; white-space: nowrap;">
                                                    Save Notes
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- TAB 3: TOUR SCHEDULES -->
                <div id="agent-content-tours" class="agent-tab-panel" style="display: none;">
                    <div class="dashboard-card" style="background: #fff; padding: 2rem; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.06);">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; border-bottom: 1px solid var(--color-gray-200); padding-bottom: 0.75rem; flex-wrap: wrap; gap: 1rem;">
                            <div>
                                <h3 style="margin: 0 0 0.25rem;">Tour Appointments</h3>
                                <p style="color: var(--color-gray-500); font-size: 0.85rem; margin: 0;">Manage in-person walkthroughs & live video tours. Approve appointments and provide video call links.</p>
                            </div>
                            <span style="font-size: 0.85rem; background: #fdfaf4; border: 1px solid var(--color-gold); color: #8a6d3b; padding: 0.4rem 0.85rem; border-radius: 20px; font-weight: 600;">
                                <?php echo count($agent_tours); ?> Total Bookings
                            </span>
                        </div>

                        <div id="tourStatusAlert" style="display: none; padding: 0.75rem 1rem; border-radius: 6px; font-size: 0.9rem; margin-bottom: 1.5rem;"></div>

                        <?php if (empty($agent_tours)): ?>
                            <div style="text-align: center; padding: 3rem 1rem; color: var(--color-gray-500);">
                                <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">📅</div>
                                <h4 style="margin: 0 0 0.5rem; color: #333;">No Tour Appointments Booked</h4>
                                <p style="margin: 0; font-size: 0.9rem;">When prospects request walk-throughs or video consultations on your listings, they will appear here.</p>
                            </div>
                        <?php else: ?>
                            <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                                <?php foreach ($agent_tours as $t): 
                                    $tour_status_styles = [
                                        'pending' => ['bg' => '#fff8e1', 'color' => '#f57f17', 'border' => '#ffe082', 'label' => 'Pending Approval'],
                                        'approved' => ['bg' => '#e8f5e9', 'color' => '#2e7d32', 'border' => '#a5d6a7', 'label' => 'Confirmed & Approved'],
                                        'rejected' => ['bg' => '#ffebee', 'color' => '#c62828', 'border' => '#ef9a9a', 'label' => 'Declined'],
                                        'completed' => ['bg' => '#e3f2fd', 'color' => '#1565c0', 'border' => '#90caf9', 'label' => 'Completed'],
                                        'cancelled' => ['bg' => '#f5f5f5', 'color' => '#616161', 'border' => '#e0e0e0', 'label' => 'Cancelled']
                                    ];
                                    $ts_style = $tour_status_styles[$t['status']] ?? $tour_status_styles['pending'];
                                    $buyer_name = $t['guest_name'] ?: ($t['member_name'] ?: 'Prospect');
                                    $buyer_email = $t['guest_email'] ?: ($t['member_email'] ?: '');
                                    $buyer_phone = $t['guest_phone'] ?: ($t['member_phone'] ?: '');
                                ?>
                                    <div style="border: 1px solid var(--color-gray-200); border-radius: 10px; padding: 1.5rem; background: #fff; transition: box-shadow 0.2s;" onmouseover="this.style.boxShadow='0 4px 15px rgba(0,0,0,0.05)'" onmouseout="this.style.boxShadow='none'">
                                        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem; margin-bottom: 1rem;">
                                            <div>
                                                <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap; margin-bottom: 0.5rem;">
                                                    <span style="font-weight: 700; font-size: 1.05rem; color: #1a252f;">
                                                        🗓️ <?php echo date('l, M j, Y', strtotime($t['tour_date'])); ?> &bull; 🕒 <?php echo date('g:i A', strtotime($t['tour_time'])); ?>
                                                    </span>
                                                    <span style="padding: 0.25rem 0.65rem; border-radius: 20px; font-size: 0.78rem; font-weight: 600; <?php echo $t['tour_type'] === 'video' ? 'background: #e1f5fe; color: #0277bd; border: 1px solid #b3e5fc;' : 'background: #fdfaf4; color: #8a6d3b; border: 1px solid var(--color-gold);'; ?>">
                                                        <?php echo $t['tour_type'] === 'video' ? '🎥 Live Video Tour' : '🚶‍♂️ In-Person Walkthrough'; ?>
                                                    </span>
                                                    <span id="tour-badge-<?php echo $t['id']; ?>" style="font-size: 0.75rem; text-transform: uppercase; font-weight: 700; letter-spacing: 0.05em; padding: 0.25rem 0.65rem; border-radius: 4px; background: <?php echo $ts_style['bg']; ?>; color: <?php echo $ts_style['color']; ?>; border: 1px solid <?php echo $ts_style['border']; ?>;">
                                                        <?php echo $ts_style['label']; ?>
                                                    </span>
                                                </div>

                                                <h4 style="margin: 0 0 0.35rem; font-size: 1rem; color: var(--color-dark);">
                                                    Property: <a href="property.php?slug=<?php echo htmlspecialchars($t['slug'] ?? $t['property_slug']); ?>" target="_blank" style="color: var(--color-gold); text-decoration: none;"><?php echo htmlspecialchars($t['title'] ?? $t['property_title']); ?></a>
                                                </h4>
                                                <div style="font-size: 0.88rem; color: #555; display: flex; gap: 1rem; flex-wrap: wrap;">
                                                    <span>👤 <strong><?php echo htmlspecialchars($buyer_name); ?></strong></span>
                                                    <?php if ($buyer_email): ?>
                                                        <span>📧 <a href="mailto:<?php echo htmlspecialchars($buyer_email); ?>" style="color: #444;"><?php echo htmlspecialchars($buyer_email); ?></a></span>
                                                    <?php endif; ?>
                                                    <?php if ($buyer_phone): ?>
                                                        <span>📞 <?php echo htmlspecialchars($buyer_phone); ?></span>
                                                        <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $buyer_phone); ?>" target="_blank" style="color: #25d366; text-decoration: none; font-weight: 600;">WhatsApp 💬</a>
                                                    <?php endif; ?>
                                                </div>
                                            </div>

                                            <!-- Status Action Buttons -->
                                            <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                                                <?php if ($t['status'] === 'pending'): ?>
                                                    <button type="button" onclick="updateTourStatus(<?php echo $t['id']; ?>, 'approved')" class="btn btn-gold" style="padding: 0.4rem 0.85rem; font-size: 0.8rem; font-weight: 600;">
                                                        ✓ Approve
                                                    </button>
                                                    <button type="button" onclick="updateTourStatus(<?php echo $t['id']; ?>, 'rejected')" class="btn btn-outline" style="padding: 0.4rem 0.85rem; font-size: 0.8rem; border-color: #dc3545; color: #dc3545;">
                                                        ✕ Decline
                                                    </button>
                                                <?php elseif ($t['status'] === 'approved'): ?>
                                                    <button type="button" onclick="updateTourStatus(<?php echo $t['id']; ?>, 'completed')" class="btn btn-gold" style="padding: 0.4rem 0.85rem; font-size: 0.8rem; font-weight: 600; background: #28a745; border-color: #28a745;">
                                                        ✓ Mark Completed
                                                    </button>
                                                    <button type="button" onclick="updateTourStatus(<?php echo $t['id']; ?>, 'cancelled')" class="btn btn-outline" style="padding: 0.4rem 0.85rem; font-size: 0.8rem; border-color: #6c757d; color: #6c757d;">
                                                        Cancel Tour
                                                    </button>
                                                <?php else: ?>
                                                    <button type="button" onclick="updateTourStatus(<?php echo $t['id']; ?>, 'approved')" class="btn btn-outline" style="padding: 0.4rem 0.85rem; font-size: 0.8rem;">
                                                        Re-Approve
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </div>

                                        <?php if (!empty($t['message'])): ?>
                                            <div style="background: #fdfaf4; padding: 0.65rem 1rem; border-radius: 4px; font-size: 0.88rem; color: #555; margin-bottom: 1rem;">
                                                <strong>Prospect Request:</strong> "<?php echo htmlspecialchars($t['message']); ?>"
                                            </div>
                                        <?php endif; ?>

                                        <!-- Meeting Link & Instructions -->
                                        <div style="display: grid; grid-template-columns: 1fr 1fr auto; gap: 0.75rem; align-items: center; background: #f9f9f9; padding: 0.85rem 1rem; border-radius: 6px;">
                                            <div>
                                                <label style="display: block; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: #666; margin-bottom: 0.25rem;">
                                                    🎥 Video Meeting Link (Google Meet / Zoom / WhatsApp)
                                                </label>
                                                <input type="url" id="tour-link-<?php echo $t['id']; ?>" value="<?php echo htmlspecialchars($t['meeting_link'] ?? ''); ?>" placeholder="https://meet.google.com/xyz or video call link" style="width: 100%; padding: 0.45rem 0.75rem; border: 1px solid #ccc; border-radius: 4px; font-size: 0.85rem;">
                                            </div>

                                            <div>
                                                <label style="display: block; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: #666; margin-bottom: 0.25rem;">
                                                    Private Agent Notes / Directions
                                                </label>
                                                <input type="text" id="tour-notes-<?php echo $t['id']; ?>" value="<?php echo htmlspecialchars($t['agent_notes'] ?? ''); ?>" placeholder="Special access instructions, gate codes, etc." style="width: 100%; padding: 0.45rem 0.75rem; border: 1px solid #ccc; border-radius: 4px; font-size: 0.85rem;">
                                            </div>

                                            <div style="align-self: flex-end;">
                                                <button type="button" onclick="saveTourDetails(<?php echo $t['id']; ?>)" class="btn btn-outline" style="padding: 0.45rem 0.85rem; font-size: 0.82rem; font-weight: 600; white-space: nowrap;">
                                                    Save Details
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- TAB 4: MESSAGES -->
                <div id="agent-content-messages" class="agent-tab-panel" style="display: none;">
                    <div class="dashboard-card" style="background: #fff; padding: 2rem; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.06);">
                        <h3 style="margin-bottom: 1.5rem; border-bottom: 1px solid var(--color-gray-200); padding-bottom: 0.75rem;">Client Inquiries & Live Chats</h3>
                        <?php if (empty($chat_sessions)): ?>
                            <p style="color: var(--color-gray-500);">No active conversations at this time.</p>
                        <?php else: ?>
                            <div style="display: flex; flex-direction: column; gap: 1rem;">
                                <?php foreach ($chat_sessions as $session): ?>
                                    <div style="border: 1px solid var(--color-gray-200); padding: 1.25rem; border-radius: 8px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                                        <div>
                                            <strong style="font-size: 1.05rem; display: block;"><?php echo $session['user_name'] ? htmlspecialchars($session['user_name']) : 'Guest Prospect'; ?></strong>
                                            <span style="color: var(--color-gray-500); font-size: 0.85rem;">Session ID: <code><?php echo htmlspecialchars(substr($session['session_id'], 0, 12)); ?>...</code></span>
                                        </div>
                                        <a href="../admin/chat.php?session=<?php echo urlencode($session['session_id']); ?>" class="btn btn-outline" style="padding: 0.4rem 1.2rem; font-size: 0.9rem;">Open Discussion</a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- TAB 3: AGENT PROFILE & BIO -->
                <div id="agent-content-profile" class="agent-tab-panel" style="display: none;">
                    <div class="dashboard-card" style="background: #fff; padding: 2.5rem; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.06);">
                        <h3 style="margin-bottom: 1.5rem; border-bottom: 1px solid var(--color-gray-200); padding-bottom: 0.75rem;">Agent Public Profile & Headshot</h3>
                        
                        <form method="POST" enctype="multipart/form-data">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="update_agent_profile">

                            <div style="display: flex; align-items: center; gap: 2rem; margin-bottom: 2rem; flex-wrap: wrap;">
                                <img id="agentAvatarPreview" src="<?php echo htmlspecialchars($agent_avatar_src); ?>" alt="Headshot" style="width: 100px; height: 100px; border-radius: 50%; object-fit: cover; border: 3px solid var(--color-gold);">
                                <div>
                                    <label style="display: block; font-weight: 600; font-size: 0.9rem; margin-bottom: 0.5rem;">Update Professional Headshot</label>
                                    <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif" onchange="previewAgentAvatar(this)" style="font-size: 0.85rem;">
                                    <small style="display: block; color: var(--color-gray-500); margin-top: 0.25rem;">Displayed publicly on Our Agents directory. JPG, PNG, WEBP, GIF (Max 5MB).</small>
                                </div>
                            </div>

                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">
                                <div>
                                    <label style="display: block; font-weight: 500; font-size: 0.85rem; text-transform: uppercase; margin-bottom: 0.5rem; color: var(--color-gray-600);">Full Name</label>
                                    <input type="text" name="name" required value="<?php echo htmlspecialchars($current_agent['name']); ?>" style="width: 100%; padding: 0.75rem 1rem; border: 1px solid var(--color-gray-300); border-radius: 6px; font-size: 0.95rem;">
                                </div>
                                <div>
                                    <label style="display: block; font-weight: 500; font-size: 0.85rem; text-transform: uppercase; margin-bottom: 0.5rem; color: var(--color-gray-600);">Direct Contact Phone / WhatsApp</label>
                                    <input type="tel" name="phone" placeholder="+251 911 234 567" value="<?php echo htmlspecialchars($current_agent['phone'] ?? ''); ?>" style="width: 100%; padding: 0.75rem 1rem; border: 1px solid var(--color-gray-300); border-radius: 6px; font-size: 0.95rem;">
                                </div>
                            </div>

                            <div style="margin-bottom: 1.5rem;">
                                <label style="display: block; font-weight: 500; font-size: 0.85rem; text-transform: uppercase; margin-bottom: 0.5rem; color: var(--color-gray-600);">Professional Bio & Experience</label>
                                <textarea name="bio" rows="5" placeholder="Share your experience, specialties, and luxury real estate advisory background with clients..." style="width: 100%; padding: 0.75rem 1rem; border: 1px solid var(--color-gray-300); border-radius: 6px; font-size: 0.95rem; font-family: inherit; resize: vertical;"><?php echo htmlspecialchars($current_agent['bio'] ?? ''); ?></textarea>
                            </div>

                            <div style="margin-bottom: 2rem;">
                                <label style="display: block; font-weight: 500; font-size: 0.85rem; text-transform: uppercase; margin-bottom: 0.5rem; color: var(--color-gray-600);">Agent Email Address</label>
                                <input type="email" disabled value="<?php echo htmlspecialchars($current_agent['email']); ?>" style="width: 100%; padding: 0.75rem 1rem; border: 1px solid var(--color-gray-300); border-radius: 6px; font-size: 0.95rem; background: #e9ecef; cursor: not-allowed;">
                            </div>

                            <button type="submit" class="btn btn-gold" style="padding: 0.85rem 2rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; border: none; cursor: pointer;">Save Agent Profile</button>
                        </form>
                    </div>
                </div>

                <!-- TAB 4: AGENT PASSWORD -->
                <div id="agent-content-security" class="agent-tab-panel" style="display: none;">
                    <div class="dashboard-card" style="background: #fff; padding: 2.5rem; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.06);">
                        <h3 style="margin-bottom: 1.5rem; border-bottom: 1px solid var(--color-gray-200); padding-bottom: 0.75rem;">Change Agent Password</h3>
                        
                        <form method="POST">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="change_agent_password">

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

                            <button type="submit" class="btn btn-gold" style="padding: 0.85rem 2rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; border: none; cursor: pointer;">Update Agent Password</button>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </div>
</section>

<style>
    .agent-nav-tab {
        color: var(--color-gray-700);
        background: transparent;
        transition: all 0.2s;
    }
    .agent-nav-tab:hover {
        background: #f1f3f5;
        color: #2c3e50;
    }
    .agent-nav-tab.active-agent-tab {
        background: linear-gradient(135deg, #2c3e50 0%, #1a252f 100%);
        color: #fff !important;
    }
</style>

<script>
window.csrfToken = '<?php echo generate_csrf_token(); ?>';

function showAgentTab(tabId) {
    document.querySelectorAll('.agent-tab-panel').forEach(panel => panel.style.display = 'none');
    document.querySelectorAll('.agent-nav-tab').forEach(btn => btn.classList.remove('active-agent-tab'));

    const activePanel = document.getElementById('agent-content-' + tabId);
    const activeBtn = document.getElementById('agent-tab-btn-' + tabId);
    if (activePanel) activePanel.style.display = 'block';
    if (activeBtn) activeBtn.classList.add('active-agent-tab');
}

function previewAgentAvatar(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('agentAvatarPreview').src = e.target.result;
        }
        reader.readAsDataURL(input.files[0]);
    }
}

// 1. Asynchronous Lead Status & Notes Updates
async function updateInquiryStatus(inquiryId, newStatus) {
    const alertBox = document.getElementById('leadStatusAlert');
    try {
        const formData = new FormData();
        formData.append('csrf_token', window.csrfToken);
        formData.append('action', 'update_status');
        formData.append('inquiry_id', inquiryId);
        formData.append('status', newStatus);

        const res = await fetch('../api/contact.php', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();

        if (res.ok && data.success) {
            alertBox.style.display = 'block';
            alertBox.style.background = '#d4edda';
            alertBox.style.color = '#155724';
            alertBox.style.border = '1px solid #c3e6cb';
            alertBox.innerHTML = '✓ Inquiry status updated to: <strong>' + newStatus + '</strong>';

            const badge = document.getElementById('inquiry-badge-' + inquiryId);
            if (badge) {
                const styles = {
                    'new': { bg: '#e8f4fd', color: '#1976d2', border: '#bbdefb', label: 'New Lead' },
                    'contacted': { bg: '#f3e5f5', color: '#7b1fa2', border: '#e1bee7', label: 'Contacted' },
                    'converted': { bg: '#e8f5e9', color: '#2e7d32', border: '#c8e6c9', label: 'Converted / Deal' },
                    'closed': { bg: '#f5f5f5', color: '#616161', border: '#e0e0e0', label: 'Closed' }
                };
                const s = styles[newStatus] || styles['new'];
                badge.style.background = s.bg;
                badge.style.color = s.color;
                badge.style.borderColor = s.border;
                badge.textContent = s.label;
            }
        } else {
            alertBox.style.display = 'block';
            alertBox.style.background = '#f8d7da';
            alertBox.style.color = '#721c24';
            alertBox.style.border = '1px solid #f5c6cb';
            alertBox.innerHTML = '⚠ ' + (data.error || 'Failed to update inquiry status.');
        }
    } catch (err) {
        alertBox.style.display = 'block';
        alertBox.style.background = '#f8d7da';
        alertBox.style.color = '#721c24';
        alertBox.style.border = '1px solid #f5c6cb';
        alertBox.innerHTML = '⚠ Network error while updating inquiry.';
    }
}

async function saveInquiryNotes(inquiryId) {
    const alertBox = document.getElementById('leadStatusAlert');
    const notesInput = document.getElementById('inquiry-notes-' + inquiryId);
    const notes = notesInput ? notesInput.value.trim() : '';
    const statusSelect = document.getElementById('inquiry-status-' + inquiryId);
    const status = statusSelect ? statusSelect.value : 'new';

    try {
        const formData = new FormData();
        formData.append('csrf_token', window.csrfToken);
        formData.append('action', 'update_status');
        formData.append('inquiry_id', inquiryId);
        formData.append('status', status);
        formData.append('notes', notes);

        const res = await fetch('../api/contact.php', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();

        if (res.ok && data.success) {
            alertBox.style.display = 'block';
            alertBox.style.background = '#d4edda';
            alertBox.style.color = '#155724';
            alertBox.style.border = '1px solid #c3e6cb';
            alertBox.innerHTML = '✓ Inquiry notes successfully saved!';
        } else {
            alertBox.style.display = 'block';
            alertBox.style.background = '#f8d7da';
            alertBox.style.color = '#721c24';
            alertBox.style.border = '1px solid #f5c6cb';
            alertBox.innerHTML = '⚠ ' + (data.error || 'Failed to save notes.');
        }
    } catch (err) {
        alertBox.style.display = 'block';
        alertBox.style.background = '#f8d7da';
        alertBox.style.color = '#721c24';
        alertBox.style.border = '1px solid #f5c6cb';
        alertBox.innerHTML = '⚠ Network error while saving notes.';
    }
}

// 2. Asynchronous Tour Status & Meeting Link Updates
async function updateTourStatus(tourId, newStatus) {
    const alertBox = document.getElementById('tourStatusAlert');
    const linkInput = document.getElementById('tour-link-' + tourId);
    const notesInput = document.getElementById('tour-notes-' + tourId);
    const meetingLink = linkInput ? linkInput.value.trim() : '';
    const agentNotes = notesInput ? notesInput.value.trim() : '';

    try {
        const formData = new FormData();
        formData.append('csrf_token', window.csrfToken);
        formData.append('action', 'update_status');
        formData.append('tour_id', tourId);
        formData.append('status', newStatus);
        formData.append('meeting_link', meetingLink);
        formData.append('agent_notes', agentNotes);

        const res = await fetch('../api/tours.php', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();

        if (res.ok && data.success) {
            alertBox.style.display = 'block';
            alertBox.style.background = '#d4edda';
            alertBox.style.color = '#155724';
            alertBox.style.border = '1px solid #c3e6cb';
            alertBox.innerHTML = '✓ Tour schedule updated to: <strong>' + newStatus + '</strong>' + (newStatus === 'approved' ? ' (Confirmation email dispatched to client).' : '');

            const badge = document.getElementById('tour-badge-' + tourId);
            if (badge) {
                const styles = {
                    'pending': { bg: '#fff8e1', color: '#f57f17', border: '#ffe082', label: 'Pending Approval' },
                    'approved': { bg: '#e8f5e9', color: '#2e7d32', border: '#a5d6a7', label: 'Confirmed & Approved' },
                    'rejected': { bg: '#ffebee', color: '#c62828', border: '#ef9a9a', label: 'Declined' },
                    'completed': { bg: '#e3f2fd', color: '#1565c0', border: '#90caf9', label: 'Completed' },
                    'cancelled': { bg: '#f5f5f5', color: '#616161', border: '#e0e0e0', label: 'Cancelled' }
                };
                const s = styles[newStatus] || styles['pending'];
                badge.style.background = s.bg;
                badge.style.color = s.color;
                badge.style.borderColor = s.border;
                badge.textContent = s.label;
            }
        } else {
            alertBox.style.display = 'block';
            alertBox.style.background = '#f8d7da';
            alertBox.style.color = '#721c24';
            alertBox.style.border = '1px solid #f5c6cb';
            alertBox.innerHTML = '⚠ ' + (data.error || 'Failed to update tour status.');
        }
    } catch (err) {
        alertBox.style.display = 'block';
        alertBox.style.background = '#f8d7da';
        alertBox.style.color = '#721c24';
        alertBox.style.border = '1px solid #f5c6cb';
        alertBox.innerHTML = '⚠ Network error while updating tour.';
    }
}

async function saveTourDetails(tourId) {
    const alertBox = document.getElementById('tourStatusAlert');
    const linkInput = document.getElementById('tour-link-' + tourId);
    const notesInput = document.getElementById('tour-notes-' + tourId);
    const meetingLink = linkInput ? linkInput.value.trim() : '';
    const agentNotes = notesInput ? notesInput.value.trim() : '';

    try {
        const formData = new FormData();
        formData.append('csrf_token', window.csrfToken);
        formData.append('action', 'update_status');
        formData.append('tour_id', tourId);
        // keep current status if possible, default approved if link is added, or query badge
        const badge = document.getElementById('tour-badge-' + tourId);
        let currentStatus = 'pending';
        if (badge && badge.textContent.includes('Confirmed')) currentStatus = 'approved';
        formData.append('status', currentStatus);
        formData.append('meeting_link', meetingLink);
        formData.append('agent_notes', agentNotes);

        const res = await fetch('../api/tours.php', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();

        if (res.ok && data.success) {
            alertBox.style.display = 'block';
            alertBox.style.background = '#d4edda';
            alertBox.style.color = '#155724';
            alertBox.style.border = '1px solid #c3e6cb';
            alertBox.innerHTML = '✓ Video meeting link and agent notes saved successfully!';
        } else {
            alertBox.style.display = 'block';
            alertBox.style.background = '#f8d7da';
            alertBox.style.color = '#721c24';
            alertBox.style.border = '1px solid #f5c6cb';
            alertBox.innerHTML = '⚠ ' + (data.error || 'Failed to save tour details.');
        }
    } catch (err) {
        alertBox.style.display = 'block';
        alertBox.style.background = '#f8d7da';
        alertBox.style.color = '#721c24';
        alertBox.style.border = '1px solid #f5c6cb';
        alertBox.innerHTML = '⚠ Network error while saving tour details.';
    }
}

// Auto open tab from URL hash if present
window.addEventListener('DOMContentLoaded', () => {
    const hash = window.location.hash.replace('#', '');
    if (hash && ['listings', 'leads', 'tours', 'messages', 'profile', 'security'].includes(hash)) {
        showAgentTab(hash);
    }
});
</script>

<?php require_once '../includes/agent_footer.php'; ?>
