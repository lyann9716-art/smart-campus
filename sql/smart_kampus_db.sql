CREATE DATABASE IF NOT EXISTS smart_kampus_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_0900_ai_ci;
USE smart_kampus_db;

CREATE TABLE gedung (
    id_gedung VARCHAR(10) PRIMARY KEY,
    nama_gedung VARCHAR(100) NOT NULL,
    fakultas VARCHAR(100) NOT NULL,
    lokasi POINT NOT NULL SRID 4326,
    SPATIAL INDEX idx_gedung_lokasi (lokasi)
) ENGINE=InnoDB;

CREATE TABLE fasilitas_aksesibel (
    id_fasilitas VARCHAR(10) PRIMARY KEY,
    jenis_fasilitas VARCHAR(100) NOT NULL,
    kondisi ENUM('Baik', 'Rusak') NOT NULL DEFAULT 'Baik',
    id_gedung VARCHAR(10) NOT NULL,
    lokasi POINT NOT NULL SRID 4326,
    INDEX idx_fasilitas_gedung (id_gedung),
    SPATIAL INDEX idx_fasilitas_lokasi (lokasi),
    CONSTRAINT fk_fasilitas_gedung
        FOREIGN KEY (id_gedung) REFERENCES gedung (id_gedung)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE laporan_kerusakan (
    id_laporan VARCHAR(10) PRIMARY KEY,
    deskripsi TEXT NOT NULL,
    waktu_lapor DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status ENUM('Menunggu', 'Diproses', 'Selesai') NOT NULL DEFAULT 'Menunggu',
    id_gedung VARCHAR(10) NOT NULL,
    id_fasilitas VARCHAR(10) NOT NULL,
    lokasi POINT NOT NULL SRID 4326,
    INDEX idx_laporan_gedung_status (id_gedung, status),
    INDEX idx_laporan_fasilitas_status (id_fasilitas, status),
    SPATIAL INDEX idx_laporan_lokasi (lokasi),
    CONSTRAINT fk_laporan_gedung
        FOREIGN KEY (id_gedung) REFERENCES gedung (id_gedung)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_laporan_fasilitas
        FOREIGN KEY (id_fasilitas) REFERENCES fasilitas_aksesibel (id_fasilitas)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

INSERT INTO gedung (id_gedung, nama_gedung, fakultas, lokasi) VALUES
    ('G01', 'Gedung Babel I', 'Fakultas Teknik', ST_SRID(POINT(106.078111, -2.069222), 4326)),
    ('G02', 'Gedung Timah I', 'Fakultas Pertanian, Perikanan dan Biologi', ST_SRID(POINT(106.077555, -2.069888), 4326)),
    ('G03', 'Gedung Babel II', 'Fakultas Ekonomi', ST_SRID(POINT(106.078555, -2.070111), 4326)),
    ('G04', 'Gedung Timah II', 'Fakultas Hukum / FISIP', ST_SRID(POINT(106.076888, -2.070555), 4326)),
    ('G05', 'Gedung Perpustakaan Terpadu', 'Universitas Bangka Belitung', ST_SRID(POINT(106.079100, -2.068700), 4326));

INSERT INTO fasilitas_aksesibel (id_fasilitas, jenis_fasilitas, kondisi, id_gedung, lokasi) VALUES
    ('F01', 'Ramp Kursi Roda', 'Rusak', 'G01', ST_SRID(POINT(106.078120, -2.069230), 4326)),
    ('F02', 'Toilet Difabel', 'Rusak', 'G02', ST_SRID(POINT(106.077560, -2.069890), 4326)),
    ('F03', 'Jalur Pemandu (Guiding Block)', 'Rusak', 'G03', ST_SRID(POINT(106.078560, -2.070120), 4326)),
    ('F04', 'Parkir Khusus', 'Baik', 'G04', ST_SRID(POINT(106.076890, -2.070560), 4326)),
    ('F05', 'Toilet Difabel', 'Baik', 'G01', ST_SRID(POINT(106.078180, -2.069250), 4326)),
    ('F06', 'Guiding Block', 'Rusak', 'G01', ST_SRID(POINT(106.078250, -2.069310), 4326)),
    ('F07', 'Parkir Khusus', 'Baik', 'G01', ST_SRID(POINT(106.078020, -2.069180), 4326)),
    ('F08', 'Ramp Kursi Roda', 'Baik', 'G05', ST_SRID(POINT(106.079080, -2.068720), 4326));

INSERT INTO laporan_kerusakan
    (id_laporan, deskripsi, waktu_lapor, status, id_gedung, id_fasilitas, lokasi)
VALUES
    ('R01', 'Pegangan ramp berkarat dan goyang.', '2026-10-23 09:15:00', 'Menunggu', 'G01', 'F01', ST_SRID(POINT(106.078122, -2.069232), 4326)),
    ('R02', 'Pintu toilet difabel macet tidak bisa dikunci.', '2026-10-24 10:30:00', 'Diproses', 'G02', 'F02', ST_SRID(POINT(106.077562, -2.069892), 4326)),
    ('R03', 'Cat jalur pemandu terkelupas.', '2026-10-24 11:45:00', 'Menunggu', 'G03', 'F03', ST_SRID(POINT(106.078565, -2.070125), 4326)),
    ('R04', 'Permukaan ubin guiding block terangkat.', '2026-10-25 08:20:00', 'Menunggu', 'G01', 'F06', ST_SRID(POINT(106.078250, -2.069310), 4326)),
    ('R05', 'Marka parkir khusus telah diperbarui.', '2026-10-20 14:00:00', 'Selesai', 'G04', 'F04', ST_SRID(POINT(106.076890, -2.070560), 4326)),
    ('R06', 'Saluran air di sisi ramp tersumbat.', '2026-10-26 09:10:00', 'Menunggu', 'G01', 'F01', ST_SRID(POINT(106.078120, -2.069230), 4326));
