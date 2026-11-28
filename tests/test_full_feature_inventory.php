<?php
/**
 * Test Suite: Full Feature Inventory & Complete HTTP Response Check
 * PT Mayora Indah Tbk.
 */

require_once __DIR__ . '/../app/config/database.php';
$pdo = getDbConnection();

// Get valid IDs for detail pages
$prId = $pdo->query("SELECT id FROM purchase_requisitions ORDER BY id DESC LIMIT 1")->fetchColumn() ?: 1;
$poId = $pdo->query("SELECT id FROM purchase_orders ORDER BY id DESC LIMIT 1")->fetchColumn() ?: 1;
$grId = $pdo->query("SELECT id FROM goods_receipts ORDER BY id DESC LIMIT 1")->fetchColumn() ?: 1;
$suppInvId = $pdo->query("SELECT id FROM supplier_invoices ORDER BY id DESC LIMIT 1")->fetchColumn() ?: 1;
$soId = $pdo->query("SELECT id FROM sales_orders ORDER BY id DESC LIMIT 1")->fetchColumn() ?: 1;
$doId = $pdo->query("SELECT id FROM delivery_orders ORDER BY id DESC LIMIT 1")->fetchColumn() ?: 1;
$salesInvId = $pdo->query("SELECT id FROM sales_invoices ORDER BY id DESC LIMIT 1")->fetchColumn() ?: 1;
$receiptId = $pdo->query("SELECT id FROM customer_receipts ORDER BY id DESC LIMIT 1")->fetchColumn() ?: 1;
$prodOrderId = $pdo->query("SELECT id FROM production_orders ORDER BY id DESC LIMIT 1")->fetchColumn() ?: 1;
$empId = $pdo->query("SELECT id FROM employees ORDER BY id DESC LIMIT 1")->fetchColumn() ?: 1;
$slipPeriodId = $pdo->query("SELECT id FROM payroll_periods ORDER BY id DESC LIMIT 1")->fetchColumn() ?: 1;

$routes = [
    // Auth & Dashboards
    'login' => 'index.php?page=login',
    'dashboard' => 'index.php?page=dashboard',
    'dashboard/admin' => 'index.php?page=dashboard/admin',
    'dashboard/purchasing' => 'index.php?page=dashboard/purchasing',
    'dashboard/ppic' => 'index.php?page=dashboard/ppic',
    'dashboard/penjualan' => 'index.php?page=dashboard/penjualan',
    'dashboard/gudang' => 'index.php?page=dashboard/gudang',
    'dashboard/qc' => 'index.php?page=dashboard/qc',
    'dashboard/finance' => 'index.php?page=dashboard/finance',
    'dashboard/hr' => 'index.php?page=dashboard/hr',
    'dashboard/manager' => 'index.php?page=dashboard/manager',

    // Production Cycle
    'production/mps' => 'index.php?page=production/mps',
    'production/mrp' => 'index.php?page=production/mrp',
    'production/orders' => 'index.php?page=production/orders',
    'production/order_create' => 'index.php?page=production/order_create',
    'production/order_detail' => 'index.php?page=production/order_detail&id=' . $prodOrderId,
    'production/material_requisitions' => 'index.php?page=production/material_requisitions',
    'production/material_issues' => 'index.php?page=production/material_issues',
    'production/machine_logs' => 'index.php?page=production/machine_logs',
    'production/outputs' => 'index.php?page=production/outputs',
    'production/qc_inspections' => 'index.php?page=production/qc_inspections',
    'production/hpp_summary' => 'index.php?page=production/hpp_summary',

    // Expenditure & Procurement Cycle
    'expenditure_procurement/pr' => 'index.php?page=expenditure_procurement/pr',
    'expenditure_procurement/pr_create' => 'index.php?page=expenditure_procurement/pr_create',
    'expenditure_procurement/pr_detail' => 'index.php?page=expenditure_procurement/pr_detail&id=' . $prId,
    'expenditure_procurement/po' => 'index.php?page=expenditure_procurement/po',
    'expenditure_procurement/po_create' => 'index.php?page=expenditure_procurement/po_create',
    'expenditure_procurement/po_detail' => 'index.php?page=expenditure_procurement/po_detail&id=' . $poId,
    'expenditure_procurement/gr' => 'index.php?page=expenditure_procurement/gr',
    'expenditure_procurement/gr_create' => 'index.php?page=expenditure_procurement/gr_create',
    'expenditure_procurement/gr_detail' => 'index.php?page=expenditure_procurement/gr_detail&id=' . $grId,
    'expenditure_procurement/returns' => 'index.php?page=expenditure_procurement/returns',
    'expenditure_procurement/invoices' => 'index.php?page=expenditure_procurement/invoices',
    'expenditure_procurement/invoice_create' => 'index.php?page=expenditure_procurement/invoice_create',
    'expenditure_procurement/invoice_detail' => 'index.php?page=expenditure_procurement/invoice_detail&id=' . $suppInvId,
    'expenditure_procurement/payment_requests' => 'index.php?page=expenditure_procurement/payment_requests',
    'expenditure_procurement/payments' => 'index.php?page=expenditure_procurement/payments',
    'expenditure_procurement/payment_create' => 'index.php?page=expenditure_procurement/payment_create',

    // Receiving & Sales Cycle
    'receiving_sales/sales_orders' => 'index.php?page=receiving_sales/sales_orders',
    'receiving_sales/sales_order_create' => 'index.php?page=receiving_sales/sales_order_create',
    'receiving_sales/sales_order_detail' => 'index.php?page=receiving_sales/sales_order_detail&id=' . $soId,
    'receiving_sales/delivery_orders' => 'index.php?page=receiving_sales/delivery_orders',
    'receiving_sales/delivery_order_create' => 'index.php?page=receiving_sales/delivery_order_create',
    'receiving_sales/delivery_order_detail' => 'index.php?page=receiving_sales/delivery_order_detail&id=' . $doId,
    'receiving_sales/invoices' => 'index.php?page=receiving_sales/invoices',
    'receiving_sales/invoice_create' => 'index.php?page=receiving_sales/invoice_create',
    'receiving_sales/invoice_detail' => 'index.php?page=receiving_sales/invoice_detail&id=' . $salesInvId,
    'receiving_sales/receivables' => 'index.php?page=receiving_sales/receivables',
    'receiving_sales/receipts' => 'index.php?page=receiving_sales/receipts',
    'receiving_sales/receipt_create' => 'index.php?page=receiving_sales/receipt_create',
    'receiving_sales/receipt_detail' => 'index.php?page=receiving_sales/receipt_detail&id=' . $receiptId,
    'receiving_sales/returns' => 'index.php?page=receiving_sales/returns',

    // HR & Payroll Cycle
    'hr_payroll/employees' => 'index.php?page=hr_payroll/employees',
    'hr_payroll/employee_create' => 'index.php?page=hr_payroll/employee_create',
    'hr_payroll/employee_detail' => 'index.php?page=hr_payroll/employee_detail&id=' . $empId,
    'hr_payroll/attendance' => 'index.php?page=hr_payroll/attendance',
    'hr_payroll/leave_overtime' => 'index.php?page=hr_payroll/leave_overtime',
    'hr_payroll/mutations' => 'index.php?page=hr_payroll/mutations',
    'hr_payroll/trainings' => 'index.php?page=hr_payroll/trainings',
    'hr_payroll/payroll' => 'index.php?page=hr_payroll/payroll',
    'hr_payroll/salary_verification' => 'index.php?page=hr_payroll/salary_verification',
    'hr_payroll/approvals' => 'index.php?page=hr_payroll/approvals',
    'hr_payroll/payslips' => 'index.php?page=hr_payroll/payslips&period_id=' . $slipPeriodId,
    'hr_payroll/terminations' => 'index.php?page=hr_payroll/terminations',
    'hr_payroll/reports' => 'index.php?page=hr_payroll/reports',

    // Inventory & Warehousing
    'inventory/stock' => 'index.php?page=inventory/stock',
    'inventory/batches' => 'index.php?page=inventory/batches',
    'inventory/traceability' => 'index.php?page=inventory/traceability',
    'inventory/adjustments' => 'index.php?page=inventory/adjustments',

    // Master Data
    'master_data/items' => 'index.php?page=master_data/items',
    'master_data/customers' => 'index.php?page=master_data/customers',
    'master_data/suppliers' => 'index.php?page=master_data/suppliers',
    'master_data/warehouses' => 'index.php?page=master_data/warehouses',
    'master_data/boms' => 'index.php?page=master_data/boms',
    'master_data/accounts' => 'index.php?page=master_data/accounts',
    'master_data/departments' => 'index.php?page=master_data/departments',
    'master_data/positions' => 'index.php?page=master_data/positions',
    'master_data/units' => 'index.php?page=master_data/units',

    // Reports & General Ledger
    'reports/index' => 'index.php?page=reports/index',
    'reports/journals' => 'index.php?page=reports/journals',
    'reports/audit' => 'index.php?page=reports/audit',
    'reports/notifications' => 'index.php?page=reports/notifications',

    // Users Administration
    'users/index' => 'index.php?page=users/index',
];

