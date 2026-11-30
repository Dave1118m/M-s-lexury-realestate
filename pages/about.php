<?php
/**
 * Hawassa Luxury Real Estate - About Us & Agency Heritage
 */
require_once '../includes/header.php';
?>

<!-- Hero Section with Stunning Background Image -->
<section class="about-hero" style="position: relative; min-height: 80vh; display: flex; align-items: center; justify-content: center; overflow: hidden;">
    <!-- Background Image -->
    <div style="position: absolute; inset: 0; z-index: 0;">
        <img src="https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=2400&q=85"
             alt="Lake Hawassa luxury architecture"
             style="width: 100%; height: 100%; object-fit: cover; animation: heroZoom 30s ease-in-out infinite alternate;">
    </div>
    <!-- Gradient Overlay -->
    <div style="position: absolute; inset: 0; background: linear-gradient(180deg, rgba(0,0,0,0.35) 0%, rgba(0,0,0,0.65) 50%, rgba(0,0,0,0.9) 100%); z-index: 1;"></div>
    <!-- Content -->
    <div class="container" style="position: relative; z-index: 2; text-align: center; color: #fff; max-width: 850px; padding: 2rem;">
        <div style="display: inline-block; border: 1px solid rgba(201,169,110,0.5); padding: 0.4rem 1.5rem; border-radius: 30px; margin-bottom: 2rem; backdrop-filter: blur(4px); background: rgba(201,169,110,0.08);">
            <span style="font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.2em; color: #C9A96E; font-weight: 600;">Est. 2012 &bull; Hawassa, Ethiopia</span>
        </div>
        <h1 style="font-family: 'Playfair Display', serif; font-size: clamp(2.5rem, 6vw, 4.2rem); color: #fff; margin-bottom: 1.5rem; line-height: 1.15; text-shadow: 0 4px 20px rgba(0,0,0,0.4);">
            Defining Luxury Real Estate<br><span style="color: #C9A96E;">Across Ethiopia</span>
        </h1>
        <p style="font-size: 1.15rem; line-height: 1.8; opacity: 0.9; max-width: 700px; margin: 0 auto 2.5rem; text-shadow: 0 2px 8px rgba(0,0,0,0.5);">
            For over a decade, Hawassa Luxury Real Estate PLC has stood as Ethiopia’s benchmark for bespoke residential acquisitions, lakefront estates, and verified institutional property investments.
        </p>
        <!-- Stats Row -->
        <div style="display: flex; justify-content: center; gap: 3.5rem; flex-wrap: wrap;">
            <div style="text-align: center;">
                <div style="font-family: 'Playfair Display', serif; font-size: 2.5rem; font-weight: 700; color: #C9A96E;">12+</div>
                <div style="font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.12em; opacity: 0.8; margin-top: 0.3rem;">Years of Integrity</div>
            </div>
            <div style="text-align: center;">
                <div style="font-family: 'Playfair Display', serif; font-size: 2.5rem; font-weight: 700; color: #C9A96E;">2.8B+</div>
                <div style="font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.12em; opacity: 0.8; margin-top: 0.3rem;">ETB Closed Volume</div>
            </div>
            <div style="text-align: center;">
                <div style="font-family: 'Playfair Display', serif; font-size: 2.5rem; font-weight: 700; color: #C9A96E;">100%</div>
                <div style="font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.12em; opacity: 0.8; margin-top: 0.3rem;">Verified Title Deeds</div>
            </div>
        </div>
    </div>
    <!-- Scroll Indicator -->
    <div style="position: absolute; bottom: 2rem; left: 50%; transform: translateX(-50%); z-index: 2; text-align: center; animation: bounce 2s infinite;">
        <div style="width: 28px; height: 45px; border: 2px solid rgba(255,255,255,0.4); border-radius: 14px; position: relative; margin: 0 auto 0.5rem;">
            <div style="width: 4px; height: 10px; background: #C9A96E; border-radius: 2px; position: absolute; top: 6px; left: 50%; transform: translateX(-50%); animation: scrollDot 2s infinite;"></div>
        </div>
        <span style="font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.15em; color: rgba(255,255,255,0.5);">Scroll</span>
    </div>
