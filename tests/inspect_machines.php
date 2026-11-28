<?php
require_once __DIR__ . '/../app/config/database.php';
$db = getDbConnection();
try {
    $rows = $db->query("SELECT * FROM machines LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
    echo "machines count: " . count($rows) . "\n";
    print_r($rows);
} catch (Exception $e) {
    echo "machines error: " . $e->getMessage() . "\n";
}
try {
    $rows = $db->query("SELECT * FROM machine_logs ORDER BY id DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
    echo "machine_logs count: " . count($rows) . "\n";
    print_r($rows);
} catch (Exception $e) {
    echo "machine_logs error: " . $e->getMessage() . "\n";
}
