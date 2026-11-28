<?php
/**
 * High-Performance Image Server & Proxy
 * Serves local images directly with browser caching (ETag / 304 Not Modified)
 * and proxies/redirects remote assets with optimized cache headers.
 */

require_once __DIR__ . '/../includes/database.php';

$property_id = $_GET['id'] ?? $_GET['property_id'] ?? null;
$size = $_GET['size'] ?? 'large'; // small, medium, large, xlarge

$fallback_placeholder = __DIR__ . '/../assets/images/placeholder.jpg';

function serve_local_file($filePath) {
    if (!file_exists($filePath) || !is_readable($filePath)) {
        return false;
    }

    $mime = mime_content_type($filePath) ?: 'image/jpeg';
    $mtime = filemtime($filePath);
    $size = filesize($filePath);
    $clean_etag = md5($filePath . $mtime . $size);
    $etag = '"' . $clean_etag . '"';

    header_remove('Pragma');
    header_remove('Expires');
    header('Content-Type: ' . $mime);
    header('Cache-Control: public, max-age=31536000, immutable');
    header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');
    header('ETag: ' . $etag);
    header('X-Content-Type-Options: nosniff');

    $client_etag = isset($_SERVER['HTTP_IF_NONE_MATCH']) ? trim($_SERVER['HTTP_IF_NONE_MATCH'], " \t\n\r\0\x0B\"") : '';
    if ($client_etag && $client_etag === $clean_etag) {
        http_response_code(304);
        exit;
    }

    if (isset($_SERVER['HTTP_IF_MODIFIED_SINCE']) && strtotime($_SERVER['HTTP_IF_MODIFIED_SINCE']) >= $mtime) {
        http_response_code(304);
        exit;
    }

    header('Content-Length: ' . $size);
    readfile($filePath);
    exit;
}

if (!$property_id || !is_numeric($property_id)) {
    if (file_exists($fallback_placeholder)) {
        serve_local_file($fallback_placeholder);
    }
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

    // 2. Fetch primary from property_images
    if (!$url) {
        $stmt_pi = db()->prepare("SELECT image_path FROM property_images WHERE property_id = ? AND is_primary = 1 LIMIT 1");
        $stmt_pi->execute([$property_id]);
        $url = $stmt_pi->fetchColumn();
    }

    // 3. Fallback to image_main in properties
    if (!$url) {
        $stmt = db()->prepare("SELECT image_main FROM properties WHERE id = ?");
        $stmt->execute([$property_id]);
        $url = $stmt->fetchColumn();
    }

    // 4. Fallback to dynamic image
    if (!$url) {
        require_once __DIR__ . '/../includes/images.php';
        $url = get_dynamic_property_image($property_id);
    }

    // Check if the URL is a local relative file path
    if ($url && !str_starts_with($url, 'http://') && !str_starts_with($url, 'https://') && !str_starts_with($url, '//')) {
        $local_path = realpath(__DIR__ . '/../' . ltrim($url, '/\\'));
        if ($local_path && file_exists($local_path)) {
            serve_local_file($local_path);
        }
    }

    // For remote Unsplash or CDN URLs, optimize query parameters
    if ($url && strpos($url, 'unsplash.com') !== false) {
        $sizes = [
            'small'  => 'w=400&q=75',
            'medium' => 'w=800&q=80',
            'large'  => 'w=1200&q=85',
            'xlarge' => 'w=1600&q=90'
        ];
        $size_param = $sizes[$size] ?? $sizes['large'];

        if (strpos($url, '?') === false) {
            $url .= '?auto=format&fit=crop&' . $size_param;
        } else {
            $url = preg_replace('/[?&](w|q)=\d+/', '', $url);
            $url .= '&' . $size_param;
        }
    }

    if ($url) {
        header('Location: ' . $url);
        header('Cache-Control: public, max-age=604800, stale-while-revalidate=86400');
        header('X-Content-Type-Options: nosniff');
        exit;
    }

    // Fallback
    if (file_exists($fallback_placeholder)) {
        serve_local_file($fallback_placeholder);
    }
    header('Location: https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=800&q=80');
    exit;

} catch (Exception $e) {
    if (file_exists($fallback_placeholder)) {
        serve_local_file($fallback_placeholder);
    }
    header('Location: https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=800&q=80');
    exit;
}
