# TeknikRide

Prototipe transportasi daring Fakultas Teknik, menggunakan HTML/CSS/JavaScript, PHP native, dan MySQL. Registrasi passenger/driver, moderasi admin, peta dunia, dan alur order tersedia. Uji integrasi dan keamanan di XAMPP sebelum dipakai untuk perjalanan nyata.

## Menjalankan dengan XAMPP

1. Pastikan folder aplikasi tersedia di `C:\xampp\htdocs\TeknikRide\`. Pada workspace ini path tersebut sudah diarahkan ke folder proyek dengan junction; untuk instalasi lain, salin folder `TeknikRide` ke sana.
2. Jalankan Apache dan MySQL dari XAMPP.
3. Buka phpMyAdmin dan impor `database/teknikride_db.sql`.
4. Jika kredensial MySQL berbeda dari default XAMPP (`root`, tanpa password), atur environment `TEKNIKRIDE_DB_HOST`, `TEKNIKRIDE_DB_NAME`, `TEKNIKRIDE_DB_USER`, `TEKNIKRIDE_DB_PASS`, `TEKNIKRIDE_DB_PORT`, atau buat `config/database.local.php` (file ini diabaikan Git).
5. Buat akun admin melalui PHP CLI, dari folder proyek:

   ```powershell
   C:\xampp\php\php.exe database\seed_admin.php
   ```

   Seeder membuat email `admin@teknikride.local`, menghasilkan password acak, menyimpan hash-nya, lalu menampilkan password satu kali di terminal. Simpan password tersebut. Untuk email/nama lain, berikan argumen email dan nama. Script hanya dapat dijalankan lewat CLI; jangan menjalankannya ulang kecuali ingin mengganti password admin.
6. Pasang dependensi email dan perbarui database:

   ```powershell
   cd C:\xampp\htdocs\TeknikRide
   composer install
   C:\xampp\php\php.exe database\migrate_email_verification.php
   ```

   Jika perintah Composer belum tersedia, instal Composer untuk Windows dari [getcomposer.org/Composer-Setup.exe](https://getcomposer.org/Composer-Setup.exe), pilih `C:\xampp\php\php.exe` saat diminta, lalu buka terminal baru dan jalankan `composer install`. Jika Composer melaporkan ZIP tidak tersedia, aktifkan `extension=zip` pada `C:\xampp\php\php.ini` lalu buka ulang terminal. `vendor/` tidak disimpan di Git; `composer.json` dan `composer.lock` mencatat PHPMailer.
   Migrasi menambahkan `email_verified` dan `email_verified_at` serta membuat tabel OTP. Akun yang sudah ada tetap terverifikasi (`email_verified=1`); registrasi baru dimulai dengan status belum terverifikasi.
7. Atur Gmail SMTP secara lokal. Di Google Account pengirim, aktifkan verifikasi 2 langkah lalu buat **App Password** untuk aplikasi. Jangan gunakan password Gmail biasa. Isi `username`, `app_password`, dan `from_email` pada `config/mail.local.php` (file ini diabaikan Git):

   ```php
   <?php
   return [
       'host' => 'smtp.gmail.com',
       'port' => 587,
       'username' => 'alamat-pengirim@gmail.com',
       'app_password' => 'isi-app-password-google',
       'from_email' => 'alamat-pengirim@gmail.com',
       'from_name' => 'TeknikRide',
   ];
   ```

   Alternatifnya, atur environment variables `TEKNIKRIDE_MAIL_USERNAME`, `TEKNIKRIDE_MAIL_APP_PASSWORD`, dan `TEKNIKRIDE_MAIL_FROM`; host/port default adalah `smtp.gmail.com:587` dengan STARTTLS. Jangan masukkan kredensial ke Git. Gmail dapat menolak SMTP jika App Password tidak aktif atau kebijakan akun Workspace membatasi SMTP.
8. Peta dunia OpenStreetMap aktif untuk pemilihan jemput dan tujuan. Atur `config/location.php` ke koordinat kampus yang benar bila ingin peta langsung terbuka di sekitar Fakultas Teknik. Geofence nonaktif secara default; setelah polygon resmi tersedia, isi `service_polygon` dengan pasangan `[latitude, longitude]` dan ubah `enforce_service_area` menjadi `true`.
9. Buka `http://localhost/TeknikRide/`.

