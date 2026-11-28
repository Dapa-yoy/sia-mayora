<?php
require_once __DIR__ . '/../app/config/database.php';
$pdo = getDbConnection();

$accs = $pdo->query("SELECT id, code, name, type FROM accounts ORDER BY code ASC")->fetchAll(PDO::FETCH_ASSOC);
echo "=== CHART OF ACCOUNTS IN DATABASE (" . count($accs) . " accounts) ===\n";
foreach ($accs as $a) {
    echo sprintf("%-6s | ID: %-3d | %-12s | %s\n", $a['code'], $a['id'], $a['type'], $a['name']);
}
