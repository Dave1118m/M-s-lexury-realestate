<?php
require_once '../includes/auth.php';
if (!is_logged_in() || (!is_admin() && !is_agent())) redirect('../pages/login.php');

$is_agent = is_agent();
$user_id = $_SESSION['user_id'];

if ($is_agent) {
    $stmt = db()->prepare("SELECT p.*, c.name AS category_name FROM properties p LEFT JOIN categories c ON p.category_id = c.id WHERE p.agent_id = ? ORDER BY p.created_at DESC");
    $stmt->execute([$user_id]);
    $properties = $stmt->fetchAll();
} else {
    $properties = db()->query("SELECT p.*, c.name AS category_name FROM properties p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.created_at DESC")->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo get_csrf_token(); ?>">
    <title>Manage Properties - Hawassa Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/luxury.css">
    <style>
        .admin-layout { display: flex; min-height: 100vh; }
        .admin-sidebar { width: 250px; background: var(--color-black); color: var(--color-white); padding: 2rem 1rem; }
        .admin-sidebar h3 { color: var(--color-gold); margin-bottom: 2rem; }
        .admin-sidebar a { display: block; color: var(--color-gray-300); padding: 0.75rem 0; border-bottom: 1px solid rgba(255,255,255,0.05); }
        .admin-sidebar a:hover { color: var(--color-gold); }
        .admin-main { flex: 1; padding: 2rem; background: var(--color-gray-50); }
        table { width: 100%; background: white; border-radius: 8px; box-shadow: var(--shadow-md); border-collapse: collapse; }
        th, td { padding: 1rem; text-align: left; border-bottom: 1px solid var(--color-gray-200); }
        th { background: var(--color-gray-100); font-weight: 600; font-size: 0.85rem; text-transform: uppercase; }
        .btn-sm { padding: 0.5rem 1rem; font-size: 0.8rem; }
    </style>
</head>
<body>
    <div class="admin-layout">
        <aside class="admin-sidebar">
            <h3><?php echo $is_agent ? 'Agent Portal' : 'Hawassa Admin'; ?></h3>
            <a href="dashboard.php">📊 Dashboard</a>
            <a href="properties.php" style="color: var(--color-gold);">🏠 Properties</a>
            <a href="inquiries.php">📋 Leads & Inquiries</a>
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
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h2>Manage Properties</h2>
                <a href="property_form.php" class="btn btn-gold btn-sm">+ Add Property</a>
            </div>
            <input type="text" id="tableSearch" placeholder="Search properties..." style="width: 100%; padding: 0.75rem; margin-bottom: 1rem; border: 1px solid var(--color-gray-300); border-radius: 4px;">
            <table>
                <thead>
                    <tr>
                        <th style="width: 50px;">ID</th>
                        <th style="width: 90px;">Photo</th>
                        <th>Title & Location</th>
                        <th>Price</th>
                        <th>Type</th>
                        <th>Destination</th>
                        <th>Status</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($properties as $p): ?>
                        <tr>
                            <td><strong>#<?php echo $p['id']; ?></strong></td>
                            <td>
                                <a href="../pages/property.php?slug=<?php echo urlencode($p['slug']); ?>" target="_blank" title="View Property on Site">
                                    <img src="../api/image.php?id=<?php echo $p['id']; ?>&size=small" 
                                         alt="<?php echo htmlspecialchars($p['title']); ?>" 
                                         style="width: 75px; height: 52px; object-fit: cover; border-radius: 6px; border: 1px solid var(--color-gray-200); display: block;"
                                         onerror="this.onerror=null; this.src='../assets/images/placeholder.jpg';">
                                </a>
                            </td>
                            <td>
                                <div style="font-weight: 600; font-size: 0.95rem;">
                                    <a href="property_form.php?id=<?php echo $p['id']; ?>" style="color: var(--color-black); text-decoration: none;">
                                        <?php echo htmlspecialchars($p['title']); ?>
                                    </a>
                                </div>
                                <small style="color: var(--color-gray-500); font-size: 0.8rem;">
                                    📍 <?php echo htmlspecialchars($p['city'] . ', ' . $p['state']); ?>
                                </small>
                            </td>
                            <td style="font-weight: 700; color: var(--color-gold);"><?php echo format_price($p['price']); ?></td>
                            <td><span style="font-size: 0.85rem; background: var(--color-gray-100); padding: 0.2rem 0.5rem; border-radius: 4px;"><?php echo htmlspecialchars($p['property_type']); ?></span></td>
                            <td><?php echo htmlspecialchars($p['category_name'] ?? '—'); ?></td>
                            <td>
                                <?php 
                                $badgeBg = match($p['status']) {
                                    'active' => '#27ae60',
                                    'reserved' => '#f39c12',
                                    'pending' => '#3498db',
                                    'sold' => '#e74c3c',
                                    default => '#95a5a6'
                                };
                                ?>
                                <span style="display: inline-block; padding: 0.2rem 0.6rem; border-radius: 20px; font-size: 0.75rem; font-weight: 700; color: #fff; background: <?php echo $badgeBg; ?>; text-transform: uppercase;">
                                    <?php echo $p['status']; ?>
                                </span>
                            </td>
                            <td style="text-align: right;">
                                <a href="property_form.php?id=<?php echo $p['id']; ?>" class="btn btn-dark btn-sm">Edit</a>
                                <button class="btn btn-sm btn-delete" data-id="<?php echo $p['id']; ?>" style="background: #e74c3c; color: white; border: none; cursor: pointer;">Delete</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </main>
    </div>
    <script src="../assets/js/admin.js"></script>
</body>
</html>