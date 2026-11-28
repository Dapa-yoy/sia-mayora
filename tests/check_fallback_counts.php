<?php
require_once __DIR__ . '/../app/config/database.php';
$pdo = getDbConnection();

echo "Approved PRs: " . $pdo->query("SELECT COUNT(*) FROM purchase_requisitions WHERE status = 'approved'")->fetchColumn() . "\n";
echo "Pending PRs: " . $pdo->query("SELECT COUNT(*) FROM purchase_requisitions WHERE status = 'pending_approval'")->fetchColumn() . "\n";
echo "Pending SPK: " . $pdo->query("SELECT COUNT(*) FROM production_orders WHERE status IN ('draft', 'pending_approval', 'approved', 'waiting_material')")->fetchColumn() . "\n";
echo "Pending QC: " . $pdo->query("SELECT COUNT(*) FROM qc_inspections WHERE result = 'pending'")->fetchColumn() . "\n";
echo "Pending SO: " . $pdo->query("SELECT COUNT(*) FROM sales_orders WHERE status IN ('draft', 'pending_approval')")->fetchColumn() . "\n";
echo "Pending GR: " . $pdo->query("SELECT COUNT(*) FROM goods_receipts WHERE status = 'draft'")->fetchColumn() . "\n";
echo "Pending Mutasi: " . $pdo->query("SELECT COUNT(*) FROM employee_mutations WHERE status = 'Menunggu'")->fetchColumn() . "\n";
echo "Pending Pelatihan: " . $pdo->query("SELECT COUNT(*) FROM employee_trainings WHERE status = 'Menunggu'")->fetchColumn() . "\n";
echo "Pending Hak Akhir: " . $pdo->query("SELECT COUNT(*) FROM employee_terminations WHERE status = 'Menunggu Persetujuan'")->fetchColumn() . "\n";
