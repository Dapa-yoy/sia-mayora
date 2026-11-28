<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/services/journal_service.php';

$pdo = getDbConnection();

echo "=== VERIFYING RESOLUTION OF ALL JOURNAL ACCOUNT CODES ===\n";
$tests = [
    'Piutang Usaha'                   => '1200',
    'Pendapatan Penjualan'            => ['4100', '4-1000'],
    'PPN Keluaran'                    => ['2-1300', '2300'],
    'Kas / Kas Kecil'                 => ['1110', '1100'],
    'Bank BCA Operasional'            => ['1120', '1100'],
    'Bank Mandiri Distribusi/Payroll' => ['1130', '1120', '1100'],
    'Retur Penjualan'                 => ['4200', '4-9000'],
    'Beban Gaji & Upah'               => ['6-1000', '6100'],
    'Utang Gaji & Upah'               => ['2-1200', '2200'],
    'Utang Pajak / Potongan'          => ['2-1300', '2300'],
    'Persediaan Bahan Baku'           => '1310',
    'Persediaan Bahan Kemas'          => '1320',
    'Persediaan BDP / WIP'            => '1330',
    'Persediaan Barang Jadi'          => '1340',
    'Utang Usaha / Dagang'            => ['2100', '2-1100'],
    'Biaya Bahan Baku Terpakai'       => ['5200', '1330', '5-1000'],
    'BOP / Selisih Persediaan'        => ['5400', '5-3100', '5200', '5-1000'],
];

$allPass = true;
foreach ($tests as $label => $code) {
    try {
        $id = JournalService::requireAccountIdByCode($code, $pdo);
        $codeStr = is_array($code) ? implode('/', $code) : $code;
        $acc = $pdo->query("SELECT code, name FROM accounts WHERE id = $id")->fetch(PDO::FETCH_ASSOC);
        echo "  [PASS] {$label} ({$codeStr}) => Account ID {$id} [{$acc['code']} - {$acc['name']}]\n";
    } catch (Exception $e) {
        echo "  [FAIL] {$label}: " . $e->getMessage() . "\n";
        $allPass = false;
    }
}

if ($allPass) {
    echo "\n>>> ALL ACCOUNT LOOKUPS RESOLVED PERFECTLY! <<<\n";
} else {
    echo "\n>>> SOME ACCOUNT LOOKUPS FAILED! <<<\n";
}
