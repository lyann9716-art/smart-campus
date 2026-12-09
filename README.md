# Smart Kampus — UBB

Prototipe pemetaan fasilitas aksesibel Universitas Bangka Belitung dengan PHP native, PDO, MySQL 8, Leaflet, dan koordinat WGS 84 / SRID 4326.

## Persyaratan

- XAMPP atau Laragon dengan Apache dan PHP 8.1+.
- Ekstensi PHP `PDO`, `pdo_mysql`, dan `fileinfo` aktif; sesi PHP dan unggahan berkas juga diizinkan.
- MySQL 8.0+ (mendukung kolom spasial SRID 4326 dan `ST_Distance_Sphere`).
- Koneksi internet untuk Tailwind CSS, Leaflet, font, dan peta OpenStreetMap.

## Instalasi XAMPP / Laragon

1. Letakkan repository di folder web server, misalnya `C:\xampp\htdocs\smart-campus` atau `C:\laragon\www\smart-campus`.
2. Salin `.env.example` menjadi `.env` (PowerShell: `Copy-Item .env.example .env`) lalu isi konfigurasi database lokal. Gunakan `APP_ENV=local` untuk HTTP lokal.
3. Jalankan Apache dan MySQL dari XAMPP/Laragon.
4. Buka phpMyAdmin (`http://localhost/phpmyadmin`), pilih **Import**, lalu impor `smart-campus/sql/smart_kampus_db.sql`. Skrip membuat database `smart_kampus_db` dan memuat data contoh UBB. Jika database telah lebih dulu diimpor dari dump SQL lampiran proyek, jalankan `smart-campus/sql/migrate_attached_dump.sql` satu kali untuk melengkapi relasi dan sampel datanya; migrasi mempertahankan laporan yang sudah ada.
5. Pilih database `smart_kampus_db` di phpMyAdmin, buka tab **Import**, lalu jalankan `smart-campus/sql/migrate_accessibility_features.sql`. Migrasi ini aman dijalankan ulang; ia menambahkan kolom yang belum ada, membuat tabel yang diperlukan tanpa membuat akun admin bawaan, dan membetulkan relasi R04.
6. Jalankan `smart-campus/sql/upgrade_v2.sql` pada database `smart_kampus_db`. Migrasi idempoten ini menambahkan waktu penyelesaian dan catatan admin serta membuat tabel riwayat status.
7. Jalankan `smart-campus/sql/migrate_upvote_abuse_controls.sql` pada database `smart_kampus_db`. Migrasi idempoten ini menambahkan hash sesi/IP dan indeks unik untuk mencegah dukungan ganda.
8. Jalankan `smart-campus/sql/migrate_rate_limits.sql` pada database `smart_kampus_db` untuk membuat penyimpanan rate limit.
9. Pastikan PHP dapat menulis ke folder `smart-campus/uploads/laporan/`. Jika PHP menolak unggahan karena konfigurasi batas ukuran, set `upload_max_filesize` dan `post_max_size` ke setidaknya `3M` di `php.ini`, lalu restart Apache.
10. Buka `http://localhost/smart-campus/`. Halaman admin berada di `http://localhost/smart-campus/admin.php`.

Untuk nama folder repository yang berbeda, sesuaikan segmen URL setelah `localhost`.

`APP_ENV=local` (atau nama lama `SMART_KAMPUS_ENV=local`) mengizinkan HTTP hanya untuk host `localhost`, `127.0.0.1`, atau `::1` yang diakses dari loopback. Gunakan `REQUIRE_HTTPS_LOCAL=true` untuk memaksa HTTPS lokal. Selain kondisi lokal tersebut, aplikasi menolak HTTP; `REQUIRE_HTTPS=false` tidak menonaktifkan HTTPS pada host publik atau produksi. Pada produksi, set `APP_ENV=production` dan konfigurasikan HTTPS di Apache/reverse proxy. Cookie sesi hanya memakai `Secure` saat request terdeteksi HTTPS.

Jika TLS berakhir di reverse proxy, set `TRUST_PROXY=true` hanya bila proxy tepercaya selalu menimpa `X-Forwarded-Proto`; jika tidak, header tersebut diabaikan. Untuk TLS yang berakhir langsung di Apache, aturan redirect HTTPS di `.htaccess` dapat diaktifkan dan sudah mengecualikan host loopback. HSTS dikirim pada koneksi HTTPS.

Rate limit menggunakan tabel MySQL `api_rate_limits`; jika belum menjalankan migrasi tabel tersebut, request yang dibatasi akan gagal tertutup hingga migrasi dijalankan. Secara default alamat klien hanya diambil dari `REMOTE_ADDR`. Jika aplikasi berada di belakang reverse proxy, set `SMART_KAMPUS_RATE_LIMIT_TRUSTED_PROXIES` ke daftar alamat IP proxy tepercaya yang dipisahkan koma; jangan daftarkan alamat klien publik. Header `X-Forwarded-For` diabaikan jika koneksi tidak berasal dari proxy tepercaya.

