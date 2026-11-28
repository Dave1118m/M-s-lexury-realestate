<?php
/**
 * Hawassa Luxury Real Estate - Automated Database Backup Engine
 * Dumps MySQL schema and data into compressed .sql.gz archives with rolling rotation.
 * 
 * Usage:
 *   CLI: php scripts/backup_database.php
 *   Cron: 0 2 * * * /usr/bin/php /path/to/realstate/scripts/backup_database.php
 */

if (php_sapi_name() !== 'cli' && empty($_SERVER['HTTP_X_CRON_AUTH'])) {
    // Restrict web execution unless authorized
    http_response_code(403);
    die("Access Denied: CLI execution only.");
}

require_once __DIR__ . '/../includes/bootstrap.php';

$backupDir = dirname(__DIR__) . '/backups/db';
$logFile = dirname(__DIR__) . '/logs/backup.log';

if (!is_dir($backupDir)) {
    mkdir($backupDir, 0750, true);
}

// Write .htaccess to prevent HTTP direct downloads
$htaccess = dirname(__DIR__) . '/backups/.htaccess';
if (!file_exists($htaccess)) {
    file_put_contents($htaccess, "Order Allow,Deny\nDeny from all\n<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n");
}

function backup_log($msg) {
    global $logFile;
    $entry = "[" . date('Y-m-d H:i:s') . "] " . $msg . PHP_EOL;
    echo $entry;
    if (is_dir(dirname($logFile))) {
        file_put_contents($logFile, $entry, FILE_APPEND);
    }
}

backup_log("--- Starting Database Backup for [" . DB_NAME . "] ---");

try {
    $pdo = db();
    $tables = [];
    $stmt = $pdo->query("SHOW TABLES");
    while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
        $tables[] = $row[0];
    }

    if (empty($tables)) {
        backup_log("ERROR: No tables found in database.");
        exit(1);
    }

    $sqlDump = "-- Hawassa Luxury Real Estate Database Backup" . PHP_EOL;
    $sqlDump .= "-- Generated: " . date('Y-m-d H:i:s') . PHP_EOL;
    $sqlDump .= "-- Database: " . DB_NAME . PHP_EOL;
    $sqlDump .= "-- Host: " . DB_HOST . PHP_EOL . PHP_EOL;
    $sqlDump .= "SET FOREIGN_KEY_CHECKS = 0;" . PHP_EOL;
    $sqlDump .= "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";" . PHP_EOL;
    $sqlDump .= "SET NAMES utf8mb4;" . PHP_EOL . PHP_EOL;

    foreach ($tables as $table) {
        // Skip log or transient session tables if needed
        $createStmt = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_NUM);
        $sqlDump .= "-- Table structure for `{$table}`" . PHP_EOL;
        $sqlDump .= "DROP TABLE IF EXISTS `{$table}`;" . PHP_EOL;
        $sqlDump .= $createStmt[1] . ";" . PHP_EOL . PHP_EOL;

        // Dump Table Rows
        $dataStmt = $pdo->query("SELECT * FROM `{$table}`");
        $rows = $dataStmt->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($rows)) {
            $sqlDump .= "-- Dumping data for `{$table}` (" . count($rows) . " rows)" . PHP_EOL;
            $columns = array_keys($rows[0]);
            $colNames = implode('`, `', $columns);

            $chunks = array_chunk($rows, 100);
            foreach ($chunks as $chunk) {
                $sqlDump .= "INSERT INTO `{$table}` (`{$colNames}`) VALUES " . PHP_EOL;
                $rowValues = [];
                foreach ($chunk as $row) {
                    $vals = [];
                    foreach ($columns as $col) {
                        $val = $row[$col];
                        if ($val === null) {
                            $vals[] = "NULL";
                        } else {
                            $vals[] = $pdo->quote($val);
                        }
                    }
                    $rowValues[] = "  (" . implode(', ', $vals) . ")";
                }
                $sqlDump .= implode("," . PHP_EOL, $rowValues) . ";" . PHP_EOL;
            }
            $sqlDump .= PHP_EOL;
        }
    }

    $sqlDump .= "SET FOREIGN_KEY_CHECKS = 1;" . PHP_EOL;
    $sqlDump .= "-- End of Dump --" . PHP_EOL;

    $timestamp = date('Ymd_His');
    $rawBytes = strlen($sqlDump);

    // Compress with gzip if zlib available
    if (function_exists('gzencode')) {
        $filename = "db_backup_{$timestamp}.sql.gz";
        $filepath = $backupDir . '/' . $filename;
        $compressed = gzencode($sqlDump, 9);
        file_put_contents($filepath, $compressed);
        $finalSize = filesize($filepath);
        backup_log("SUCCESS: Backup created at {$filepath}");
        backup_log("Raw size: " . number_format($rawBytes / 1024, 2) . " KB | Compressed size: " . number_format($finalSize / 1024, 2) . " KB");
    } else {
        $filename = "db_backup_{$timestamp}.sql";
        $filepath = $backupDir . '/' . $filename;
        file_put_contents($filepath, $sqlDump);
        $finalSize = filesize($filepath);
        backup_log("SUCCESS: Uncompressed backup created at {$filepath} (" . number_format($finalSize / 1024, 2) . " KB)");
    }

    // Rolling Rotation: Retain last 7 daily backups, purge older files
    $files = glob($backupDir . '/db_backup_*.sql*');
    $retentionDays = 7;
    $now = time();
    $purged = 0;

    foreach ($files as $file) {
        if (is_file($file)) {
            $fileAge = ($now - filemtime($file)) / 86400;
            if ($fileAge > $retentionDays) {
                unlink($file);
                $purged++;
                backup_log("Rotated old backup: " . basename($file));
            }
        }
    }

    backup_log("Rotation completed. Purged {$purged} outdated archives.");
    exit(0);

} catch (Exception $e) {
    backup_log("CRITICAL ERROR during backup: " . $e->getMessage());
    exit(1);
}
