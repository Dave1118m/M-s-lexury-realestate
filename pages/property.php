<?php
require_once '../includes/header.php';

$slug = $_GET['slug'] ?? '';
$property = get_property($slug);

if (!$property) {
    echo '<section style="padding: 6rem 0; text-align: center;"><h2>Property Not Found</h2><p><a href="search.php">Browse all properties</a></p></section>';
    require_once '../includes/footer.php';
    exit;
}

$is_saved = false;
if (is_logged_in()) {
    $is_saved = is_property_saved($_SESSION['user_id'], $property['id']);
}
?>

<section class="property-detail">
    <div class="container">
        <div class="breadcrumb" style="display: flex; justify-content: space-between; align-items: center; padding: 1rem 0; border-bottom: 1px solid var(--color-gray-200); margin-bottom: 2rem;">
            <div>
                <a href="<?php echo SITE_URL; ?>">Home</a> &raquo; 
                <a href="search.php?category=<?php echo $property['category_name']; ?>"><?php echo $property['category_name']; ?></a> &raquo; 
                <span><?php echo $property['title']; ?></span>
            </div>
            <div style="display: flex; gap: 1rem; align-items: center;">
                    <?php if (!is_agent()): ?>
                        <?php if (is_logged_in()): ?>
                            <button id="savePropertyBtn" class="btn btn-outline" style="padding: 0.25rem 1rem; border-color: <?php echo $is_saved ? '#dc3545' : 'var(--color-gray-400)'; ?>; color: <?php echo $is_saved ? '#dc3545' : 'var(--color-gray-600)'; ?>;">
                                <?php echo $is_saved ? '❤️ Saved' : '🤍 Save Property'; ?>
                            </button>
                        <?php else: ?>
                            <a href="login.php" class="btn btn-outline" style="padding: 0.25rem 1rem; border-color: var(--color-gray-400); color: var(--color-gray-600);">🤍 Save Property</a>
                        <?php endif; ?>
                    <?php endif; ?>
                <a href="javascript:history.back()" class="btn btn-outline" style="padding: 0.25rem 1rem; border-color: var(--color-gold); color: var(--color-gold);">← Back</a>
            </div>
        </div>

        <!-- Gallery -->
        <?php 
        $images = !empty($property['images']) ? $property['images'] : [];
        if (empty($images)) {
            $images[] = [
                'id' => 0,
                'image_path' => $property['image_main'] ?: 'assets/images/placeholder.jpg',
                'caption' => $property['title']
            ];
        }
        $total_images = count($images);

        function get_gallery_img_url($img_item, $property_id) {
            $path = $img_item['image_path'] ?? '';
            if (empty($path)) {
                return SITE_URL . '/assets/images/placeholder.jpg';
            }
            if (!empty($img_item['id']) && $img_item['id'] > 0) {
                return SITE_URL . '/api/image.php?id=' . (int)$property_id . '&image_id=' . (int)$img_item['id'] . '&size=large';
            }
            if (str_starts_with($path, 'http')) {
                return SITE_URL . '/api/image.php?id=' . (int)$property_id . '&size=large';
            }
            return SITE_URL . '/' . ltrim($path, '/');
        }
        ?>

        <div class="luxury-gallery-container" style="position: relative; margin-bottom: 2.5rem;">
            <?php if ($total_images === 1): ?>
                <div class="gallery-single-showcase" onclick="openLightbox(0)" style="cursor: pointer; position: relative; border-radius: 12px; overflow: hidden; max-height: 550px; box-shadow: var(--shadow-md);">
                    <?php $u0 = get_gallery_img_url($images[0], $property['id']); ?>
                    <img src="<?php echo htmlspecialchars($u0); ?>" alt="<?php echo htmlspecialchars($images[0]['caption'] ?? $property['title']); ?>" style="width: 100%; height: 550px; object-fit: cover; transition: transform 0.4s ease;" onerror="this.onerror=null; this.src='<?php echo SITE_URL; ?>/assets/images/placeholder.jpg';">
                    <div style="position: absolute; bottom: 1.25rem; right: 1.25rem; background: rgba(13,13,13,0.85); backdrop-filter: blur(8px); color: #fff; padding: 0.5rem 1rem; border-radius: 50px; font-size: 0.85rem; font-weight: 500; display: flex; align-items: center; gap: 0.5rem; border: 1px solid var(--color-gold);">
                        <span>🔍 Full View</span>
                    </div>
                </div>
            <?php else: ?>
                <div class="property-gallery" style="position: relative; cursor: pointer;">
                    <!-- Main Featured Photo (Left) -->
                    <div class="gallery-main" onclick="openLightbox(0)">
                        <?php $u0 = get_gallery_img_url($images[0], $property['id']); ?>
                        <img src="<?php echo htmlspecialchars($u0); ?>" alt="<?php echo htmlspecialchars($images[0]['caption'] ?? $property['title']); ?>" style="transition: transform 0.4s ease;" onerror="this.onerror=null; this.src='<?php echo SITE_URL; ?>/assets/images/placeholder.jpg';">
                    </div>
                    <!-- Secondary Photos (Right Grid) -->
                    <?php for ($idx = 1; $idx < min(5, $total_images); $idx++): 
                        $u = get_gallery_img_url($images[$idx], $property['id']);
                    ?>
                        <div style="position: relative; overflow: hidden;" onclick="openLightbox(<?php echo $idx; ?>)">
                            <img src="<?php echo htmlspecialchars($u); ?>" alt="<?php echo htmlspecialchars($images[$idx]['caption'] ?? "Photo " . ($idx + 1)); ?>" style="transition: transform 0.4s ease;" onerror="this.onerror=null; this.src='<?php echo SITE_URL; ?>/assets/images/placeholder.jpg';">
                            <?php if ($idx === 4 && $total_images > 5): ?>
                                <div style="position: absolute; inset: 0; background: rgba(13, 13, 13, 0.7); backdrop-filter: blur(4px); display: flex; flex-direction: column; align-items: center; justify-content: center; color: #fff;">
                                    <span style="font-size: 1.8rem; font-weight: 700; font-family: 'Playfair Display', serif;">+<?php echo $total_images - 4; ?></span>
                                    <span style="font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--color-gold);">More Photos</span>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endfor; ?>

                    <!-- View All Photos Floating Pill -->
                    <button type="button" onclick="openLightbox(0)" class="view-all-pill" style="position: absolute; bottom: 1.25rem; right: 1.25rem; background: #0D0D0D; color: #fff; padding: 0.6rem 1.25rem; border-radius: 50px; font-size: 0.85rem; font-weight: 600; display: flex; align-items: center; gap: 0.5rem; border: 1px solid var(--color-gold); cursor: pointer; box-shadow: 0 4px 15px rgba(0,0,0,0.3); transition: all 0.3s ease;">
                        <span>📷 View All <?php echo $total_images; ?> Photos</span>
                    </button>
                </div>
            <?php endif; ?>
        </div>

        <div class="grid-2">
            <div>
                <!-- Header -->
                <div class="property-detail-header">
                    <div>
                        <h1><?php echo $property['title']; ?></h1>
                        <p style="color: var(--color-gray-500); font-size: 1.1rem;">
                            <?php echo $property['address']; ?>, <?php echo $property['city']; ?>, <?php echo $property['state']; ?> <?php echo $property['zip']; ?>
                        </p>
                    </div>
                    <div class="price">
                        <?php echo format_price($property['price']); ?>
                        <small style="display: block; font-size: 0.85rem; font-weight: 400; color: var(--color-gray-500); margin-top: 0.25rem;">
                            ≈ <?php echo format_price($property['price'], get_current_currency() === 'ETB' ? 'USD' : 'ETB'); ?>
                        </small>
                    </div>
                </div>

                <!-- Meta -->
                <div class="property-detail-meta">
                    <div class="meta-item">
                        <div class="meta-value"><?php echo $property['bedrooms']; ?></div>
                        <div class="meta-label">Bedrooms</div>
                    </div>
                    <div class="meta-item">
                        <div class="meta-value"><?php echo $property['bathrooms']; ?></div>
                        <div class="meta-label">Bathrooms</div>
                    </div>
                    <div class="meta-item">
                        <div class="meta-value"><?php echo format_area($property['area_sqft'], true); ?></div>
                        <div class="meta-label">Area (<?php echo number_format($property['area_sqft']); ?> sqft)</div>
                    </div>
                    <div class="meta-item">
                        <div class="meta-value"><?php echo ucfirst($property['property_type']); ?></div>
                        <div class="meta-label">Type</div>
                    </div>
                    <div class="meta-item">
                        <div class="meta-value"><?php echo ucfirst($property['type']); ?></div>
                        <div class="meta-label">Transaction</div>
                    </div>
                </div>

                <!-- Description -->
                <div class="property-description">
                    <h3>About This Property</h3>
                    <div class="gold-line"></div>
                    <p><?php echo nl2br($property['description']); ?></p>
                </div>

                <!-- Features -->
                <?php if (!empty($property['features'])): ?>
                    <h3>Features & Amenities</h3>
                    <div class="gold-line"></div>
                    <div class="property-features">
                        <?php foreach ($property['features'] as $feature): ?>
                            <div class="feature-item">✓ <?php echo $feature; ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Rich Media -->
                <?php if (!empty($property['video_url']) || !empty($property['virtual_tour_url']) || !empty($property['floor_plan_image'])): ?>
                    <h3>Media & Virtual Tours</h3>
                    <div class="gold-line"></div>
                    
                    <?php if (!empty($property['video_url'])): ?>
                        <?php 
                        // Convert standard youtube link to embed link
                        $vid_url = $property['video_url'];
                        if (strpos($vid_url, 'youtube.com/watch?v=') !== false) {
                            $vid_url = str_replace('watch?v=', 'embed/', $vid_url);
                        }
                        ?>
                        <div style="margin-bottom: 2rem;">
                            <h4 style="margin-bottom: 0.5rem;">Property Video</h4>
                            <div style="position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden; border-radius: 8px;">
                                <iframe src="<?php echo htmlspecialchars($vid_url); ?>" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; border: 0;" allowfullscreen></iframe>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($property['virtual_tour_url'])): ?>
                        <div style="margin-bottom: 2rem;">
                            <h4 style="margin-bottom: 0.5rem;">3D Virtual Tour</h4>
                            <div style="position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden; border-radius: 8px;">
                                <iframe src="<?php echo htmlspecialchars($property['virtual_tour_url']); ?>" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; border: 0;" allowfullscreen></iframe>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($property['floor_plan_image'])): ?>
                        <div style="margin-bottom: 2rem;">
                            <h4 style="margin-bottom: 0.5rem;">Floor Plan</h4>
                            <?php if (str_ends_with(strtolower($property['floor_plan_image']), '.pdf')): ?>
                                <a href="../<?php echo htmlspecialchars($property['floor_plan_image']); ?>" target="_blank" class="btn btn-outline" style="display: inline-block;">📄 View Floor Plan (PDF)</a>
                            <?php else: ?>
                                <a href="../<?php echo htmlspecialchars($property['floor_plan_image']); ?>" target="_blank">
                                    <img src="../<?php echo htmlspecialchars($property['floor_plan_image']); ?>" alt="Floor Plan" style="max-width: 100%; border-radius: 8px; border: 1px solid var(--color-gray-200);">
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <!-- Map -->
                <h3>Location</h3>
                <div class="gold-line"></div>
                <div id="propertyMap" style="height: 400px; width: 100%; border-radius: 8px; z-index: 1;"></div>
            </div>

            <!-- Sidebar: Agent Contact & Inquiry -->
            <div>
                <div class="agent-contact-card">
                    <?php 
                    $agent_headshot = !empty($property['agent_avatar']) ? (str_starts_with($property['agent_avatar'], 'http') ? $property['agent_avatar'] : SITE_URL . '/' . ltrim($property['agent_avatar'], '/')) : SITE_URL . '/assets/images/placeholder.jpg';
                    ?>
                    <img src="<?php echo htmlspecialchars($agent_headshot); ?>" alt="<?php echo htmlspecialchars($property['agent_name'] ?? ADMIN_NAME); ?>" style="width: 85px; height: 85px; border-radius: 50%; object-fit: cover; margin: 0 auto 1rem; border: 2px solid var(--color-gold); display: block; box-shadow: 0 4px 12px rgba(0,0,0,0.1);">
                    <h3><?php echo $property['agent_name'] ?? ADMIN_NAME; ?></h3>
                    <p style="color: var(--color-gold);">Licensed Real Estate Agent</p>
                    <p style="margin: 1rem 0;"><?php echo $property['agent_phone'] ?? ADMIN_PHONE; ?></p>

                    <div style="margin-top: 1rem;">
                        <?php if (!is_agent()): ?>
                            <a href="chat.php?agent_id=<?php echo $property['agent_id']; ?>&property_id=<?php echo $property['id']; ?>" class="btn btn-gold" style="width: 100%; display: inline-block; text-align: center; margin-bottom: 0.5rem;">💬 Chat with Agent</a>
                            <?php if ($property['status'] === 'active'): ?>
                                <?php if (is_logged_in()): ?>
                                    <a href="payment_demo.php?property_id=<?php echo $property['id']; ?>" class="btn btn-outline" style="width: 100%; display: inline-block; text-align: center; border-color: var(--color-gold); color: var(--color-gold);">💳 Reserve Property</a>
                                <?php else: ?>
                                    <a href="login.php" class="btn btn-outline" style="width: 100%; display: inline-block; text-align: center; border-color: var(--color-gold); color: var(--color-gold);">💳 Sign In to Reserve</a>
                                <?php endif; ?>
                            <?php else: ?>
                                <div style="background: rgba(220, 53, 69, 0.08); color: #dc3545; padding: 0.85rem; border-radius: 6px; text-align: center; font-weight: 600; font-size: 0.9rem; border: 1px solid rgba(220, 53, 69, 0.2); display: flex; align-items: center; justify-content: center; gap: 0.5rem; letter-spacing: 0.05em; text-transform: uppercase; margin-top: 0.5rem;">
                                    <span>🔒 Under Offer / Reserved</span>
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div style="background: rgba(52, 152, 219, 0.1); color: #1f618d; padding: 1rem; border-radius: 8px; text-align: center;">
                                You are viewing this listing as an agent. Manage it through your <a href="agent_dashboard.php" style="color: #1f618d; font-weight: 700; text-decoration: underline;">Agent Portal</a> or <a href="../admin/dashboard.php" style="color: #1f618d; font-weight: 700; text-decoration: underline;">Advanced Portal</a>.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Luxury Lead Capture & Tour Scheduling Widget -->
                <?php
                $user_logged_in = is_logged_in();
                $prefill_name = $user_logged_in ? ($_SESSION['user_name'] ?? '') : '';
                $prefill_email = $user_logged_in ? ($_SESSION['user_email'] ?? '') : '';
                $prefill_phone = '';
                if ($user_logged_in) {
                    $u_stmt = db()->prepare("SELECT phone FROM users WHERE id = ?");
                    $u_stmt->execute([$_SESSION['user_id']]);
                    $prefill_phone = $u_stmt->fetchColumn() ?: '';
                }
                ?>
                <div class="lead-capture-card" style="margin-top: 1.5rem; background: #fff; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.07); border: 1px solid rgba(201, 169, 110, 0.25); overflow: hidden;">
                    <!-- Widget Tab Switchers -->
                    <div style="display: flex; border-bottom: 1px solid #eaeaea; background: #fdfdfd;">
                        <button type="button" id="tabBtnInquire" class="lead-tab-btn active" onclick="switchLeadTab('inquire')" style="flex: 1; padding: 0.9rem 0.5rem; font-weight: 600; font-size: 0.88rem; border: none; background: #fff; cursor: pointer; color: var(--color-black); border-bottom: 2px solid var(--color-gold); transition: all 0.2s;">
                            💬 Send Inquiry
                        </button>
                        <button type="button" id="tabBtnTour" class="lead-tab-btn" onclick="switchLeadTab('tour')" style="flex: 1; padding: 0.9rem 0.5rem; font-weight: 600; font-size: 0.88rem; border: none; background: #f8f9fa; cursor: pointer; color: #777; border-bottom: 2px solid transparent; transition: all 0.2s;">
                            📅 Schedule Tour
                        </button>
                    </div>

                    <div style="padding: 1.5rem;">
                        <!-- TAB 1: INQUIRE FORM -->
                        <div id="leadPanelInquire">
                            <div id="inquiryAlert" style="display: none; padding: 0.75rem 1rem; border-radius: 6px; font-size: 0.85rem; margin-bottom: 1rem;"></div>

                            <form id="propertyInquiryForm">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="property_id" value="<?php echo (int)$property['id']; ?>">
                                <!-- Anti-spam Honeypot -->
                                <input type="text" name="website" style="display:none;" tabindex="-1" autocomplete="off">

                                <div style="margin-bottom: 0.85rem;">
                                    <label style="display: block; font-size: 0.8rem; font-weight: 600; text-transform: uppercase; color: #555; margin-bottom: 0.35rem;">Full Name *</label>
                                    <input type="text" name="name" required value="<?php echo htmlspecialchars($prefill_name); ?>" placeholder="e.g. John Doe" style="width: 100%; padding: 0.65rem 0.85rem; border: 1px solid #ddd; border-radius: 6px; font-size: 0.9rem;">
                                </div>

                                <div style="margin-bottom: 0.85rem;">
                                    <label style="display: block; font-size: 0.8rem; font-weight: 600; text-transform: uppercase; color: #555; margin-bottom: 0.35rem;">Email Address *</label>
                                    <input type="email" name="email" required value="<?php echo htmlspecialchars($prefill_email); ?>" placeholder="e.g. john@example.com" style="width: 100%; padding: 0.65rem 0.85rem; border: 1px solid #ddd; border-radius: 6px; font-size: 0.9rem;">
                                </div>

                                <div style="margin-bottom: 0.85rem;">
                                    <label style="display: block; font-size: 0.8rem; font-weight: 600; text-transform: uppercase; color: #555; margin-bottom: 0.35rem;">Phone / WhatsApp</label>
                                    <input type="tel" name="phone" value="<?php echo htmlspecialchars($prefill_phone); ?>" placeholder="+251 911 234 567" style="width: 100%; padding: 0.65rem 0.85rem; border: 1px solid #ddd; border-radius: 6px; font-size: 0.9rem;">
                                </div>

                                <div style="margin-bottom: 0.85rem;">
                                    <label style="display: block; font-size: 0.8rem; font-weight: 600; text-transform: uppercase; color: #555; margin-bottom: 0.35rem;">Preferred Contact Time</label>
                                    <select name="preferred_time" style="width: 100%; padding: 0.65rem 0.85rem; border: 1px solid #ddd; border-radius: 6px; font-size: 0.9rem; background: #fff;">
                                        <option value="Anytime">Anytime</option>
                                        <option value="Morning (9AM - 12PM)">Morning (9AM - 12PM)</option>
                                        <option value="Afternoon (12PM - 5PM)">Afternoon (12PM - 5PM)</option>
                                        <option value="Evening (5PM - 8PM)">Evening (5PM - 8PM)</option>
                                    </select>
                                </div>

                                <div style="margin-bottom: 1.25rem;">
                                    <label style="display: block; font-size: 0.8rem; font-weight: 600; text-transform: uppercase; color: #555; margin-bottom: 0.35rem;">Your Message *</label>
                                    <textarea name="message" rows="3" required style="width: 100%; padding: 0.65rem 0.85rem; border: 1px solid #ddd; border-radius: 6px; font-size: 0.9rem; resize: vertical; font-family: inherit;">I am interested in <?php echo htmlspecialchars($property['title']); ?>. Please send me additional details and advisory information.</textarea>
                                </div>

                                <button type="submit" id="inquirySubmitBtn" class="btn btn-gold" style="width: 100%; padding: 0.75rem; font-weight: 600; border-radius: 6px; text-transform: uppercase; letter-spacing: 0.05em; font-size: 0.85rem;">
                                    Send Inquiry
                                </button>
                            </form>
                        </div>

                        <!-- TAB 2: SCHEDULE TOUR FORM -->
                        <div id="leadPanelTour" style="display: none;">
                            <div id="tourAlert" style="display: none; padding: 0.75rem 1rem; border-radius: 6px; font-size: 0.85rem; margin-bottom: 1rem;"></div>

                            <form id="propertyTourForm">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="property_id" value="<?php echo (int)$property['id']; ?>">
                                <!-- Anti-spam Honeypot -->
                                <input type="text" name="website" style="display:none;" tabindex="-1" autocomplete="off">

                                <!-- Tour Type Selector -->
                                <div style="margin-bottom: 1rem;">
                                    <label style="display: block; font-size: 0.8rem; font-weight: 600; text-transform: uppercase; color: #555; margin-bottom: 0.5rem;">Select Tour Type</label>
                                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem;">
                                        <label id="tourTypeOptionInPerson" class="tour-type-card active" onclick="selectTourType('in_person')" style="padding: 0.65rem 0.5rem; border: 1.5px solid var(--color-gold); background: #fdfaf4; border-radius: 6px; text-align: center; cursor: pointer; transition: all 0.2s;">
                                            <input type="radio" name="tour_type" value="in_person" checked style="display: none;">
                                            <div style="font-size: 1.1rem; margin-bottom: 0.2rem;">🚶‍♂️</div>
                                            <div style="font-weight: 600; font-size: 0.78rem; color: #111;">In-Person</div>
                                        </label>
                                        <label id="tourTypeOptionVideo" class="tour-type-card" onclick="selectTourType('video')" style="padding: 0.65rem 0.5rem; border: 1px solid #ddd; background: #fff; border-radius: 6px; text-align: center; cursor: pointer; transition: all 0.2s;">
                                            <input type="radio" name="tour_type" value="video" style="display: none;">
                                            <div style="font-size: 1.1rem; margin-bottom: 0.2rem;">🎥</div>
                                            <div style="font-weight: 600; font-size: 0.78rem; color: #555;">Live Video</div>
                                        </label>
                                    </div>
                                </div>

                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; margin-bottom: 0.85rem;">
                                    <div>
                                        <label style="display: block; font-size: 0.8rem; font-weight: 600; text-transform: uppercase; color: #555; margin-bottom: 0.35rem;">Tour Date *</label>
                                        <input type="date" name="tour_date" required min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" max="<?php echo date('Y-m-d', strtotime('+60 days')); ?>" value="<?php echo date('Y-m-d', strtotime('+2 days')); ?>" style="width: 100%; padding: 0.65rem 0.75rem; border: 1px solid #ddd; border-radius: 6px; font-size: 0.85rem;">
                                    </div>
                                    <div>
                                        <label style="display: block; font-size: 0.8rem; font-weight: 600; text-transform: uppercase; color: #555; margin-bottom: 0.35rem;">Time Slot *</label>
                                        <select name="tour_time" required style="width: 100%; padding: 0.65rem 0.75rem; border: 1px solid #ddd; border-radius: 6px; font-size: 0.85rem; background: #fff;">
                                            <option value="10:00:00">10:00 AM</option>
                                            <option value="11:30:00">11:30 AM</option>
                                            <option value="14:00:00">02:00 PM</option>
                                            <option value="15:30:00">03:30 PM</option>
                                            <option value="17:00:00">05:00 PM</option>
                                        </select>
                                    </div>
                                </div>

                                <div style="margin-bottom: 0.85rem;">
                                    <label style="display: block; font-size: 0.8rem; font-weight: 600; text-transform: uppercase; color: #555; margin-bottom: 0.35rem;">Full Name *</label>
                                    <input type="text" name="name" required value="<?php echo htmlspecialchars($prefill_name); ?>" placeholder="e.g. John Doe" style="width: 100%; padding: 0.65rem 0.85rem; border: 1px solid #ddd; border-radius: 6px; font-size: 0.9rem;">
                                </div>

                                <div style="margin-bottom: 0.85rem;">
                                    <label style="display: block; font-size: 0.8rem; font-weight: 600; text-transform: uppercase; color: #555; margin-bottom: 0.35rem;">Email Address *</label>
                                    <input type="email" name="email" required value="<?php echo htmlspecialchars($prefill_email); ?>" placeholder="e.g. john@example.com" style="width: 100%; padding: 0.65rem 0.85rem; border: 1px solid #ddd; border-radius: 6px; font-size: 0.9rem;">
                                </div>

                                <div style="margin-bottom: 0.85rem;">
                                    <label style="display: block; font-size: 0.8rem; font-weight: 600; text-transform: uppercase; color: #555; margin-bottom: 0.35rem;">Phone / WhatsApp *</label>
                                    <input type="tel" name="phone" required value="<?php echo htmlspecialchars($prefill_phone); ?>" placeholder="+251 911 234 567" style="width: 100%; padding: 0.65rem 0.85rem; border: 1px solid #ddd; border-radius: 6px; font-size: 0.9rem;">
                                </div>

                                <div style="margin-bottom: 1.25rem;">
                                    <label style="display: block; font-size: 0.8rem; font-weight: 600; text-transform: uppercase; color: #555; margin-bottom: 0.35rem;">Special Notes</label>
                                    <textarea name="message" rows="2" placeholder="Any specific requirements or questions..." style="width: 100%; padding: 0.65rem 0.85rem; border: 1px solid #ddd; border-radius: 6px; font-size: 0.9rem; resize: vertical; font-family: inherit;"></textarea>
                                </div>

                                <button type="submit" id="tourSubmitBtn" class="btn btn-gold" style="width: 100%; padding: 0.75rem; font-weight: 600; border-radius: 6px; text-transform: uppercase; letter-spacing: 0.05em; font-size: 0.85rem;">
                                    Request Appointment
                                </button>
                            </form>
                        </div>
                    </div>
                </div>


            </div>
        </div>

        <!-- Explore Other Properties -->
        <?php 
        $other_properties = get_other_properties($property['id'], 3);
        if (!empty($other_properties)): 
        ?>
        <div style="margin-top: 5rem;">
            <h2 class="section-title" style="font-size: 2rem;">Explore Other Properties</h2>
            <div class="gold-line" style="margin: 0 auto 2rem;"></div>
            <div class="property-grid" style="grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));">
                <?php foreach ($other_properties as $other_prop): ?>
                    <div class="property-card fade-up">
                        <div class="property-card-image">
                            <a href="property.php?slug=<?php echo $other_prop['slug']; ?>">
                                <img src="<?php echo SITE_URL; ?>/api/image.php?id=<?php echo $other_prop['id']; ?>&size=large" 
                                     alt="<?php echo htmlspecialchars($other_prop['title']); ?>" 
                                     loading="lazy" 
                                     onerror="this.onerror=null; this.src='<?php echo SITE_URL; ?>/assets/images/placeholder.jpg';">
                            </a>
                        </div>
                        <div class="property-card-body">
                            <div class="property-price"><?php echo format_price($other_prop['price']); ?></div>
                            <h3><a href="property.php?slug=<?php echo $other_prop['slug']; ?>"><?php echo $other_prop['title']; ?></a></h3>
                            <p class="property-location"><?php echo $other_prop['city']; ?>, <?php echo $other_prop['state']; ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

    </div>