</section>

<style>
@keyframes heroZoom {
    0% { transform: scale(1); }
    100% { transform: scale(1.08); }
}
@keyframes bounce {
    0%, 100% { transform: translateX(-50%) translateY(0); }
    50% { transform: translateX(-50%) translateY(8px); }
}
@keyframes scrollDot {
    0% { opacity: 1; top: 6px; }
    100% { opacity: 0; top: 24px; }
}
</style>

<!-- Our Story Section -->
<section style="padding: 6rem 0;">
    <div class="container">
        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 4rem;">
            <div style="flex: 1; min-width: 320px;" class="fade-up">
                <div style="display: inline-block; border: 1px solid rgba(201,169,110,0.4); padding: 0.3rem 1.2rem; border-radius: 20px; margin-bottom: 1.5rem;">
                    <span style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.15em; color: #C9A96E; font-weight: 600;">Our Legacy</span>
                </div>
                <h2 style="font-family: 'Playfair Display', serif; font-size: 2.5rem; margin-bottom: 1.5rem; color: var(--color-black);">The Hawassa Heritage</h2>
                <div class="gold-line" style="margin-bottom: 2rem;"></div>
                <p style="font-size: 1.05rem; line-height: 1.8; color: var(--color-gray-700); margin-bottom: 1.5rem;">
                    Headquartered on Lake View Boulevard in Hawassa, the capital of the Sidama Region, Hawassa Luxury Real Estate PLC was established to redefine how high-value properties are bought, sold, and transacted across Ethiopia.
                </p>
                <p style="font-size: 1.05rem; line-height: 1.8; color: var(--color-gray-700); margin-bottom: 1.5rem;">
                    We specialize in prime waterfront estates around Lake Hawassa, executive diplomatic villas in Addis Ababa (Bole, Old Airport, Kazanchis), and scenic leisure sanctuaries throughout the Great Rift Valley, Bishoftu crater lakes, and Lake Tana in Bahir Dar.
                </p>
                <p style="font-size: 1.05rem; line-height: 1.8; color: var(--color-gray-700);">
                    Every listing in our exclusive portfolio undergoes strict legal scrutiny by our in-house municipal land experts, guaranteeing unencumbered freehold and long-term leasehold title deeds (Kartaa) before presentation to our clients.
                </p>
            </div>
            <div style="flex: 1; min-width: 320px;" class="fade-up">
                <img src="https://images.unsplash.com/photo-1570129477492-45c003edd2be?auto=format&fit=crop&w=800&q=80" alt="Lake Hawassa Luxury Residence" style="width: 100%; border-radius: 12px; box-shadow: 0 20px 50px rgba(0,0,0,0.12);">
            </div>
        </div>
    </div>
</section>

<!-- Leadership & Verification Advisory Section -->
<section style="padding: 6rem 0; background: var(--color-cream);">
    <div class="container">
        <div style="display: flex; flex-wrap: wrap-reverse; align-items: center; gap: 4rem;">
            <div style="flex: 1; min-width: 320px;" class="fade-up">
                <img src="https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=800&q=80" alt="Executive Real Estate Advisory" style="width: 100%; border-radius: 12px; box-shadow: 0 20px 50px rgba(0,0,0,0.12);">
            </div>
            <div style="flex: 1; min-width: 320px;" class="fade-up">
                <div style="display: inline-block; border: 1px solid rgba(201,169,110,0.4); padding: 0.3rem 1.2rem; border-radius: 20px; margin-bottom: 1.5rem;">
                    <span style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.15em; color: #C9A96E; font-weight: 600;">Executive Trust</span>
                </div>
                <h2 style="font-family: 'Playfair Display', serif; font-size: 2.5rem; margin-bottom: 1.5rem; color: var(--color-black);">The Escrow & Title Guarantee</h2>
                <div class="gold-line" style="margin-bottom: 2rem;"></div>
                <p style="font-size: 1.05rem; line-height: 1.8; color: var(--color-gray-700); margin-bottom: 1.5rem;">
                    Under the leadership of our Senior Managing Broker and Board of Directors, our firm operates on a foundational philosophy: complete transparency and fiduciary protection for local and diaspora buyers.
                </p>
                <div style="background: #fff; padding: 1.5rem; border-radius: 8px; border-left: 4px solid var(--color-gold); margin-bottom: 1.5rem; box-shadow: var(--shadow-sm);">
                    <strong style="color: var(--color-black); font-size: 1.05rem; display: block; margin-bottom: 0.5rem;">Our 4-Pillar Buyer Guarantee:</strong>
                    <ul style="margin: 0; padding-left: 1.25rem; font-size: 0.95rem; line-height: 1.7; color: var(--color-gray-600);">
                        <li><strong>Title Authentication:</strong> Official municipal land registry check before property listing.</li>
                        <li><strong>Bank Escrow Accounts:</strong> Secured client holding deposits in regulated Commercial Bank of Ethiopia (CBE) and private commercial banks.</li>
                        <li><strong>Diaspora Remittance Support:</strong> Seamless banking documentation compliant with National Bank of Ethiopia foreign exchange guidelines.</li>
                        <li><strong>Zero Hidden Fees:</strong> Transparent contractual commitments with written hold agreements.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Prime Regions Portfolio -->
