<?php
require_once __DIR__ . '/../app/config/database.php';
$pdo = getDbConnection();

echo "=== PENDING EMPLOYEE MUTATIONS ===\n";
$muts = $pdo->query("SELECT m.*, e.full_name as emp_name FROM employee_mutations m JOIN employees e ON m.employee_id = e.id WHERE m.status = 'Menunggu'")->fetchAll(PDO::FETCH_ASSOC);
echo "Count: " . count($muts) . "\n";
foreach ($muts as $m) {
    echo "  ID: {$m['id']} | Mutasi #{$m['mutation_number']} | Emp: {$m['emp_name']} | Type: {$m['mutation_type']} | Status: {$m['status']} | Date: {$m['effective_date']}\n";
}

echo "\n=== PENDING EMPLOYEE TRAININGS ===\n";
$trainings = $pdo->query("SELECT * FROM employee_trainings WHERE status = 'Menunggu'")->fetchAll(PDO::FETCH_ASSOC);
echo "Count: " . count($trainings) . "\n";
foreach ($trainings as $t) {
    echo "  ID: {$t['id']} | Training: {$t['training_title']} | Provider: {$t['provider']} | Status: {$t['status']} | Cost: {$t['cost']}\n";
}

echo "\n=== PENDING EMPLOYEE TERMINATIONS ===\n";
$terms = $pdo->query("SELECT t.*, e.full_name as emp_name FROM employee_terminations t JOIN employees e ON t.employee_id = e.id WHERE t.status = 'Menunggu Persetujuan'")->fetchAll(PDO::FETCH_ASSOC);
echo "Count: " . count($terms) . "\n";
foreach ($terms as $t) {
    echo "  ID: {$t['id']} | Termination #{$t['termination_number']} | Emp: {$t['emp_name']} | Reason: {$t['reason']} | Status: {$t['status']}\n";
}

echo "\n=== PENDING LEAVE / OVERTIME REQUESTS ===\n";
$lvs = $pdo->query("SELECT * FROM leave_overtime_requests WHERE status = 'pending'")->fetchAll(PDO::FETCH_ASSOC);
echo "Count: " . count($lvs) . "\n";

echo "\n=== PENDING PURCHASE REQUISITIONS ===\n";
$prs = $pdo->query("SELECT id, pr_number, total_estimated, status, request_date FROM purchase_requisitions WHERE status = 'pending_approval'")->fetchAll(PDO::FETCH_ASSOC);
echo "Count: " . count($prs) . "\n";
foreach ($prs as $pr) {
    echo "  ID: {$pr['id']} | PR #{$pr['pr_number']} | Est: {$pr['total_estimated']} | Status: {$pr['status']}\n";
}

echo "\n=== PENDING PRODUCTION ORDERS (SPK) ===\n";
$pos = $pdo->query("SELECT id, po_number, status, target_qty FROM production_orders WHERE status = 'pending_approval'")->fetchAll(PDO::FETCH_ASSOC);
echo "Count: " . count($pos) . "\n";
foreach ($pos as $po) {
    echo "  ID: {$po['id']} | SPK #{$po['po_number']} | Target: {$po['target_qty']} | Status: {$po['status']}\n";
}
