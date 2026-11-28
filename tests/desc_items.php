<?php
require_once __DIR__ . '/../app/config/database.php';
$pdo = getDbConnection();
$cols = $pdo->query("DESCRIBE items")->fetchAll(PDO::FETCH_ASSOC);
foreach ($cols as $c) {
    echo "{$c['Field']} ({$c['Type']})\n";
}
