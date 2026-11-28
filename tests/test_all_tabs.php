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

$tabUrls = [
    // Material Issues tabs
    'material_issues (tab=issue)' => 'index.php?page=production/material_issues&tab=issue',
    'material_issues (tab=history)' => 'index.php?page=production/material_issues&tab=history',
    'material_issues (tab=return)' => 'index.php?page=production/material_issues&tab=return',

    // Production Outputs tabs
    'outputs (tab=input)' => 'index.php?page=production/outputs&tab=input',
    'outputs (tab=good)' => 'index.php?page=production/outputs&tab=good',
    'outputs (tab=scrap)' => 'index.php?page=production/outputs&tab=scrap',

    // QC Inspections tabs
    'qc_inspections (tab=pending)' => 'index.php?page=production/qc_inspections&tab=pending',
    'qc_inspections (tab=in_process)' => 'index.php?page=production/qc_inspections&tab=in_process',
    'qc_inspections (tab=history)' => 'index.php?page=production/qc_inspections&tab=history',

    // HPP Summary modes
    'hpp_summary (mode=rekap)' => 'index.php?page=production/hpp_summary&mode=rekap',
    'hpp_summary (mode=detail)' => 'index.php?page=production/hpp_summary&mode=detail&spk_id=1',

    // HR Reports tabs
    'hr_reports (tab=personalia)' => 'index.php?page=hr_payroll/reports&tab=personalia',
    'hr_reports (tab=mutasi)' => 'index.php?page=hr_payroll/reports&tab=mutasi',
    'hr_payroll/reports (tab=pelatihan)' => 'index.php?page=hr_payroll/reports&tab=pelatihan',
    'hr_payroll/reports (tab=terminasi)' => 'index.php?page=hr_payroll/reports&tab=terminasi',
    'hr_payroll/reports (tab=pajak_bpjs)' => 'index.php?page=hr_payroll/reports&tab=pajak_bpjs',
    'hr_payroll/reports (tab=jurnal_gl)' => 'index.php?page=hr_payroll/reports&tab=jurnal_gl',

    // Sales Returns tabs
    'sales_returns (status=all)' => 'index.php?page=receiving_sales/returns&status=all',
    'sales_returns (status=draft)' => 'index.php?page=receiving_sales/returns&status=draft',
    'sales_returns (status=approved)' => 'index.php?page=receiving_sales/returns&status=approved',

    // Purchase Returns tabs
    'procurement_returns (tab=history)' => 'index.php?page=expenditure_procurement/returns&tab=history',
    'procurement_returns (tab=create)' => 'index.php?page=expenditure_procurement/returns&tab=create',

    // Leave & Overtime tabs
    'leave_overtime (tab=cuti)' => 'index.php?page=hr_payroll/leave_overtime&type=leave',
    'leave_overtime (tab=lembur)' => 'index.php?page=hr_payroll/leave_overtime&type=overtime',

    // Stock & Batches tabs
    'inventory_stock (filter warehouse)' => 'index.php?page=inventory/stock&warehouse_id=1',
    'inventory_batches (status=all)' => 'index.php?page=inventory/batches&status=all',
    'inventory_adjustments (tab=history)' => 'index.php?page=inventory/adjustments&tab=history',
];

echo "=== TESTING ALL TABS AND SUB-VIEWS ===\n";
foreach ($tabUrls as $label => $urlPath) {
    $url = 'http://localhost:8000/' . $urlPath;
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $hasFatal = stripos($response, 'Fatal error') !== false || stripos($response, 'PDOException') !== false;
    if ($httpCode === 200 && !$hasFatal) {
        echo "  [PASS] ($httpCode) $label\n";
    } else {
        echo "  [FAIL!] ($httpCode) $label\n";
    }
}

if (file_exists($cookieFile)) unlink($cookieFile);
