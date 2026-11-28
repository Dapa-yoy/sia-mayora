<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/services/notification_service.php';

$pdo = getDbConnection();

// Test normalization
echo "Role normalization test:\n";
echo "  'Administrator Sistem' => " . NotificationService::normalizeRoleCode('Administrator Sistem') . "\n";
echo "  'Supervisor / Manajer' => " . NotificationService::normalizeRoleCode('Supervisor / Manajer') . "\n";
echo "  'pembelian' => " . NotificationService::normalizeRoleCode('pembelian') . "\n";
echo "  'produksi' => " . NotificationService::normalizeRoleCode('produksi') . "\n";
