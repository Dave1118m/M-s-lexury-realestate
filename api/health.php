<?php
/**
 * Hawassa Luxury Real Estate - Production Health Check & Diagnostic Endpoint
 * Evaluates core subsystems: Database latency, disk headroom, write permissions, and backup freshness.
 * 
 * Returns:
 *   HTTP 200 { "status": "ok", ... }
 *   HTTP 503 { "status": "error", ... }
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('X-Robots-Tag: noindex, nofollow');

$startTime = microtime(true);
$checks = [];
$isHealthy = true;

// 1. Database Ping & Latency
try {
    require_once __DIR__ . '/../includes/database.php';
    $dbStart = microtime(true);
    $stmt = db()->query("SELECT 1");
    $dbLatency = round((microtime(true) - $dbStart) * 1000, 2);
    
    // Quick row count from properties
    $propCount = (int)db()->query("SELECT COUNT(*) FROM properties")->fetchColumn();

    $checks['database'] = [
        'status' => 'ok',
        'latency_ms' => $dbLatency,
        'active_inventory_count' => $propCount
    ];
} catch (Exception $e) {
    $isHealthy = false;
    $checks['database'] = [
        'status' => 'error',
        'message' => 'Database connectivity unavailable'
    ];
}

// 2. Storage & Directory Permissions
$requiredDirs = [
    'uploads' => dirname(__DIR__) . '/assets/images/uploads',
    'slips'   => dirname(__DIR__) . '/assets/images/uploads/slips',
    'logs'    => dirname(__DIR__) . '/logs',
    'backups' => dirname(__DIR__) . '/backups/db'
];

$dirStatus = [];
foreach ($requiredDirs as $label => $path) {
    $exists = is_dir($path);
    $writable = $exists && is_writable($path);
    $dirStatus[$label] = [
        'exists' => $exists,
        'writable' => $writable
    ];
    if (!$writable) {
        // Degraded but not critical failure unless uploads or slips fail
        if (in_array($label, ['uploads', 'slips'])) {
            $isHealthy = false;
        }
    }
}
$checks['storage_permissions'] = $dirStatus;

// 3. Disk Space Headroom
$rootPath = dirname(__DIR__);
$freeBytes = disk_free_space($rootPath);
$totalBytes = disk_total_space($rootPath);

if ($freeBytes !== false && $totalBytes !== false) {
    $freeGb = round($freeBytes / (1024 * 1024 * 1024), 2);
    $totalGb = round($totalBytes / (1024 * 1024 * 1024), 2);
    $percentFree = round(($freeBytes / $totalBytes) * 100, 1);

    $checks['disk_space'] = [
        'status' => $percentFree < 5 ? 'warning' : 'ok',
        'free_gb' => $freeGb,
        'total_gb' => $totalGb,
        'percent_free' => $percentFree . '%'
    ];
    if ($percentFree < 2) {
        $isHealthy = false;
    }
}

// 4. Latest Backup Freshness
$backupDir = dirname(__DIR__) . '/backups/db';
$latestBackup = null;
if (is_dir($backupDir)) {
    $files = glob($backupDir . '/db_backup_*.sql*');
    if (!empty($files)) {
        usort($files, fn($a, $b) => filemtime($b) - filemtime($a));
        $newest = $files[0];
        $ageHours = round((time() - filemtime($newest)) / 3600, 1);
        $latestBackup = [
            'status' => $ageHours > 48 ? 'stale' : 'ok',
            'file' => basename($newest),
            'age_hours' => $ageHours,
            'size_kb' => round(filesize($newest) / 1024, 2)
        ];
    }
}
$checks['latest_backup'] = $latestBackup ?: ['status' => 'none', 'message' => 'No backup found'];

// 5. PHP & Environment Runtime
$checks['runtime'] = [
    'php_version' => PHP_VERSION,
    'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Apache',
    'memory_usage_mb' => round(memory_get_usage(true) / (1024 * 1024), 2)
];

$totalLatency = round((microtime(true) - $startTime) * 1000, 2);

if (!$isHealthy) {
    http_response_code(503);
} else {
    http_response_code(200);
}

echo json_encode([
    'status' => $isHealthy ? 'ok' : 'degraded',
    'timestamp' => date('c'),
    'app_name' => 'Hawassa Luxury Real Estate Portal',
    'health_check_latency_ms' => $totalLatency,
    'checks' => $checks
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
