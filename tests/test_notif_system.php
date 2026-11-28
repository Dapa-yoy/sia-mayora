<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/services/notification_service.php';

$pdo = getDbConnection();

echo "=== TESTING NOTIFICATION RECONCILIATION ===\n";
NotificationService::reconcilePendingTransactions();

$stmt = $pdo->query("SELECT id, user_id, role_code, title, ref_type, ref_id FROM notifications WHERE ref_type IN ('employee_mutation', 'employee_training', 'employee_termination', 'leave_overtime')");
$reconciled = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "Reconciled transactions into notifications: " . count($reconciled) . "\n";
foreach ($reconciled as $r) {
    echo "  [#{$r['id']}] {$r['role_code']} | {$r['ref_type']} #{$r['ref_id']} | {$r['title']}\n";
}

echo "\n=== TESTING UNREAD COUNTS PER ROLE/USER ===\n";
$users = $pdo->query("SELECT u.id, u.username, r.role_code, r.role_name FROM users u JOIN roles r ON u.role_id = r.id")->fetchAll(PDO::FETCH_ASSOC);
foreach ($users as $u) {
    $userArr = [
        'id' => $u['id'],
        'username' => $u['username'],
        'role_code' => $u['role_code'],
        'role_name' => $u['role_name']
    ];
    $unread = NotificationService::getUnreadCount($userArr);
    echo "  User: {$u['username']} (ID: {$u['id']}, Role: {$u['role_code']}) -> Unread: $unread\n";
}
