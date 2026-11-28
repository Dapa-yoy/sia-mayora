<?php
require_once __DIR__ . '/../app/config/database.php';
$pdo = getDbConnection();

echo "=== ITEM CATEGORIES ===\n";
$cats = $pdo->query("SELECT * FROM item_categories")->fetchAll(PDO::FETCH_ASSOC);
foreach ($cats as $c) {
    echo "ID: {$c['id']} | Code: {$c['code']} | Name: {$c['name']}\n";
}

echo "\n=== SAMPLE ITEMS PER CATEGORY ===\n";
$items = $pdo->query("SELECT i.id, i.code, i.name, c.name as category, i.cost_price, i.selling_price FROM items i JOIN item_categories c ON i.category_id = c.id ORDER BY i.category_id, i.id LIMIT 25")->fetchAll(PDO::FETCH_ASSOC);
foreach ($items as $it) {
    echo "[{$it['category']}] ID: {$it['id']} | {$it['code']} - {$it['name']} | Cost: {$it['cost_price']} | Price: {$it['selling_price']}\n";
}
