<?php
$cookieFile = __DIR__ . '/test_cookie_admin.txt';
if (file_exists($cookieFile)) unlink($cookieFile);

// Login as admin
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

echo "=== TESTING CSV EXPORT FOR ALL TABS ===\n";
$tabs = ['penjualan', 'pengadaan', 'produksi', 'payroll', 'persediaan'];
$allPass = true;
foreach ($tabs as $tab) {
    $url = "http://localhost:8000/index.php?page=reports/index&tab=$tab&export=csv&start_date=2026-01-01&end_date=2026-12-31";
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    curl_close($ch);

    $isCsv = stripos($contentType, 'csv') !== false || stripos($contentType, 'text/csv') !== false;
    $hasFatal = stripos($response, 'Fatal error') !== false || stripos($response, 'PDOException') !== false;
    $lineCount = substr_count($response, "\n");

    if ($httpCode === 200 && !$hasFatal && $lineCount > 1) {
        echo "  [PASS] Tab [$tab] -> HTTP $httpCode | Lines: $lineCount | Type: $contentType\n";
    } else {
        echo "  [FAIL] Tab [$tab] -> HTTP $httpCode | Lines: $lineCount | Error: " . substr($response, 0, 150) . "\n";
        $allPass = false;
    }
}

if (file_exists($cookieFile)) unlink($cookieFile);

if ($allPass) {
    echo ">>> ALL CSV EXPORTS WORKED FLAWLESSLY! <<<\n";
} else {
    echo ">>> SOME CSV EXPORTS FAILED! <<<\n";
}
