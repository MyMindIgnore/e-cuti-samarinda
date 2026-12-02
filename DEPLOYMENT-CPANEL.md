# Persiapan hosting cPanel — e-CUTI

Status: persiapan awal saja. Belum ada upload/deployment ke hosting.

## Layout yang disarankan

- Pilih PHP 8.1+ (uji compatibility dengan versi PHP yang disediakan provider).
- Jika provider mengizinkan document root khusus, arahkan domain/subdomain ke folder `public/` project.
- Jika hanya tersedia `public_html`, letakkan `src/`, `vendor/`, `database/`, `.runtime/`, dan `config.private.php` tepat di direktori home hosting (sejajar dengan `public_html`), lalu salin isi `public/` ke dalam `public_html`. Layout sejajar ini diperlukan agar include `../src`/`../../src` dan `vendor/autoload.php` cocok. Jangan taruh source, backup, file SQL, atau config private di area yang dapat diunduh dari web.
- Jangan menyalin folder `.runtime/` lokal ke hosting. Buat path sesi/cache private yang dapat ditulis oleh akun PHP.
- Aktifkan SSL/HTTPS terlebih dahulu. Konfigurasi cookie sesi production sudah memakai Secure hanya saat `APP_ENV=production`.

## Pengaturan rahasia

Aplikasi membaca environment variables terlebih dahulu, lalu `config.private.php` di root project. Atur melalui environment provider atau file PHP private di luar document root:

- `APP_ENV=production`
- `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`
- `APP_TIMEZONE=Asia/Makassar`
- `PRIVATE_STORAGE_DIR` (opsional; bila tidak diset, default ke `.runtime/private-files` di root project, di luar `public/`)
- `WA_FONTTE_URL`, `WA_FONTTE_TOKEN`, `WA_ADMIN_PHONES` (token bersifat opsional; kosongkan untuk menonaktifkan WhatsApp)

Buat database/user khusus dari cPanel dengan hak minimum pada database e-CUTI; jangan memakai user `root`. Buat user/password baru untuk hosting dan uji koneksinya. Untuk database existing, jalankan `database/upgrade_security.sql`; instalasi baru sudah memiliki tabel login limiter. Rotasi token WhatsApp yang pernah berada di konfigurasi source. Jangan memasukkan `config.private.php` atau `.env` ke repository maupun arsip yang bisa diunduh publik.

## Database dan file

1. Ambil backup database `ecuti` dan folder `public/uploads` sebelum migrasi.
2. Buat database MySQL/MariaDB dan user hosting; impor `database/schema.sql` hanya untuk instalasi baru. Untuk database existing, telaah dan jalankan migrasi yang belum diterapkan saja, berurutan: `upgrade_ttd.sql`, `upgrade_wakil.sql`, `upgrade_role_pejabat.sql`, lalu `upgrade_security.sql` sesuai keadaan skema.
3. Untuk instalasi fresh: impor `schema.sql`, jalankan `php database/seed-production-master.php` untuk 6 jenis cuti dan 11 slot jabatan kosong (tanpa user), lalu jalankan `php database/create-production-admin.php` untuk membuat admin pertama dengan password kuat. Atur `APP_ENV=production` dan database settings di private config sebelum menjalankan skrip tersebut.
4. Jangan jalankan `database/seed.php` di production: skrip menolak APP_ENV production karena berisi akun demo dan password default. Simpan password bootstrap admin di password manager.
4. Migrasikan data pegawai, jatah cuti, permohonan, tanda tangan, dokumen, dan riwayat dengan verifikasi jumlah/relasi. Jangan mengunggah database produksi ke folder publik.
5. File pengajuan dan tanda tangan baru disimpan oleh PHP di `PRIVATE_STORAGE_DIR` (atau default `.runtime/private-files`) yang wajib dapat ditulis PHP dan berada di luar document root. Jangan arahkan storage ke `public/`. Endpoint `public/api/file.php` mensyaratkan sesi login serta hak akses terhadap pengajuan sebelum mengirim file. `public/uploads` lama bukan lokasi storage baru; jangan taruh salinan file sensitif di sana.
6. Jangan sertakan `database/ecuti.sql` (snapshot lama), dump backup, atau `config.private.php` di document root. Jangan sertakan kredensial demo dari README/seed pada launch. Password baru/direset melalui production wajib minimal 12 karakter dengan huruf besar, huruf kecil, angka, dan simbol. Password lama tidak diubah otomatis; lakukan rotasi terencana sebelum akses publik karena kebijakan paksa-ganti belum diaktifkan.

## Sebelum membuka akses publik

- Pastikan SSL, redirect HTTPS, DNS, backup terjadwal, monitoring, dan rencana pemulihan tersedia.
- Registrasi mandiri nonaktif pada `APP_ENV=production`; admin membuat akun melalui aplikasi. Cookie sesi Secure/HttpOnly aktif; request mutasi memakai token CSRF dan login dibatasi 10 kegagalan per kombinasi IP/username tiap 15 menit. Password baru/direset mengikuti aturan kuat. Uji konfigurasi di hosting setelah HTTPS aktif.
- File pengajuan baru disimpan di private storage di luar web root dan endpoint memeriksa sesi/hak akses. Jangan menyalin kembali file sensitif ke `public/uploads`.
- Ganti library CDN dengan aset versi tetap/self-host atau atur kebijakan CSP yang sesuai; jangan memasang CSP ketat tanpa menguji UI karena Tailwind/Lucide/Chart memakai CDN.
- Uji dengan test account pada staging: login tiap role, ajukan cuti, alur verifikasi/pertimbangan/keputusan, TTD, notifikasi, ekspor dokumen, jatah cuti, reset password, dan pembatasan akses lintas role.
- Ambil backup sebelum cutover; lakukan smoke test setelah deployment dan siapkan rollback.

## Batasan yang diketahui

Pemeriksaan lokal terbaru menemukan semua 70 file PHP lolos `php -l`; smoke test login/role, akses file privat, CSRF, dan throttle login dilakukan lokal. Belum ada test suite otomatis dan belum dilakukan audit keamanan/penetration test menyeluruh. Server PHP built-in hanya untuk development/demo, bukan production. Deployment belum dilakukan dan konfigurasi/provider/domain final belum dipilih.
