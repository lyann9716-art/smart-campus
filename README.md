# Smart Kampus — UBB

Prototipe pemetaan fasilitas aksesibel Universitas Bangka Belitung dengan PHP native, PDO, MySQL 8, Leaflet, dan koordinat WGS 84 / SRID 4326.

## Persyaratan

- XAMPP atau Laragon dengan Apache dan PHP 8.1+.
- Ekstensi PHP `PDO` dan `pdo_mysql` aktif.
- MySQL 8.0+ (mendukung kolom spasial SRID 4326 dan `ST_Distance_Sphere`).
- Koneksi internet untuk Tailwind CSS, Leaflet, font, dan peta OpenStreetMap.

## Instalasi XAMPP / Laragon

1. Letakkan repository di folder web server, misalnya `C:\xampp\htdocs\LautBabel`.
2. Jalankan Apache dan MySQL dari XAMPP/Laragon.
3. Buka phpMyAdmin (`http://localhost/phpmyadmin`), pilih **Import**, lalu impor `smart-campus/sql/smart_kampus_db.sql`. Skrip membuat database `smart_kampus_db` dan memuat data contoh UBB. Jika database telah lebih dulu diimpor dari dump SQL lampiran proyek, jalankan `smart-campus/sql/migrate_attached_dump.sql` satu kali untuk melengkapi relasi dan sampel datanya; migrasi mempertahankan laporan yang sudah ada.
4. Periksa host, port, nama database, pengguna, dan kata sandi di `smart-campus/config/db.php`. Nilai bawaan cocok dengan instalasi XAMPP standar (`127.0.0.1:3306`, pengguna `root`, tanpa kata sandi). Pengaturan dapat dioverride melalui `SMART_KAMPUS_DB_HOST`, `SMART_KAMPUS_DB_PORT`, `SMART_KAMPUS_DB_NAME`, `SMART_KAMPUS_DB_USER`, dan `SMART_KAMPUS_DB_PASS`.
5. Buka `http://localhost/LautBabel/smart-campus/`.

Untuk nama folder repository yang berbeda, sesuaikan bagian `/LautBabel/` pada URL. Halaman utama repository tidak diganti.

## Endpoint API

Semua endpoint mengembalikan JSON dan berada di bawah `smart-campus/api/`.

| Endpoint | Fungsi |
| --- | --- |
| `GET get_map_data.php` | Data gedung dan fasilitas untuk peta |
| `GET radius_search.php?id_gedung=G01&radius=50` | Fasilitas di dalam radius meter, diurutkan dengan jarak `ST_Distance_Sphere` |
| `GET get_analytics.php` | KPI, rekap gedung, peringkat prioritas, dan daftar laporan |
| `POST create_report.php` | Buat laporan dengan JSON `{ "id_fasilitas": "F01", "deskripsi": "..." }` |
| `POST update_status.php` | Perbarui status dengan JSON `{ "id_laporan": "R001", "status": "Diproses" }` |

Status bergerak berurutan dari **Menunggu** ke **Diproses**, lalu **Selesai**. Membuat laporan menandai fasilitas sebagai **Rusak**; fasilitas kembali **Baik** setelah semua laporan terbuka untuk fasilitas tersebut selesai.

## Data spasial

Koordinat seed memakai `ST_SRID(POINT(longitude, latitude), 4326)`. Respons peta mengambil ordinat melalui `ST_Latitude(lokasi)` dan `ST_Longitude(lokasi)`. Data contoh menyediakan empat fasilitas dalam radius 50 meter dari Gedung Babel I (G01).

Antarmuka pengelola pada prototipe ini belum dilindungi autentikasi/otorisasi. Jangan memublikasikannya sebagai layanan produksi sebelum menambahkan kontrol akses dan perlindungan CSRF.
