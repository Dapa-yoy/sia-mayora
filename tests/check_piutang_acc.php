<?php
require_once __DIR__ . '/../app/config/database.php';
$pdo = getDbConnection();

$accs = $pdo->query("SELECT id, code, name FROM accounts WHERE name LIKE '%Piutang%' OR code LIKE '11%' OR code LIKE '12%'")->fetchAll(PDO::FETCH_ASSOC);
echo "=== PIUTANG ACCOUNTS ===\n";
foreach ($accs as $a) {
    echo "ID: {$a['id']} | Code: {$a['code']} | Name: {$a['name']}\n";
}
