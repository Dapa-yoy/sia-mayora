<?php
require_once __DIR__ . '/../app/config/database.php';
$pdo = getDbConnection();

$emps = $pdo->query("SELECT id, code, full_name, base_salary, fixed_allowance, ptkp_code FROM employees")->fetchAll(PDO::FETCH_ASSOC);
echo "=== EMPLOYEES BASE SALARY, FIXED ALLOWANCE, PTKP_CODE ===\n";
foreach ($emps as $e) {
    echo "  [{$e['code']}] {$e['full_name']} | Gapok: {$e['base_salary']} | Fixed Allow: {$e['fixed_allowance']} | PTKP: {$e['ptkp_code']}\n";
}
