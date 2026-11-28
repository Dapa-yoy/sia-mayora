<?php
require_once __DIR__ . '/../app/config/database.php';
$pdo = getDbConnection();

$machines = $pdo->query("SELECT id, code, name, type, location, status FROM machines")->fetchAll(PDO::FETCH_ASSOC);
echo "=== MACHINES LIST (" . count($machines) . ") ===\n";
foreach ($machines as $m) {
    echo "  [#{$m['id']}] {$m['code']} - {$m['name']} ({$m['type']}) | Lokasi: {$m['location']} | Status: {$m['status']}\n";
}
