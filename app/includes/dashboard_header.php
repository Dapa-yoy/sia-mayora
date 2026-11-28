<?php
/**
 * Shared Mayora Dashboard Header Layout
 * PT Mayora Indah Tbk.
 * 
 * Standardized Shared Application Layout via header.php & sidebar.php
 */
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/../services/notification_service.php';

$user = currentUser();
$roleCode = $user['role_code'] ?? 'admin';
$recentNotifications = NotificationService::getRecent($user, 5);

// Set default breadcrumb for dashboards if not provided
if (!isset($breadcrumbSection) && !isset($breadcrumbCategory)) {
    $breadcrumbSection = 'Dashboard';
}

// Delegate directly to the unified shared application header
include __DIR__ . '/header.php';
?>
<?php if (isset($pageTitle) && ($_GET['page'] ?? '') !== 'dashboard/ppic'): ?>
    <!-- Standardized Mayora Dashboard Title Header -->
    <div class="mb-6">
        <h1 class="text-2xl font-extrabold text-gray-900 tracking-tight mb-1"><?= $pageTitle ?></h1>
        <?php if (isset($appSubTitle)): ?>
            <p class="text-xs text-gray-500"><?= $appSubTitle ?></p>
        <?php endif; ?>
    </div>
<?php endif; ?>
