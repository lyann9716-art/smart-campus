USE smart_kampus_db;

SET @smart_kampus_column_exists = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'laporan_kerusakan'
      AND COLUMN_NAME = 'completed_at'
);
SET @smart_kampus_sql = IF(
    @smart_kampus_column_exists = 0,
    'ALTER TABLE laporan_kerusakan ADD COLUMN completed_at DATETIME NULL',
    'SELECT 1'
);
PREPARE smart_kampus_stmt FROM @smart_kampus_sql;
EXECUTE smart_kampus_stmt;
DEALLOCATE PREPARE smart_kampus_stmt;

SET @smart_kampus_column_exists = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'laporan_kerusakan'
      AND COLUMN_NAME = 'catatan_admin'
);
SET @smart_kampus_sql = IF(
    @smart_kampus_column_exists = 0,
    'ALTER TABLE laporan_kerusakan ADD COLUMN catatan_admin VARCHAR(500) NULL',
    'SELECT 1'
);
PREPARE smart_kampus_stmt FROM @smart_kampus_sql;
EXECUTE smart_kampus_stmt;
DEALLOCATE PREPARE smart_kampus_stmt;

CREATE TABLE IF NOT EXISTS report_logs (
    id_log BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_laporan VARCHAR(10) NOT NULL,
    status_lama ENUM('Menunggu', 'Diproses', 'Selesai') NULL,
    status_baru ENUM('Menunggu', 'Diproses', 'Selesai') NOT NULL,
    catatan_admin VARCHAR(500) NULL,
    waktu_perubahan DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    id_admin BIGINT UNSIGNED NULL,
    INDEX idx_report_logs_timeline (id_laporan, waktu_perubahan, id_log),
    CONSTRAINT fk_report_logs_report
        FOREIGN KEY (id_laporan) REFERENCES laporan_kerusakan (id_laporan)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_report_logs_admin
        FOREIGN KEY (id_admin) REFERENCES admins (id_admin)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;
