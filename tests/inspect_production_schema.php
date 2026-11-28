<?php
require_once __DIR__ . '/../app/config/database.php';
$db = getDbConnection();

$tables = [
    'production_orders', 'production_materials', 'material_issues', 
    'material_issue_items', 'machine_logs', 'machines', 'qc_inspections', 
    'production_outputs', 'production_costs', 'product_batches',
    'boms', 'bom_items', 'material_requisitions', 'material_requisition_items',
    'journal_entries', 'journal_entry_lines', 'accounts'
];

foreach ($tables as $t) {
    echo "=== $t ===\n";
    try {
        $cols = $db->query("DESCRIBE $t")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($cols as $c) {
            echo "  {$c['Field']} ({$c['Type']}) " . ($c['Null'] === 'NO' ? 'NOT NULL ' : '') . ($c['Default'] !== null ? "DEFAULT '{$c['Default']}' " : '') . "\n";
        }
    } catch (Exception $e) {
        echo "  [TIDAK DITEMUKAN / ERROR]: " . $e->getMessage() . "\n";
    }
}
