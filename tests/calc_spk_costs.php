<?php
require_once __DIR__ . '/../app/config/database.php';
$pdo = getDbConnection();

$spk = $pdo->query("SELECT po.*, i.name as item_name, i.cost_price, b.target_cost, b.id as bom_id 
    FROM production_orders po 
    JOIN items i ON po.product_item_id = i.id 
    LEFT JOIN boms b ON b.product_item_id = i.id 
    WHERE po.id = 159")->fetch(PDO::FETCH_ASSOC);
print_r($spk);

if ($spk['bom_id']) {
    echo "=== BOM ITEMS FOR THIS PRODUCT ===\n";
    $bomItems = $pdo->query("SELECT bi.*, i.name as mat_name, i.cost_price 
        FROM bom_items bi 
        JOIN items i ON bi.item_id = i.id 
        WHERE bi.bom_id = {$spk['bom_id']}")->fetchAll(PDO::FETCH_ASSOC);
    $bomMatTotal = 0;
    foreach ($bomItems as $bi) {
        $cost = $bi['qty_per_unit'] * $bi['cost_price'];
        $bomMatTotal += $cost;
        echo "  - {$bi['mat_name']}: Qty per unit {$bi['qty_per_unit']} x Rp {$bi['cost_price']} = Rp $cost\n";
    }
    echo "Total Material per unit from BOM: Rp $bomMatTotal\n";
    echo "Total Material for actual_qty ({$spk['actual_qty']}): Rp " . ($bomMatTotal * $spk['actual_qty']) . "\n";
}
