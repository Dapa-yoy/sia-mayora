<?php
require_once __DIR__ . '/../app/config/database.php';
$pdo = getDbConnection();

$sql = "
    SELECT pr.*, e.code AS nik, e.full_name AS employee_name, d.name AS dept_name, pos.name AS pos_name, pp.period_code AS period_name,
           pr.base_salary AS basic_salary,
           COALESCE((SELECT SUM(amount) FROM payroll_record_components prc WHERE prc.payroll_record_id = pr.id AND prc.payroll_component_id = 4), 0) AS overtime_pay,
           COALESCE((SELECT SUM(amount) FROM payroll_record_components prc WHERE prc.payroll_record_id = pr.id AND prc.component_type = 'penghasilan' AND prc.payroll_component_id NOT IN (1, 4)), GREATEST(0, pr.total_earnings - pr.base_salary)) AS allowances_total,
           pr.total_deductions AS deductions_total,
           pr.net_salary AS net_salary
    FROM payroll_records pr
    JOIN employees e ON pr.employee_id = e.id
    JOIN payroll_periods pp ON pr.payroll_period_id = pp.id
    LEFT JOIN departments d ON e.department_id = d.id
    LEFT JOIN positions pos ON e.position_id = pos.id
    ORDER BY pp.id DESC, e.code ASC
    LIMIT 5
";
$stmt = $pdo->query($sql);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "=== TESTING REVISED PAYROLL QUERY ===\n";
echo "Found " . count($rows) . " rows:\n";
foreach ($rows as $r) {
    echo "  [{$r['nik']}] {$r['employee_name']} | Dept: {$r['dept_name']} | Pos: {$r['pos_name']} | Period: {$r['period_name']} | Gapok: {$r['basic_salary']} | All: {$r['allowances_total']} | OT: {$r['overtime_pay']} | Ded: {$r['deductions_total']} | Net: {$r['net_salary']}\n";
}