Database dan mode debug dibaca dari environment atau `.env` pada root project. `.env` tidak boleh dimasukkan ke version control. Produksi harus menggunakan akun database dengan hak minimum dan kata sandi nonkosong. Debug selalu dinonaktifkan pada `APP_ENV=production` (dan alias lama `SMART_KAMPUS_ENV`). Secara default API tidak mengaktifkan CORS lintas-origin; bila perlu, daftar origin HTTPS yang tepat (tanpa path atau wildcard) pada `SMART_KAMPUS_ALLOWED_ORIGINS`.

Root `.htaccess` menolak akses HTTP ke dotfiles, `.git`, `config/`, dan `sql/`, serta menetapkan header keamanan. Pastikan Apache mengaktifkan `mod_rewrite`, `mod_headers`, dan aturan `.htaccess` (`AllowOverride` yang sesuai); jika TLS berakhir di proxy, terapkan HSTS/redirect HTTPS di proxy tersebut.

### Batas permintaan

| Aksi | Batas | Kunci |
| --- | --- | --- |
| Login admin | 5 percobaan per menit per IP/akun; 20 per menit per IP | Percobaan autentikasi (termasuk yang berhasil) |
| Kirim laporan | 3 per menit dan 10 per jam | IP klien |
| Unggah foto laporan/perbaikan | 5 per menit dan 20 per jam | IP klien; berlaku untuk helper upload di `create_report.php` dan `update_status.php` |
| Ubah status admin | 15 per menit dan 60 per jam | ID admin + IP |
| Dukungan laporan | 30 per menit dan 120 per jam per IP; 10 per menit per sesi | IP dan sesi; selain pencegahan dukungan ganda |
| Pencarian radius | 30 per menit | IP klien |

Endpoint API mengembalikan JSON `429` dan header `Retry-After` ketika batas terlampaui. Form login menampilkan pesan dengan waktu tunggu dan status `429`.

Request penulisan dari halaman browser memerlukan `Origin` yang diizinkan serta token `X-CSRF-Token`; mutasi admin juga memerlukan sesi admin. Endpoint JSON menerima content type JSON yang sesuai, sedangkan pengiriman laporan/foto menerima `multipart/form-data`.

### Akun admin lokal

- Migrasi tidak membuat akun admin dengan kredensial bawaan. Buat hash kata sandi secara lokal menggunakan PHP CLI di terminal privat, lalu ketik kata sandi unik saat diminta:

  ```sh
  php -r "echo password_hash(trim(fgets(STDIN)), PASSWORD_DEFAULT), PHP_EOL;"
  ```

- Salin hash yang dihasilkan (bukan kata sandi) ke perintah berikut di phpMyAdmin, lalu ganti kedua placeholder:

  ```sql
  INSERT INTO admins (username, password_hash)
  VALUES ('<nama-pengguna-unik>', '<hash-yang-dihasilkan>');
  ```

- Untuk database lama yang sudah menjalankan migrasi versi sebelumnya, segera ganti hash akun admin bawaan dengan hash baru melalui `UPDATE admins SET password_hash = '<hash-yang-dihasilkan>' WHERE username = 'admin';` atau hapus akun itu jika tidak digunakan. Jangan publikasikan kredensial atau hash.

## Endpoint API

Semua endpoint mengembalikan JSON dan berada di bawah `smart-campus/api/`.

| Endpoint | Fungsi |
| --- | --- |
| `GET get_map_data.php` | Data gedung dan fasilitas untuk peta |
| `GET radius_search.php?id_gedung=G01&radius=50` | Fasilitas di dalam radius meter, diurutkan dengan jarak `ST_Distance_Sphere` |
| `GET get_analytics.php` | KPI, rekap gedung, prioritas berbobot urgensi/dukungan, dan daftar laporan publik |
| `GET report_details.php?id_laporan=R01` | Detail publik, foto, catatan, dan riwayat status laporan |
| `POST create_report.php` | Buat laporan dengan `multipart/form-data`: `id_fasilitas`, `deskripsi`, `urgensi`, dan opsional `foto_kerusakan` |
| `POST support_report.php` | Dukung laporan; satu dukungan per laporan untuk token browser, sesi PHP, dan alamat IP (semua dibatasi melalui indeks unik; hash sesi/IP disimpan di database) |
| `POST update_status.php` | Endpoint khusus admin; membutuhkan sesi admin dan token CSRF. Catatan admin opsional di tiap transisi, foto perbaikan opsional saat status menjadi `Selesai`. |
| `GET/POST/PUT/DELETE facilities.php` | CRUD fasilitas khusus admin; semua permintaan memerlukan sesi admin dan token CSRF. |