## Verifikasi email OTP

- Pendaftaran publik hanya menerima Gmail aktif dan membuat akun penumpang; pendaftaran driver tetap membuat pengajuan driver tertunda seperti sebelumnya. Login ditahan sampai OTP awal berhasil diverifikasi. OTP 6 digit disimpan sebagai hash, berlaku 5 menit, hanya bisa dipakai sekali, dan dibatasi 5 percobaan per kode.
- Halaman `verify_email.php` menerima OTP dan mengirim ulang kode. Kirim ulang memiliki jeda 60 detik dan maksimal 5 permintaan per jam. Mengirim pendaftaran ulang dengan email yang belum diverifikasi akan melanjutkan akun yang sama, bukan membuat akun duplikat.
- Admin tidak mendaftar publik. Seeder CLI menandai admin sebagai terverifikasi karena akun dibuat oleh operator lokal. Migrasi mempertahankan status akun lama agar sistem yang sudah berjalan tidak terkunci.
- Untuk uji email nyata, isi `config/mail.local.php` dengan akun Gmail khusus dan App Password terlebih dahulu. Pendaftaran menyimpan akun dan kode OTP sebelum mencoba mengirim email; jika SMTP belum tersedia, halaman verifikasi tetap dapat dibuka dan pengguna dapat meminta kirim ulang setelah konfigurasi benar.

Untuk subfolder URL lain, set `TEKNIKRIDE_BASE_URL` sesuai path aplikasi, misalnya `/TeknikRide`. `config/database.local.php` opsional dapat mendeklarasikan `$dbHost`, `$dbName`, `$dbUser`, `$dbPass`, dan `$dbPort`.

## Struktur

- `index.html`, `about.html`: landing page dan informasi.
- `login.php`, `register.php`, `logout.php`: autentikasi dan session.
- `passenger/`, `driver/`, `admin/`: dashboard per role.
- `api/`: endpoint route, order, lokasi GPS, pembayaran, rating, dan notifikasi.
- `config/`: pengaturan aplikasi, database, serta geofence.
- `database/teknikride_db.sql`: schema InnoDB dan seed tarif.
- `uploads/private/`: dokumen driver; jangan sajikan folder ini sebagai konten publik.

## Catatan batasan tahap ini

- Routing menggunakan OSRM demo server melalui backend; ketersediaan dan ketentuannya mengikuti layanan publik. Rute jalan disimpan sebagai snapshot pesanan dan tidak ada API key atau estimasi jarak palsu.
- Registrasi publik mendukung passenger dan pengajuan driver. Pengemudi baru bisa menerima order setelah admin menyetujui dokumen. Admin tidak dapat mendaftar publik; seeder lokal menghasilkan password acak satu kali.
- Passenger memilih titik pada peta dunia. Order yang berhasil dicocokkan diberikan ke satu driver online terdekat dengan kendaraan sesuai; driver dapat melihat rute jalan order tersebut. Pemilihan lokasi di seluruh dunia tergantung cakupan OSRM dan driver yang tersedia di area itu.
- Geofence nonaktif secara default sehingga perjalanan tidak dibatasi polygon kampus. Untuk membatasi layanan kampus sebelum deployment, konfigurasi polygon dan aktifkan flag geofence.
- Alur dasar status perjalanan, pelacakan polling lokasi, pembayaran tunai, rating, keluhan, tarif, dan laporan ringkas tersedia. Fitur perlu diuji end-to-end dengan beberapa akun di XAMPP sebelum dipakai secara nyata; belum ada pengujian integrasi otomatis.
- Notifikasi ditampilkan lewat polling, lokasi pengemudi dikirim dari browser dan dibaca penumpang/admin setiap 5 detik. Akurasi bergantung izin GPS, konektivitas, dan pembaruan lokasi perangkat; ini bukan jaminan keselamatan atau sistem dispatch produksi.
- Pastikan HTTPS di hosting publik; file sensitif jangan diletakkan di document root atau dapat diakses melalui URL.
