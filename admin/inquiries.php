<?php
/**
 * Hawassa Luxury Real Estate - Admin Inquiries & Lead Management
 */
require_once '../includes/auth.php';
if (!is_logged_in() || (!is_admin() && !is_agent())) {
    redirect('../pages/login.php');
}

$is_agent = is_agent();
$user_id = $_SESSION['user_id'];
$db = db();

// Filters & Search
$status_filter = $_GET['status'] ?? 'all';
$agent_filter = $_GET['agent_id'] ?? 'all';
$search = trim($_GET['search'] ?? '');

// Base Query
$where_clauses = [];
$params = [];

if ($is_agent) {
    $where_clauses[] = "(i.agent_id = ? OR (i.agent_id IS NULL AND p.agent_id = ?))";
    $params[] = $user_id;
    $params[] = $user_id;
} elseif ($agent_filter !== 'all' && is_numeric($agent_filter)) {
    $where_clauses[] = "(i.agent_id = ? OR (i.agent_id IS NULL AND p.agent_id = ?))";
    $params[] = (int)$agent_filter;
    $params[] = (int)$agent_filter;
}

if ($status_filter !== 'all') {
    $where_clauses[] = "i.status = ?";
    $params[] = $status_filter;
}

if (!empty($search)) {
    $where_clauses[] = "(i.name LIKE ? OR i.email LIKE ? OR i.phone LIKE ? OR p.title LIKE ? OR i.message LIKE ?)";
    $like_term = "%{$search}%";
    $params[] = $like_term;
    $params[] = $like_term;
    $params[] = $like_term;
    $params[] = $like_term;
    $params[] = $like_term;
}

$where_sql = !empty($where_clauses) ? 'WHERE ' . implode(' AND ', $where_clauses) : '';

