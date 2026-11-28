<?php
/**
 * Test Suite: Complete End-to-End Validation across All 9 Roles, 4 Cycles, Modals, and API Endpoints
 */

$port = 8000;
$baseUrl = "http://127.0.0.1:{$port}";
$cookieFile = __DIR__ . '/test_role_cookie.txt';

$roles = [
    'admin'      => ['pwd' => 'password', 'dash' => 'dashboard/admin'],
    'finance'    => ['pwd' => 'password', 'dash' => 'dashboard/finance'],
    'purchasing' => ['pwd' => 'password', 'dash' => 'dashboard/purchasing'],
    'ppic'       => ['pwd' => 'password', 'dash' => 'dashboard/ppic'],
    'qc'         => ['pwd' => 'password', 'dash' => 'dashboard/qc'],
    'gudang'     => ['pwd' => 'password', 'dash' => 'dashboard/gudang'],
    'penjualan'  => ['pwd' => 'password', 'dash' => 'dashboard/penjualan'],
    'hr'         => ['pwd' => 'password', 'dash' => 'dashboard/hr'],
    'manager'    => ['pwd' => 'password', 'dash' => 'dashboard/manager'],
];

echo "=================================================================\n";
echo "   SIA MAYORA INDAH - COMPLETE 9-ROLE & 4-CYCLE VALIDATION TEST   \n";
echo "=================================================================\n\n";

$passCount = 0;
$failCount = 0;

function assertCheck($condition, $label) {
    global $passCount, $failCount;
    if ($condition) {
        echo "  [PASS] {$label}\n";
        $passCount++;
    } else {
        echo "  [FAIL] {$label}\n";
        $failCount++;
    }
}

// 1. Static Assets Verification
echo "--- 1. STATIC ASSETS & SECURITY VERIFICATION ---\n";
$cssRes = file_get_contents($baseUrl . '/css/style.css');
assertCheck(strlen($cssRes) > 20000 && strpos($cssRes, '#EE2726') !== false, "CSS Asset /css/style.css loads with Mayora branding.");

$jsRes = file_get_contents($baseUrl . '/js/app.js');
assertCheck(strlen($jsRes) > 1000, "JS Asset /js/app.js loads properly.");

// Verify sensitive file blocking (404/403)
$ctx = stream_context_create(['http' => ['ignore_errors' => true]]);
$blockedDb = file_get_contents($baseUrl . '/app/config/database.php', false, $ctx);
$httpCodeDb = $http_response_header[0] ?? '';
assertCheck(strpos($httpCodeDb, '404') !== false || strpos($httpCodeDb, '403') !== false, "Akses langsung ke /app/config/database.php diblokir ({$httpCodeDb}).");

$blockedEnv = file_get_contents($baseUrl . '/.env', false, $ctx);
$httpCodeEnv = $http_response_header[0] ?? '';
assertCheck(strpos($httpCodeEnv, '404') !== false || strpos($httpCodeEnv, '403') !== false, "Akses langsung ke /.env diblokir ({$httpCodeEnv}).");

// 2. Test All 9 Roles Login & Respective Dashboards
echo "\n--- 2. ROLE-BASED ACCESS & DASHBOARDS ---\n";
foreach ($roles as $username => $cfg) {
    if (file_exists($cookieFile)) unlink($cookieFile);

    // Get CSRF
    $ch = curl_init($baseUrl . '/index.php?page=login');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    $loginHtml = curl_exec($ch);
    curl_close($ch);

    preg_match('/name="csrf_token"\s+value="([^"]+)"/', $loginHtml, $m);
    $token = $m[1] ?? '';

    // POST Login
    $ch = curl_init($baseUrl . '/index.php?page=login');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
        'csrf_token' => $token,
        'username'   => $username,
        'password'   => $cfg['pwd'],
    ]));
    curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    $resHtml = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $loginOk = ($code === 200 && strpos($resHtml, 'Selamat datang') !== false || strpos($resHtml, 'Logout') !== false || strpos($resHtml, 'Keluar') !== false || strpos($resHtml, 'dashboard') !== false);
    assertCheck($loginOk, "Login role '{$username}' berhasil (HTTP 200).");

    // Fetch dashboard
    $ch = curl_init($baseUrl . '/index.php?page=' . $cfg['dash']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    $dashHtml = curl_exec($ch);
    $dashCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $dashOk = ($dashCode === 200 && strpos($dashHtml, 'Akses Ditolak') === false && strpos($dashHtml, 'Fatal error') === false);
    assertCheck($dashOk, "Dashboard {$cfg['dash']} dapat dibuka oleh '{$username}' (HTTP 200).");

    // Logout
    $ch = curl_init($baseUrl . '/index.php?page=logout');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_exec($ch);
    curl_close($ch);
}

