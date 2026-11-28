    </main>
    <!-- Footer -->
    <footer class="main-footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-col">
                    <h4><?php echo get_setting('site_name'); ?></h4>
                    <p style="font-size: 0.9rem; line-height: 1.6; color: var(--color-gray-400); margin-bottom: 1rem;">
                        Ethiopia's premier luxury real estate advisory and brokerage firm. Connecting discerning domestic and diaspora buyers with verified high-value residential, waterfront, and commercial properties.
                    </p>
                    <div class="footer-contact" style="font-size: 0.85rem; line-height: 1.6; color: var(--color-gray-400);">
                        <strong style="color: var(--color-gold);">Headquarters:</strong><br>
                        Lake View Boulevard, Millennium Plaza Tower, 5th Floor<br>
                        Hawassa, Sidama National Regional State, Ethiopia<br>
                        <span style="display: inline-block; margin-top: 0.4rem;">
                            <i class="icon-phone"></i> +251 46 220 8900 &bull; +251 97 588 2554
                        </span><br>
                        <span><i class="icon-mail"></i> info@hawassarealestate.com</span>
                    </div>
                </div>
                <div class="footer-col">
                    <h4>Properties & Advisory</h4>
                    <ul>
                        <li><a href="<?php echo SITE_URL; ?>/pages/search.php">Search All Properties</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/pages/search.php?type=sale">Luxury Villas & Estates</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/pages/search.php?type=rent">Executive Long-Term Rentals</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/pages/about.php">About Our Firm & Heritage</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/pages/agents.php">Our Private Brokers</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/pages/blog.php">Market Reports & Insights</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>Prime Destinations</h4>
                    <ul>
                        <?php foreach (array_slice($categories, 0, 6) as $cat): 
                            $cname = trim($cat['name']);
                            if ($cname === '' || $cname === '.') continue;
                        ?>
                            <li><a href="<?php echo SITE_URL; ?>/pages/search.php?category=<?php echo urlencode($cat['slug']); ?>"><?php echo htmlspecialchars($cat['name']); ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>Governance & Escrow</h4>
                    <ul>
                        <li><a href="<?php echo SITE_URL; ?>/pages/terms.php">Terms & Conditions</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/pages/privacy.php">Privacy & Data Policy</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/pages/disclaimer.php">Brokerage & Title Disclaimer</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/pages/announcements.php">Special Investment Programs</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/pages/contact.php">Private Concierge & Escrow Desk</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/pages/login.php">Agent & Staff Portal</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <div style="display: flex; justify-content: center; gap: 1.5rem; flex-wrap: wrap; margin-bottom: 0.8rem; font-size: 0.85rem;">
                    <a href="<?php echo SITE_URL; ?>/pages/terms.php" style="color: var(--color-gray-400); text-decoration: none;">Terms of Use</a>
                    <span style="color: rgba(255,255,255,0.2);">&bull;</span>
                    <a href="<?php echo SITE_URL; ?>/pages/privacy.php" style="color: var(--color-gray-400); text-decoration: none;">Privacy Policy</a>
                    <span style="color: rgba(255,255,255,0.2);">&bull;</span>
                    <a href="<?php echo SITE_URL; ?>/pages/disclaimer.php" style="color: var(--color-gray-400); text-decoration: none;">Statutory Disclaimer</a>
                </div>
                <p style="margin-bottom: 0.4rem;">&copy; <?php echo date('Y'); ?> Hawassa Luxury Real Estate PLC. All rights reserved.</p>
                <p style="font-size: 0.75rem; color: var(--color-gray-600); margin: 0;">
                    Licensed Corporate Brokerage &bull; Ministry of Trade & Regional Integration &bull; Sidama Regional State Bureau of Trade & Industry (TIN: 0048291048)
                </p>
            </div>
        </div>
    </footer>

    <!-- Luxury Cookie & Preference Consent Banner -->
    <div id="hlre-cookie-banner" style="display: none; position: fixed; bottom: 0; left: 0; right: 0; z-index: 9999; background: rgba(18, 18, 18, 0.96); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); border-top: 1px solid rgba(200, 169, 110, 0.45); box-shadow: 0 -8px 30px rgba(0,0,0,0.5); padding: 1.25rem 0; color: #fff;">
        <div class="container" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1.25rem;">
            <div style="flex: 1; min-width: 280px;">
                <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem;">
                    <span style="color: var(--color-gold); font-size: 0.8rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em;">Privacy & Experience Preferences</span>
                </div>
                <p style="font-size: 0.85rem; line-height: 1.5; color: #ccc; margin: 0;">
                    We use cookies and local storage to secure transaction escrow, remember your currency selection (ETB / USD), and provide an optimal luxury real estate advisory experience. Review our <a href="<?php echo SITE_URL; ?>/pages/privacy.php" style="color: var(--color-gold); text-decoration: underline;">Privacy Policy</a> and <a href="<?php echo SITE_URL; ?>/pages/terms.php" style="color: var(--color-gold); text-decoration: underline;">Terms</a>.
                </p>
            </div>
            <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                <button type="button" id="hlre-cookie-decline" style="background: transparent; border: 1px solid rgba(255,255,255,0.25); color: #ddd; padding: 0.5rem 1.1rem; border-radius: 4px; font-size: 0.8rem; font-weight: 600; cursor: pointer; transition: all 0.2s ease;">
                    Essential Only
                </button>
                <button type="button" id="hlre-cookie-accept" style="background: var(--color-gold); border: 1px solid var(--color-gold); color: #000; padding: 0.5rem 1.3rem; border-radius: 4px; font-size: 0.8rem; font-weight: 700; cursor: pointer; transition: all 0.2s ease; box-shadow: 0 2px 8px rgba(200, 169, 110, 0.3);">
                    Accept All
                </button>
            </div>
        </div>
    </div>

    <script>
    (function() {
        const consent = localStorage.getItem('hlre_cookie_consent');
        const banner = document.getElementById('hlre-cookie-banner');
        if (!consent && banner) {
            banner.style.display = 'block';
        }

        const acceptBtn = document.getElementById('hlre-cookie-accept');
        const declineBtn = document.getElementById('hlre-cookie-decline');

        if (acceptBtn) {
            acceptBtn.addEventListener('click', function() {
                localStorage.setItem('hlre_cookie_consent', 'accepted');
                if (banner) {
                    banner.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
                    banner.style.opacity = '0';
                    banner.style.transform = 'translateY(20px)';
                    setTimeout(() => banner.style.display = 'none', 300);
                }
            });
        }

        if (declineBtn) {
            declineBtn.addEventListener('click', function() {
                localStorage.setItem('hlre_cookie_consent', 'essential');
                if (banner) {
                    banner.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
                    banner.style.opacity = '0';
                    banner.style.transform = 'translateY(20px)';
                    setTimeout(() => banner.style.display = 'none', 300);
                }
            });
        }
    })();
    </script>

    <script src="<?php echo SITE_URL; ?>/assets/js/main.js"></script>
    <?php if (basename($_SERVER['PHP_SELF']) == 'search.php'): ?>
        <script src="<?php echo SITE_URL; ?>/assets/js/search.js?v=2"></script>
    <?php endif; ?>
</body>
</html>
