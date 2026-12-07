USE smart_kampus_db;

SET @session_column_exists := (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'dukungan_laporan'
      AND COLUMN_NAME = 'session_hash'
);
SET @session_column_sql := IF(
    @session_column_exists = 0,
    'ALTER TABLE dukungan_laporan ADD COLUMN session_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL AFTER token_browser_hash',
    'SELECT 1'
);
PREPARE add_session_column FROM @session_column_sql;
EXECUTE add_session_column;
DEALLOCATE PREPARE add_session_column;

SET @ip_column_exists := (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'dukungan_laporan'
      AND COLUMN_NAME = 'ip_hash'
);
SET @ip_column_sql := IF(
    @ip_column_exists = 0,
    'ALTER TABLE dukungan_laporan ADD COLUMN ip_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL AFTER session_hash',
    'SELECT 1'
);
PREPARE add_ip_column FROM @ip_column_sql;
EXECUTE add_ip_column;
DEALLOCATE PREPARE add_ip_column;

SET @session_index_exists := (
    SELECT COUNT(*)
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'dukungan_laporan'
      AND INDEX_NAME = 'uq_dukungan_session'
);
SET @session_index_sql := IF(
    @session_index_exists = 0,
    'CREATE UNIQUE INDEX uq_dukungan_session ON dukungan_laporan (id_laporan, session_hash)',
    'SELECT 1'
);
PREPARE add_session_index FROM @session_index_sql;
EXECUTE add_session_index;
DEALLOCATE PREPARE add_session_index;

SET @ip_index_exists := (
    SELECT COUNT(*)
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'dukungan_laporan'
      AND INDEX_NAME = 'uq_dukungan_ip'
);
SET @ip_index_sql := IF(
    @ip_index_exists = 0,
    'CREATE UNIQUE INDEX uq_dukungan_ip ON dukungan_laporan (id_laporan, ip_hash)',
    'SELECT 1'
);
PREPARE add_ip_index FROM @ip_index_sql;
EXECUTE add_ip_index;
DEALLOCATE PREPARE add_ip_index;
