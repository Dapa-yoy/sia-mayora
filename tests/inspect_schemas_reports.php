<?php
require_once __DIR__ . '/../app/config/database.php';
$pdo = getDbConnection();

function describeTable($pdo, $table) {
    echo "=== TABLE: $table ===\n";
    $stmt = $pdo->query("DESCRIBE $table");
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $c) {
        echo sprintf("  %-25s %-20s %s\n", $c['Field'], $c['Type'], $c['Null'] === 'YES' ? 'NULL' : 'NOT NULL');
    }
}

describeTable($pdo, 'production_costs');
describeTable($pdo, 'production_orders');
describeTable($pdo, 'employees');
describeTable($pdo, 'positions');
describeTable($pdo, 'departments');
describeTable($pdo, 'payroll_records');
describeTable($pdo, 'payroll_periods');

echo "\n=== SAMPLE DATA IN production_costs ===\n";
$stmtPc = $pdo->query("SELECT cost_type, COUNT(*) as cnt, SUM(amount) as total_amt FROM production_costs GROUP BY cost_type");
print_r($stmtPc->fetchAll(PDO::FETCH_ASSOC));
