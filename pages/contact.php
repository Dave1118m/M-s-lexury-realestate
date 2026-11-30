<?php
/**
 * Hawassa Luxury Real Estate - Private Concierge & Escrow Desk
 */
require_once '../includes/header.php';
?>

<!-- Hero Header Section -->
<section style="padding: 5rem 0 3rem; background: var(--color-cream); border-bottom: 1px solid var(--color-gray-200);">
    <div class="container" style="max-width: 900px; text-align: center;">
        <div style="display: inline-block; border: 1px solid rgba(201,169,110,0.4); padding: 0.3rem 1.2rem; border-radius: 20px; margin-bottom: 1rem;">
            <span style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.15em; color: var(--color-gold); font-weight: 600;">Executive Advisory & Concierge</span>
        </div>
        <h1 style="font-family: 'Playfair Display', serif; font-size: 2.8rem; margin-bottom: 1rem; color: var(--color-black);">Contact Our Firm</h1>
        <p style="color: var(--color-gray-500); font-size: 1.05rem; margin: 0; max-width: 650px; margin: 0 auto; line-height: 1.6;">
            Connect with our managing brokers for private property viewings, deed verification (Kartaa), portfolio acquisitions, or corporate escrow inquiries.
        </p>
    </div>
</section>

<!-- Main Contact Section -->
<section style="padding: 4rem 0 6rem; background: #fff;">
    <div class="container">
        <div style="display: grid; grid-template-columns: 1fr 1.2fr; gap: 3.5rem; align-items: start;">
            
            <!-- Left Column: Contact Cards & Office Details -->
            <div>
                <h2 style="font-family: 'Playfair Display', serif; font-size: 1.8rem; margin-bottom: 1rem; color: var(--color-black);">Corporate Headquarters</h2>
                <div style="width: 50px; height: 2px; background: var(--color-gold); margin-bottom: 1.5rem;"></div>

                <div style="background: var(--color-gray-50); border: 1px solid var(--color-gray-200); border-radius: 8px; padding: 1.75rem; margin-bottom: 2rem;">
                    <div style="display: flex; gap: 1rem; margin-bottom: 1.25rem;">
                        <span style="font-size: 1.5rem;">📍</span>
                        <div>
                            <strong style="color: var(--color-black); display: block; margin-bottom: 0.25rem;">Hawassa Millennium Plaza</strong>
                            <p style="color: var(--color-gray-600); margin: 0; font-size: 0.95rem; line-height: 1.6;">
                                Lake View Boulevard, Millennium Plaza Tower, 5th Floor<br>
                                Hawassa, Sidama National Regional State, Ethiopia
                            </p>
                        </div>
                    </div>

                    <div style="display: flex; gap: 1rem; margin-bottom: 1.25rem;">
                        <span style="font-size: 1.5rem;">🏢</span>
                        <div>
                            <strong style="color: var(--color-black); display: block; margin-bottom: 0.25rem;">Addis Ababa Liaison Office</strong>
                            <p style="color: var(--color-gray-600); margin: 0; font-size: 0.95rem; line-height: 1.6;">
                                Cameroon Street, Bole Medhanialem Corridor<br>
                                Addis Ababa, Ethiopia
                            </p>
                        </div>
                    </div>

                    <div style="display: flex; gap: 1rem; margin-bottom: 1.25rem;">
                        <span style="font-size: 1.5rem;">📞</span>
                        <div>
                            <strong style="color: var(--color-black); display: block; margin-bottom: 0.25rem;">Direct Telephone & WhatsApp</strong>
                            <p style="color: var(--color-gray-600); margin: 0; font-size: 0.95rem; line-height: 1.6;">
                                Office: +251 46 220 8900<br>
                                Managing Broker: +251 97 588 2554
                            </p>
                        </div>
                    </div>

                    <div style="display: flex; gap: 1rem;">
                        <span style="font-size: 1.5rem;">✉️</span>
                        <div>
                            <strong style="color: var(--color-black); display: block; margin-bottom: 0.25rem;">Official Correspondence</strong>
                            <p style="color: var(--color-gray-600); margin: 0; font-size: 0.95rem; line-height: 1.6;">
                                Inquiries: info@hawassarealestate.com<br>
                                Legal & Escrow: legal@hawassarealestate.com
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Office Operating Hours -->
                <div style="background: rgba(200, 169, 110, 0.08); border-left: 4px solid var(--color-gold); padding: 1.25rem; border-radius: 4px; margin-bottom: 2rem;">
                    <strong style="color: var(--color-black); font-size: 0.95rem; display: block; margin-bottom: 0.35rem;">Concierge Hours:</strong>
                    <span style="font-size: 0.9rem; color: var(--color-gray-700); line-height: 1.5; display: block;">
                        Monday &ndash; Friday: 8:30 AM &ndash; 6:30 PM (EAT)<br>
                        Saturday: 9:00 AM &ndash; 4:00 PM (EAT)<br>
                        Sunday: Private Viewings by Executive Appointment Only
                    </span>
                </div>

                <!-- Interactive Location Map -->
                <div style="border-radius: 8px; overflow: hidden; border: 1px solid var(--color-gray-300); height: 240px;" id="contactMap"></div>
            </div>

            <!-- Right Column: Interactive Consultation & Lead Form -->
            <div style="background: #fff; border: 1px solid var(--color-gray-200); border-radius: 12px; padding: 2.5rem; box-shadow: var(--shadow-md);">
                <div style="margin-bottom: 2rem;">
                    <span style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.1em; color: var(--color-gold); font-weight: 700;">Direct Inquiry</span>
                    <h3 style="font-family: 'Playfair Display', serif; font-size: 1.8rem; margin: 0.25rem 0 0.5rem; color: var(--color-black);">Send Us a Message</h3>
                    <p style="color: var(--color-gray-500); font-size: 0.92rem; margin: 0;">Our executive advisory team responds to all formal inquiries within 4 business hours.</p>
                </div>

                <div id="contactAlert" style="display: none; padding: 1rem; border-radius: 6px; margin-bottom: 1.5rem; font-size: 0.95rem;"></div>

                <form id="publicContactForm">
                    <?php echo csrf_field(); ?>
                    
                    <!-- Anti-Spam Honeypot Field -->
                    <div style="display: none;">
                        <input type="text" name="website" tabindex="-1" autocomplete="off">
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem; margin-bottom: 1.25rem;">
                        <div>
                            <label style="display: block; font-size: 0.85rem; font-weight: 600; color: var(--color-gray-700); margin-bottom: 0.4rem;">Full Legal Name *</label>
                            <input type="text" name="name" required placeholder="Ato / W/ro / Dr." style="width: 100%; padding: 0.75rem; border: 1px solid var(--color-gray-300); border-radius: 6px; font-size: 0.95rem; font-family: inherit;">
                        </div>
                        <div>
                            <label style="display: block; font-size: 0.85rem; font-weight: 600; color: var(--color-gray-700); margin-bottom: 0.4rem;">Email Address *</label>
                            <input type="email" name="email" required placeholder="your.name@domain.com" style="width: 100%; padding: 0.75rem; border: 1px solid var(--color-gray-300); border-radius: 6px; font-size: 0.95rem; font-family: inherit;">
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem; margin-bottom: 1.25rem;">
                        <div>
                            <label style="display: block; font-size: 0.85rem; font-weight: 600; color: var(--color-gray-700); margin-bottom: 0.4rem;">Telephone / WhatsApp *</label>
                            <input type="tel" name="phone" required placeholder="+251 9..." style="width: 100%; padding: 0.75rem; border: 1px solid var(--color-gray-300); border-radius: 6px; font-size: 0.95rem; font-family: inherit;">
                        </div>
                        <div>
                            <label style="display: block; font-size: 0.85rem; font-weight: 600; color: var(--color-gray-700); margin-bottom: 0.4rem;">Preferred Contact Time</label>
                            <select name="preferred_time" style="width: 100%; padding: 0.75rem; border: 1px solid var(--color-gray-300); border-radius: 6px; font-size: 0.95rem; font-family: inherit; background: #fff;">
                                <option value="Morning (9 AM - 12 PM)">Morning (9 AM - 12 PM EAT)</option>
                                <option value="Afternoon (12 PM - 5 PM)">Afternoon (12 PM - 5 PM EAT)</option>
                                <option value="Evening (5 PM - 8 PM)">Evening (5 PM - 8 PM EAT)</option>
                                <option value="Anytime">Anytime via WhatsApp</option>
                            </select>
                        </div>
                    </div>

                    <div style="margin-bottom: 1.5rem;">
                        <label style="display: block; font-size: 0.85rem; font-weight: 600; color: var(--color-gray-700); margin-bottom: 0.4rem;">Message & Acquisition Details *</label>
                        <textarea name="message" rows="5" required placeholder="Please describe your property interest, budget, timeline, or specific questions regarding Hawassa or Ethiopian luxury real estate..." style="width: 100%; padding: 0.75rem; border: 1px solid var(--color-gray-300); border-radius: 6px; font-size: 0.95rem; font-family: inherit; resize: vertical;"></textarea>
                    </div>

                    <button type="submit" id="contactSubmitBtn" class="btn btn-gold" style="width: 100%; padding: 0.85rem; font-size: 1rem; font-weight: 600; border-radius: 6px; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 0.5rem;">
                        <span>Transmit Formal Inquiry</span>
                    </button>
                </form>
            </div>

        </div>
    </div>
