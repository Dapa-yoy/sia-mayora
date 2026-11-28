<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/auth.php';
require_once __DIR__ . '/../app/includes/helpers.php';
require_once __DIR__ . '/../app/includes/csrf.php';
require_once __DIR__ . '/../app/modules/hr_payroll/payroll.php';

echo "=== TESTING DYNAMIC PTKP & PPH 21 CALCULATIONS ===\n";

$testCases = [
    ['name' => 'Karyawan A (TK/0)', 'gross' => 10000000, 'ptkp' => 'TK/0', 'bpjs' => 300000],
    ['name' => 'Karyawan B (K/1)',  'gross' => 10000000, 'ptkp' => 'K/1',  'bpjs' => 300000],
    ['name' => 'Karyawan C (K/2)',  'gross' => 10000000, 'ptkp' => 'K/2',  'bpjs' => 300000],
    ['name' => 'Karyawan D (K/3)',  'gross' => 10000000, 'ptkp' => 'K/3',  'bpjs' => 300000],
    ['name' => 'Manajer (K/2)',     'gross' => 22000000, 'ptkp' => 'K/2',  'bpjs' => 555000],
];

foreach ($testCases as $tc) {
    $ptkpAnnual = getAnnualPtkp($tc['ptkp']);
    $pph21Monthly = calculateMonthlyPph21($tc['gross'], $tc['ptkp'], $tc['bpjs']);
    
    echo sprintf(
        "  %-20s | Gross: Rp %-10s | PTKP: %-4s (Rp %-10s) | PPh 21: Rp %s/bln\n",
        $tc['name'],
        number_format($tc['gross'], 0, ',', '.'),
        $tc['ptkp'],
        number_format($ptkpAnnual, 0, ',', '.'),
        number_format($pph21Monthly, 0, ',', '.')
    );
}

// Verifikasi bahwa semakin tinggi tanggungan (TK/0 -> K/1 -> K/2 -> K/3), PPh 21 semakin kecil (keringanan pajak berlaku)
$pph_tk0 = calculateMonthlyPph21(10000000, 'TK/0', 300000);
$pph_k1  = calculateMonthlyPph21(10000000, 'K/1', 300000);
$pph_k2  = calculateMonthlyPph21(10000000, 'K/2', 300000);
$pph_k3  = calculateMonthlyPph21(10000000, 'K/3', 300000);

echo "\n--- Progression Check (Gross 10 Juta) ---\n";
echo "TK/0: Rp $pph_tk0\n";
echo "K/1 : Rp $pph_k1\n";
echo "K/2 : Rp $pph_k2\n";
echo "K/3 : Rp $pph_k3\n";

if ($pph_tk0 > $pph_k1 && $pph_k1 > $pph_k2 && $pph_k2 > $pph_k3) {
    echo ">>> BUG-08 FIX VERIFIED: PPh 21 BERSIFAT PROGRESIF & RESPONSIF TERHADAP PTKP! <<<\n";
} else {
    echo ">>> BUG-08 FIX FAILED! <<<\n";
}
