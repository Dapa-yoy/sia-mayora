<?php
require_once __DIR__ . '/../app/config/database.php';
$pdo = getDbConnection();

echo "=== TESTING CSV EXPORT QUERIES IN reports/index.php ===\n";

// 1. Test Produksi CSV query
echo "1. Testing Produksi CSV query:\n";
try {
    $sql = "
        SELECT po.po_number AS order_number, po.planned_start AS order_date, i.name AS item_name,
               po.target_qty AS qty_planned, po.actual_qty AS qty_completed, po.scrap_qty AS qty_scrap, po.status,
               COALESCE(SUM(pc.material_cost), 0) AS mat_cost,
               COALESCE(SUM(pc.labor_cost), 0) AS labor_cost,
               COALESCE(SUM(pc.overhead_cost), 0) AS oh_cost,
               COALESCE(SUM(pc.total_cost), 0) AS total_hpp
        FROM production_orders po
        JOIN items i ON po.product_item_id = i.id
        LEFT JOIN production_costs pc ON po.id = pc.production_order_id
        WHERE DATE(po.planned_start) BETWEEN '2026-01-01' AND '2026-12-31'
        GROUP BY po.id
        ORDER BY po.planned_start DESC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    echo "  [PASS] Produksi CSV query executed\n";
} catch (Exception $e) {
    echo "  [FAIL FATAL!] Produksi CSV query error: " . $e->getMessage() . "\n";
}

// 2. Test Payroll CSV query
echo "2. Testing Payroll CSV query:\n";
try {
    $sql = "
        SELECT e.nik, e.full_name, d.name AS dept_name, pos.title AS pos_name, pp.period_name,
               pr.basic_salary, pr.allowances_total, pr.overtime_pay, pr.deductions_total, pr.net_salary, pr.status
        FROM payroll_records pr
        JOIN employees e ON pr.employee_id = e.id
        JOIN payroll_periods pp ON pr.payroll_period_id = pp.id
        LEFT JOIN departments d ON e.department_id = d.id
        LEFT JOIN positions pos ON e.position_id = pos.id
        WHERE DATE(pp.start_date) >= '2026-01-01' AND DATE(pp.end_date) <= '2026-12-31'
        ORDER BY pp.id DESC, e.nik ASC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    echo "  [PASS] Payroll CSV query executed\n";
} catch (Exception $e) {
    echo "  [FAIL FATAL!] Payroll CSV query error: " . $e->getMessage() . "\n";
}
