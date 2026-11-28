<?php
/**
 * Hawassa Luxury Real Estate - Automated Media Backup Engine
 * Archives user uploads and property galleries into timestamped zip packages.
 * 
 * Usage:
 *   CLI: php scripts/backup_media.php
 *   Cron: 0 3 * * * /usr/bin/php /path/to/realstate/scripts/backup_media.php
 */

if (php_sapi_name() !== 'cli' && empty($_SERVER['HTTP_X_CRON_AUTH'])) {
    http_response_code(403);
    die("Access Denied: CLI execution only.");
}

require_once __DIR__ . '/../includes/bootstrap.php';

$mediaDir = dirname(__DIR__) . '/assets/images/uploads';
$backupDir = dirname(__DIR__) . '/backups/media';
$logFile = dirname(__DIR__) . '/logs/backup.log';

if (!is_dir($backupDir)) {
    mkdir($backupDir, 0750, true);
}

function media_backup_log($msg) {
    global $logFile;
    $entry = "[" . date('Y-m-d H:i:s') . "] [MEDIA] " . $msg . PHP_EOL;
    echo $entry;
    if (is_dir(dirname($logFile))) {
        file_put_contents($logFile, $entry, FILE_APPEND);
    }
}

media_backup_log("--- Starting Media Backup for [" . $mediaDir . "] ---");

if (!is_dir($mediaDir)) {
    media_backup_log("Warning: Media uploads directory does not exist yet.");
    exit(0);
}

if (!class_exists('ZipArchive')) {
    media_backup_log("Notice: ZipArchive PHP extension not enabled. Skipping zip creation.");
    exit(0);
}

try {
    $timestamp = date('Ymd_His');
    $zipPath = $backupDir . "/media_backup_{$timestamp}.zip";

    $zip = new ZipArchive();
    if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        media_backup_log("ERROR: Could not create zip archive at {$zipPath}");
        exit(1);
    }

    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($mediaDir, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::LEAVES_ONLY
    );

    $fileCount = 0;
    foreach ($files as $name => $file) {
        if (!$file->isDir()) {
            $filePath = $file->getRealPath();
            $relativePath = substr($filePath, strlen($mediaDir) + 1);
            // Replace backslashes with forward slashes for cross-platform zip compatibility
            $relativePath = str_replace('\\', '/', $relativePath);
            $zip->addFile($filePath, $relativePath);
            $fileCount++;
        }
    }

    $zip->close();
    $sizeKb = file_exists($zipPath) ? round(filesize($zipPath) / 1024, 2) : 0;
    media_backup_log("SUCCESS: Archived {$fileCount} media files into {$zipPath} ({$sizeKb} KB)");

    // Rolling rotation (7 days)
    $archives = glob($backupDir . '/media_backup_*.zip');
    $now = time();
    $purged = 0;
    foreach ($archives as $arch) {
        if (is_file($arch) && ($now - filemtime($arch)) / 86400 > 7) {
            unlink($arch);
            $purged++;
        }
    }
    media_backup_log("Rotation completed. Purged {$purged} outdated media packages.");
    exit(0);

} catch (Exception $e) {
    media_backup_log("CRITICAL ERROR during media backup: " . $e->getMessage());
    exit(1);
}
