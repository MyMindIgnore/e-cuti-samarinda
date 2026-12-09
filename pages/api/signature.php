<?php
/**
 * API tanda tangan digital pimpinan.
 * GET  (?id=) — daftar TTD sebuah pengajuan (pemilik, admin, atau pimpinan terkait)
 * POST         — simpan TTD (pimpinan saja; body JSON {leaveRequestId, image: dataURL PNG})
 * Peran otomatis: Ketua -> KETUA, selainnya -> ATASAN (hanya bila pengajuan memilihnya).
 */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../../src/bootstrap.php';

$user = requireApiUser();
$method = strtoupper(post('_method', '') ?: ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

if (!tabelSignaturesAda()) jsonError('Fitur tanda tangan belum tersedia (migrasi database belum dijalankan).', 503);

// ---------------- GET: daftar TTD pengajuan ----------------
if ($method === 'GET') {
    $id = (int)q('id');
    if ($id <= 0) jsonError('ID tidak valid.');
    $r = ambilPengajuan($id);
    if (!$r) jsonError('Pengajuan tidak ditemukan.', 404);
    if (!bolehAksesPengajuan($user, $r)) jsonError('Akses ditolak.', 403);
    json(['data' => array_values(pengajuanWithPrivateFileUrls($r)['signatures'])]);
}

// ---------------- POST: simpan TTD ----------------
if ($method === 'POST') {
    if (!in_array($user['role'], ['PIMPINAN', 'PEJABAT'], true) || empty($user['pimpinanId'])) jsonError('Akses ditolak. Hanya pimpinan atau pejabat.', 403);

    $body = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $rid = (int)($body['leaveRequestId'] ?? $body['id'] ?? 0);
    $img = trim((string)($body['image'] ?? ''));
    if ($rid <= 0) jsonError('ID pengajuan tidak valid.');
    if ($img === '') jsonError('Gambar tanda tangan kosong. Silakan tanda tangani pada kotak yang tersedia.');

    $r = ambilPengajuan($rid);
    if (!$r) jsonError('Pengajuan tidak ditemukan.', 404);
    if (($r['status'] ?? '') === 'DITOLAK') jsonError('Pengajuan sudah ditolak, tidak dapat ditandatangani.');

    $pim = ambilPimpinan((int)$user['pimpinanId']);
    if (!$pim || !(int)($pim['aktif'] ?? 1)) jsonError('Akun pimpinan tidak aktif.', 403);
    $isKetua = pimpinanAdalahKetua($pim);
    $peran = $isKetua ? 'KETUA' : 'ATASAN';
    if (!$isKetua && (int)($r['pimpinanId'] ?? 0) !== (int)$user['pimpinanId']) {
        jsonError('Pengajuan ini tidak menunjuk Anda sebagai atasan langsung.', 403);
    }

    // Validasi data URL PNG
    if (!preg_match('#^data:image/png;base64,([A-Za-z0-9+/=\r\n]+)$#', $img, $m)) {
        jsonError('Format gambar tanda tangan tidak valid (harus PNG).');
    }
    $bin = base64_decode($m[1], true);
    $errTtd = is_string($bin) ? validasiGambarTtd($bin) : 'Gambar tanda tangan tidak valid.';
    if ($errTtd) jsonError($errTtd);

    try {
        $rel = simpanGambarTtd($bin, 'ttd_' . $rid . '_' . strtolower($peran) . '.png');
    } catch (\Throwable) {
        jsonError('Gagal menyimpan gambar tanda tangan.');
    }

    $pdo = pdo();
    $st = $pdo->prepare('INSERT INTO signatures (leaveRequestId, pimpinanId, peran, imagePath)
                         VALUES (?, ?, ?, ?)
                         ON DUPLICATE KEY UPDATE pimpinanId=VALUES(pimpinanId), imagePath=VALUES(imagePath), createdAt=CURRENT_TIMESTAMP');
    $st->execute([$rid, (int)$user['pimpinanId'], $peran, $rel]);

    $label = $isKetua ? 'Ketua' : 'Atasan Langsung';
    tambahRiwayat($rid, (string)$r['status'], "Tanda tangan digital $label oleh {$pim['nama']}", (int)$user['id']);
    catatAudit((int)$user['id'], 'TTD_' . $peran, "Tanda tangan digital $label pada {$r['nomorPengajuan']} milik {$r['nama']}");
    $uid = userIdDariEmployee((int)$r['employeeId']);
    if ($uid) {
        buatNotifikasi($uid, "Ditandatangani $label",
            "Pengajuan {$r['nomorPengajuan']} telah ditandatangani oleh $label ({$pim['nama']}).");
    }

    json(['message' => "Tanda tangan $label berhasil disimpan. Tanda tangan akan tercetak otomatis di Formulir Cuti (Word).",
          'data' => array_values(pengajuanWithPrivateFileUrls(ambilPengajuan($rid) ?? [])['signatures'])]);
}

jsonError('Metode tidak didukung.', 405);
