<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');

require __DIR__ . '/../app/config/database.php';
require __DIR__ . '/../app/includes/auth.php';
require __DIR__ . '/../app/includes/helpers.php';
require __DIR__ . '/../app/includes/csrf.php';
require __DIR__ . '/../app/services/notification_service.php';

$_SESSION['user_id'] = 9;
$_SESSION['role_id'] = 9;
$_GET['page'] = 'reports/notifications';

echo "Testing currentUser():\n";
$u = currentUser();
print_r($u);

echo "Testing notifications.php include...\n";
include __DIR__ . '/../app/modules/reports/notifications.php';
echo "Done include!\n";