echo "========================================================\n";
echo "TEST SUITE: FULL FEATURE INVENTORY & HTTP 200 CHECK\n";
echo "========================================================\n";
echo "Total routes to test: " . count($routes) . "\n\n";

// Login as admin first via cURL to get session cookie
$cookieFile = __DIR__ . '/test_cookie_admin.txt';
if (file_exists($cookieFile)) unlink($cookieFile);

// 1. Get CSRF token
$ch = curl_init('http://localhost:8000/index.php?page=login');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
$html = curl_exec($ch);
curl_close($ch);

preg_match('/name="csrf_token"\s+value="([^"]+)"/', $html, $matches);
$csrfToken = $matches[1] ?? '';

// 2. Perform login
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
$res = curl_exec($ch);
curl_close($ch);

$pass = 0;
$fail = 0;
$results = [];

foreach ($routes as $name => $urlPath) {
    $url = 'http://localhost:8000/' . $urlPath;
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $hasFatalError = stripos($response, 'Fatal error') !== false || stripos($response, 'Parse error') !== false;
    $has404 = stripos($response, '404 - Halaman Tidak Ditemukan') !== false;
    $has403 = stripos($response, '403 Forbidden') !== false || stripos($response, 'Akses Ditolak') !== false;

    if ($httpCode === 200 && !$hasFatalError && !$has404 && !$has403) {
        echo "  [PASS] ($httpCode) $name -> $urlPath\n";
        $pass++;
        $results[$name] = ['status' => 'PASS', 'code' => $httpCode];
    } else {
        echo "  [FAIL] ($httpCode) $name -> $urlPath (Fatal: " . ($hasFatalError ? 'YES' : 'NO') . ", 404: " . ($has404 ? 'YES' : 'NO') . ", 403: " . ($has403 ? 'YES' : 'NO') . ")\n";
        $fail++;
        $results[$name] = ['status' => 'FAIL', 'code' => $httpCode, 'error' => substr(strip_tags($response), 0, 150)];
    }
}

if (file_exists($cookieFile)) unlink($cookieFile);

echo "\n========================================================\n";
echo "SUMMARY: Total: " . count($routes) . " | Pass: $pass | Fail: $fail\n";
echo "========================================================\n";