</section>

<script>
// Lead Capture Tab & Tour Type Controllers
function switchLeadTab(tab) {
    const btnInquire = document.getElementById('tabBtnInquire');
    const btnTour = document.getElementById('tabBtnTour');
    const panelInquire = document.getElementById('leadPanelInquire');
    const panelTour = document.getElementById('leadPanelTour');

    if (tab === 'inquire') {
        panelInquire.style.display = 'block';
        panelTour.style.display = 'none';
        btnInquire.style.background = '#fff';
        btnInquire.style.color = 'var(--color-black)';
        btnInquire.style.borderBottom = '2px solid var(--color-gold)';
        btnTour.style.background = '#f8f9fa';
        btnTour.style.color = '#777';
        btnTour.style.borderBottom = '2px solid transparent';
    } else {
        panelInquire.style.display = 'none';
        panelTour.style.display = 'block';
        btnTour.style.background = '#fff';
        btnTour.style.color = 'var(--color-black)';
        btnTour.style.borderBottom = '2px solid var(--color-gold)';
        btnInquire.style.background = '#f8f9fa';
        btnInquire.style.color = '#777';
        btnInquire.style.borderBottom = '2px solid transparent';
    }
}

function selectTourType(type) {
    const optInPerson = document.getElementById('tourTypeOptionInPerson');
    const optVideo = document.getElementById('tourTypeOptionVideo');
    const radioInPerson = optInPerson.querySelector('input');
    const radioVideo = optVideo.querySelector('input');

    if (type === 'in_person') {
        radioInPerson.checked = true;
        optInPerson.style.borderColor = 'var(--color-gold)';
        optInPerson.style.background = '#fdfaf4';
        optInPerson.querySelector('div:last-child').style.color = '#111';

        optVideo.style.borderColor = '#ddd';
        optVideo.style.background = '#fff';
        optVideo.querySelector('div:last-child').style.color = '#555';
    } else {
        radioVideo.checked = true;
        optVideo.style.borderColor = 'var(--color-gold)';
        optVideo.style.background = '#fdfaf4';
        optVideo.querySelector('div:last-child').style.color = '#111';

        optInPerson.style.borderColor = '#ddd';
        optInPerson.style.background = '#fff';
        optInPerson.querySelector('div:last-child').style.color = '#555';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    // 1. Asynchronous Property Inquiry Submission
    const inquiryForm = document.getElementById('propertyInquiryForm');
    const inquiryAlert = document.getElementById('inquiryAlert');
    const inquirySubmitBtn = document.getElementById('inquirySubmitBtn');

    if (inquiryForm) {
        inquiryForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            inquirySubmitBtn.disabled = true;
            const originalBtnText = inquirySubmitBtn.innerHTML;
            inquirySubmitBtn.innerHTML = '<span>⏳ Sending Inquiry...</span>';
            inquiryAlert.style.display = 'none';

            try {
                const formData = new FormData(inquiryForm);
                const res = await fetch('../api/contact.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();

                if (res.ok && data.success) {
                    inquiryAlert.style.display = 'block';
                    inquiryAlert.style.background = '#d4edda';
                    inquiryAlert.style.color = '#155724';
                    inquiryAlert.style.border = '1px solid #c3e6cb';
                    inquiryAlert.innerHTML = '✓ ' + (data.message || 'Your inquiry was sent successfully!');
                    inquiryForm.reset();
                } else {
                    inquiryAlert.style.display = 'block';
                    inquiryAlert.style.background = '#f8d7da';
                    inquiryAlert.style.color = '#721c24';
                    inquiryAlert.style.border = '1px solid #f5c6cb';
                    inquiryAlert.innerHTML = '⚠ ' + (data.error || 'Failed to submit inquiry. Please try again.');
                }
            } catch (err) {
                inquiryAlert.style.display = 'block';
                inquiryAlert.style.background = '#f8d7da';
                inquiryAlert.style.color = '#721c24';
                inquiryAlert.style.border = '1px solid #f5c6cb';
                inquiryAlert.innerHTML = '⚠ Network connection error. Please try again.';
            } finally {
                inquirySubmitBtn.disabled = false;
                inquirySubmitBtn.innerHTML = originalBtnText;
            }
        });
    }

    // 2. Asynchronous Tour Appointment Booking
    const tourForm = document.getElementById('propertyTourForm');
    const tourAlert = document.getElementById('tourAlert');
    const tourSubmitBtn = document.getElementById('tourSubmitBtn');

    if (tourForm) {
        tourForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            tourSubmitBtn.disabled = true;
            const originalBtnText = tourSubmitBtn.innerHTML;
            tourSubmitBtn.innerHTML = '<span>⏳ Scheduling Tour...</span>';
            tourAlert.style.display = 'none';

            try {
                const formData = new FormData(tourForm);
                const res = await fetch('../api/tours.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();

                if (res.ok && data.success) {
                    tourAlert.style.display = 'block';
                    tourAlert.style.background = '#d4edda';
                    tourAlert.style.color = '#155724';
                    tourAlert.style.border = '1px solid #c3e6cb';
                    tourAlert.innerHTML = '✓ ' + (data.message || 'Tour request submitted successfully!');
                    tourForm.reset();
                    selectTourType('in_person');
                } else {
                    tourAlert.style.display = 'block';
                    tourAlert.style.background = '#f8d7da';
                    tourAlert.style.color = '#721c24';
                    tourAlert.style.border = '1px solid #f5c6cb';
                    tourAlert.innerHTML = '⚠ ' + (data.error || 'Failed to schedule tour. Please try again.');
                }
            } catch (err) {
                tourAlert.style.display = 'block';
                tourAlert.style.background = '#f8d7da';
                tourAlert.style.color = '#721c24';
                tourAlert.style.border = '1px solid #f5c6cb';
                tourAlert.innerHTML = '⚠ Network connection error. Please try again.';
            } finally {
                tourSubmitBtn.disabled = false;
                tourSubmitBtn.innerHTML = originalBtnText;
            }
        });
    }

    // Save Property
    const saveBtn = document.getElementById('savePropertyBtn');
    if (saveBtn) {
        saveBtn.addEventListener('click', async function() {
            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const res = await fetch('../api/save_property.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': csrfToken
                    },
                    body: JSON.stringify({ property_id: <?php echo $property['id']; ?> })
                });
                const data = await res.json();
                if (data.success) {
                    if (data.status === 'saved') {
                        saveBtn.innerHTML = '❤️ Saved';
                        saveBtn.style.color = '#dc3545';
                        saveBtn.style.borderColor = '#dc3545';
                    } else {
                        saveBtn.innerHTML = '🤍 Save Property';
                        saveBtn.style.color = 'var(--color-gray-600)';
                        saveBtn.style.borderColor = 'var(--color-gray-400)';
                    }
                } else {
                    alert(data.error);
                }
            } catch (e) {
                console.error(e);
            }
        });
    }



    // Leaflet Map Initialization
    const lat = <?php echo !empty($property['latitude']) ? json_encode($property['latitude']) : '40.7128'; ?>;
    const lng = <?php echo !empty($property['longitude']) ? json_encode($property['longitude']) : '-74.0060'; ?>;
    const address = <?php echo json_encode($property['address']); ?>;

    const map = L.map('propertyMap').setView([lat, lng], 15);

    L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors &copy; <a href="https://carto.com/attributions">CARTO</a>',
        subdomains: 'abcd',
        maxZoom: 20
    }).addTo(map);

    L.marker([lat, lng]).addTo(map)
        .bindPopup(`<b>${address}</b>`)
        .openPopup();
});
</script>