</section>

<!-- Leaflet Map Script & Form Handler -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Initialize Map centered on Hawassa HQ
    if (typeof L !== 'undefined' && document.getElementById('contactMap')) {
        const map = L.map('contactMap', { scrollWheelZoom: false }).setView([7.0542, 38.4820], 14);
        L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 19,
            attribution: 'Tiles &copy; <a href="https://www.esri.com/">Esri</a>'
        }).addTo(map);

        const marker = L.marker([7.0542, 38.4820]).addTo(map);
        marker.bindPopup("<strong>Hawassa Luxury Real Estate PLC</strong><br>Millennium Plaza Tower, 5th Floor<br>Hawassa, Ethiopia").openPopup();
    }

    // 2. Contact Form AJAX Handler
    const form = document.getElementById('publicContactForm');
    const alertBox = document.getElementById('contactAlert');
    const submitBtn = document.getElementById('contactSubmitBtn');

    if (form) {
        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span>Transmitting...</span>';
            alertBox.style.display = 'none';

            const formData = new FormData(form);
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            try {
                const response = await fetch('<?php echo SITE_URL; ?>/api/contact.php', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-Token': csrfToken
                    },
                    body: formData
                });

                const data = await response.json();

                if (response.ok && data.success) {
                    alertBox.style.display = 'block';
                    alertBox.style.background = 'rgba(40, 167, 69, 0.12)';
                    alertBox.style.border = '1px solid #28a745';
                    alertBox.style.color = '#155724';
                    alertBox.innerHTML = '✓ <strong>Message Transmitted Successfully!</strong> Thank you for your inquiry. A senior broker will contact you shortly.';
                    form.reset();
                } else {
                    alertBox.style.display = 'block';
                    alertBox.style.background = 'rgba(220, 53, 69, 0.12)';
                    alertBox.style.border = '1px solid #dc3545';
                    alertBox.style.color = '#721c24';
                    alertBox.innerHTML = '⚠ <strong>Transmission Notice:</strong> ' + (data.error || 'Unable to transmit inquiry. Please call our direct line.');
                }
            } catch (err) {
                alertBox.style.display = 'block';
                alertBox.style.background = 'rgba(220, 53, 69, 0.12)';
                alertBox.style.border = '1px solid #dc3545';
                alertBox.style.color = '#721c24';
                alertBox.innerHTML = '⚠ <strong>Network Error:</strong> Please check your connection or contact our office via telephone.';
            } finally {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<span>Transmit Formal Inquiry</span>';
            }
        });
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>
