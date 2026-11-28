<?php
require_once __DIR__ . '/../app/config/database.php';
$pdo = getDbConnection();
print_r($pdo->query("DESCRIBE purchase_orders")->fetchAll(PDO::FETCH_COLUMN));
