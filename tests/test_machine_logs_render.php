<?php
$_SERVER['DOCUMENT_ROOT'] = 'C:/xampp/htdocs';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/auth.php';
require_once __DIR__ . '/../app/includes/helpers.php';
require_once __DIR__ . '/../app/includes/csrf.php';

// Login as admin
$pdo = getDbConnection();
$adminUser = $pdo->query("SELECT * FROM users WHERE username = 'admin'")->fetch();
$_SESSION['user'] = $adminUser;

echo "=== TEST 1: Rendering tab=logs ===\n";
$_GET['page'] = 'production/machine_logs';
$_GET['tab'] = 'logs';

ob_start();
include __DIR__ . '/../app/modules/production/machine_logs.php';
$htmlLogs = ob_get_clean();
echo "Logs tab rendered. Length: " . strlen($htmlLogs) . " bytes\n";
if (strpos($htmlLogs, 'Verifikasi Kesiapan &amp; Status Mesin Pabrik') !== false) {
    echo "Logs tab title verified OK.\n";
} else {
    echo "Logs tab title NOT found!\n";
}

echo "\n=== TEST 2: Rendering tab=maintenance ===\n";
$_GET['tab'] = 'maintenance';

ob_start();
include __DIR__ . '/../app/modules/production/machine_logs.php';
$htmlMaint = ob_get_clean();
echo "Maintenance tab rendered. Length: " . strlen($htmlMaint) . " bytes\n";
if (strpos($htmlMaint, 'Jadwal &amp; Riwayat Preventive Maintenance') !== false) {
    echo "Maintenance tab table verified OK.\n";
} else {
    echo "Maintenance tab table NOT found!\n";
}
if (strpos($htmlMaint, 'PM-2603-0001') !== false) {
    echo "Sample PM schedule row PM-2603-0001 found OK.\n";
} else {
    echo "Sample PM schedule row NOT found!\n";
}
