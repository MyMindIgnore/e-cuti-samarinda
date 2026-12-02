<?php
/** Logika bisnis cuti (port dari lib/leave.ts + API cuti). */

declare(strict_types=1);

namespace App;

use PDO;

/** Hitung jatah: hak, terpakai (DISETUJUI), sedangDiajukan (diproses), sisa. */
function hitungJatah(int $employeeId, int $leaveTypeId, int $tahun): array
{
    $pdo = pdo();
    $st = $pdo->prepare('SELECT hakCuti FROM leave_entitlements WHERE employeeId=? AND leaveTypeId=? AND tahun=?');
    $st->execute([$employeeId, $leaveTypeId, $tahun]);
    $hak = (int)($st->fetchColumn() ?: 0);

    $awal = "$tahun-01-01";
    $akhir = ($tahun + 1) . '-01-01';

    $st = $pdo->prepare("SELECT COALESCE(SUM(jumlahHari),0) FROM leave_requests
                         WHERE employeeId=? AND leaveTypeId=? AND status='DISETUJUI'
                           AND tanggalMulai>=? AND tanggalMulai<?");
    $st->execute([$employeeId, $leaveTypeId, $awal, $akhir]);
    $terpakai = (int)$st->fetchColumn();

    $in = "'" . implode("','", STATUS_DIPROSES) . "'";
    $st = $pdo->prepare("SELECT COALESCE(SUM(jumlahHari),0) FROM leave_requests
                         WHERE employeeId=? AND leaveTypeId=? AND status IN ($in)
                           AND tanggalMulai>=? AND tanggalMulai<?");
    $st->execute([$employeeId, $leaveTypeId, $awal, $akhir]);
    $diajukan = (int)$st->fetchColumn();

    return [
        'hak' => $hak,
        'terpakai' => $terpakai,
        'sedangDiajukan' => $diajukan,
        'sisa' => max(0, $hak - $terpakai),
    ];
}

/** Ringkasan jatah semua jenis aktif untuk satu pegawai + tahun. */
function ringkasanJatahPegawai(int $employeeId, int $tahun): array
{
    $pdo = pdo();
    $types = $pdo->query('SELECT * FROM leave_types WHERE aktif=1 ORDER BY id ASC')->fetchAll();
    $out = [];
    foreach ($types as $t) {
        $j = hitungJatah($employeeId, (int)$t['id'], $tahun);
        $out[] = array_merge([
            'leaveTypeId' => (int)$t['id'],
            'nama' => $t['nama'],
            'deskripsi' => $t['deskripsi'],
            'membutuhkanDokumen' => (bool)$t['membutuhkanDokumen'],
        ], $j);
    }
    return $out;
}

/**
 * Nomor pengajuan CUTI-YYYY-XXXXX (urutan = jumlah existing + 1).
 * Dipanggil di dalam transaksi; unique constraint menjaga race.
 */
function generateNomorPengajuan(?string &$rollback = null): string
{
    $tahun = date('Y');
    $pdo = pdo();
    $st = $pdo->prepare('SELECT COUNT(*) FROM leave_requests WHERE nomorPengajuan LIKE ?');
    $st->execute(["CUTI-$tahun-%"]);
    $nomor = str_pad((string)(((int)$st->fetchColumn()) + 1), 5, '0', STR_PAD_LEFT);
    return "CUTI-$tahun-$nomor";
}

/** Buat notifikasi dalam aplikasi. */
function buatNotifikasi(int $userId, string $title, string $message): void
{
    pdo()->prepare('INSERT INTO notifications (userId, title, message, isRead) VALUES (?, ?, ?, 0)')
        ->execute([$userId, $title, $message]);
}

/** Catat audit log. */
function catatAudit(int $userId, string $action, string $description): void
{
    pdo()->prepare('INSERT INTO audit_logs (userId, action, description) VALUES (?, ?, ?)')
        ->execute([$userId, $action, $description]);
}

/** Tambah riwayat status pengajuan. */
function tambahRiwayat(int $leaveRequestId, string $status, ?string $keterangan = null, ?int $userId = null): void
{
    pdo()->prepare('INSERT INTO leave_status_histories (leaveRequestId, status, keterangan, userId) VALUES (?, ?, ?, ?)')
        ->execute([$leaveRequestId, $status, $keterangan, $userId]);
}

/** Ambil userId dari employeeId. */
function userIdDariEmployee(int $employeeId): ?int
{
    $st = pdo()->prepare('SELECT userId FROM employees WHERE id=?');
    $st->execute([$employeeId]);
    $v = $st->fetchColumn();
    return $v === false ? null : (int)$v;
}

/** Semua admin aktif (untuk notifikasi/WA massal). */
function semuaAdminAktif(): array
{
    return pdo()->query("SELECT * FROM users WHERE role='ADMIN' AND status=1")->fetchAll();
}

/** Password default akun pimpinan baru. */
const PIMPINAN_PASSWORD_DEFAULT = 'pimpinan123';

/** Slug username dari kata pertama nama pimpinan, mis. "Rukayah" -> "rukayah". */
function slugUsernamePimpinan(string $nama): string
{
    $kata = preg_split('/\s+/', trim($nama));
    $depan = $kata[0] ?? '';
    // Transliterasi huruf beraksen ke ASCII lalu ambil alnum saja.
    $ascii = strtolower(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $depan) ?: $depan);
    return preg_replace('/[^a-z0-9]/', '', $ascii) ?? '';
}

/** Apakah baris pimpinan ini adalah Ketua (berdasarkan jabatan). */
function pimpinanAdalahKetua(?array $pim): bool
{
    if (!$pim) return false;
    return strtolower(trim((string)($pim['jabatan'] ?? ''))) === 'ketua';
}

/** Ambil baris pimpinan yang menjabat Ketua (urutan terkecil bila ganda). */
function pimpinanKetua(): ?array
{
    $rows = pdo()->query('SELECT * FROM pimpinan ORDER BY urutan ASC, id ASC')->fetchAll();
    foreach ($rows as $p) {
        if (pimpinanAdalahKetua($p)) return $p;
    }
    return null;
}

/** Apakah baris pimpinan ini adalah Sekretaris (berdasarkan jabatan). */
function pimpinanAdalahSekretaris(?array $pim): bool
{
    if (!$pim) return false;
    return strtolower(trim((string)($pim['jabatan'] ?? ''))) === 'sekretaris';
}

/** Apakah baris pimpinan ini adalah Panitera (berdasarkan jabatan). */
function pimpinanAdalahPanitera(?array $pim): bool
{
    if (!$pim) return false;
    return strtolower(trim((string)($pim['jabatan'] ?? ''))) === 'panitera';
}

/** Ambil baris pimpinan yang menjabat Sekretaris (urutan terkecil bila ganda). */
function pimpinanSekretaris(): ?array
{
    $rows = pdo()->query('SELECT * FROM pimpinan WHERE aktif=1 ORDER BY urutan ASC, id ASC')->fetchAll();
    foreach ($rows as $p) {
        if (trim((string)($p['nama'] ?? '')) === '') continue;
        if (pimpinanAdalahSekretaris($p)) return $p;
    }
    return null;
}

/**
 * Tentukan mode atasan yang diizinkan untuk pengaju cuti.
 * - 'sekretaris': Kasubbag (mis. Janainah, Abd. Azis, Ruslina) hanya boleh ke Sekretaris.
 * - 'ketua': Sekretaris tetap ke Ketua.
 * - 'panitera-sekretaris': PEJABAT selain Kasubbag (mis. Panitera Muda) boleh ke Panitera atau Sekretaris.
 * - 'semua': pegawai biasa bebas memilih.
 */
function modeAtasanUntukPengaju(array $user, mixed $pegawai = null): string
{
    $pegawai = is_array($pegawai) ? $pegawai : null;
    $jab = strtolower(trim((string)($pegawai['jabatan'] ?? '')));
    if ($jab === '' && !empty($user['pimpinanId'])) {
        try {
            $st = pdo()->prepare('SELECT jabatan FROM pimpinan WHERE id=?');
            $st->execute([(int)$user['pimpinanId']]);
            $jab = strtolower(trim((string)($st->fetchColumn() ?: '')));
        } catch (\Throwable) {
            $jab = '';
        }
    }
    if (str_contains($jab, 'sekretaris')) return 'ketua';
    if (str_contains($jab, 'kasubbag')) return 'sekretaris';
    if (($user['role'] ?? '') === 'PEJABAT') return 'panitera-sekretaris';
    return 'semua';
}

/** Ambil satu pimpinan berikut akun user-nya (bila ada). */
function ambilPimpinan(int $id): ?array
{
    $st = pdo()->prepare('SELECT p.*, u.username, u.status AS userStatus FROM pimpinan p LEFT JOIN users u ON u.id=p.userId WHERE p.id=?');
    $st->execute([$id]);
    $r = $st->fetch();
    return $r === false ? null : $r;
}

/** Cek kolom tersedia (aman bila migrasi belum dijalankan). */
function kolomAda(string $tabel, string $kolom): bool
{
    try {
        return (bool)pdo()->query('SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA=current_database() AND TABLE_NAME=' . pdo()->quote($tabel) . ' AND COLUMN_NAME=' . pdo()->quote($kolom))->fetchColumn();
    } catch (\Throwable) {
        return false;
    }
}

/** Cek tabel signatures tersedia (aman bila migrasi belum dijalankan). */
function tabelSignaturesAda(): bool
{
    static $ada = null;
    if ($ada === null) {
        try {
            $ada = (bool)pdo()->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES
                WHERE TABLE_SCHEMA=current_database() AND TABLE_NAME='signatures'")->fetchColumn();
        } catch (\Throwable) {
            $ada = false;
        }
    }
    return $ada;
}

/** Daftar tanda tangan sebuah pengajuan, diindeks peran ('ATASAN'/'KETUA'/'PEGAWAI'). */
function ambilSignatures(int $leaveRequestId): array
{
    if (!tabelSignaturesAda()) return [];
    $st = pdo()->prepare('SELECT s.*, COALESCE(p.nama, \'\') AS pimpinanNama, COALESCE(p.jabatan, \'\') AS pimpinanJabatan
                          FROM signatures s LEFT JOIN pimpinan p ON p.id=s.pimpinanId
                          WHERE s.leaveRequestId=? ORDER BY s.id ASC');
    $st->execute([$leaveRequestId]);
    $out = [];
    foreach ($st->fetchAll() as $row) $out[$row['peran']] = $row;
    return $out;
}

/**
 * Validasi biner PNG tanda tangan (maks 2 MB, min 10x10 px).
 * Kembalikan null bila valid, atau pesan error bila tidak.
 */
function validasiGambarTtd(string $bin): ?string
{
    if (strlen($bin) < 100) return 'Gambar tanda tangan tidak valid.';
    if (strlen($bin) > 2 * 1024 * 1024) return 'Gambar tanda tangan terlalu besar (maks 2 MB).';
    if (substr($bin, 0, 8) !== "\x89PNG\r\n\x1a\n") return 'Gambar tanda tangan harus berformat PNG.';
    $info = @getimagesizefromstring($bin);
    if ($info === false || ($info[0] ?? 0) < 10 || ($info[1] ?? 0) < 10) return 'Gambar tanda tangan tidak valid.';
    return null;
}

/** Root penyimpanan privat; harus berada di luar public/. */
function privateStorageRoot(): string
{
    $configured = PRIVATE_STORAGE_DIR;
    $root = is_string($configured) && trim($configured) !== ''
        ? trim($configured)
        : dirname(__DIR__) . DIRECTORY_SEPARATOR . '.runtime' . DIRECTORY_SEPARATOR . 'private-files';
    $root = rtrim($root, DIRECTORY_SEPARATOR . '/\\');
    if ($root === '') throw new \RuntimeException('PRIVATE_STORAGE_DIR tidak valid.');
    if (!is_dir($root) && !@mkdir($root, 0700, true) && !is_dir($root)) throw new \RuntimeException('Gagal menyiapkan penyimpanan privat.');
    @chmod($root, 0700);
    $realRoot = realpath($root);
    $publicRoot = realpath(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'public');
    $documentRoot = realpath((string)($_SERVER['DOCUMENT_ROOT'] ?? ''));
    if ($realRoot === false) throw new \RuntimeException('Penyimpanan privat tidak dapat diakses.');
    if ($publicRoot !== false && str_starts_with(strtolower($realRoot . DIRECTORY_SEPARATOR), strtolower(rtrim($publicRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR))) {
        throw new \RuntimeException('PRIVATE_STORAGE_DIR harus di luar public/.');
    }
    if ($documentRoot !== false && str_starts_with(strtolower($realRoot . DIRECTORY_SEPARATOR), strtolower(rtrim($documentRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR))) {
        throw new \RuntimeException('PRIVATE_STORAGE_DIR harus berada di luar document root.');
    }
    return $realRoot;
}

/** Pastikan bucket penyimpanan adalah salah satu direktori yang diizinkan. */
function privateStorageDirectory(string $bucket): string
{
    if (!in_array($bucket, ['documents', 'signatures'], true)) throw new \InvalidArgumentException('Jenis file tidak valid.');
    $dir = privateStorageRoot() . DIRECTORY_SEPARATOR . $bucket;
    if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) throw new \RuntimeException('Gagal menyiapkan penyimpanan privat.');
    @chmod($dir, 0700);
    return $dir;
}

/** Resolve path DB private://bucket/file tanpa mengizinkan traversal path. */
function privateStoredFilePath(string $storedPath): ?string
{
    if (!preg_match('#^private://(documents|signatures)/([A-Za-z0-9][A-Za-z0-9_.-]{0,127})$#D', $storedPath, $m) || str_contains($m[2], '..')) return null;
    $base = realpath(privateStorageDirectory($m[1]));
    if ($base === false) return null;
    $candidate = realpath($base . DIRECTORY_SEPARATOR . $m[2]);
    if ($candidate === false || !is_file($candidate)) return null;
    if (!str_starts_with(strtolower($candidate), strtolower(rtrim($base, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR))) return null;
    return $candidate;
}

/** URL endpoint yang mengirim file hanya kepada user terotorisasi. */
function privateFileUrl(int $requestId, string $kind, string $fileId): string
{
    if ($requestId <= 0 || !in_array($kind, ['signature', 'document'], true)) return '#';
    $query = ['requestId' => $requestId, 'type' => $kind];
    if ($kind === 'signature') $query['peran'] = $fileId;
    else $query['documentId'] = (int)$fileId;
    return '/api/file.php?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
}

/** Ganti path internal di data API menjadi endpoint yang tetap memeriksa sesi dan akses. */
function bolehAksesPengajuan(array $user, array $request): bool
{
    if (($user['role'] ?? '') === 'ADMIN') return true;
    if (bolehAlurPegawai($user) && !empty($user['employeeId']) && (int)$request['employeeId'] === (int)$user['employeeId']) return true;
    if (in_array($user['role'] ?? '', ['PIMPINAN', 'PEJABAT'], true) && !empty($user['pimpinanId'])) {
        $pim = ambilPimpinan((int)$user['pimpinanId']);
        return pimpinanAdalahKetua($pim) || (int)($request['pimpinanId'] ?? 0) === (int)$user['pimpinanId'];
    }
    return false;
}

function pengajuanWithPrivateFileUrls(array $request): array
{
    $rid = (int)($request['id'] ?? 0);
    foreach (($request['documents'] ?? []) as $i => $doc) {
        $request['documents'][$i]['filePath'] = privateFileUrl($rid, 'document', (string)($doc['id'] ?? '0'));
    }
    foreach (($request['signatures'] ?? []) as $role => $sig) {
        $request['signatures'][$role]['imagePath'] = privateFileUrl($rid, 'signature', (string)($sig['peran'] ?? $role));
    }
    return $request;
}

/** Dapatkan hanya path yang tercatat untuk satu permohonan, sebelum record dihapus. */
function privateFilePathsForRequest(int $requestId): array
{
    $st = pdo()->prepare('SELECT filePath AS path FROM leave_documents WHERE leaveRequestId=? UNION ALL SELECT imagePath AS path FROM signatures WHERE leaveRequestId=?');
    $st->execute([$requestId, $requestId]);
    return array_values(array_filter(array_map('strval', $st->fetchAll(\PDO::FETCH_COLUMN))));
}

/** Hapus hanya file private:// yang telah lolos validasi bucket, basename, dan realpath. */
function deletePrivateStoredFiles(array $paths): int
{
    $deleted = 0;
    foreach ($paths as $storedPath) {
        if (!is_string($storedPath)) continue;
        $real = privateStoredFilePath($storedPath);
        if ($real !== null && @unlink($real)) $deleted++;
    }
    return $deleted;
}

/** Simpan biner PNG tanda tangan di penyimpanan privat. */
function simpanGambarTtd(string $bin, string $namaFile): string
{
    $dir = privateStorageDirectory('signatures');
    if (!is_dir($dir)) throw new \RuntimeException('Gagal menyiapkan folder penyimpanan.');
    $rel = 'private://signatures/' . $namaFile;
    if (!preg_match('/^ttd_[0-9]+_(pegawai|atasan|ketua)\.png$/iD', $namaFile)) throw new \InvalidArgumentException('Nama file tanda tangan tidak valid.');
    $dest = $dir . DIRECTORY_SEPARATOR . $namaFile;
    if (file_put_contents($dest, $bin, LOCK_EX) === false) {
        throw new \RuntimeException('Gagal menyimpan gambar tanda tangan.');
    }
    @chmod($dest, 0600);
    return $rel;
}

/** Ambil satu pengajuan lengkap (employee + leave type + dokumen + riwayat). */
function ambilPengajuan(int $id): ?array
{
    $pdo = pdo();
    $st = $pdo->prepare('SELECT r.*, e.nama, e.nip, e.pangkat, e.golongan, e.jabatan, e.unitKerja,
                                e.nomorTelepon AS telpPegawai, t.nama AS jenisNama
                         FROM leave_requests r
                         JOIN employees e ON e.id=r.employeeId
                         JOIN leave_types t ON t.id=r.leaveTypeId
                         WHERE r.id=?');
    $st->execute([$id]);
    $r = $st->fetch();
    if (!$r) return null;
    $st = $pdo->prepare('SELECT * FROM leave_documents WHERE leaveRequestId=? ORDER BY id ASC');
    $st->execute([$id]);
    $r['documents'] = $st->fetchAll();
    $st = $pdo->prepare('SELECT * FROM leave_status_histories WHERE leaveRequestId=? ORDER BY createdAt ASC, id ASC');
    $st->execute([$id]);
    $r['histories'] = $st->fetchAll();
    $r['signatures'] = ambilSignatures($id);
    return $r;
}

/**
 * Cek tabrakan periode dengan pengajuan lain (diproses + disetujui).
 * Mengembalikan nomor pengajuan yang bertabrakan, atau null.
 */
function cekTabrakan(int $employeeId, string $mulai, string $selesai, ?int $kecualiId = null): ?string
{
    $in = "'" . implode("','", array_merge(STATUS_DIPROSES, ['DISETUJUI'])) . "'";
    $sql = "SELECT nomorPengajuan FROM leave_requests
            WHERE employeeId=? AND status IN ($in)
              AND tanggalMulai<=? AND tanggalSelesai>=?"
        . ($kecualiId ? ' AND id<>?' : '') . ' LIMIT 1';
    $params = [$employeeId, $selesai, $mulai];
    if ($kecualiId) $params[] = $kecualiId;
    $st = pdo()->prepare($sql);
    $st->execute($params);
    $v = $st->fetchColumn();
    return $v === false ? null : (string)$v;
}

/** Simpan file upload dokumen; mengembalikan baris dokumen atau error. */
function simpanDokumen(array $file, string $uploadBase): array|string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return 'Gagal mengunggah berkas.';
    }
    $orig = (string)($file['name'] ?? 'berkas');
    $size = (int)($file['size'] ?? 0);
    if ($size > MAX_FILE_SIZE) return "File \"$orig\" melebihi batas 5 MB.";
    $mime = (string)@mime_content_type($file['tmp_name']);
    if (!in_array($mime, ALLOWED_FILE_TYPES, true)) return "File \"$orig\" harus berformat PDF/JPG/PNG.";
    $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_FILE_EXT, true)) return "File \"$orig\" harus berformat PDF/JPG/PNG.";

    if (!is_dir($uploadBase) && !mkdir($uploadBase, 0700, true) && !is_dir($uploadBase)) return "File \"$orig\" gagal disimpan.";
    $safe = time() . '-' . bin2hex(random_bytes(12)) . '.' . $ext;
    $dest = rtrim($uploadBase, '/\\') . DIRECTORY_SEPARATOR . $safe;
    if (!move_uploaded_file($file['tmp_name'], $dest)) return "File \"$orig\" gagal disimpan.";
    @chmod($dest, 0600);
    return [
        'namaFile' => $orig,
        'filePath' => 'private://documents/' . $safe,
        'tipeFile' => $mime,
        'ukuran'   => $size,
    ];
}
