<?php
require_once __DIR__ . '/../app/config/database.php';
$pdo = getDbConnection();

echo "=== CHECKING LEAVE_OVERTIME_REQUESTS ===\n";
$lvs = $pdo->query("SELECT lo.*, e.full_name as emp_name FROM leave_overtime_requests lo JOIN employees e ON lo.employee_id = e.id WHERE lo.status = 'pending'")->fetchAll(PDO::FETCH_ASSOC);
print_r($lvs);
