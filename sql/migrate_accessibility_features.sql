USE smart_kampus_db;

ALTER TABLE laporan_kerusakan
    ADD COLUMN foto_kerusakan VARCHAR(255) NULL,
    ADD COLUMN foto_perbaikan VARCHAR(255) NULL,
    ADD COLUMN urgensi ENUM('Ringan', 'Sedang', 'Kritis') NOT NULL DEFAULT 'Sedang',
    ADD COLUMN jumlah_dukungan INT UNSIGNED NOT NULL DEFAULT 0;

CREATE TABLE admins (
    id_admin BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(64) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT IGNORE INTO admins (username, password_hash)
VALUES ('admin', '$2y$10$kaU3AZSPPgJg2Mln6xHqP.cOAyJPeaM2yonzOvXu2e43B2OZq5w16');

CREATE TABLE dukungan_laporan (
    id_laporan VARCHAR(10) NOT NULL,
    token_browser_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_laporan, token_browser_hash),
    CONSTRAINT fk_dukungan_laporan
        FOREIGN KEY (id_laporan) REFERENCES laporan_kerusakan (id_laporan)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

UPDATE laporan_kerusakan r
INNER JOIN fasilitas_aksesibel f ON f.id_fasilitas = 'F06'
SET r.id_fasilitas = f.id_fasilitas,
    r.id_gedung = f.id_gedung,
    r.lokasi = f.lokasi
WHERE r.id_laporan = 'R04';

UPDATE fasilitas_aksesibel f
SET f.kondisi = CASE
    WHEN EXISTS (
        SELECT 1
        FROM laporan_kerusakan r
        WHERE r.id_fasilitas = f.id_fasilitas
          AND r.status IN ('Menunggu', 'Diproses')
    ) THEN 'Rusak'
    ELSE 'Baik'
END
WHERE f.id_fasilitas IN ('F05', 'F06');