<!-- Interactive Fullscreen Lightbox Modal -->
<div id="propertyLightbox" class="lightbox-overlay" style="display: none;">
    <div class="lightbox-backdrop" onclick="closeLightbox()"></div>
    <div class="lightbox-container">
        <button type="button" class="lightbox-btn lightbox-close" onclick="closeLightbox()" title="Close (Esc)">✕</button>
        <button type="button" class="lightbox-btn lightbox-prev" onclick="changeLightboxSlide(-1)" title="Previous (Left Arrow)">❮</button>
        
        <div class="lightbox-stage">
            <img id="lightboxImage" src="" alt="Property Gallery Photo">
            <div class="lightbox-info-bar">
                <span id="lightboxCounter" style="color: var(--color-gold); font-weight: 600;"></span>
                <span id="lightboxCaption" style="color: #fff;"></span>
            </div>
        </div>

        <button type="button" class="lightbox-btn lightbox-next" onclick="changeLightboxSlide(1)" title="Next (Right Arrow)">❯</button>
    </div>
    
    <!-- Thumbnail Strip -->
    <div class="lightbox-thumbnail-strip" id="lightboxThumbStrip"></div>
</div>

<style>
.property-gallery img:hover, .gallery-single-showcase img:hover {
    transform: scale(1.02);
}
.view-all-pill:hover {
    background: var(--color-gold) !important;
    color: #0D0D0D !important;
    transform: translateY(-2px);
}
.lightbox-overlay {
    position: fixed;
    inset: 0;
    z-index: 99999;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    background: rgba(10, 10, 10, 0.95);
    backdrop-filter: blur(8px);
}
.lightbox-backdrop {
    position: absolute;
    inset: 0;
}
.lightbox-container {
    position: relative;
    z-index: 2;
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 2rem 5rem 1rem;
}
.lightbox-stage {
    position: relative;
    max-width: 1200px;
    max-height: 75vh;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
}
.lightbox-stage img {
    max-width: 100%;
    max-height: 70vh;
    object-fit: contain;
    border-radius: 6px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.5);
    user-select: none;
    transition: opacity 0.25s ease;
}
.lightbox-info-bar {
    margin-top: 1rem;
    display: flex;
    gap: 1.5rem;
    font-size: 0.95rem;
    font-family: 'Inter', sans-serif;
}
.lightbox-btn {
    position: absolute;
    background: rgba(255,255,255,0.1);
    color: #fff;
    border: 1px solid rgba(255,255,255,0.2);
    width: 48px;
    height: 48px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    font-size: 1.25rem;
    transition: all 0.2s ease;
    z-index: 10;
}
.lightbox-btn:hover {
    background: var(--color-gold);
    color: #0D0D0D;
    border-color: var(--color-gold);
}
.lightbox-close {
    top: 1.5rem;
    right: 2rem;
}
.lightbox-prev {
    left: 2rem;
}
.lightbox-next {
    right: 2rem;
}
.lightbox-thumbnail-strip {
    position: relative;
    z-index: 2;
    display: flex;
    gap: 0.75rem;
    padding: 1rem 2rem;
    overflow-x: auto;
    justify-content: center;
    background: rgba(0,0,0,0.6);
    border-top: 1px solid rgba(255,255,255,0.08);
}
.lightbox-thumb-item {
    width: 60px;
    height: 45px;
    border-radius: 4px;
    object-fit: cover;
    opacity: 0.45;
    cursor: pointer;
    border: 1px solid transparent;
    transition: all 0.2s;
    flex-shrink: 0;
}
.lightbox-thumb-item:hover {
    opacity: 0.8;
}
.lightbox-thumb-item.active {
    opacity: 1;
    border-color: var(--color-gold);
    transform: scale(1.08);
}
</style>