<section style="padding: 6rem 0; background: var(--color-black); color: #fff;">
    <div class="container">
        <div style="text-align: center; max-width: 800px; margin: 0 auto 4rem; padding: 0 1rem;">
            <div style="display: inline-block; border: 1px solid rgba(201,169,110,0.4); padding: 0.3rem 1.2rem; border-radius: 20px; margin-bottom: 1.5rem;">
                <span style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.15em; color: #C9A96E; font-weight: 600;">Geographic Scope</span>
            </div>
            <h2 style="font-family: 'Playfair Display', serif; font-size: 2.8rem; margin-bottom: 1.5rem; color: #fff; line-height: 1.2;">Ethiopia's Premier Destinations</h2>
            <div class="gold-line" style="margin: 0 auto 2rem;"></div>
            <p style="font-size: 1.1rem; line-height: 1.8; color: var(--color-gray-400);">
                From the shores of Lake Hawassa to the vibrant skyline of Addis Ababa and the tranquility of the Rift Valley, our curated portfolio represents the nation's finest architectural accomplishments.
            </p>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 2rem;">
            <!-- Gallery Item 1 -->
            <div style="position: relative; overflow: hidden; border-radius: 8px; aspect-ratio: 4/3;" class="portfolio-item-card">
                <img src="https://images.unsplash.com/photo-1512917774080-9991f1c4c750?auto=format&fit=crop&w=800&q=80" alt="Lake Hawassa Waterfront" style="width: 100%; height: 100%; object-fit: cover; transition: transform 0.6s cubic-bezier(0.25, 1, 0.5, 1);">
                <div style="position: absolute; inset: 0; background: linear-gradient(180deg, rgba(0,0,0,0) 40%, rgba(0,0,0,0.85) 100%); display: flex; flex-direction: column; justify-content: flex-end; padding: 2rem;">
                    <span style="font-family: 'Inter', sans-serif; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 2px; color: #C9A96E; margin-bottom: 0.5rem;">Lake Hawassa</span>
                    <h3 style="font-family: 'Playfair Display', serif; font-size: 1.35rem; color: #fff; margin: 0; font-weight: 500;">Waterfront Villas & Estates</h3>
                </div>
            </div>

            <!-- Gallery Item 2 -->
            <div style="position: relative; overflow: hidden; border-radius: 8px; aspect-ratio: 4/3;" class="portfolio-item-card">
                <img src="https://images.unsplash.com/photo-1502672260266-1c1ef2d93688?auto=format&fit=crop&w=800&q=80" alt="Addis Ababa Sky Residences" style="width: 100%; height: 100%; object-fit: cover; transition: transform 0.6s cubic-bezier(0.25, 1, 0.5, 1);">
                <div style="position: absolute; inset: 0; background: linear-gradient(180deg, rgba(0,0,0,0) 40%, rgba(0,0,0,0.85) 100%); display: flex; flex-direction: column; justify-content: flex-end; padding: 2rem;">
                    <span style="font-family: 'Inter', sans-serif; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 2px; color: #C9A96E; margin-bottom: 0.5rem;">Addis Ababa</span>
                    <h3 style="font-family: 'Playfair Display', serif; font-size: 1.35rem; color: #fff; margin: 0; font-weight: 500;">Bole & Diplomatic Penthouses</h3>
                </div>
            </div>

            <!-- Gallery Item 3 -->
            <div style="position: relative; overflow: hidden; border-radius: 8px; aspect-ratio: 4/3;" class="portfolio-item-card">
                <img src="https://images.unsplash.com/photo-1613490493576-7fde63acd811?auto=format&fit=crop&w=800&q=80" alt="Bishoftu Crater Lakes" style="width: 100%; height: 100%; object-fit: cover; transition: transform 0.6s cubic-bezier(0.25, 1, 0.5, 1);">
                <div style="position: absolute; inset: 0; background: linear-gradient(180deg, rgba(0,0,0,0) 40%, rgba(0,0,0,0.85) 100%); display: flex; flex-direction: column; justify-content: flex-end; padding: 2rem;">
                    <span style="font-family: 'Inter', sans-serif; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 2px; color: #C9A96E; margin-bottom: 0.5rem;">Bishoftu & Langano</span>
                    <h3 style="font-family: 'Playfair Display', serif; font-size: 1.35rem; color: #fff; margin: 0; font-weight: 500;">Crater Lake Resort Homes</h3>
                </div>
            </div>

            <!-- Gallery Item 4 -->
            <div style="position: relative; overflow: hidden; border-radius: 8px; aspect-ratio: 4/3;" class="portfolio-item-card">
                <img src="https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=800&q=80" alt="Lake Tana & Arba Minch" style="width: 100%; height: 100%; object-fit: cover; transition: transform 0.6s cubic-bezier(0.25, 1, 0.5, 1);">
                <div style="position: absolute; inset: 0; background: linear-gradient(180deg, rgba(0,0,0,0) 40%, rgba(0,0,0,0.85) 100%); display: flex; flex-direction: column; justify-content: flex-end; padding: 2rem;">
                    <span style="font-family: 'Inter', sans-serif; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 2px; color: #C9A96E; margin-bottom: 0.5rem;">Bahir Dar & Arba Minch</span>
                    <h3 style="font-family: 'Playfair Display', serif; font-size: 1.35rem; color: #fff; margin: 0; font-weight: 500;">Shoreline Panorama Sanctuaries</h3>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
