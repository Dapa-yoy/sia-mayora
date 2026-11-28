<?php
require_once __DIR__ . '/../app/config/database.php';
$pdo = getDbConnection();

echo "=== TABLES RELATED TO BOM & PRODUCTION ===\n";
$tables = $pdo->query("SHOW TABLES LIKE '%bom%'")->fetchAll(PDO::FETCH_COLUMN);
print_r($tables);

$tables2 = $pdo->query("SHOW TABLES LIKE '%issue%'")->fetchAll(PDO::FETCH_COLUMN);
print_r($tables2);

$tables3 = $pdo->query("SHOW TABLES LIKE '%production%'")->fetchAll(PDO::FETCH_COLUMN);
print_r($tables3);
