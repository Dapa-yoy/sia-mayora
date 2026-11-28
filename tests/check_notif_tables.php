<?php
require_once __DIR__ . '/../app/config/database.php';
$pdo = getDbConnection();

$tables = $pdo->query("SHOW TABLES LIKE '%notif%'")->fetchAll(PDO::FETCH_COLUMN);
echo "=== TABLES MATCHING 'notif' ===\n";
print_r($tables);
