<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/auth.php';

$roles = [
    'admin'      => 'admin',
    'finance'    => 'finance',
    'purchasing' => 'purchasing',
    'ppic'       => 'ppic',
    'qc'         => 'qc',
    'gudang'     => 'gudang',
    'penjualan'  => 'penjualan',
    'hr'         => 'hr',
    'manager'    => 'manager',
];

echo "Testing login for all 9 roles...\n";
$allPass = true;
foreach ($roles as $username => $expectedRole) {
    $ok = loginUser($username, 'password');
    if ($ok) {
        $u = currentUser();
        echo "  [PASS] User '{$username}': Login OK, Name: '{$u['full_name']}', Role: '{$u['role_name']}' (code: '{$u['role_code']}')\n";
    } else {
        echo "  [FAIL] User '{$username}': Failed to login!\n";
        $allPass = false;
    }
}

if ($allPass) {
    echo "SUCCESS: All 9 role accounts can authenticate successfully with password 'password'!\n";
    exit(0);
} else {
    echo "ERROR: Some accounts failed!\n";
    exit(1);
}
