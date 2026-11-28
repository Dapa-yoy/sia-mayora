<?php
require_once __DIR__ . '/../app/config/database.php';
$pdo = getDbConnection();

$sql = "
CREATE TABLE IF NOT EXISTS notification_reads (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    notification_id BIGINT NOT NULL,
    user_id INT NOT NULL,
    read_at DATETIME NOT NULL,
    UNIQUE KEY uq_notif_user (notification_id, user_id),
    KEY idx_user (user_id),
    CONSTRAINT fk_notif_reads_notif FOREIGN KEY (notification_id) REFERENCES notifications(id) ON DELETE CASCADE,
    CONSTRAINT fk_notif_reads_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";

$pdo->exec($sql);
echo "Table notification_reads created or verified successfully.\n";
