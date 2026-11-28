<?php
require_once __DIR__ . '/../app/config/database.php';
$db = getDbConnection();
print_r($db->query("DESCRIBE qc_inspections")->fetchAll(PDO::FETCH_ASSOC));
