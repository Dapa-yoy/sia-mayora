<?php
/**
 * Test Suite: Sidebar Single Source of Truth & Active Navigation Consistency
 * PT Mayora Indah Tbk.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/auth.php';
require_once __DIR__ . '/../app/includes/helpers.php';

// Load sidebar definition with default session to ensure functions like isNavActive() exist
$_SESSION['user_id'] = 1;
$_SESSION['username'] = 'admin';
$_SESSION['full_name'] = 'Administrator Sistem';
$_SESSION['role_code'] = 'admin';
$_SESSION['role_name'] = 'Administrator Sistem';
$_SESSION['role_id'] = 1;

ob_start();
require_once __DIR__ . '/../app/includes/sidebar.php';
ob_end_clean();

echo "========================================================\n";
echo "TEST SUITE: SIDEBAR KONSISTENSI & ACTIVE STATE NAVIGATION\n";
echo "========================================================\n\n";

$passCount = 0;
$failCount = 0;

function assertCondition($condition, $description) {
    global $passCount, $failCount;
    if ($condition) {
        echo "  [PASS] {$description}\n";
        $passCount++;
    } else {
        echo "  [FAIL] {$description}\n";
        $failCount++;
    }
}

// -------------------------------------------------------------
// 1. UJI FUNGSI isNavActive() PADA BERBAGAI SKENARIO RUTE
// -------------------------------------------------------------
echo "--- 1. Uji Pemetaan isNavActive() untuk Sub-Rute, Create, Edit, Detail ---\n";

$testActiveCases = [
    // Dashboard
    ['dashboard', 'dashboard', true, 'Dashboard exact match'],
    ['dashboard/admin', 'dashboard', true, 'Dashboard admin subroute matches dashboard'],
    ['dashboard/purchasing', 'dashboard', true, 'Dashboard purchasing matches dashboard'],

    // Sales
    ['receiving_sales/sales_orders', 'receiving_sales/sales_orders', true, 'Sales orders exact match'],
    ['receiving_sales/sales_order_create', 'receiving_sales/sales_orders', true, 'Sales order create mapped to sales_orders'],
    ['receiving_sales/sales_order_detail', 'receiving_sales/sales_orders', true, 'Sales order detail mapped to sales_orders'],
    ['receiving_sales/delivery_order_create', 'receiving_sales/delivery_orders', true, 'DO create mapped to delivery_orders'],
    ['receiving_sales/invoice_create', 'receiving_sales/invoices', true, 'Invoice create mapped to invoices'],

    // Production & PPIC
    ['production/orders', 'production/orders', true, 'Production orders exact match'],
    ['production/order_create', 'production/orders', true, 'SPK create mapped to orders'],
    ['production/order_edit', 'production/orders', true, 'SPK edit mapped to orders'],
    ['production/order_detail', 'production/orders', true, 'SPK detail mapped to orders'],
    ['production/material_issue_create', 'production/material_issues', true, 'Material issue create mapped to material_issues'],
    ['production/output_create', 'production/outputs', true, 'Output create mapped to outputs'],
    ['production/qc_inspection_create', 'production/qc_inspections', true, 'QC create mapped to qc_inspections'],

    // Purchasing / Expenditure
    ['expenditure_procurement/po', 'expenditure_procurement/po', true, 'PO exact match'],
    ['expenditure_procurement/po_create', 'expenditure_procurement/po', true, 'PO create mapped to po'],
    ['expenditure_procurement/po_detail', 'expenditure_procurement/po', true, 'PO detail mapped to po'],
    ['expenditure_procurement/pr_create', 'expenditure_procurement/pr', true, 'PR create mapped to pr'],
    ['expenditure_procurement/returns', 'expenditure_procurement/returns', true, 'Returns exact match'],
    ['expenditure_procurement/return_create', 'expenditure_procurement/returns', true, 'Return create mapped to returns'],
    ['expenditure_procurement/payment_request_create', 'expenditure_procurement/payment_requests', true, 'Payment request create mapped to payment_requests'],

    // HR & SDM
    ['hr_payroll/employees', 'hr_payroll/employees', true, 'Employee index exact match'],
    ['hr_payroll/employee_create', 'hr_payroll/employees', true, 'Employee create mapped to employees'],
    ['hr_payroll/employee_edit', 'hr_payroll/employees', true, 'Employee edit mapped to employees'],
    ['hr_payroll/mutation_create', 'hr_payroll/mutations', true, 'Mutation create mapped to mutations'],
    ['hr_payroll/training_create', 'hr_payroll/trainings', true, 'Training create mapped to trainings'],
    ['hr_payroll/termination_create', 'hr_payroll/terminations', true, 'Termination create mapped to terminations'],

    // Master Data
    ['master_data/bom_create', 'master_data/boms', true, 'BOM create mapped to boms'],
    ['master_data/item_edit', 'master_data/items', true, 'Item edit mapped to items'],
    ['master_data/department_create', 'master_data/departments', true, 'Department create mapped to departments'],
    ['master_data/position_edit', 'master_data/positions', true, 'Position edit mapped to positions'],
];

foreach ($testActiveCases as $tc) {
    $actual = isNavActive($tc[0], $tc[1]);
    assertCondition($actual === $tc[2], "{$tc[3]} ('{$tc[0]}' vs '{$tc[1]}')");
}

// -------------------------------------------------------------
// 2. UJI KELENGKAPAN KONTEN SIDEBAR PADA 9 ROLE
// -------------------------------------------------------------
echo "\n--- 2. Uji Kelengkapan Menu Navigasi Tiap Role ---\n";

$rolesToTest = [
    'admin' => [
        'full_name' => 'Administrator Sistem',
        'role_code' => 'admin',
        'expected_snippets' => [
            '1. PENERIMAAN',
            '2. PRODUKSI & PPIC',
            '3. PENGADAAN & KELUAR',
            '4. SDM & PENGGAJIAN',
            'DATA MASTER & AUDIT',
            'receiving_sales/sales_orders',
            'production/orders',
            'expenditure_procurement/po',
            'hr_payroll/employees',
            'master_data/departments',
            'master_data/positions',
            'master_data/accounts',
            'reports/audit',
            'users/index',
        ]
    ],
    'purchasing' => [
        'full_name' => 'Staf Pengadaan',
        'role_code' => 'purchasing',
        'expected_snippets' => [
            'PENGADAAN',
            'DATA MASTER',
            'expenditure_procurement/pr',
            'expenditure_procurement/po',
            'expenditure_procurement/gr',
            'expenditure_procurement/returns', // Harus link ke returns, bukan gr
            'master_data/suppliers',
            'master_data/items',
        ]
    ],
    'ppic' => [
        'full_name' => 'Perencana Produksi',
        'role_code' => 'ppic',
        'expected_snippets' => [
            'PRODUKSI & PPIC',
            'DATA MASTER & STOK',
            'production/mps',
            'production/mrp',
            'production/orders',
            'production/material_requisitions',
            'production/material_issues',
            'production/outputs',
            'master_data/boms',
            'inventory/stock',
        ]
    ],
    'penjualan' => [
        'full_name' => 'Staf Penjualan',
        'role_code' => 'penjualan',
        'expected_snippets' => [
            'PENERIMAAN & PENJUALAN',
            'receiving_sales/sales_orders',
            'receiving_sales/delivery_orders',
            'receiving_sales/invoices',
            'receiving_sales/receivables',
            'receiving_sales/receipts',
            'receiving_sales/returns',
            'master_data/customers',
        ]
    ],
    'gudang' => [
        'full_name' => 'Staf Gudang',
        'role_code' => 'gudang',
        'expected_snippets' => [
            'GUDANG & PERSEDIAAN',
            'LOGISTIK FISIK',
            'inventory/stock',
            'inventory/batches',
            'inventory/traceability',
            'inventory/adjustments',
            'expenditure_procurement/gr',
            'production/material_requisitions',
            'receiving_sales/delivery_orders',
        ]
    ],
    'qc' => [
        'full_name' => 'Petugas QC',
        'role_code' => 'qc',
        'expected_snippets' => [
            'PENGENDALIAN MUTU (QC)',
            'DATA REFERENSI',
            'production/qc_inspections',
            'production/outputs',
            'expenditure_procurement/gr',
            'inventory/batches',
            'master_data/boms',
        ]
    ],
    'finance' => [
        'full_name' => 'Staf Keuangan',
        'role_code' => 'finance',
        'expected_snippets' => [
            'KEUANGAN & AKUNTANSI',
            'SDM & PAYROLL',
            'BUKU BESAR & LAPORAN',
            'receiving_sales/receivables',
            'expenditure_procurement/invoices',
            'expenditure_procurement/payments',
            'hr_payroll/salary_verification',
            'hr_payroll/approvals',
            'master_data/accounts',
            'reports/journals',
            'reports/index',
        ]
    ],
    'hr' => [
        'full_name' => 'Staf HR & Payroll',
        'role_code' => 'hr',
        'expected_snippets' => [
            'SDM & PENGGAJIAN',
            'STRUKTUR ORGANISASI',
            'hr_payroll/employees',
            'hr_payroll/attendance',
            'hr_payroll/leave_overtime',
            'hr_payroll/mutations',
            'hr_payroll/trainings',
            'hr_payroll/payroll',
            'hr_payroll/salary_verification',
            'hr_payroll/approvals',
            'master_data/departments', // Harus ada Master Departemen
            'master_data/positions',   // Harus ada Master Jabatan
        ]
    ],
    'manager' => [
        'full_name' => 'Manajer Operasional',
        'role_code' => 'manager',
        'expected_snippets' => [
            'OPERASIONAL UTAMA',
            'OTORISASI SDM',
            'LAPORAN & PENGAWASAN',
            'receiving_sales/sales_orders',
            'production/orders',
            'expenditure_procurement/po',
            'production/hpp_summary',
            'hr_payroll/mutations',
            'hr_payroll/approvals',
            'reports/journals',
            'reports/audit',
        ]
    ]
];

foreach ($rolesToTest as $roleName => $rConfig) {
    // Set sesi autentikasi lengkap sesuai auth.php
    $_SESSION['user_id'] = 999;
    $_SESSION['username'] = $roleName;
    $_SESSION['full_name'] = $rConfig['full_name'];
    $_SESSION['role_code'] = $rConfig['role_code'];
    $_SESSION['role_name'] = $rConfig['full_name'];
    $_SESSION['role_id'] = 1;

    ob_start();
    include __DIR__ . '/../app/includes/sidebar.php';
    $renderedSidebar = ob_get_clean();

    // Pastikan Brand Identitas Standar Ada
    assertCondition(strpos($renderedSidebar, 'Sistem Informasi Akuntansi') !== false, "[{$roleName}] Identitas 'Sistem Informasi Akuntansi' tampil");
    assertCondition(strpos($renderedSidebar, 'PT Mayora Indah Tbk.') !== false, "[{$roleName}] Identitas 'PT Mayora Indah Tbk.' tampil");
    assertCondition(strpos($renderedSidebar, 'Pabrik Tangerang') !== false, "[{$roleName}] Footer 'Pabrik Tangerang' tampil");

    // Pastikan seluruh menu yang diharapkan ada
    foreach ($rConfig['expected_snippets'] as $snippet) {
        assertCondition(strpos($renderedSidebar, $snippet) !== false, "[{$roleName}] Memuat menu: '{$snippet}'");
    }
}

// -------------------------------------------------------------
// 3. UJI KESELARASAN FILE CSS DAN TOKEN VISUAL
// -------------------------------------------------------------
echo "\n--- 3. Uji Keselarasan File CSS (Root vs Public) & Token Desain ---\n";

$rootCssPath = __DIR__ . '/../css/style.css';
$publicCssPath = __DIR__ . '/../public/css/style.css';

assertCondition(file_exists($rootCssPath), "css/style.css ada");
assertCondition(file_exists($publicCssPath), "public/css/style.css ada");

$rootHash = hash_file('sha256', $rootCssPath);
$publicHash = hash_file('sha256', $publicCssPath);
assertCondition($rootHash === $publicHash, "Hash file CSS sinkron 100% ({$rootHash} == {$publicHash})");

$cssContent = file_get_contents($rootCssPath);
assertCondition(strpos($cssContent, '--mayora-red: #EE2726') !== false, "CSS memuat token primer #EE2726");
assertCondition(strpos($cssContent, '--mayora-red-light: #FFF2F2') !== false, "CSS memuat token light red #FFF2F2");
assertCondition(strpos($cssContent, '.sidebar') !== false, "CSS memuat selector .sidebar");
assertCondition(strpos($cssContent, 'position: sticky') !== false, "CSS memuat sticky sidebar");

echo "\n========================================================\n";
echo "RINGKASAN PENGUJIAN KONSISTENSI SIDEBAR:\n";
echo "Total Uji : " . ($passCount + $failCount) . "\n";
echo "Lulus     : {$passCount}\n";
echo "Gagal     : {$failCount}\n";
echo "========================================================\n";

if ($failCount > 0) {
    exit(1);
}
echo "SEMUA PENGUJIAN KONSISTENSI SIDEBAR & NAVIGASI LULUS 100%!\n";
