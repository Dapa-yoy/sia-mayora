<?php
require_once __DIR__ . '/../app/config/database.php';
$pdo = getDbConnection();

echo "=== USERS TABLE ===\n";
$users = $pdo->query("SELECT id, username, full_name, role_id, (SELECT role_code FROM roles WHERE roles.id = users.role_id) as role_code FROM users")->fetchAll(PDO::FETCH_ASSOC);
foreach ($users as $u) {
    echo "ID: {$u['id']} | Username: {$u['username']} | Role: {$u['role_code']} | Name: {$u['full_name']}\n";
}

echo "\n=== NOTIFICATIONS FILTER INSPECTION FOR ALL EXISTING USERS ===\n";
require_once __DIR__ . '/../app/includes/helpers.php';
require_once __DIR__ . '/../app/services/notification_service.php';

foreach ($users as $u) {
    $uData = [
        'id' => $u['id'],
        'role_code' => $u['role_code'],
        'role_name' => $u['role_code'],
        'full_name' => $u['full_name']
    ];
    $unreadService = NotificationService::getUnreadCount($uData);
    $badgeCount = getSystemNotificationCount($uData);

    // What reports/notifications actually queries
    $userId = (int)$u['id'];
    $roleCode = $u['role_code'];
    $roleCodes = [$roleCode];
    if ($roleCode === 'pembelian') $roleCodes[] = 'purchasing';
    if ($roleCode === 'purchasing') $roleCodes[] = 'pembelian';
    if ($roleCode === 'produksi') $roleCodes[] = 'ppic';
    if ($roleCode === 'ppic') $roleCodes[] = 'produksi';
    if ($roleCode === 'manajer') $roleCodes[] = 'manager';
    if ($roleCode === 'manager') $roleCodes[] = 'manajer';
    $inRoles = implode("','", array_map('addslashes', $roleCodes));

    // Notice in reports/notifications.php:
    // $where = ["(user_id = :user_id OR (user_id IS NULL AND role_code IN ('$inRoles')))"];
    $sqlNotifs = "SELECT COUNT(*) FROM notifications WHERE (user_id = $userId OR (user_id IS NULL AND role_code IN ('$inRoles')))";
    $centerCount = (int)$pdo->query($sqlNotifs)->fetchColumn();

    // Also check total notifications targeted to this user or role regardless of user_id IS NULL
    $sqlAnyRole = "SELECT COUNT(*) FROM notifications WHERE role_code IN ('$inRoles')";
    $totalRoleNotifs = (int)$pdo->query($sqlAnyRole)->fetchColumn();

    echo "User [{$u['username']}] (ID: {$u['id']}, Role: {$u['role_code']}):\n";
    echo "  -> Bell Badge: $badgeCount\n";
    echo "  -> NotificationService unread: $unreadService\n";
    echo "  -> Center List (where user_id={$u['id']} OR (user_id IS NULL AND role IN...)): $centerCount\n";
    echo "  -> Notifications in table with this role_code: $totalRoleNotifs\n";
}