.portfolio-item-card:hover img {
    transform: scale(1.08);
}
.portfolio-item-card:hover div {
    background: linear-gradient(180deg, rgba(0,0,0,0.2) 20%, rgba(0,0,0,0.9) 100%) !important;
}
</style>

<!-- CTA Section -->
<section style="padding: 6rem 0; text-align: center;">
    <div class="container fade-up">
        <h2 style="font-family: 'Playfair Display', serif; font-size: 2.5rem; margin-bottom: 1.5rem; color: var(--color-black);">Acquire Your Dream Property in Hawassa</h2>
        <p style="font-size: 1.15rem; color: var(--color-gray-500); margin-bottom: 2rem; max-width: 650px; margin-left: auto; margin-right: auto; line-height: 1.8;">
            Connect directly with our senior brokerage executives in Hawassa or schedule a private consultation.
        </p>
        <div style="display: flex; justify-content: center; gap: 1rem; flex-wrap: wrap;">
            <a href="<?php echo SITE_URL; ?>/pages/search.php" class="btn btn-gold" style="font-size: 1rem; padding: 0.85rem 2.25rem;">Explore Luxury Listings</a>
            <a href="<?php echo SITE_URL; ?>/pages/contact.php" class="btn btn-outline" style="font-size: 1rem; padding: 0.85rem 2.25rem;">Contact Executive Office</a>
        </div>
    </div>
</section>

<?php require_once '../includes/footer.php'; ?>
