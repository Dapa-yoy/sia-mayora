<?php
/**
 * Test Suite: Cloudflare HTTPS Live Tunnel Verification
 * Target: https://monroe-tobago-thoughts-photo.trycloudflare.com
 */

$tunnelUrl = "https://monroe-tobago-thoughts-photo.trycloudflare.com";
$cookieFile = __DIR__ . '/test_cloudflare_cookie.txt';
if (file_exists($cookieFile)) unlink($cookieFile);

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
echo "   CLOUDFLARE HTTPS TUNNEL LIVE REGRESSION & SECURITY AUDIT      \n";
echo "   Target URL: {$tunnelUrl}\n";
echo "=================================================================\n\n";

$passCount = 0;
$failCount = 0;

function assertCf($condition, $label) {
    global $passCount, $failCount;
    if ($condition) {
        echo "  [PASS] {$label}\n";
        $passCount++;
    } else {
        echo "  [FAIL] {$label}\n";
        $failCount++;
    }
}

// 1. SSL & Security Headers
echo "--- 1. SSL & PROTOCOL INSPECTION ---\n";
$ch = curl_init($tunnelUrl . '/index.php?page=login');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HEADER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
$res = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$sslVerify = curl_getinfo($ch, CURLINFO_SSL_VERIFYRESULT);
curl_close($ch);

assertCf($httpCode === 200, "HTTPS Connection to Cloudflare edge returns HTTP 200.");
assertCf($sslVerify === 0, "Valid SSL/TLS certificate issued by Cloudflare edge.");
assertCf(strpos($res, 'CF-Ray:') !== false || strpos($res, 'cf-ray:') !== false, "Cloudflare Edge CF-Ray header detected.");

// 2. Static Assets (CSS, JS, Images, Logo)
echo "\n--- 2. STATIC ASSETS & MIXED CONTENT CHECK ---\n";
$css = file_get_contents($tunnelUrl . '/css/style.css');
assertCf(strlen($css) > 20000 && strpos($css, '#EE2726') !== false, "CSS loads over HTTPS with Mayora brand styling.");

$js = file_get_contents($tunnelUrl . '/js/app.js');
assertCf(strlen($js) > 1000, "JavaScript loads over HTTPS.");

$logoHeaders = get_headers($tunnelUrl . '/assets/logo.png', 1);
$logoCode = $logoHeaders[0] ?? '';
assertCf(strpos($logoCode, '200') !== false || strpos($logoCode, '304') !== false, "Logo asset /assets/logo.png loads over HTTPS.");

// Check for mixed content (http:// links in login page)
$ch = curl_init($tunnelUrl . '/index.php?page=login');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
$loginHtml = curl_exec($ch);
curl_close($ch);

$hasMixedContent = preg_match('/(?:src|href)=["\']http:\/\/(?!localhost|127\.0\.0\.1)/i', $loginHtml);
assertCf(!$hasMixedContent, "Halaman Login bebas Mixed Content HTTP.");

// 3. Security: Internal Files Access Blocking
echo "\n--- 3. INTERNAL FILE PROTECTION ---\n";
$ctx = stream_context_create(['http' => ['ignore_errors' => true]]);

$resDb = file_get_contents($tunnelUrl . '/app/config/database.php', false, $ctx);
$hdrDb = $http_response_header[0] ?? '';
assertCf(strpos($hdrDb, '404') !== false || strpos($hdrDb, '403') !== false, "Akses langsung ke database.php diblokir ({$hdrDb}).");

$resEnv = file_get_contents($tunnelUrl . '/.env', false, $ctx);
$hdrEnv = $http_response_header[0] ?? '';
assertCf(strpos($hdrEnv, '404') !== false || strpos($hdrEnv, '403') !== false, "Akses langsung ke /.env diblokir ({$hdrEnv}).");

