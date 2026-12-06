USE smart_kampus_db;

-- Jalankan satu kali jika database lebih dulu dibuat dari dump lampiran proyek.
-- Hubungkan laporan lama ke fasilitas pada gedung yang sama sebelum mengunci FK.
UPDATE laporan_kerusakan
SET id_fasilitas = CASE id_gedung
    WHEN 'G01' THEN 'F01'
    WHEN 'G02' THEN 'F02'
    WHEN 'G03' THEN 'F03'
    WHEN 'G04' THEN 'F04'
    ELSE id_fasilitas
END
WHERE id_fasilitas IS NULL;

ALTER TABLE fasilitas_aksesibel
    DROP FOREIGN KEY fasilitas_aksesibel_ibfk_1;

ALTER TABLE laporan_kerusakan
    DROP FOREIGN KEY fk_laporan_fasilitas,
    DROP FOREIGN KEY laporan_kerusakan_ibfk_1;

ALTER TABLE fasilitas_aksesibel
    MODIFY kondisi ENUM('Baik', 'Rusak') NOT NULL DEFAULT 'Baik',
    MODIFY id_gedung VARCHAR(10) NOT NULL,
    ADD CONSTRAINT fk_fasilitas_gedung
        FOREIGN KEY (id_gedung) REFERENCES gedung (id_gedung)
        ON UPDATE CASCADE ON DELETE RESTRICT;

ALTER TABLE laporan_kerusakan
    MODIFY waktu_lapor DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    MODIFY status ENUM('Menunggu', 'Diproses', 'Selesai') NOT NULL DEFAULT 'Menunggu',
    MODIFY id_gedung VARCHAR(10) NOT NULL,
    MODIFY id_fasilitas VARCHAR(10) NOT NULL,
    ADD CONSTRAINT fk_laporan_gedung
        FOREIGN KEY (id_gedung) REFERENCES gedung (id_gedung)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    ADD CONSTRAINT fk_laporan_fasilitas
        FOREIGN KEY (id_fasilitas) REFERENCES fasilitas_aksesibel (id_fasilitas)
        ON UPDATE CASCADE ON DELETE RESTRICT;

INSERT INTO gedung (id_gedung, nama_gedung, fakultas, lokasi)
VALUES ('G05', 'Gedung Perpustakaan Terpadu', 'Universitas Bangka Belitung',
        ST_SRID(POINT(106.079100, -2.068700), 4326));

INSERT INTO fasilitas_aksesibel (id_fasilitas, jenis_fasilitas, kondisi, id_gedung, lokasi)
VALUES
    ('F05', 'Toilet Difabel', 'Baik', 'G01', ST_SRID(POINT(106.078180, -2.069250), 4326)),
    ('F06', 'Guiding Block', 'Rusak', 'G01', ST_SRID(POINT(106.078250, -2.069310), 4326)),
    ('F07', 'Parkir Khusus', 'Baik', 'G01', ST_SRID(POINT(106.078020, -2.069180), 4326)),
    ('F08', 'Ramp Kursi Roda', 'Baik', 'G05', ST_SRID(POINT(106.079080, -2.068720), 4326));

INSERT INTO laporan_kerusakan
    (id_laporan, deskripsi, waktu_lapor, status, id_gedung, id_fasilitas, lokasi)
VALUES
    ('R04', 'Permukaan ubin guiding block terangkat.', '2026-10-25 08:20:00', 'Menunggu', 'G01', 'F06', ST_SRID(POINT(106.078250, -2.069310), 4326)),
    ('R05', 'Marka parkir khusus telah diperbarui.', '2026-10-20 14:00:00', 'Selesai', 'G04', 'F04', ST_SRID(POINT(106.076890, -2.070560), 4326)),
    ('R06', 'Saluran air di sisi ramp tersumbat.', '2026-10-26 09:10:00', 'Menunggu', 'G01', 'F01', ST_SRID(POINT(106.078120, -2.069230), 4326));

UPDATE fasilitas_aksesibel f
SET f.kondisi = 'Rusak'
WHERE EXISTS (
    SELECT 1
    FROM laporan_kerusakan r
    WHERE r.id_fasilitas = f.id_fasilitas
      AND r.status IN ('Menunggu', 'Diproses')
);
