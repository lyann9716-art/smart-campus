USE smart_kampus_db;

CREATE TABLE IF NOT EXISTS api_rate_limits (
    rate_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    window_started_at DATETIME NOT NULL,
    attempts INT UNSIGNED NOT NULL,
    PRIMARY KEY (rate_key),
    INDEX idx_api_rate_limits_window (window_started_at)
) ENGINE=InnoDB;
