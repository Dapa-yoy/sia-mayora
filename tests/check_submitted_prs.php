<?php
require_once __DIR__ . '/../app/config/database.php';
$pdo = getDbConnection();
$submittedPrs = $pdo->query("SELECT id, pr_number, status, total_estimated, created_at FROM purchase_requisitions WHERE status = 'submitted'")->fetchAll(PDO::FETCH_ASSOC);
echo "PRs with status 'submitted': " . count($submittedPrs) . "\n";
print_r($submittedPrs);
