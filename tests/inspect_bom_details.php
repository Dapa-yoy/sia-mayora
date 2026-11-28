<?php
require_once __DIR__ . '/../app/config/database.php';
$pdo = getDbConnection();

echo "=== TABLE: boms ===\n";
print_r($pdo->query("DESCRIBE boms")->fetchAll(PDO::FETCH_ASSOC));

echo "=== TABLE: bom_items ===\n";
print_r($pdo->query("DESCRIBE bom_items")->fetchAll(PDO::FETCH_ASSOC));

echo "=== TABLE: material_issues ===\n";
print_r($pdo->query("DESCRIBE material_issues")->fetchAll(PDO::FETCH_ASSOC));

echo "=== TABLE: material_issue_items ===\n";
print_r($pdo->query("DESCRIBE material_issue_items")->fetchAll(PDO::FETCH_ASSOC));

echo "=== SAMPLE production_costs FOR EXISTING SPK ===\n";
$costs = $pdo->query("SELECT * FROM production_costs ORDER BY id DESC LIMIT 6")->fetchAll(PDO::FETCH_ASSOC);
print_r($costs);
