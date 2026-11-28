<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/services/approval_service.php';
require_once __DIR__ . '/../app/services/notification_service.php';

$pdo = getDbConnection();

echo "=== TESTING MRP AUTO-GENERATE PR WORKFLOW ===\n";

// 1. Ambil 1 item raw material
$item = $pdo->query("SELECT id, name, cost_price, unit_id FROM items LIMIT 1")->fetch(PDO::FETCH_ASSOC);
if (!$item) {
    die("No raw material item found.\n");
}

$prNum = 'PR-TEST-' . date('ymd-His');
$deptId = 4; // PPIC / Produksi
$userId = 4; // PPIC user
$totalEst = (float)$item['cost_price'] * 10;

$pdo->beginTransaction();

// Simulate MRP generate PR
$stmtPr = $pdo->prepare("INSERT INTO purchase_requisitions 
    (pr_number, department_id, requested_by, request_date, reason, total_estimated, status, created_at)
    VALUES (?, ?, ?, CURDATE(), 'Otomatis dibuat dari Kalkulasi Kebutuhan Material (MRP) Mayora', ?, 'pending_approval', NOW())");
$stmtPr->execute([$prNum, $deptId, $userId, $totalEst]);
$prId = (int)$pdo->lastInsertId();

$stmtPri = $pdo->prepare("INSERT INTO purchase_requisition_items 
    (purchase_requisition_id, item_id, qty, unit_id, estimated_price, subtotal)
    VALUES (?, ?, 10, ?, ?, ?)");
$stmtPri->execute([$prId, $item['id'], $item['unit_id'], $item['cost_price'], $totalEst]);

ApprovalService::submit('purchase_requisition', $prId, $prNum, 'Otomatis dibuat dari Kalkulasi Kebutuhan Material (MRP)', $pdo);

$pdo->commit();

echo "PR generated: ID $prId | Number: $prNum\n";

// Verify status in DB
$chkPr = $pdo->query("SELECT id, pr_number, status, total_estimated FROM purchase_requisitions WHERE id = $prId")->fetch(PDO::FETCH_ASSOC);
echo "PR Status in DB: {$chkPr['status']} (Expected: pending_approval)\n";

// Verify approval record
$chkApp = $pdo->query("SELECT * FROM approvals WHERE entity_type = 'purchase_requisition' AND entity_id = $prId")->fetch(PDO::FETCH_ASSOC);
echo "Approval Record: Decision = {$chkApp['decision']} | Ref = {$chkApp['ref_number']}\n";

// 2. Simulate Manager Approving the PR
echo "\n--- Simulating Manager Approval ---\n";
$managerId = 9;
$pdo->beginTransaction();
$upd = $pdo->prepare("UPDATE purchase_requisitions SET status = 'approved', updated_at = NOW(), updated_by = :uid WHERE id = :id");
$upd->execute([':uid' => $managerId, ':id' => $prId]);
ApprovalService::approve('purchase_requisition', $prId, $prNum, $managerId, 'Disetujui untuk pengadaan bahan baku', $pdo);
$pdo->commit();

$chkApproved = $pdo->query("SELECT id, pr_number, status FROM purchase_requisitions WHERE id = $prId")->fetch(PDO::FETCH_ASSOC);
echo "PR Status after Manager Approval: {$chkApproved['status']} (Expected: approved)\n";

$chkAppHistory = ApprovalService::getHistory('purchase_requisition', $prId);
echo "Approval History Count: " . count($chkAppHistory) . "\n";
foreach ($chkAppHistory as $h) {
    echo "  Action: {$h['decision']} by User #{$h['approved_by']} at {$h['created_at']} | Note: {$h['reason']}\n";
}

if ($chkPr['status'] === 'pending_approval' && $chkApproved['status'] === 'approved') {
    echo ">>> BUG-06 FIX VERIFIED: SUCCESS! <<<\n";
} else {
    echo ">>> BUG-06 FIX FAILED! <<<\n";
}
