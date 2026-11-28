<?php
require_once __DIR__ . '/../app/config/database.php';
$pdo = getDbConnection();

echo "=== ROLES ===\n";
print_r($pdo->query("SELECT * FROM roles")->fetchAll(PDO::FETCH_ASSOC));

echo "=== USERS ===\n";
print_r($pdo->query("SELECT id, username, role_id, full_name FROM users")->fetchAll(PDO::FETCH_ASSOC));
