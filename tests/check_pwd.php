<?php
require_once __DIR__ . '/../app/config/database.php';
$pdo = getDbConnection();
$u = $pdo->query("SELECT * FROM users WHERE username IN ('admin', 'manager', 'manajer')")->fetchAll(PDO::FETCH_ASSOC);
foreach ($u as $row) {
    echo "User: {$row['username']} | Hashes: " . ($row['password_hash'] ?? 'none') . "\n";
    echo "  Verify 'admin123': " . (password_verify('admin123', $row['password_hash']) ? 'YES' : 'NO') . "\n";
    echo "  Verify 'password': " . (password_verify('password', $row['password_hash']) ? 'YES' : 'NO') . "\n";
    echo "  Verify 'manager123': " . (password_verify('manager123', $row['password_hash']) ? 'YES' : 'NO') . "\n";
}
