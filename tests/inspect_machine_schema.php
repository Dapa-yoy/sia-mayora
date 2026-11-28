<?php
require_once __DIR__ . '/../app/config/database.php';
$pdo = getDbConnection();

echo "=== TABLES MATCHING machine OR maintenance ===\n";
print_r($pdo->query("SHOW TABLES LIKE '%machine%'")->fetchAll(PDO::FETCH_COLUMN));
print_r($pdo->query("SHOW TABLES LIKE '%maint%'")->fetchAll(PDO::FETCH_COLUMN));

echo "=== TABLE: machines ===\n";
print_r($pdo->query("DESCRIBE machines")->fetchAll(PDO::FETCH_ASSOC));

echo "=== TABLE: machine_logs ===\n";
print_r($pdo->query("DESCRIBE machine_logs")->fetchAll(PDO::FETCH_ASSOC));
