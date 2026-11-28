<?php
require_once __DIR__ . '/../app/config/database.php';
$pdo = getDbConnection();

$accsToCheck = [
    51 => 'Beban Gaji',
    28 => 'Utang Gaji',
    29 => 'Utang Pajak / PPN Keluaran',
    6  => 'Bank Mandiri Payroll',
    8  => 'Piutang Usaha',
    38 => 'Penjualan Produk',
    41 => 'Retur Penjualan',
];

echo "=== CHECKING HARDCODED ACCOUNT IDS IN APPLICATION CODE ===\n";
foreach ($accsToCheck as $id => $expectedName) {
    $row = $pdo->query("SELECT id, code, name FROM accounts WHERE id = $id")->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        echo "ID $id (Expected: $expectedName) -> Actual in DB: [{$row['code']}] {$row['name']}\n";
    } else {
        echo "ID $id (Expected: $expectedName) -> NOT FOUND IN DATABASE!\n";
    }
}
