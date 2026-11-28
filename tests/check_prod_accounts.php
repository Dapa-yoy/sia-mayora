<?php
require_once __DIR__ . '/../app/config/database.php';
$pdo = getDbConnection();

$accs = $pdo->query("SELECT id, code, name, type FROM accounts WHERE code IN ('1340', '5200', '5100', '1330', '1310', '1320') OR name LIKE '%Barang Jadi%' OR name LIKE '%Bahan Baku%'")->fetchAll(PDO::FETCH_ASSOC);
print_r($accs);
