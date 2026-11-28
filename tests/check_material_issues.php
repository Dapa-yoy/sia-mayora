<?php
require_once __DIR__ . '/../app/config/database.php';
$pdo = getDbConnection();

$issues = $pdo->query("SELECT mi.id, mi.issue_number, mi.production_order_id, mi.status, COUNT(mii.id) as item_cnt, SUM(mii.qty * i.cost_price) as actual_mat_cost
    FROM material_issues mi
    LEFT JOIN material_issue_items mii ON mi.id = mii.material_issue_id
    LEFT JOIN items i ON mii.item_id = i.id
    GROUP BY mi.id
    ORDER BY mi.id DESC
    LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
print_r($issues);
