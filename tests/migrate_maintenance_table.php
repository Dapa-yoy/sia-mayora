<?php
require_once __DIR__ . '/../app/config/database.php';
$pdo = getDbConnection();

$sql = "
CREATE TABLE IF NOT EXISTS machine_maintenance_schedules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    machine_id INT NOT NULL,
    schedule_code VARCHAR(50) NOT NULL UNIQUE,
    maintenance_type ENUM('preventive', 'corrective', 'overhaul', 'calibration') NOT NULL DEFAULT 'preventive',
    scheduled_date DATE NOT NULL,
    completion_date DATE NULL,
    technician_name VARCHAR(100) NOT NULL,
    scope_of_work TEXT NOT NULL,
    status ENUM('scheduled', 'in_progress', 'completed', 'cancelled') NOT NULL DEFAULT 'scheduled',
    cost_estimate DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    notes TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_by INT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    updated_by INT NULL,
    INDEX idx_machine (machine_id),
    INDEX idx_status (status),
    INDEX idx_date (scheduled_date),
    CONSTRAINT fk_maint_machine FOREIGN KEY (machine_id) REFERENCES machines(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";

$pdo->exec($sql);
echo "Table machine_maintenance_schedules created or verified successfully.\n";
