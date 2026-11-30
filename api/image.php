<?php
/**
 * High-Performance Image Server & Local Cache Engine
 * Serves cached images directly from disk with ETag / 304 Not Modified support.
 * Guarantees crisp rendering with automatic local caching and seamless luxury fallback.
 */

require_once __DIR__ . '/../includes/database.php';

$property_id = $_GET['id'] ?? $_GET['property_id'] ?? null;
$size = $_GET['size'] ?? 'large'; // small, medium, large, xlarge

$fallback_placeholder = __DIR__ . '/../assets/images/placeholder.jpg';
$cache_dir = __DIR__ . '/../assets/images/cache';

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
    http_response_code(404);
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

    // Handle remote image URL (Unsplash or CDN)
    if ($url) {
        $sizes = [
            'small'  => 'w=400&q=75',
            'medium' => 'w=800&q=80',
            'large'  => 'w=1200&q=85',
            'xlarge' => 'w=1600&q=90'
        ];
        $size_param = $sizes[$size] ?? $sizes['large'];

        if (strpos($url, 'unsplash.com') !== false) {
            if (strpos($url, '?') === false) {
                $url .= '?auto=format&fit=crop&' . $size_param;
            } else {
                $url = preg_replace('/[?&](w|q)=\d+/', '', $url);
                $url .= '&' . $size_param;
            }
        }

        // Check local disk cache
        if (!is_dir($cache_dir)) {
            @mkdir($cache_dir, 0755, true);
        }

        $cache_filename = 'img_' . md5($url . '_' . $size) . '.jpg';
        $cache_path = $cache_dir . '/' . $cache_filename;

        // If cached file exists and is valid, serve it immediately
        if (file_exists($cache_path) && filesize($cache_path) > 1000) {
            serve_local_file($cache_path);
        }

        // Try fast download to cache
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_TIMEOUT => 4,
                CURLOPT_CONNECTTIMEOUT => 2,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) HawassaRealEstate/2.0'
            ]);
            $raw_data = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($http_code === 200 && $raw_data && strlen($raw_data) > 1000) {
                @file_put_contents($cache_path, $raw_data);
                serve_local_file($cache_path);
            }
        }

        // If remote download failed, serve local luxury placeholder directly
        if (file_exists($fallback_placeholder)) {
            serve_local_file($fallback_placeholder);
        }

        // Fallback redirect
        header('Location: ' . $url);
        exit;
    }

    // Fallback placeholder
    if (file_exists($fallback_placeholder)) {
        serve_local_file($fallback_placeholder);
    }
    exit;

} catch (Exception $e) {
    if (file_exists($fallback_placeholder)) {
        serve_local_file($fallback_placeholder);
    }
    exit;
}
