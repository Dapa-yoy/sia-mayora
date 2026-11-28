<?php
require_once __DIR__ . '/../app/config/database.php';
$pdo = getDbConnection();

echo "Checking Hardcoded Account IDs in Sales Invoice:\n";
foreach ([8, 38, 29, 10, 20, 7, 11] as $accId) {
    $acc = $pdo->query("SELECT id, code, name FROM accounts WHERE id = $accId")->fetch(PDO::FETCH_ASSOC);
    if ($acc) {
        echo "  [FOUND] ID $accId -> {$acc['code']} - {$acc['name']}\n";
    } else {
        echo "  [MISSING!] ID $accId NOT FOUND!\n";
    }
}