<script>
const galleryData = <?php 
    $formatted_images = [];
    foreach ($images as $img) {
        $formatted_images[] = [
            'src' => get_gallery_img_url($img, $property['id']),
            'caption' => $img['caption'] ?? $property['title']
        ];
    }
    echo json_encode($formatted_images); 
?>;

let currentLightboxIndex = 0;

function openLightbox(index) {
    if (!galleryData || galleryData.length === 0) return;
    currentLightboxIndex = index >= 0 && index < galleryData.length ? index : 0;
    document.getElementById('propertyLightbox').style.display = 'flex';
    document.body.style.overflow = 'hidden';
    renderLightboxSlide();
    renderLightboxThumbs();
}

function closeLightbox() {
    document.getElementById('propertyLightbox').style.display = 'none';
    document.body.style.overflow = '';
}

function changeLightboxSlide(delta) {
    currentLightboxIndex += delta;
    if (currentLightboxIndex < 0) currentLightboxIndex = galleryData.length - 1;
    if (currentLightboxIndex >= galleryData.length) currentLightboxIndex = 0;
    renderLightboxSlide();
    highlightLightboxThumb();
}

function renderLightboxSlide() {
    const item = galleryData[currentLightboxIndex];
    const imgEl = document.getElementById('lightboxImage');
    imgEl.style.opacity = '0';
    setTimeout(() => {
        imgEl.src = item.src;
        imgEl.style.opacity = '1';
    }, 80);
    document.getElementById('lightboxCounter').textContent = `Photo ${currentLightboxIndex + 1} of ${galleryData.length}`;
    document.getElementById('lightboxCaption').textContent = item.caption || '';
}

function renderLightboxThumbs() {
    const container = document.getElementById('lightboxThumbStrip');
    container.innerHTML = '';
    galleryData.forEach((item, idx) => {
        const thumb = document.createElement('img');
        thumb.src = item.src;
        thumb.className = 'lightbox-thumb-item' + (idx === currentLightboxIndex ? ' active' : '');
        thumb.onclick = (e) => {
            e.stopPropagation();
            currentLightboxIndex = idx;
            renderLightboxSlide();
            highlightLightboxThumb();
        };
        container.appendChild(thumb);
    });
}

function highlightLightboxThumb() {
    const thumbs = document.querySelectorAll('.lightbox-thumb-item');
    thumbs.forEach((t, idx) => {
        if (idx === currentLightboxIndex) {
            t.classList.add('active');
            t.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
        } else {
            t.classList.remove('active');
        }
    });
}

document.addEventListener('keydown', (e) => {
    const modal = document.getElementById('propertyLightbox');
    if (modal && modal.style.display !== 'none') {
        if (e.key === 'Escape') closeLightbox();
        if (e.key === 'ArrowLeft') changeLightboxSlide(-1);
        if (e.key === 'ArrowRight') changeLightboxSlide(1);
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>