<?php
require_once __DIR__ . '/../app/config/database.php';
$db = getDbConnection();
try {
    $rows = $db->query("SELECT qc.*, pdo.po_number, i.name as item_name FROM qc_inspections qc LEFT JOIN production_orders pdo ON qc.production_order_id = pdo.id LEFT JOIN items i ON pdo.product_item_id = i.id ORDER BY qc.id DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
    echo "qc_inspections count: " . count($rows) . "\n";
    print_r($rows);
} catch (Exception $e) {
    echo "qc error: " . $e->getMessage() . "\n";
}
