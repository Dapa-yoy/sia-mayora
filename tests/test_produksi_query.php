<?php
require_once __DIR__ . '/../app/config/database.php';
$pdo = getDbConnection();

$sql = "
    SELECT po.po_number AS order_number, po.planned_start AS order_date, i.name AS item_name,
           po.target_qty AS qty_planned, po.actual_qty AS qty_completed, po.scrap_qty AS qty_scrap, po.status,
           COALESCE(SUM(CASE WHEN pc.cost_type = 'material' THEN pc.amount ELSE 0 END), 0) AS mat_cost,
           COALESCE(SUM(CASE WHEN pc.cost_type = 'labor' THEN pc.amount ELSE 0 END), 0) AS labor_cost,
           COALESCE(SUM(CASE WHEN pc.cost_type = 'overhead' THEN pc.amount ELSE 0 END), 0) AS oh_cost,
           COALESCE(SUM(pc.amount), 0) AS total_hpp
    FROM production_orders po
    JOIN items i ON po.product_item_id = i.id
    LEFT JOIN production_costs pc ON po.id = pc.production_order_id
    WHERE DATE(po.planned_start) BETWEEN '2026-01-01' AND '2026-12-31'
    GROUP BY po.id
    ORDER BY po.planned_start DESC
    LIMIT 5
";
$stmt = $pdo->query($sql);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "=== TESTING REVISED PRODUKSI QUERY ===\n";
echo "Found " . count($rows) . " rows:\n";
foreach ($rows as $r) {
    echo "  [{$r['order_number']}] {$r['item_name']} | Date: {$r['order_date']} | Status: {$r['status']} | Mat: {$r['mat_cost']} | Lab: {$r['labor_cost']} | OH: {$r['oh_cost']} | Total HPP: {$r['total_hpp']}\n";
}