Status bergerak berurutan dari **Menunggu** ke **Diproses**, lalu **Selesai**. Endpoint pembaruan status dilindungi login admin; pengunjung publik hanya dapat melihat laporan, mengirim laporan, dan mendukung laporan. Skor prioritas laporan menunggu adalah bobot urgensi (`Ringan` 1, `Sedang` 3, `Kritis` 5) ditambah jumlah dukungan. Membuat laporan menandai fasilitas sebagai **Rusak**; fasilitas kembali **Baik** setelah semua laporan terbuka untuk fasilitas tersebut selesai.

## Data spasial

Koordinat seed memakai `ST_SRID(POINT(longitude, latitude), 4326)`. Respons peta mengambil ordinat melalui `ST_Latitude(lokasi)` dan `ST_Longitude(lokasi)`. Data contoh menyediakan empat fasilitas dalam radius 50 meter dari Gedung Babel I (G01). Laporan R04 terhubung ke fasilitas Guiding Block (F06); fasilitas Guiding Block memakai nama yang sama di semua gedung. Data demo membedakan urgensi, misalnya R01 **Kritis** dan R03 **Ringan**.

## Verifikasi fitur

1. Masuk ke halaman publik, gunakan kontrol **Lokasi saya** (izinkan akses GPS), klik item legenda untuk menyembunyikan/menampilkan marker, lalu cari radius untuk melihat lingkaran dan zoom peta. Toast harus mengumumkan lokasi ditemukan; tolak izin GPS untuk menguji toast kesalahan.
2. Kirim laporan dengan urgensi berbeda dan coba unggah foto JPG/PNG/WebP di bawah 2 MB. Periksa laporan baru, urgensi, dan toast sukses pada tabel publik.
3. Klik **Dukung** dua kali atau buka situs pada tab/browser lain: dukungan kedua untuk laporan yang sama harus ditolak dengan toast, tombol **Didukung**, dan jumlah/priority terbarui. Laporan berstatus **Selesai** (misalnya R05) harus memiliki tombol dukungan nonaktif.
4. Buka `admin.php`, masuk dengan kredensial lokal, lalu cari/filter laporan, buka detail foto dan timeline, lanjutkan status dengan catatan, dan tandai laporan selesai dengan atau tanpa foto perbaikan. Entri baru/status baru otomatis tercatat di `report_logs`.
5. Di admin, uji tambah/edit/hapus fasilitas; klik/geser penanda peta untuk koordinat, lalu pastikan fasilitas yang direferensikan laporan tidak dapat dihapus.
6. Uji filter publik (kata kunci ID/deskripsi/fasilitas, status, urgensi, gedung), tombol reset, dan empty state; ekspor CSV rekap per gedung dari halaman publik dan admin, serta ekspor laporan terfilter dari admin. Cetak/simpan PDF harus menampilkan tabel rekap dan laporan dengan layout rapi, tanpa peta/kontrol navigasi.
7. Aktifkan kontras tinggi dan ukuran teks pada kedua halaman, muat ulang, lalu pastikan preferensi tetap aktif. Di peta, uji tautan arah dan toggle heatmap.
8. Coba panggil `api/update_status.php` dan `api/facilities.php` tanpa sesi admin: endpoint harus menolak permintaan.
9. Pastikan laporan/dukungan tanpa `Origin` yang cocok atau `X-CSRF-Token` ditolak dengan 403; uji permintaan ke-31 ke `api/radius_search.php` untuk respons 429 lalu ulangi setelah satu menit.
10. Pastikan `.env` terabaikan Git dan tidak dapat diakses melalui web. Dengan `APP_ENV=local`, pastikan `http://localhost/smart-campus/admin.php` dapat dibuka dan cookie sesi tidak memakai `Secure`; set `REQUIRE_HTTPS_LOCAL=true` untuk memastikan HTTP lokal ditolak.
11. Di produksi, pastikan halaman dan API melalui HTTP ditolak, sedangkan HTTPS mengirim HSTS dan cookie sesi `Secure`. Di belakang proxy, uji `X-Forwarded-Proto` hanya setelah `TRUST_PROXY=true` dan proxy dikonfigurasi untuk menimpa header tersebut.

Tambahkan pengelolaan akun dan kontrol operasional sebelum deployment publik.

Kolom foto kerusakan/perbaikan dan tabel `report_logs` sudah disediakan oleh migrasi fitur aksesibilitas dan `upgrade_v2.sql`. Periksa skema dengan `SHOW COLUMNS FROM laporan_kerusakan;` dan `SHOW COLUMNS FROM report_logs;`; tidak diperlukan migrasi tambahan untuk ekspor atau timeline pada skema tersebut.
