<?php
/** Validasi form sederhana (port dari validasi zod). Mengembalikan array pesan error. */

declare(strict_types=1);

namespace App;

/** Login: username + password wajib. */
function validasiLogin(string $username, string $password): array
{
    $err = [];
    if ($username === '') $err[] = 'Username / NIP wajib diisi.';
    if ($password === '') $err[] = 'Kata sandi wajib diisi.';
    return $err;
}

/** Registrasi mandiri pegawai. */
function validasiRegister(array $d): array
{
    $err = [];
    if (!preg_match('/^[a-zA-Z0-9._-]{3,30}$/', $d['username'] ?? '')) $err[] = 'Username 3-30 karakter (huruf, angka, titik, _ , -).';
    if (strlen($d['password'] ?? '') < 6) $err[] = 'Kata sandi minimal 6 karakter.';
    if (($d['password'] ?? '') !== ($d['konfirmasi'] ?? '')) $err[] = 'Konfirmasi kata sandi tidak sama.';
    if (strlen($d['nip'] ?? '') < 9 || strlen($d['nip'] ?? '') > 25) $err[] = 'NIP 9-25 karakter.';
    if (mb_strlen(trim($d['nama'] ?? '')) < 3) $err[] = 'Nama minimal 3 karakter.';
    if (strlen($d['nomorTelepon'] ?? '') > 16) $err[] = 'Nomor telepon maksimal 16 karakter.';
    return $err;
}

/** Pengajuan cuti baru / perbaikan. */
function validasiCuti(array $d): array
{
    $err = [];
    if ((int)($d['leaveTypeId'] ?? 0) <= 0) $err[] = 'Jenis cuti wajib dipilih.';
    if (empty($d['tanggalMulai'])) $err[] = 'Tanggal mulai wajib diisi.';
    if (empty($d['tanggalSelesai'])) $err[] = 'Tanggal selesai wajib diisi.';
    if (!empty($d['tanggalMulai']) && !empty($d['tanggalSelesai']) && $d['tanggalSelesai'] < $d['tanggalMulai']) {
        $err[] = 'Tanggal selesai tidak boleh sebelum tanggal mulai.';
    }
    if (mb_strlen(trim($d['alasan'] ?? '')) < 5) $err[] = 'Alasan minimal 5 karakter.';
    if (mb_strlen(trim($d['alamatCuti'] ?? '')) < 5) $err[] = 'Alamat selama cuti minimal 5 karakter.';
    $telp = trim($d['nomorTelepon'] ?? '');
    if (strlen($telp) < 9 || strlen($telp) > 16) $err[] = 'Nomor telepon 9-16 karakter.';
    return $err;
}

/** Aksi admin terhadap pengajuan. */
function validasiAksi(string $aksi, string $catatan): array
{
    $valid = ['VERIFIKASI', 'SETUJUI', 'TOLAK', 'MINTA_PERBAIKAN'];
    if (!in_array($aksi, $valid, true)) return ['Aksi tidak valid.'];
    if ($aksi === 'TOLAK' && trim($catatan) === '') return ['Alasan penolakan wajib diisi.'];
    if ($aksi === 'MINTA_PERBAIKAN' && trim($catatan) === '') return ['Catatan perbaikan wajib diisi.'];
    return [];
}

/** Tambah/edit pegawai oleh admin. */
function validasiPegawai(array $d): array
{
    $err = [];
    if (strlen($d['username'] ?? '') < 3) $err[] = 'Username minimal 3 karakter.';
    if (!empty($d['password']) && strlen($d['password']) < 6) $err[] = 'Kata sandi minimal 6 karakter.';
    if (strlen($d['nip'] ?? '') < 9) $err[] = 'NIP minimal 9 karakter.';
    if (mb_strlen(trim($d['nama'] ?? '')) < 3) $err[] = 'Nama minimal 3 karakter.';
    $hak = (int)($d['hakCuti'] ?? 12);
    if ($hak < 0 || $hak > 365) $err[] = 'Hak cuti 0-365 hari.';
    $thn = (int)($d['tahun'] ?? (int)date('Y'));
    if ($thn < 2000 || $thn > 2100) $err[] = 'Tahun tidak valid.';
    return $err;
}

/** Set jatah cuti. */
function validasiJatah(array $d): array
{
    $err = [];
    if ((int)($d['employeeId'] ?? 0) <= 0) $err[] = 'Pegawai wajib dipilih.';
    if ((int)($d['leaveTypeId'] ?? 0) <= 0) $err[] = 'Jenis cuti wajib dipilih.';
    $hak = (int)($d['hakCuti'] ?? -1);
    if ($hak < 0 || $hak > 365) $err[] = 'Hak cuti 0-365 hari.';
    $thn = (int)($d['tahun'] ?? 0);
    if ($thn < 2000 || $thn > 2100) $err[] = 'Tahun tidak valid.';
    return $err;
}

/** Aturan credential baru production; tidak mengubah akun/hashes yang sudah ada. */
function passwordLayakProduction(string $password): bool
{
    return strlen($password) >= 12
        && preg_match('/[A-Z]/', $password) === 1
        && preg_match('/[a-z]/', $password) === 1
        && preg_match('/[0-9]/', $password) === 1
        && preg_match('/[^A-Za-z0-9]/', $password) === 1;
}

/** Ganti password. */
function validasiPassword(string $baru, string $konfirmasi): array
{
    $err = [];
    if (APP_ENV === 'production') {
        if (!passwordLayakProduction($baru)) $err[] = 'Password production minimal 12 karakter dan memuat huruf besar, huruf kecil, angka, serta simbol.';
    } elseif (strlen($baru) < 6) {
        $err[] = 'Kata sandi baru minimal 6 karakter.';
    }
    if ($baru !== $konfirmasi) $err[] = 'Konfirmasi kata sandi tidak sama.';
    return $err;
}