$stmt = $db->prepare("
    SELECT i.*, 
           p.title as property_title, p.slug as property_slug, p.price as property_price,
           u.name as agent_name, u.email as agent_email, u.avatar as agent_avatar
    FROM inquiries i
    LEFT JOIN properties p ON i.property_id = p.id
    LEFT JOIN users u ON i.agent_id = u.id
    {$where_sql}
    ORDER BY i.created_at DESC
");
$stmt->execute($params);
$inquiries = $stmt->fetchAll();

// Count stats
if ($is_agent) {
    $total_cnt = (int)$db->prepare("SELECT COUNT(*) FROM inquiries i LEFT JOIN properties p ON i.property_id = p.id WHERE i.agent_id = ? OR (i.agent_id IS NULL AND p.agent_id = ?)")->execute([$user_id, $user_id]) ? $db->prepare("SELECT COUNT(*) FROM inquiries i LEFT JOIN properties p ON i.property_id = p.id WHERE i.agent_id = ? OR (i.agent_id IS NULL AND p.agent_id = ?)")->fetchColumn() : 0;
    $new_cnt = $db->query("SELECT COUNT(*) FROM inquiries i LEFT JOIN properties p ON i.property_id = p.id WHERE (i.agent_id = {$user_id} OR (i.agent_id IS NULL AND p.agent_id = {$user_id})) AND i.status = 'new'")->fetchColumn();
    $contacted_cnt = $db->query("SELECT COUNT(*) FROM inquiries i LEFT JOIN properties p ON i.property_id = p.id WHERE (i.agent_id = {$user_id} OR (i.agent_id IS NULL AND p.agent_id = {$user_id})) AND i.status = 'contacted'")->fetchColumn();
    $converted_cnt = $db->query("SELECT COUNT(*) FROM inquiries i LEFT JOIN properties p ON i.property_id = p.id WHERE (i.agent_id = {$user_id} OR (i.agent_id IS NULL AND p.agent_id = {$user_id})) AND i.status = 'converted'")->fetchColumn();
} else {
    $new_cnt = $db->query("SELECT COUNT(*) FROM inquiries WHERE status = 'new'")->fetchColumn();
    $contacted_cnt = $db->query("SELECT COUNT(*) FROM inquiries WHERE status = 'contacted'")->fetchColumn();
    $converted_cnt = $db->query("SELECT COUNT(*) FROM inquiries WHERE status = 'converted'")->fetchColumn();
    $total_cnt = $db->query("SELECT COUNT(*) FROM inquiries")->fetchColumn();
}

// All agents list for filtering/reassigning if admin
$all_agents = [];
if (!$is_agent) {
    $all_agents = $db->query("SELECT id, name, email FROM users WHERE role = 'agent' ORDER BY name ASC")->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo get_csrf_token(); ?>">
    <title>Inquiries & Leads - Hawassa Luxury Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/luxury.css">
    <style>
        .admin-layout { display: flex; min-height: 100vh; }
        .admin-sidebar { width: 250px; background: var(--color-black); color: var(--color-white); padding: 2rem 1rem; flex-shrink: 0; }
        .admin-sidebar h3 { color: var(--color-gold); margin-bottom: 2rem; font-size: 1.15rem; }
        .admin-sidebar a { display: block; color: var(--color-gray-300); padding: 0.75rem 0; border-bottom: 1px solid rgba(255,255,255,0.05); text-decoration: none; font-size: 0.95rem; }
        .admin-sidebar a:hover, .admin-sidebar a.active { color: var(--color-gold); }
        .admin-main { flex: 1; padding: 2.5rem; background: var(--color-gray-50); overflow-x: auto; }
        
        .stat-badge-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; margin-bottom: 2rem; }
        .stat-mini-card { background: #fff; padding: 1.25rem; border-radius: 8px; box-shadow: var(--shadow-sm); border-top: 3px solid var(--color-gold); }
        .stat-mini-card .val { font-size: 1.8rem; font-weight: 700; color: #111; margin-bottom: 0.2rem; }
        .stat-mini-card .lbl { font-size: 0.8rem; text-transform: uppercase; color: #666; letter-spacing: 0.05em; }

        .filter-panel { background: #fff; padding: 1.25rem; border-radius: 8px; margin-bottom: 2rem; box-shadow: var(--shadow-sm); display: flex; gap: 1rem; flex-wrap: wrap; align-items: center; }
        .inquiry-table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 8px; overflow: hidden; box-shadow: var(--shadow-sm); }
        .inquiry-table th, .inquiry-table td { padding: 1rem 1.25rem; text-align: left; border-bottom: 1px solid #edf2f7; font-size: 0.9rem; }
        .inquiry-table th { background: #f8fafc; font-weight: 600; text-transform: uppercase; font-size: 0.78rem; color: #475569; letter-spacing: 0.05em; }
        .inquiry-table tr:hover { background: #fdfdfd; }
    </style>
</head>
<body>
    <div class="admin-layout">
        <aside class="admin-sidebar">
            <h3><?php echo $is_agent ? 'Agent Portal' : 'Hawassa Admin'; ?></h3>
            <a href="dashboard.php">📊 Dashboard</a>
            <a href="properties.php">🏠 Properties</a>
            <a href="inquiries.php" class="active">📋 Leads & Inquiries</a>
            <a href="tours.php">📅 Tour Schedules</a>
            <a href="reservations.php">💳 Reservations</a>
            <?php if (!$is_agent): ?>
                <a href="agents.php">👥 Agents</a>
            <?php endif; ?>
            <a href="blog.php">📝 Blog</a>
            <?php if (!$is_agent): ?>
                <a href="users.php">👤 Users</a>
            <?php endif; ?>
            <a href="logout.php" style="color: #e74c3c;">🚪 Logout</a>
            <a href="../pages/agent_dashboard.php" style="color: #3498db; margin-top: 1rem; border-top: 1px solid rgba(255,255,255,0.1); padding-top: 1rem;">⬅️ Back to Frontend</a>
        </aside>

        <main class="admin-main">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
                <div>
                    <h2 style="margin: 0; font-family: 'Playfair Display', serif; font-size: 2rem;">Brokerage Lead CRM</h2>
                    <p style="color: var(--color-gray-500); margin: 0.25rem 0 0;">Manage inbound prospect inquiries, update conversion pipelines, and review client messages.</p>
                </div>
            </div>

            <div id="adminLeadAlert" style="display: none; padding: 0.85rem 1.25rem; border-radius: 6px; font-size: 0.9rem; margin-bottom: 1.5rem;"></div>

            <!-- Stats Bar -->
            <div class="stat-badge-grid">
                <div class="stat-mini-card" style="border-top-color: #3498db;">
                    <div class="val"><?php echo (int)$total_cnt; ?></div>
                    <div class="lbl">Total Inquiries</div>
                </div>
                <div class="stat-mini-card" style="border-top-color: #f39c12;">
                    <div class="val"><?php echo (int)$new_cnt; ?></div>
                    <div class="lbl">New Leads</div>
                </div>
                <div class="stat-mini-card" style="border-top-color: #9b59b6;">
                    <div class="val"><?php echo (int)$contacted_cnt; ?></div>
                    <div class="lbl">In Progress / Contacted</div>
                </div>
                <div class="stat-mini-card" style="border-top-color: #2ecc71;">
                    <div class="val"><?php echo (int)$converted_cnt; ?></div>
                    <div class="lbl">Converted Deals</div>
                </div>
            </div>

            <!-- Filters -->
            <form method="GET" class="filter-panel">
                <div style="flex: 1; min-width: 220px;">
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search by name, email, phone, property..." style="width: 100%; padding: 0.6rem 0.85rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.9rem;">
                </div>

                <div>
                    <select name="status" style="padding: 0.6rem 0.85rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.9rem; background: #fff;">
                        <option value="all">All Statuses</option>
                        <option value="new" <?php echo $status_filter === 'new' ? 'selected' : ''; ?>>New Lead</option>
                        <option value="contacted" <?php echo $status_filter === 'contacted' ? 'selected' : ''; ?>>Contacted</option>
                        <option value="converted" <?php echo $status_filter === 'converted' ? 'selected' : ''; ?>>Converted</option>
                        <option value="closed" <?php echo $status_filter === 'closed' ? 'selected' : ''; ?>>Closed</option>
                    </select>
                </div>

                <?php if (!$is_agent && !empty($all_agents)): ?>
                    <div>
                        <select name="agent_id" style="padding: 0.6rem 0.85rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.9rem; background: #fff;">
                            <option value="all">All Agents</option>
                            <?php foreach ($all_agents as $ag): ?>
                                <option value="<?php echo $ag['id']; ?>" <?php echo $agent_filter == $ag['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($ag['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <button type="submit" class="btn btn-gold" style="padding: 0.6rem 1.25rem; font-size: 0.9rem;">Filter Leads</button>
                <?php if ($status_filter !== 'all' || !empty($search) || $agent_filter !== 'all'): ?>
                    <a href="inquiries.php" class="btn btn-outline" style="padding: 0.6rem 1rem; font-size: 0.9rem;">Reset</a>
                <?php endif; ?>
            </form>

            <!-- Table of Inquiries -->
            <?php if (empty($inquiries)): ?>
                <div style="background: #fff; padding: 3rem; text-align: center; border-radius: 8px; color: #64748b;">
                    <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">📭</div>
                    <h3 style="margin: 0 0 0.5rem; color: #1e293b;">No Inquiries Found</h3>
                    <p style="margin: 0;">Try adjusting your search criteria or status filter.</p>
                </div>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table class="inquiry-table">
                        <thead>
                            <tr>
                                <th>Prospect Client</th>
                                <th>Target Property</th>
                                <th>Assigned Agent</th>
                                <th>Message</th>
                                <th>Status Pipeline</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($inquiries as $inq): 
                                $status_badge_colors = [
                                    'new' => ['bg' => '#e8f4fd', 'color' => '#1976d2', 'border' => '#bbdefb', 'label' => 'New Lead'],
                                    'contacted' => ['bg' => '#f3e5f5', 'color' => '#7b1fa2', 'border' => '#e1bee7', 'label' => 'Contacted'],
                                    'converted' => ['bg' => '#e8f5e9', 'color' => '#2e7d32', 'border' => '#c8e6c9', 'label' => 'Converted'],
                                    'closed' => ['bg' => '#f5f5f5', 'color' => '#616161', 'border' => '#e0e0e0', 'label' => 'Closed']
                                ];
                                $sb = $status_badge_colors[$inq['status']] ?? $status_badge_colors['new'];
                            ?>
                                <tr id="inquiry-row-<?php echo $inq['id']; ?>">
                                    <td>
                                        <strong style="color: #0f172a; font-size: 0.95rem;"><?php echo htmlspecialchars($inq['name']); ?></strong>
                                        <div style="font-size: 0.8rem; color: #64748b; margin-top: 0.2rem;">
                                            <a href="mailto:<?php echo htmlspecialchars($inq['email']); ?>" style="color: var(--color-gold); text-decoration: none;"><?php echo htmlspecialchars($inq['email']); ?></a>
                                        </div>
                                        <?php if (!empty($inq['phone'])): ?>
                                            <div style="font-size: 0.8rem; color: #475569; margin-top: 0.15rem;">
                                                📞 <?php echo htmlspecialchars($inq['phone']); ?>
                                                &bull; <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $inq['phone']); ?>" target="_blank" style="color: #25d366; font-weight: 600;">WhatsApp</a>
                                            </div>
                                        <?php endif; ?>
                                        <div style="font-size: 0.75rem; color: #94a3b8; margin-top: 0.25rem;">
                                            🕒 Preferred: <?php echo htmlspecialchars($inq['preferred_time'] ?? 'Anytime'); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if (!empty($inq['property_title'])): ?>
                                            <a href="../pages/property.php?slug=<?php echo htmlspecialchars($inq['property_slug']); ?>" target="_blank" style="font-weight: 600; color: #1e293b; text-decoration: underline;">
                                                <?php echo htmlspecialchars($inq['property_title']); ?>
                                            </a>
                                            <div style="color: var(--color-gold); font-size: 0.8rem; font-weight: 700; margin-top: 0.15rem;">
                                                <?php echo format_price($inq['property_price']); ?>
                                            </div>
                                        <?php else: ?>
                                            <span style="color: #64748b; font-style: italic;">General Inquiry</span>
                                        <?php endif; ?>
                                        <div style="font-size: 0.75rem; color: #94a3b8; margin-top: 0.2rem;">
                                            <?php echo date('M j, Y - g:i A', strtotime($inq['created_at'])); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span style="font-weight: 600; color: #334155;">
                                            <?php echo htmlspecialchars($inq['agent_name'] ?? ADMIN_NAME); ?>
                                        </span>
                                        <div style="font-size: 0.75rem; color: #64748b;">
                                            <?php echo htmlspecialchars($inq['agent_email'] ?? ADMIN_EMAIL); ?>
                                        </div>
                                    </td>
                                    <td style="max-width: 280px;">
                                        <div style="background: #f8fafc; padding: 0.6rem 0.8rem; border-radius: 4px; font-size: 0.82rem; color: #334155; line-height: 1.4; border-left: 2px solid var(--color-gold);">
                                            <?php echo nl2br(htmlspecialchars($inq['message'])); ?>
                                        </div>
                                        <?php if (!empty($inq['notes'])): ?>
                                            <div style="margin-top: 0.35rem; font-size: 0.75rem; color: #64748b; font-style: italic;">
                                                <strong>Notes:</strong> <?php echo htmlspecialchars($inq['notes']); ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <select onchange="updateInquiryStatus(<?php echo $inq['id']; ?>, this.value)" style="padding: 0.35rem 0.6rem; border: 1px solid #cbd5e1; border-radius: 4px; font-size: 0.82rem; font-weight: 600; background: <?php echo $sb['bg']; ?>; color: <?php echo $sb['color']; ?>;">
                                            <option value="new" <?php echo $inq['status'] === 'new' ? 'selected' : ''; ?>>🔵 New Lead</option>
                                            <option value="contacted" <?php echo $inq['status'] === 'contacted' ? 'selected' : ''; ?>>🟣 Contacted</option>
                                            <option value="converted" <?php echo $inq['status'] === 'converted' ? 'selected' : ''; ?>>🟢 Converted</option>
                                            <option value="closed" <?php echo $inq['status'] === 'closed' ? 'selected' : ''; ?>>⚫ Closed</option>
                                        </select>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 0.5rem; align-items: center;">
                                            <button type="button" onclick="promptAddNotes(<?php echo $inq['id']; ?>, '<?php echo htmlspecialchars(addslashes($inq['notes'] ?? '')); ?>')" class="btn btn-outline btn-sm" title="Add / Edit Notes" style="padding: 0.35rem 0.65rem; font-size: 0.8rem;">
                                                📝 Notes
                                            </button>
                                            <?php if (!$is_agent): ?>
                                                <button type="button" onclick="deleteInquiry(<?php echo $inq['id']; ?>)" class="btn btn-outline btn-sm" title="Delete Inquiry" style="padding: 0.35rem 0.65rem; font-size: 0.8rem; border-color: #ef4444; color: #ef4444;">
                                                    🗑️
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const alertBox = document.getElementById('adminLeadAlert');

    function showAlert(msg, isSuccess = true) {
        alertBox.style.display = 'block';
        alertBox.style.background = isSuccess ? '#d4edda' : '#f8d7da';
        alertBox.style.color = isSuccess ? '#155724' : '#721c24';
        alertBox.style.border = isSuccess ? '1px solid #c3e6cb' : '1px solid #f5c6cb';
        alertBox.innerHTML = (isSuccess ? '✓ ' : '⚠ ') + msg;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    async function updateInquiryStatus(inquiryId, newStatus) {
        try {
            const formData = new FormData();
            formData.append('csrf_token', csrfToken);
            formData.append('action', 'update_status');
            formData.append('inquiry_id', inquiryId);
            formData.append('status', newStatus);

            const res = await fetch('../api/contact.php', { method: 'POST', body: formData });
            const data = await res.json();
            if (res.ok && data.success) {
                showAlert('Inquiry #' + inquiryId + ' status updated to ' + newStatus);
            } else {
                showAlert(data.error || 'Failed to update status', false);
            }
        } catch (e) {
            showAlert('Network error updating inquiry status', false);
        }
    }

    async function promptAddNotes(inquiryId, currentNotes) {
        const notes = prompt('Enter internal notes for this lead:', currentNotes);
        if (notes === null) return;

        try {
            const formData = new FormData();
            formData.append('csrf_token', csrfToken);
            formData.append('action', 'update_status');
            formData.append('inquiry_id', inquiryId);
            formData.append('notes', notes);

            const res = await fetch('../api/contact.php', { method: 'POST', body: formData });
            const data = await res.json();
            if (res.ok && data.success) {
                showAlert('Notes saved successfully.');
                setTimeout(() => location.reload(), 800);
            } else {
                showAlert(data.error || 'Failed to save notes', false);
            }
        } catch (e) {
            showAlert('Network error saving notes', false);
        }
    }

    async function deleteInquiry(inquiryId) {
        if (!confirm('Are you sure you want to permanently delete this inquiry?')) return;

        try {
            const formData = new FormData();
            formData.append('csrf_token', csrfToken);
            formData.append('action', 'delete');
            formData.append('inquiry_id', inquiryId);

            const res = await fetch('../api/contact.php', { method: 'POST', body: formData });
            const data = await res.json();
            if (res.ok && data.success) {
                document.getElementById('inquiry-row-' + inquiryId)?.remove();
                showAlert('Inquiry record deleted.');
            } else {
                showAlert(data.error || 'Failed to delete inquiry', false);
            }
        } catch (e) {
            showAlert('Network error deleting inquiry', false);
        }
    }
    </script>
</body>
</html>
