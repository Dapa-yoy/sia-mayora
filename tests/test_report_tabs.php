<?php
$cookieFile = __DIR__ . '/test_cookie_admin.txt';
if (file_exists($cookieFile)) unlink($cookieFile);

// Login
$ch = curl_init('http://localhost:8000/index.php?page=login');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
$html = curl_exec($ch);
curl_close($ch);

preg_match('/name="csrf_token"\s+value="([^"]+)"/', $html, $matches);
$csrfToken = $matches[1] ?? '';

$ch = curl_init('http://localhost:8000/index.php?page=login');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
    'csrf_token' => $csrfToken,
    'username'   => 'admin',
    'password'   => 'admin123'
]));
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_exec($ch);
curl_close($ch);

$tabs = ['penjualan', 'pengadaan', 'produksi', 'payroll', 'persediaan'];
foreach ($tabs as $tab) {
    $url = "http://localhost:8000/index.php?page=reports/index&tab=$tab";
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $hasFatal = stripos($response, 'Fatal error') !== false || stripos($response, 'PDOException') !== false;
    echo "Tab [$tab] -> HTTP $httpCode | Fatal Error: " . ($hasFatal ? 'YES' : 'NO') . "\n";
    if ($hasFatal) {
        preg_match('/Fatal error:.*?in\s+(.*?)\s+on line\s+(\d+)/s', $response, $err);
        echo "   Error: " . strip_tags($err[0] ?? substr($response, 0, 200)) . "\n";
    }
}

if (file_exists($cookieFile)) unlink($cookieFile);
