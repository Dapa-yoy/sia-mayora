<?php
/**
 * Export clean, InfinityFree-compatible SQL dump from local MySQL projek_sia
 */

require_once __DIR__ . '/../app/config/database.php';
$db = getDbConnection();

$tables = $db->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_NUM);
$views  = $db->query("SHOW FULL TABLES WHERE Table_type = 'VIEW'")->fetchAll(PDO::FETCH_NUM);

$output = "-- ============================================================\n";
$output .= "-- SIA PT MAYORA INDAH TBK - DATABASE DUMP FOR INFINITYFREE\n";
$output .= "-- Generated: " . date('Y-m-d H:i:s') . "\n";
$output .= "-- Compatible with MySQL 5.7 / 8.0 / MariaDB on Shared Hosting\n";
$output .= "-- ============================================================\n\n";
$output .= "SET FOREIGN_KEY_CHECKS=0;\n";
$output .= "SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n";
$output .= "SET NAMES utf8mb4;\n\n";

// Export tables
foreach ($tables as $tRow) {
    $table = $tRow[0];
    $output .= "-- ------------------------------------------------------------\n";
    $output .= "-- Table structure for table `{$table}`\n";
    $output .= "-- ------------------------------------------------------------\n";
    $output .= "DROP TABLE IF EXISTS `{$table}`;\n";
    
    $createStmt = $db->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_NUM);
    $createSql = $createStmt[1];
    $output .= $createSql . ";\n\n";
    
    // Dump data
    $count = (int)$db->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
    if ($count > 0) {
        $output .= "-- Dumping data for table `{$table}` ({$count} rows)\n";
        $rows = $db->query("SELECT * FROM `{$table}`")->fetchAll(PDO::FETCH_ASSOC);
        
        $chunks = array_chunk($rows, 100);
        foreach ($chunks as $chunk) {
            $cols = array_keys($chunk[0]);
            $colList = implode('`, `', $cols);
            $output .= "INSERT INTO `{$table}` (`{$colList}`) VALUES\n";
            
            $valRows = [];
            foreach ($chunk as $row) {
                $vals = [];
                foreach ($row as $val) {
                    if ($val === null) {
                        $vals[] = "NULL";
                    } else {
                        $vals[] = $db->quote($val);
                    }
                }
                $valRows[] = "(" . implode(", ", $vals) . ")";
            }
            $output .= implode(",\n", $valRows) . ";\n";
        }
        $output .= "\n";
    }
}

// Export views (without DEFINER)
foreach ($views as $vRow) {
    $view = $vRow[0];
    $output .= "-- ------------------------------------------------------------\n";
    $output .= "-- View structure for view `{$view}`\n";
    $output .= "-- ------------------------------------------------------------\n";
    $output .= "DROP VIEW IF EXISTS `{$view}`;\n";
    
    $createStmt = $db->query("SHOW CREATE VIEW `{$view}`")->fetch(PDO::FETCH_NUM);
    $createSql = $createStmt[1];
    
    // Strip DEFINER=`...`@`...` and set SQL SECURITY INVOKER
    $createSql = preg_replace('/DEFINER\s*=\s*`[^`]+`@`[^`]+`/i', '', $createSql);
    $createSql = str_replace('SQL SECURITY DEFINER', 'SQL SECURITY INVOKER', $createSql);
    $output .= $createSql . ";\n\n";
}

$output .= "SET FOREIGN_KEY_CHECKS=1;\n";

$targetFile = __DIR__ . '/infinityfree_dump.sql';
file_put_contents($targetFile, $output);

// Also generate testing dump and final baseline dump
$testingFile = __DIR__ . '/dump_testing.sql';
$finalFile = __DIR__ . '/dump_final.sql';
copy($targetFile, $testingFile);
copy($targetFile, $finalFile);

echo "Successfully exported " . count($tables) . " tables and " . count($views) . " views.\n";
echo "File size: " . number_format(filesize($targetFile) / (1024 * 1024), 2) . " MB\n";
echo "Saved to:\n  - {$targetFile}\n  - {$testingFile}\n  - {$finalFile}\n";
