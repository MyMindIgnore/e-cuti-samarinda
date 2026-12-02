# e-CUTI PA Samarinda — Versi PHP + MySQL

Port PHP (vanilla, tanpa framework) dari aplikasi Next.js di folder induk.
Tampilan 1:1 memakai Tailwind CDN. Auth memakai session PHP.

## Kebutuhan

- PHP 8.1+ dengan ekstensi: `pdo_mysql`, `mbstring`, `zip`, `gd`, `curl`, `openssl`, `fileinfo`
  (XAMPP sudah mencakup semuanya; aktifkan `extension=gd` di `php.ini`)
- MySQL / MariaDB berjalan (mis. via XAMPP)
- Composer (untuk `vendor/` — sudah terinstal di folder ini)

## Instalasi awal (sekali saja)

```bat
cd php-app
C:\xampp\mysql\bin\mysql.exe --user=root -e "CREATE DATABASE IF NOT EXISTS ecuti CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
C:\xampp\mysql\bin\mysql.exe --user=root ecuti < database\schema.sql
C:\xampp\php\php.exe database\seed.php
```

Untuk development lokal, `src/config.php` membaca `config.private.php` di root project atau environment variables. Jangan menaruh secret di source/repository. Production gagal-tertutup bila `APP_ENV` tidak diatur (default aman `production`); isi `APP_ENV=production` dan kredensial DB khusus melalui environment atau `config.private.php` di luar document root. Instalasi production fresh memakai `seed-production-master.php` dan `create-production-admin.php`, bukan seed demo. Registrasi mandiri dinonaktifkan untuk production; akun baru dibuat admin. Password baru/direset harus kuat; akun lama tidak diubah otomatis.

## Update ke versi TTD digital (database lama)

```bat
cd php-app
C:\xampp\mysql\bin\mysql.exe --user=root ecuti < database\upgrade_ttd.sql
C:\xampp\mysql\bin\mysql.exe --user=root ecuti < database\upgrade_wakil.sql
C:\xampp\php\php.exe database\seed.php
```

Untuk memisahkan akun pada slot 6–11 menjadi role `PEJABAT` dan membuat profil employee agar dapat memakai menu pegawai, gunakan migrasi role yang sesuai dengan skema saat ini:

```bat
cd php-app
C:\xampp\mysql\bin\mysql.exe --user=root ecuti < database\upgrade_role_pejabat.sql
C:\xampp\php\php.exe database\upgrade_bendahara.php
C:\xampp\mysql\bin\mysql.exe --user=root ecuti < database\upgrade_security.sql
```

`upgrade_bendahara.php` hanya dapat dijalankan melalui CLI setelah backup terverifikasi dan seluruh pengajuan lama dihapus; skrip meminta konfirmasi, mengubah akun `khairul` yang sudah ada tanpa mengganti hash password, lalu menambah slot Bendahara. Database lokal yang sedang dipakai sudah selesai diperbarui.

Setelah migrasi Bendahara, role `PIMPINAN` dipakai untuk slot 1–5 (Ketua, Wakil Ketua, Panitera, Sekretaris, Bendahara). Role `PEJABAT` dipakai untuk slot 6–11; menunya mencakup menu pegawai dan `Permohonan untuk Saya` untuk pertimbangan/tanda tangan atasan langsung. Akun `khairul` dipakai sebagai PIMPINAN Bendahara sesuai perubahan data instansi.

## Akun pimpinan (tanda tangan digital)

- Setiap slot di menu admin **Pimpinan & Atasan** mempunyai akun login terpisah: 5 slot
  urutan 1–5 (Ketua, Wakil Ketua, Panitera, Sekretaris, Bendahara) memakai role `PIMPINAN`,
  sedangkan 6 slot urutan 6–11 (Panitera Muda s/d Kasubbag) memakai role `PEJABAT`.
  Pada seed development saja, username = kata pertama nama dan password awal `pimpinan123`; kredensial ini tidak untuk production. Di production admin wajib menetapkan password kuat ketika membuat atau mereset akun. Slot **Wakil Ketua** (urutan 2) dibiarkan **kosong**: tanpa
  akun login dan tidak tampil di pilihan atasan sampai diisi admin.
- Pimpinan yang **berjabatan "Ketua"** otomatis menjadi penanda tangan "Keputusan
  Pejabat" dan menerima notifikasi **semua** pengajuan; pimpinan lain hanya menerima
  pengajuan yang memilihnya sebagai atasan langsung.
- Pimpinan login di halaman masuk biasa lalu menandatangani lewat kotak TTD di
  halaman detail; tanda tangan tercetak otomatis di Formulir Cuti (Word).
- Setiap pegawai memiliki **Atasan Langsung default** (kolom `employees.atasanPimpinanId`)
  yang dapat diatur admin di halaman Detail Pegawai; form Ajukan Cuti otomatis
  memilih atasan tersebut (tetap bisa diganti). Pengajuan lama yang belum memiliki
  pimpinan diisi otomatis dari atasan default pegawainya saat migrasi dijalankan.

## Menjalankan

```bat
cd php-app
C:\xampp\php\php.exe -S localhost:3000 -t public
```

Buka http://localhost:3000. Akun demo `admin/admin123` dan `pegawai01/pegawai123` hanya untuk development lokal; jangan gunakan atau seed akun tersebut pada hosting/production.

Alternatif: salin isi `public/` ke `htdocs/ecuti` XAMPP, buka http://localhost/ecuti/.

## Struktur

- `public/` — halaman (`admin/`, `pegawai/`), API JSON (`api/`), dan aset web; dokumen/TTD cuti disimpan di private storage di luar `public/`
- `src/` — inti: `config.php`, `db.php` (PDO), `session.php`, `functions.php`,
  `constants.php`, `validasi.php`, `leave.php`, `laporan.php`, `whatsapp.php`,
  `hari_libur.php`, `surat.php` (FPDF), `ui.php`, `views/` (layout & partial)
- `database/` — `schema.sql` + `seed.php`
- `vendor/` — PhpSpreadsheet + FPDF (via Composer)

## Catatan

- Export Excel memakai PhpSpreadsheet; surat cuti PDF memakai FPDF (server-side).
- Kalender tanggal merah memakai data SKB 2026 (`src/hari_libur.php`).
- WA Fonnte nonaktif bila `WA_FONTTE_TOKEN` kosong (dilewati diam-diam).
