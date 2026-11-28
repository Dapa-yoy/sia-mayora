<?php
require_once __DIR__ . '/../app/config/database.php';
$pdo = getDbConnection();

echo "=== TABLES MATCHING ptkp OR tax ===\n";
print_r($pdo->query("SHOW TABLES LIKE '%ptkp%'")->fetchAll(PDO::FETCH_COLUMN));
print_r($pdo->query("SHOW TABLES LIKE '%tax%'")->fetchAll(PDO::FETCH_COLUMN));

echo "=== EMPLOYEES COLUMNS ===\n";
print_r($pdo->query("DESCRIBE employees")->fetchAll(PDO::FETCH_ASSOC));

echo "=== SAMPLE EMPLOYEES DATA ===\n";
$emps = $pdo->query("SELECT id, code, full_name, marital_status, dependents_count, base_salary FROM employees LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
print_r($emps);
