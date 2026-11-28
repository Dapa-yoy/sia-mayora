<?php
require_once __DIR__ . '/../app/config/database.php';
$pdo = getDbConnection();

$cols = $pdo->query("DESCRIBE employees")->fetchAll(PDO::FETCH_ASSOC);
echo "=== EMPLOYEES COLUMNS ===\n";
foreach ($cols as $c) {
    echo "  {$c['Field']} ({$c['Type']})\n";
}
$sample = $pdo->query("SELECT id, full_name, ptkp_status, bpjs_ketenagakerjaan_no, bpjs_kesehatan_no FROM employees LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
print_r($sample);
