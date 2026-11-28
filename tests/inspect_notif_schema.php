<?php
require_once __DIR__ . '/../app/config/database.php';
$pdo = getDbConnection();

echo "=== TABLE: notifications ===\n";
$stmt = $pdo->query("DESCRIBE notifications");
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $c) {
    echo sprintf("  %-20s %-25s %s\n", $c['Field'], $c['Type'], $c['Null'] === 'YES' ? 'NULL' : 'NOT NULL');
}

echo "\n=== SAMPLE ROWS IN notifications ===\n";
$sample = $pdo->query("SELECT id, user_id, role_code, title, message, link, is_read, created_at FROM notifications ORDER BY id DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
print_r($sample);

echo "\n=== ROLE CODES PRESENT IN notifications ===\n";
$roleCodes = $pdo->query("SELECT role_code, COUNT(*) as cnt FROM notifications GROUP BY role_code")->fetchAll(PDO::FETCH_ASSOC);
print_r($roleCodes);
