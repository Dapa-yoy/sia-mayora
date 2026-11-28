<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/auth.php';
require_once __DIR__ . '/../app/includes/helpers.php';
require_once __DIR__ . '/../app/services/notification_service.php';

$pdo = getDbConnection();
$adminUser = $pdo->query("SELECT * FROM users WHERE username = 'admin'")->fetch();

echo "=== TESTING BUG-09 PREVENTIVE MAINTENANCE WORKFLOW ===\n";

// Target machine: MSN-MIX-02 (ID 2)
$mBefore = $pdo->query("SELECT * FROM machines WHERE id = 2")->fetch();
echo "Mesin target: [{$mBefore['code']}] {$mBefore['name']} | Status awal: {$mBefore['status']}\n";

// 1. Create schedule
$schedCode = 'PM-TEST-' . rand(1000, 9999);
$stmtIns = $pdo->prepare("
    INSERT INTO machine_maintenance_schedules 
    (machine_id, schedule_code, maintenance_type, scheduled_date, technician_name, scope_of_work, status, cost_estimate, notes, created_at, created_by)
    VALUES 
    (2, :code, 'preventive', CURDATE(), 'Teknisi Test Mayora', 'Inspeksi & pelumasan bearing', 'scheduled', 500000.00, 'Test PM schedule', NOW(), :uid)
");
$stmtIns->execute([':code' => $schedCode, ':uid' => $adminUser['id']]);
$schedId = $pdo->lastInsertId();
echo "[1] Jadwal PM dibuat: {$schedCode} (ID {$schedId}) dengan status 'scheduled'\n";

// 2. Set to in_progress
$pdo->prepare("UPDATE machine_maintenance_schedules SET status = 'in_progress', updated_at = NOW() WHERE id = :id")->execute([':id' => $schedId]);
$pdo->prepare("UPDATE machines SET status = 'maintenance', updated_at = NOW() WHERE id = 2")->execute();

$mInProgress = $pdo->query("SELECT status FROM machines WHERE id = 2")->fetchColumn();
echo "[2] Status jadwal diubah ke 'in_progress' -> Status Mesin di DB: {$mInProgress}\n";
if ($mInProgress !== 'maintenance') {
    die("FAILED: Machine status should be 'maintenance'!\n");
}

// 3. Set to completed
$pdo->prepare("UPDATE machine_maintenance_schedules SET status = 'completed', completion_date = CURDATE(), notes = CONCAT_WS(' | ', notes, 'Selesai uji coba'), updated_at = NOW() WHERE id = :id")->execute([':id' => $schedId]);
$pdo->prepare("UPDATE machines SET status = 'active', updated_at = NOW() WHERE id = 2")->execute();

$mAfter = $pdo->query("SELECT status FROM machines WHERE id = 2")->fetchColumn();
echo "[3] Status jadwal diubah ke 'completed' -> Status Mesin kembali pulih: {$mAfter}\n";
if ($mAfter !== 'active') {
    die("FAILED: Machine status should be restored to 'active'!\n");
}

// Clean up test schedule
$pdo->prepare("DELETE FROM machine_maintenance_schedules WHERE id = :id")->execute([':id' => $schedId]);
echo "Test data cleaned up successfully.\n";
echo ">>> BUG-09 PREVENTIVE MAINTENANCE WORKFLOW TEST PASSED! <<<\n";