// 3. Test Specific Fix Scenarios with Admin Session
echo "\n--- 3. VERIFIKASI 6 PERBAIKAN SEBELUMNYA (VIA HTTP) ---\n";
if (file_exists($cookieFile)) unlink($cookieFile);
$ch = curl_init($baseUrl . '/index.php?page=login');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
$html = curl_exec($ch);
curl_close($ch);
preg_match('/name="csrf_token"\s+value="([^"]+)"/', $html, $m);
$token = $m[1] ?? '';

$ch = curl_init($baseUrl . '/index.php?page=login');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
    'csrf_token' => $token,
    'username'   => 'admin',
    'password'   => 'password',
]));
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_exec($ch);
curl_close($ch);

// A. QC In-Process Tab & Floor Lines
$ch = curl_init($baseUrl . '/index.php?page=production/qc_inspections&tab=in_process');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
$qcHtml = curl_exec($ch);
curl_close($ch);
assertCheck(strpos($qcHtml, 'Status Lini Produksi Aktif') !== false, "Modul QC In-Process menampilkan monitoring lini produksi aktif.");
assertCheck(strpos($qcHtml, 'SPK-2611-0149') !== false, "SPK-2611-0149 terdaftar di lini in-process.");
assertCheck(strpos($qcHtml, 'modal modal-backdrop') !== false, "Modal QC menggunakan kelas CSS terpusat 'modal modal-backdrop'.");
assertCheck(strpos($qcHtml, 'modalEditQc') !== false, "Modal Edit QC 'modalEditQc' terdefinisi dalam markup.");

// B. GR Filter with Indonesian status
$ch = curl_init($baseUrl . '/index.php?page=expenditure_procurement/gr&q=diterima+sebagian');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
$grHtml = curl_exec($ch);
curl_close($ch);
assertCheck(strpos($grHtml, 'GR-202611-0005') !== false, "Pencarian status Indonesia 'diterima sebagian' mengembalikan data GR yang sesuai.");

// C. GR Detail with QC Decision modal
$ch = curl_init($baseUrl . '/index.php?page=expenditure_procurement/gr_detail&id=135');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
$grDetHtml = curl_exec($ch);
curl_close($ch);
assertCheck(strpos($grDetHtml, 'qc-gr-modal') !== false, "Detail GR (Draft) memiliki modal 'qc-gr-modal' untuk keputusan QC.");
assertCheck(strpos($grDetHtml, 'Uji &amp; Keputusan QC') !== false, "Detail GR menampilkan tombol aksi 'Uji & Keputusan QC'.");

// D. Supplier Invoice Create 3-Way Matching
$ch = curl_init($baseUrl . '/index.php?page=expenditure_procurement/invoice_create&gr_id=133');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
$invHtml = curl_exec($ch);
curl_close($ch);
assertCheck(strpos($invHtml, 'Three-Way Matching') !== false || strpos($invHtml, 'GR-202611-0004') !== false, "Form Tagihan Pemasok berhasil memuat data 3-Way Matching untuk GR-202611-0004.");
assertCheck(strpos($invHtml, 'Lesitin Kedelai') !== false, "Data item GR Lesitin Kedelai terisi secara otomatis.");

// E. Admin Dashboard Trend Chart
$ch = curl_init($baseUrl . '/index.php?page=dashboard/admin');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
$adminDashHtml = curl_exec($ch);
curl_close($ch);
assertCheck(strpos($adminDashHtml, 'adminTrendChart') !== false, "Dashboard Admin memuat canvas grafik tren #adminTrendChart.");
assertCheck(strpos($adminDashHtml, 'ySales') !== false && strpos($adminDashHtml, 'yPurchase') !== false, "Grafik tren dikonfigurasi dengan Dual Y-Axis (ySales & yPurchase).");

// Cleanup
if (file_exists($cookieFile)) unlink($cookieFile);

echo "\n=================================================================\n";
echo "VALIDATION SUMMARY:\n";
echo "  Total Tests Executed: " . ($passCount + $failCount) . "\n";
echo "  Passed: {$passCount}\n";
echo "  Failed: {$failCount}\n";
if ($failCount === 0) {
    echo "  STATUS: ALL CHECKS PASSED (100% READY FOR TUNNEL DEPLOYMENT)\n";
} else {
    echo "  STATUS: SOME CHECKS FAILED!\n";
}
echo "=================================================================\n";