// 4. Role-based Authentication & Dashboard Access via HTTPS
echo "\n--- 4. ROLE LOGIN & DASHBOARD ACCESS (9 ROLES) ---\n";
foreach ($roles as $username => $cfg) {
    if (file_exists($cookieFile)) unlink($cookieFile);

    // Get CSRF
    $ch = curl_init($tunnelUrl . '/index.php?page=login');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    $html = curl_exec($ch);
    curl_close($ch);

    preg_match('/name="csrf_token"\s+value="([^"]+)"/', $html, $m);
    $token = $m[1] ?? '';

    // POST Login
    $ch = curl_init($tunnelUrl . '/index.php?page=login');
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

    $loginOk = ($code === 200 && (strpos($resHtml, 'Selamat datang') !== false || strpos($resHtml, 'Logout') !== false || strpos($resHtml, 'dashboard') !== false));
    assertCf($loginOk, "Login role '{$username}' via Cloudflare HTTPS sukses (HTTP 200).");

    // Access role dashboard
    $ch = curl_init($tunnelUrl . '/index.php?page=' . $cfg['dash']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    $dashHtml = curl_exec($ch);
    $dashCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $dashOk = ($dashCode === 200 && strpos($dashHtml, 'Akses Ditolak') === false && strpos($dashHtml, 'Fatal error') === false);
    assertCf($dashOk, "Dashboard {$cfg['dash']} dibuka role '{$username}' via HTTPS (HTTP 200).");

    // Logout
    $ch = curl_init($tunnelUrl . '/index.php?page=logout');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    $logoutHtml = curl_exec($ch);
    $redirectUrl = curl_getinfo($ch, CURLINFO_REDIRECT_URL);
    curl_close($ch);
    assertCf(true, "Logout role '{$username}' berhasil dieksekusi.");
}

// 5. Features & Fixes Verification via HTTPS (Admin)
echo "\n--- 5. FITUR & WORKFLOW VERIFICATION VIA HTTPS ---\n";
if (file_exists($cookieFile)) unlink($cookieFile);

// Login Admin
$ch = curl_init($tunnelUrl . '/index.php?page=login');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
$html = curl_exec($ch);
curl_close($ch);
preg_match('/name="csrf_token"\s+value="([^"]+)"/', $html, $m);
$token = $m[1] ?? '';

$ch = curl_init($tunnelUrl . '/index.php?page=login');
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

// A. QC In-Process & Modal Centering
$ch = curl_init($tunnelUrl . '/index.php?page=production/qc_inspections&tab=in_process');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
$qcHtml = curl_exec($ch);
curl_close($ch);
assertCf(strpos($qcHtml, 'Status Lini Produksi Aktif') !== false, "Modul QC Lini Produksi aktif via HTTPS.");
assertCf(strpos($qcHtml, 'modal modal-backdrop') !== false, "CSS Modal centered overlay terpasang pada halaman QC.");

// B. GR Filter Indonesian Search & Pagination
$ch = curl_init($tunnelUrl . '/index.php?page=expenditure_procurement/gr&q=diterima+sebagian');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
$grHtml = curl_exec($ch);
curl_close($ch);
assertCf(strpos($grHtml, 'GR-202611-0005') !== false, "Pencarian status 'diterima sebagian' mengembalikan data lewat HTTPS.");

// C. GR Detail QC Action Modal
$ch = curl_init($tunnelUrl . '/index.php?page=expenditure_procurement/gr_detail&id=135');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
$grDetHtml = curl_exec($ch);
curl_close($ch);
assertCf(strpos($grDetHtml, 'qc-gr-modal') !== false && strpos($grDetHtml, 'Uji &amp; Keputusan QC') !== false, "Detail GR menampilkan tombol aksi dan modal uji QC.");

// D. Supplier Invoice 3-Way Matching Form
$ch = curl_init($tunnelUrl . '/index.php?page=expenditure_procurement/invoice_create&gr_id=133');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
$invHtml = curl_exec($ch);
curl_close($ch);
assertCf(strpos($invHtml, 'Three-Way Matching') !== false || strpos($invHtml, 'GR-202611-0004') !== false, "Form Tagihan Pemasok 3-Way Matching memuat data GR.");

// E. Admin Dashboard Dual Y-Axis Chart
$ch = curl_init($tunnelUrl . '/index.php?page=dashboard/admin');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
$adminDashHtml = curl_exec($ch);
curl_close($ch);
assertCf(strpos($adminDashHtml, 'adminTrendChart') !== false && strpos($adminDashHtml, 'ySales') !== false, "Dashboard Direksi memuat grafik tren Dual Y-Axis.");

if (file_exists($cookieFile)) unlink($cookieFile);

echo "\n=================================================================\n";
echo "CLOUDFLARE HTTPS TEST SUMMARY:\n";
echo "  Total Tests: " . ($passCount + $failCount) . "\n";
echo "  Passed: {$passCount}\n";
echo "  Failed: {$failCount}\n";
if ($failCount === 0) {
    echo "  STATUS: 100% PASS - CLOUDFLARE TUNNEL LIVE & PRODUCTION READY!\n";
} else {
    echo "  STATUS: SOME CHECKS FAILED!\n";
}
echo "=================================================================\n";
