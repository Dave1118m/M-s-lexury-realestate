<?php
/**
 * Image Proxy/Redirect Handler
 * Allows serving images through your domain instead of directly from Unsplash
 * Usage: /api/image.php?id=PROPERTY_ID
 */

require_once __DIR__ . '/../includes/database.php';

// Get property ID or fallback
$property_id = $_GET['id'] ?? $_GET['property_id'] ?? null;
$size = $_GET['size'] ?? 'large'; // large, medium, small

if (!$property_id || !is_numeric($property_id)) {
    // Serve a default placeholder
    header('Location: https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=800&q=80');
    exit;
}

try {
    $url = null;

    // 1. If explicit image_id passed
    $image_id = $_GET['image_id'] ?? null;
    if ($image_id && is_numeric($image_id)) {
        $stmt = db()->prepare("SELECT image_path FROM property_images WHERE id = ?");
        $stmt->execute([$image_id]);
        $url = $stmt->fetchColumn();
    }

    // 2. Otherwise fetch from property_images (primary) or properties table
    if (!$url) {
        $stmt_pi = db()->prepare("SELECT image_path FROM property_images WHERE property_id = ? AND is_primary = 1 LIMIT 1");
        $stmt_pi->execute([$property_id]);
        $url = $stmt_pi->fetchColumn();
    }

    if (!$url) {
        $stmt = db()->prepare("SELECT image_main FROM properties WHERE id = ?");
        $stmt->execute([$property_id]);
        $url = $stmt->fetchColumn();
    }
    
    if (!$url) {
        // Fallback to dynamic image
        require_once __DIR__ . '/../includes/images.php';
        $url = get_dynamic_property_image($property_id);
    }
    
    // Parse image URL and apply size parameters
    if (strpos($url, 'unsplash.com') !== false) {
        $sizes = [
            'small'  => 'w=400&q=75',
            'medium' => 'w=800&q=80',
            'large'  => 'w=1200&q=85',
            'xlarge' => 'w=1600&q=90'
        ];
        
        $size_param = $sizes[$size] ?? $sizes['large'];
        
        // Update the URL with the size parameter
        if (strpos($url, '?') === false) {
            $url .= '?auto=format&fit=crop&' . $size_param;
        } else {
            $url = preg_replace('/[?&](w|q)=\d+/', '', $url);
            $url .= '&' . $size_param;
        }
    } else {
        // Ensure local uploads resolve with full SITE_URL
        if (!str_starts_with($url, 'http') && !str_starts_with($url, '//')) {
            $url = SITE_URL . '/' . ltrim($url, '/');
        }
    }
    
    // Redirect to the image
    header('Location: ' . $url);
    header('Cache-Control: public, max-age=86400'); // Cache for 24 hours
    header('X-Content-Type-Options: nosniff');
    exit;
    
} catch (Exception $e) {
    header('Location: https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=800&q=80');
    exit;
}
?>
