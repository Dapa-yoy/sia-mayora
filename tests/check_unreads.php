<?php
require_once __DIR__ . '/../app/config/database.php';
$pdo = getDbConnection();

$stmt = $pdo->query("SELECT id, user_id, role_code, title, is_read, ref_type, ref_id FROM notifications WHERE is_read = 0");
$unreads = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "=== UNREAD NOTIFICATIONS IN TABLE notifications (" . count($unreads) . ") ===\n";
foreach ($unreads as $u) {
    echo "ID: {$u['id']} | User: " . ($u['user_id'] ?? 'NULL') . " | Role: {$u['role_code']} | Ref: {$u['ref_type']} #{$u['ref_id']} | Title: {$u['title']}\n";
}
