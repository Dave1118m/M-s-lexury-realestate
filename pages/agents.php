<?php
require_once '../includes/header.php';
$agents = get_agents(12);
?>

<section style="padding: 4rem 0;">
    <div class="container">
        <div class="breadcrumb">
            <a href="<?php echo SITE_URL; ?>">Home</a> &raquo; <span>Our Agents</span>
        </div>

        <h2 class="section-title">Our Exceptional Agents</h2>
        <p class="section-subtitle">Meet the dedicated professionals who make Hawassa the leader in luxury real estate</p>

        <div class="agent-grid">
            <?php foreach ($agents as $agent): 
                $avatar_url = !empty($agent['avatar']) ? (str_starts_with($agent['avatar'], 'http') ? $agent['avatar'] : SITE_URL . '/' . ltrim($agent['avatar'], '/')) : SITE_URL . '/assets/images/placeholder.jpg';
            ?>
                <div class="agent-card fade-up">
                    <img src="<?php echo htmlspecialchars($avatar_url); ?>" 
                         alt="<?php echo htmlspecialchars($agent['name']); ?>" 
                         class="agent-avatar" 
                         style="object-fit: cover;"
                         onerror="this.onerror=null; this.src='<?php echo SITE_URL; ?>/assets/images/placeholder.jpg';">
                    <h3><?php echo htmlspecialchars($agent['name']); ?></h3>
                    <p class="agent-title">Licensed Real Estate Specialist</p>
                    <p class="agent-contact" style="color: var(--color-gold); font-size: 0.85rem; margin-top: 0.25rem;">Verified Luxury Broker</p>
                    <p class="agent-contact" style="color: var(--color-gray-600); font-size: 0.82rem;">Inquiries via Platform Concierge</p>
                    <?php if (!empty($agent['bio'])): ?>
                        <p class="agent-bio" style="color: var(--color-gray-600); font-size: 0.88rem; margin-top: 0.75rem; line-height: 1.5; font-style: italic;">
                            "<?php echo htmlspecialchars(mb_strimwidth($agent['bio'], 0, 160, '...')); ?>"
                        </p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php require_once '../includes/footer.php'; ?>