<?php
require_once __DIR__ . '/../app/config/database.php';
$pdo = getDbConnection();

// Check if any maintenance schedules exist
$cnt = $pdo->query("SELECT COUNT(*) FROM machine_maintenance_schedules")->fetchColumn();
if ($cnt == 0) {
    $schedules = [
        [
            'machine_id' => 1, // MSN-MIX-01
            'schedule_code' => 'PM-2603-0001',
            'maintenance_type' => 'preventive',
            'scheduled_date' => date('Y-m-d', strtotime('+3 days')),
            'completion_date' => null,
            'technician_name' => 'PT Mayora Engineering / Budi Santoso',
            'scope_of_work' => 'Pembersihan impeller, pelumasan bearing gearbox, kalibrasi timer pengadukan',
            'status' => 'scheduled',
            'cost_estimate' => 1250000.00,
            'notes' => 'Inspeksi rutin berkala 500 jam kerja',
        ],
        [
            'machine_id' => 6, // MSN-OVN-01 (Tunnel Oven)
            'schedule_code' => 'PM-2603-0002',
            'maintenance_type' => 'calibration',
            'scheduled_date' => date('Y-m-d'),
            'completion_date' => null,
            'technician_name' => 'Tim Kalibrasi Teknis Mayora Tangerang',
            'scope_of_work' => 'Kalibrasi thermocouple multi-zone 185°C dan uji exhaust fan oven',
            'status' => 'in_progress',
            'cost_estimate' => 850000.00,
            'notes' => 'Mesin diset status maintenance selama kalibrasi',
        ],
        [
            'machine_id' => 11, // MSN-ENR-01 (Beng-Beng Enrober)
            'schedule_code' => 'PM-2602-0089',
            'maintenance_type' => 'preventive',
            'scheduled_date' => date('Y-m-d', strtotime('-14 days')),
            'completion_date' => date('Y-m-d', strtotime('-14 days')),
            'technician_name' => 'Vendor ChocoTech Solutions',
            'scope_of_work' => 'Penggantian seal pompa cokelat dan pembersihan curtain nozzle',
            'status' => 'completed',
            'cost_estimate' => 2400000.00,
            'notes' => 'Pompa berjalan presisi tanpa kebocoran cokelat',
        ]
    ];

    $stmt = $pdo->prepare("
        INSERT INTO machine_maintenance_schedules 
        (machine_id, schedule_code, maintenance_type, scheduled_date, completion_date, technician_name, scope_of_work, status, cost_estimate, notes, created_at)
        VALUES 
        (:mid, :code, :type, :sdate, :cdate, :tech, :scope, :status, :cost, :notes, NOW())
    ");

    foreach ($schedules as $s) {
        $stmt->execute([
            ':mid' => $s['machine_id'],
            ':code' => $s['schedule_code'],
            ':type' => $s['maintenance_type'],
            ':sdate' => $s['scheduled_date'],
            ':cdate' => $s['completion_date'],
            ':tech' => $s['technician_name'],
            ':scope' => $s['scope_of_work'],
            ':status' => $s['status'],
            ':cost' => $s['cost_estimate'],
            ':notes' => $s['notes'],
        ]);
    }

    // Set machine 6 to maintenance status to reflect real condition
    $pdo->prepare("UPDATE machines SET status = 'maintenance' WHERE id = 6")->execute();

    echo "Sample maintenance schedules created.\n";
} else {
    echo "Maintenance schedules already exist: $cnt rows.\n";
}
