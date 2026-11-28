<?php
/**
 * Hawassa Luxury Real Estate - Admin Tour Schedules Management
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
$type_filter = $_GET['tour_type'] ?? 'all';
$agent_filter = $_GET['agent_id'] ?? 'all';
$search = trim($_GET['search'] ?? '');

$where_clauses = [];
$params = [];

if ($is_agent) {
    $where_clauses[] = "(ts.agent_id = ? OR p.agent_id = ?)";
    $params[] = $user_id;
    $params[] = $user_id;
} elseif ($agent_filter !== 'all' && is_numeric($agent_filter)) {
    $where_clauses[] = "(ts.agent_id = ? OR p.agent_id = ?)";
    $params[] = (int)$agent_filter;
    $params[] = (int)$agent_filter;
}

if ($status_filter !== 'all') {
    $where_clauses[] = "ts.status = ?";
    $params[] = $status_filter;
}

if ($type_filter !== 'all') {
    $where_clauses[] = "ts.tour_type = ?";
    $params[] = $type_filter;
}

if (!empty($search)) {
    $where_clauses[] = "(ts.guest_name LIKE ? OR ts.guest_email LIKE ? OR ts.guest_phone LIKE ? OR u_member.name LIKE ? OR u_member.email LIKE ? OR p.title LIKE ?)";
    $like = "%{$search}%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$where_sql = !empty($where_clauses) ? 'WHERE ' . implode(' AND ', $where_clauses) : '';

$stmt = $db->prepare("
    SELECT ts.*,
           p.title as property_title, p.slug as property_slug, p.price as property_price,
           u_member.name as member_name, u_member.email as member_email, u_member.phone as member_phone,
           u_agent.name as agent_name, u_agent.email as agent_email
    FROM tour_schedules ts
    JOIN properties p ON ts.property_id = p.id
    LEFT JOIN users u_member ON ts.user_id = u_member.id
    LEFT JOIN users u_agent ON ts.agent_id = u_agent.id
    {$where_sql}
    ORDER BY ts.tour_date ASC, ts.tour_time ASC
");
$stmt->execute($params);
$tours = $stmt->fetchAll();

// Stats calculation
if ($is_agent) {
    $agent_where = "(ts.agent_id = {$user_id} OR p.agent_id = {$user_id})";
    $total_tours = $db->query("SELECT COUNT(*) FROM tour_schedules ts JOIN properties p ON ts.property_id = p.id WHERE {$agent_where}")->fetchColumn();
    $pending_tours = $db->query("SELECT COUNT(*) FROM tour_schedules ts JOIN properties p ON ts.property_id = p.id WHERE {$agent_where} AND ts.status = 'pending'")->fetchColumn();
    $approved_tours = $db->query("SELECT COUNT(*) FROM tour_schedules ts JOIN properties p ON ts.property_id = p.id WHERE {$agent_where} AND ts.status = 'approved'")->fetchColumn();
    $video_tours = $db->query("SELECT COUNT(*) FROM tour_schedules ts JOIN properties p ON ts.property_id = p.id WHERE {$agent_where} AND ts.tour_type = 'video'")->fetchColumn();
} else {
    $total_tours = $db->query("SELECT COUNT(*) FROM tour_schedules")->fetchColumn();
    $pending_tours = $db->query("SELECT COUNT(*) FROM tour_schedules WHERE status = 'pending'")->fetchColumn();
    $approved_tours = $db->query("SELECT COUNT(*) FROM tour_schedules WHERE status = 'approved'")->fetchColumn();
    $video_tours = $db->query("SELECT COUNT(*) FROM tour_schedules WHERE tour_type = 'video'")->fetchColumn();
}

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
    <title>Tour Schedules - Hawassa Luxury Admin</title>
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
        .tours-table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 8px; overflow: hidden; box-shadow: var(--shadow-sm); }
        .tours-table th, .tours-table td { padding: 1rem 1.25rem; text-align: left; border-bottom: 1px solid #edf2f7; font-size: 0.9rem; }
        .tours-table th { background: #f8fafc; font-weight: 600; text-transform: uppercase; font-size: 0.78rem; color: #475569; letter-spacing: 0.05em; }
        .tours-table tr:hover { background: #fdfdfd; }
    </style>
</head>
<body>
    <div class="admin-layout">
        <aside class="admin-sidebar">
            <h3><?php echo $is_agent ? 'Agent Portal' : 'Hawassa Admin'; ?></h3>
            <a href="dashboard.php">📊 Dashboard</a>
            <a href="properties.php">🏠 Properties</a>
            <a href="inquiries.php">📋 Leads & Inquiries</a>
            <a href="tours.php" class="active">📅 Tour Schedules</a>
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
                    <h2 style="margin: 0; font-family: 'Playfair Display', serif; font-size: 2rem;">Tour Scheduling Engine</h2>
                    <p style="color: var(--color-gray-500); margin: 0.25rem 0 0;">Manage in-person property walkthroughs and live virtual tours. Confirm appointments & assign video links.</p>
                </div>
            </div>

            <div id="adminTourAlert" style="display: none; padding: 0.85rem 1.25rem; border-radius: 6px; font-size: 0.9rem; margin-bottom: 1.5rem;"></div>

            <!-- Stats Bar -->
            <div class="stat-badge-grid">
                <div class="stat-mini-card" style="border-top-color: #3498db;">
                    <div class="val"><?php echo (int)$total_tours; ?></div>
                    <div class="lbl">Total Appointments</div>
                </div>
                <div class="stat-mini-card" style="border-top-color: #f1c40f;">
                    <div class="val"><?php echo (int)$pending_tours; ?></div>
                    <div class="lbl">Pending Approval</div>
                </div>
                <div class="stat-mini-card" style="border-top-color: #2ecc71;">
                    <div class="val"><?php echo (int)$approved_tours; ?></div>
                    <div class="lbl">Confirmed Tours</div>
                </div>
                <div class="stat-mini-card" style="border-top-color: #9b59b6;">
                    <div class="val"><?php echo (int)$video_tours; ?></div>
                    <div class="lbl">Live Video Tours</div>
                </div>
            </div>

            <!-- Filters -->
            <form method="GET" class="filter-panel">
                <div style="flex: 1; min-width: 220px;">
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search client name, email, property..." style="width: 100%; padding: 0.6rem 0.85rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.9rem;">
                </div>

                <div>
                    <select name="status" style="padding: 0.6rem 0.85rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.9rem; background: #fff;">
                        <option value="all">All Statuses</option>
                        <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="approved" <?php echo $status_filter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                        <option value="rejected" <?php echo $status_filter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                        <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </div>

                <div>
                    <select name="tour_type" style="padding: 0.6rem 0.85rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.9rem; background: #fff;">
                        <option value="all">All Tour Types</option>
                        <option value="in-person" <?php echo $type_filter === 'in-person' ? 'selected' : ''; ?>>🚶 In-Person</option>
                        <option value="video" <?php echo $type_filter === 'video' ? 'selected' : ''; ?>>🎥 Live Video</option>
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

                <button type="submit" class="btn btn-gold" style="padding: 0.6rem 1.25rem; font-size: 0.9rem;">Filter Tours</button>
                <?php if ($status_filter !== 'all' || $type_filter !== 'all' || !empty($search) || $agent_filter !== 'all'): ?>
                    <a href="tours.php" class="btn btn-outline" style="padding: 0.6rem 1rem; font-size: 0.9rem;">Reset</a>
                <?php endif; ?>
            </form>

            <!-- Table of Tours -->
            <?php if (empty($tours)): ?>
                <div style="background: #fff; padding: 3rem; text-align: center; border-radius: 8px; color: #64748b;">
                    <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">📅</div>
                    <h3 style="margin: 0 0 0.5rem; color: #1e293b;">No Tour Appointments Found</h3>
                    <p style="margin: 0;">Try adjusting your filter settings or search query.</p>
                </div>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table class="tours-table">
                        <thead>
                            <tr>
                                <th>Date & Time</th>
                                <th>Tour Type</th>
                                <th>Property</th>
                                <th>Client Details</th>
                                <th>Assigned Agent</th>
                                <th>Status</th>
                                <th>Meeting Link / Notes</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tours as $t): 
                                $client_name = $t['guest_name'] ?: ($t['member_name'] ?: 'Prospect Client');
                                $client_email = $t['guest_email'] ?: ($t['member_email'] ?: '');
                                $client_phone = $t['guest_phone'] ?: ($t['member_phone'] ?: '');

                                $status_badge_colors = [
                                    'pending' => ['bg' => '#fff8e1', 'color' => '#f57f17', 'border' => '#ffe082', 'label' => 'Pending'],
                                    'approved' => ['bg' => '#e8f5e9', 'color' => '#2e7d32', 'border' => '#a5d6a7', 'label' => 'Approved'],
                                    'rejected' => ['bg' => '#ffebee', 'color' => '#c62828', 'border' => '#ef9a9a', 'label' => 'Rejected'],
                                    'completed' => ['bg' => '#e3f2fd', 'color' => '#1565c0', 'border' => '#90caf9', 'label' => 'Completed'],
                                    'cancelled' => ['bg' => '#f5f5f5', 'color' => '#616161', 'border' => '#e0e0e0', 'label' => 'Cancelled']
                                ];
                                $sb = $status_badge_colors[$t['status']] ?? $status_badge_colors['pending'];
                            ?>
                                <tr id="tour-row-<?php echo $t['id']; ?>">
                                    <td>
                                        <strong style="color: #0f172a; font-size: 0.95rem; display: block;">
                                            <?php echo date('M j, Y', strtotime($t['tour_date'])); ?>
                                        </strong>
                                        <span style="font-size: 0.82rem; color: #64748b;">
                                            🕒 <?php echo date('g:i A', strtotime($t['tour_time'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span style="padding: 0.25rem 0.6rem; border-radius: 4px; font-size: 0.78rem; font-weight: 600; <?php echo $t['tour_type'] === 'video' ? 'background: #e1f5fe; color: #0277bd; border: 1px solid #b3e5fc;' : 'background: #fdfaf4; color: #8a6d3b; border: 1px solid var(--color-gold);'; ?>">
                                            <?php echo $t['tour_type'] === 'video' ? '🎥 Video' : '🚶 In-Person'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="../pages/property.php?slug=<?php echo htmlspecialchars($t['property_slug']); ?>" target="_blank" style="font-weight: 600; color: #1e293b; text-decoration: underline;">
                                            <?php echo htmlspecialchars($t['property_title']); ?>
                                        </a>
                                        <div style="color: var(--color-gold); font-size: 0.8rem; font-weight: 700; margin-top: 0.15rem;">
                                            <?php echo format_price($t['property_price']); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <strong style="color: #0f172a; font-size: 0.9rem;"><?php echo htmlspecialchars($client_name); ?></strong>
                                        <?php if ($client_email): ?>
                                            <div style="font-size: 0.8rem; color: #64748b;">
                                                <a href="mailto:<?php echo htmlspecialchars($client_email); ?>" style="color: var(--color-gold); text-decoration: none;"><?php echo htmlspecialchars($client_email); ?></a>
                                            </div>
                                        <?php endif; ?>
                                        <?php if ($client_phone): ?>
                                            <div style="font-size: 0.8rem; color: #475569; margin-top: 0.15rem;">
                                                📞 <?php echo htmlspecialchars($client_phone); ?>
                                                &bull; <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $client_phone); ?>" target="_blank" style="color: #25d366; font-weight: 600;">WhatsApp</a>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($t['message'])): ?>
                                            <div style="font-size: 0.75rem; color: #64748b; font-style: italic; margin-top: 0.25rem;">
                                                "<?php echo htmlspecialchars(mb_strimwidth($t['message'], 0, 70, '...')); ?>"
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span style="font-weight: 600; color: #334155;">
                                            <?php echo htmlspecialchars($t['agent_name'] ?? ADMIN_NAME); ?>
                                        </span>
                                        <div style="font-size: 0.75rem; color: #64748b;">
                                            <?php echo htmlspecialchars($t['agent_email'] ?? ADMIN_EMAIL); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <select onchange="updateTourStatus(<?php echo $t['id']; ?>, this.value)" style="padding: 0.35rem 0.6rem; border: 1px solid #cbd5e1; border-radius: 4px; font-size: 0.82rem; font-weight: 600; background: <?php echo $sb['bg']; ?>; color: <?php echo $sb['color']; ?>;">
                                            <option value="pending" <?php echo $t['status'] === 'pending' ? 'selected' : ''; ?>>🟡 Pending</option>
                                            <option value="approved" <?php echo $t['status'] === 'approved' ? 'selected' : ''; ?>>🟢 Approved</option>
                                            <option value="rejected" <?php echo $t['status'] === 'rejected' ? 'selected' : ''; ?>>🔴 Rejected</option>
                                            <option value="completed" <?php echo $t['status'] === 'completed' ? 'selected' : ''; ?>>🔵 Completed</option>
                                            <option value="cancelled" <?php echo $t['status'] === 'cancelled' ? 'selected' : ''; ?>>⚫ Cancelled</option>
                                        </select>
                                    </td>
                                    <td style="max-width: 200px;">
                                        <?php if (!empty($t['meeting_link'])): ?>
                                            <div style="font-size: 0.8rem; margin-bottom: 0.25rem;">
                                                <a href="<?php echo htmlspecialchars($t['meeting_link']); ?>" target="_blank" style="color: #2563eb; text-decoration: underline; word-break: break-all;">🎥 Open Link</a>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($t['agent_notes'])): ?>
                                            <div style="font-size: 0.75rem; color: #64748b; font-style: italic;">
                                                <?php echo htmlspecialchars($t['agent_notes']); ?>
                                            </div>
                                        <?php endif; ?>
                                        <button type="button" onclick="promptMeetingDetails(<?php echo $t['id']; ?>, '<?php echo htmlspecialchars(addslashes($t['meeting_link'] ?? '')); ?>', '<?php echo htmlspecialchars(addslashes($t['agent_notes'] ?? '')); ?>')" class="btn btn-outline btn-sm" style="padding: 0.25rem 0.5rem; font-size: 0.75rem; margin-top: 0.25rem;">
                                            🔗 Set Link/Notes
                                        </button>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 0.35rem; align-items: center;">
                                            <?php if ($t['status'] === 'pending'): ?>
                                                <button type="button" onclick="updateTourStatus(<?php echo $t['id']; ?>, 'approved')" class="btn btn-gold btn-sm" title="Approve" style="padding: 0.3rem 0.5rem; font-size: 0.78rem;">
                                                    ✓
                                                </button>
                                                <button type="button" onclick="updateTourStatus(<?php echo $t['id']; ?>, 'rejected')" class="btn btn-outline btn-sm" title="Decline" style="padding: 0.3rem 0.5rem; font-size: 0.78rem; border-color: #ef4444; color: #ef4444;">
                                                    ✕
                                                </button>
                                            <?php endif; ?>
                                            <?php if (!$is_agent): ?>
                                                <button type="button" onclick="deleteTour(<?php echo $t['id']; ?>)" class="btn btn-outline btn-sm" title="Delete" style="padding: 0.3rem 0.5rem; font-size: 0.78rem; border-color: #ef4444; color: #ef4444;">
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
    const alertBox = document.getElementById('adminTourAlert');

    function showAlert(msg, isSuccess = true) {
        alertBox.style.display = 'block';
        alertBox.style.background = isSuccess ? '#d4edda' : '#f8d7da';
        alertBox.style.color = isSuccess ? '#155724' : '#721c24';
        alertBox.style.border = isSuccess ? '1px solid #c3e6cb' : '1px solid #f5c6cb';
        alertBox.innerHTML = (isSuccess ? '✓ ' : '⚠ ') + msg;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    async function updateTourStatus(tourId, newStatus) {
        try {
            const formData = new FormData();
            formData.append('csrf_token', csrfToken);
            formData.append('action', 'update_status');
            formData.append('tour_id', tourId);
            formData.append('status', newStatus);

            const res = await fetch('../api/tours.php', { method: 'POST', body: formData });
            const data = await res.json();
            if (res.ok && data.success) {
                showAlert('Tour #' + tourId + ' updated to ' + newStatus + (newStatus === 'approved' ? ' (Email notification sent to client).' : ''));
                setTimeout(() => location.reload(), 1000);
            } else {
                showAlert(data.error || 'Failed to update tour status', false);
            }
        } catch (e) {
            showAlert('Network error updating tour status', false);
        }
    }

    async function promptMeetingDetails(tourId, currentLink, currentNotes) {
        const link = prompt('Enter Video Meeting Link (e.g. Google Meet, Zoom, WhatsApp):', currentLink);
        if (link === null) return;
        const notes = prompt('Enter Internal Agent Notes:', currentNotes);
        if (notes === null) return;

        try {
            const formData = new FormData();
            formData.append('csrf_token', csrfToken);
            formData.append('action', 'update_status');
            formData.append('tour_id', tourId);
            formData.append('status', 'approved'); // automatically ensure approved if link is set
            formData.append('meeting_link', link);
            formData.append('agent_notes', notes);

            const res = await fetch('../api/tours.php', { method: 'POST', body: formData });
            const data = await res.json();
            if (res.ok && data.success) {
                showAlert('Meeting link and notes saved. Client updated.');
                setTimeout(() => location.reload(), 800);
            } else {
                showAlert(data.error || 'Failed to save details', false);
            }
        } catch (e) {
            showAlert('Network error saving tour details', false);
        }
    }

    async function deleteTour(tourId) {
        if (!confirm('Are you sure you want to permanently delete this tour appointment?')) return;

        try {
            const formData = new FormData();
            formData.append('csrf_token', csrfToken);
            formData.append('action', 'delete');
            formData.append('tour_id', tourId);

            const res = await fetch('../api/tours.php', { method: 'POST', body: formData });
            const data = await res.json();
            if (res.ok && data.success) {
                document.getElementById('tour-row-' + tourId)?.remove();
                showAlert('Tour appointment deleted.');
            } else {
                showAlert(data.error || 'Failed to delete tour appointment', false);
            }
        } catch (e) {
            showAlert('Network error deleting tour appointment', false);
        }
    }
    </script>
</body>
</html>
