<?php
/**
 * API Detail pengajuan cuti (?id=).
 * GET    — detail (owner atau admin)
 * PATCH  — admin: aksi VERIFIKASI|SETUJUI|TOLAK|MINTA_PERBAIKAN; pegawai: perbaikan (PERLU_PERBAIKAN -> MENUNGGU)
 * DELETE — batalkan (pemilik, hanya MENUNGGU_VERIFIKASI)
 * Menerima pula POST dengan field _method=PATCH/DELETE (fallback form biasa).
 */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../../src/bootstrap.php';

$user = requireApiUser();
$method = strtoupper(post('_method', '') ?: ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$id = (int)(q('id') ?: post('id'));
if ($id <= 0) jsonError('ID tidak valid.');

// ---------------- GET: detail ----------------
if ($method === 'GET') {
    $data = ambilPengajuan($id);
    if (!$data) jsonError('Pengajuan tidak ditemukan.', 404);
    if (!bolehAksesPengajuan($user, $data)) jsonError('Akses ditolak.', 403);
    json(['data' => pengajuanWithPrivateFileUrls($data)]);
}

// ---------------- PATCH: aksi / perbaikan ----------------
if ($method === 'PATCH') {
    $r = ambilPengajuan($id);
    if (!$r) jsonError('Pengajuan tidak ditemukan.', 404);
    $body = json_decode(file_get_contents('php://input'), true) ?? $_POST;

    // ===== AKSI ADMIN =====
    if ($user['role'] === 'ADMIN') {
        $aksi = strtoupper(trim((string)($body['aksi'] ?? '')));
        $catatan = (string)($body['catatan'] ?? '');
        $alasan = (string)($body['alasan'] ?? '');
        $err = validasiAksi($aksi, $aksi === 'TOLAK' ? $alasan : $catatan);
        if ($err) jsonError($err[0]);

        $statusBaru = $r['status']; $keterangan = ''; $auditAction = ''; $notifTitle = ''; $notifMsg = '';
        if ($aksi === 'VERIFIKASI') {
            if ($r['status'] !== 'MENUNGGU_VERIFIKASI') jsonError('Hanya pengajuan berstatus Menunggu Verifikasi yang dapat diverifikasi.');
            $statusBaru = 'SEDANG_DIVERIFIKASI';
            $keterangan = trim($catatan) !== '' ? trim($catatan) : 'Pengajuan sedang diverifikasi admin';
            $auditAction = 'VERIFIKASI_CUTI';
            $notifTitle = 'Pengajuan Sedang Diverifikasi';
            $notifMsg = "Pengajuan {$r['nomorPengajuan']} sedang diverifikasi oleh admin.";
        } elseif ($aksi === 'SETUJUI') {
            if (!in_array($r['status'], ['MENUNGGU_VERIFIKASI', 'SEDANG_DIVERIFIKASI'], true)) jsonError('Pengajuan ini sudah diproses sebelumnya.');
            $tahun = (int)substr($r['tanggalMulai'], 0, 4);
            $jatah = hitungJatah((int)$r['employeeId'], (int)$r['leaveTypeId'], $tahun);
            if ($jatah['hak'] > 0 && (int)$r['jumlahHari'] > $jatah['sisa']) {
                jsonError("Sisa jatah {$r['jenisNama']} pegawai tinggal {$jatah['sisa']} hari, tidak cukup untuk {$r['jumlahHari']} hari.");
            }
            $statusBaru = 'DISETUJUI';
            $keterangan = trim($catatan) !== '' ? trim($catatan) : 'Pengajuan disetujui';
            $auditAction = 'SETUJUI_CUTI';
            $notifTitle = 'Pengajuan Disetujui';
            $notifMsg = "Pengajuan {$r['nomorPengajuan']} Anda telah disetujui. Surat cuti dapat diunduh.";
        } elseif ($aksi === 'TOLAK') {
            if (!in_array($r['status'], ['MENUNGGU_VERIFIKASI', 'SEDANG_DIVERIFIKASI'], true)) jsonError('Pengajuan ini sudah diproses sebelumnya.');
            $statusBaru = 'DITOLAK';
            $keterangan = trim($alasan);
            $auditAction = 'TOLAK_CUTI';
            $notifTitle = 'Pengajuan Ditolak';
            $notifMsg = "Pengajuan {$r['nomorPengajuan']} ditolak. Alasan: " . trim($alasan);
        } else { // MINTA_PERBAIKAN
            if (!in_array($r['status'], ['MENUNGGU_VERIFIKASI', 'SEDANG_DIVERIFIKASI'], true)) jsonError('Pengajuan ini sudah diproses sebelumnya.');
            $statusBaru = 'PERLU_PERBAIKAN';
            $keterangan = trim($catatan);
            $auditAction = 'MINTA_PERBAIKAN_CUTI';
            $notifTitle = 'Pengajuan Perlu Perbaikan';
            $notifMsg = "Pengajuan {$r['nomorPengajuan']} perlu diperbaiki. Catatan: " . trim($catatan);
        }

        $pdo = pdo();
        $st = $pdo->prepare('UPDATE leave_requests SET status=?, catatanAdmin=?, alasanPenolakan=? WHERE id=?');
        $st->execute([
            $statusBaru,
            $aksi === 'MINTA_PERBAIKAN' ? trim($catatan) : ($aksi === 'SETUJUI' ? (trim($catatan) !== '' ? trim($catatan) : null) : $r['catatanAdmin']),
            $aksi === 'TOLAK' ? trim($alasan) : $r['alasanPenolakan'],
            $id,
        ]);
        tambahRiwayat($id, $statusBaru, $keterangan, (int)$user['id']);
        catatAudit((int)$user['id'], $auditAction, "$auditAction pada {$r['nomorPengajuan']} milik {$r['nama']}");
        $uid = userIdDariEmployee((int)$r['employeeId']);
        if ($uid) buatNotifikasi($uid, $notifTitle, $notifMsg);

        $waDetail = "No: {$r['nomorPengajuan']}\nJenis: {$r['jenisNama']}";
        $telp = $r['telpPegawai'];
        if ($aksi === 'VERIFIKASI') {
            kirimWa($telp, waIntro('🔍 SEDANG DIVERIFIKASI') . "\n$waDetail\nPengajuan Anda sedang diperiksa admin. Tunggu kabar selanjutnya lewat WA ini.");
        } elseif ($aksi === 'SETUJUI') {
            kirimWa($telp, waIntro('🎉 PENGAJUAN DISETUJUI') . "\n$waDetail\n$keterangan\nSurat cuti dapat diunduh di aplikasi e-CUTI.");
        } elseif ($aksi === 'TOLAK') {
            kirimWa($telp, waIntro('❌ PENGAJUAN DITOLAK') . "\n$waDetail\nAlasan: $keterangan");
        } else {
            kirimWa($telp, waIntro('📝 PERLU PERBAIKAN') . "\n$waDetail\nCatatan admin: $keterangan\nSilakan perbaiki pengajuan Anda di aplikasi e-CUTI.");
        }

        $pesan = [
            'SETUJUI' => 'Permohonan cuti berhasil disetujui.',
            'TOLAK' => 'Permohonan cuti ditolak.',
            'MINTA_PERBAIKAN' => 'Permintaan perbaikan telah dikirim ke pegawai.',
            'VERIFIKASI' => 'Pengajuan mulai diverifikasi.',
        ];
        json(['message' => $pesan[$aksi], 'data' => pengajuanWithPrivateFileUrls(ambilPengajuan($id) ?? [])]);
    }

    // ===== PERBAIKAN OLEH PEGAWAI =====
    if (bolehAlurPegawai($user)) {
        if ((int)$r['employeeId'] !== (int)$user['employeeId']) jsonError('Akses ditolak.', 403);
        if ($r['status'] !== 'PERLU_PERBAIKAN') jsonError('Hanya pengajuan berstatus Perlu Perbaikan yang dapat diperbaiki.');
        $p = [
            'leaveTypeId' => (int)($body['leaveTypeId'] ?? $r['leaveTypeId']),
            'tanggalMulai' => (string)($body['tanggalMulai'] ?? $r['tanggalMulai']),
            'tanggalSelesai' => (string)($body['tanggalSelesai'] ?? $r['tanggalSelesai']),
            'alasan' => (string)($body['alasan'] ?? $r['alasan']),
            'alamatCuti' => (string)($body['alamatCuti'] ?? $r['alamatCuti']),
            'nomorTelepon' => (string)($body['nomorTelepon'] ?? $r['nomorTelepon']),
        ];
        $err = validasiCuti($p);
        if ($err) jsonError($err[0]);
        $mulai = substr($p['tanggalMulai'], 0, 10); $selesai = substr($p['tanggalSelesai'], 0, 10);
        if ($selesai < $mulai) jsonError('Tanggal selesai tidak boleh sebelum tanggal mulai.');
        $jumlahHari = hitungJumlahHari($mulai, $selesai);
        $jatah = hitungJatah((int)$r['employeeId'], $p['leaveTypeId'], (int)substr($mulai, 0, 4));
        if ($jatah['hak'] > 0 && $jumlahHari > $jatah['sisa']) {
            jsonError("Jumlah hari ($jumlahHari) melebihi sisa jatah Anda ({$jatah['sisa']} hari).");
        }
        pdo()->prepare('UPDATE leave_requests SET leaveTypeId=?, tanggalMulai=?, tanggalSelesai=?, jumlahHari=?, alasan=?, alamatCuti=?, nomorTelepon=?, status=?, catatanAdmin=NULL WHERE id=?')
            ->execute([$p['leaveTypeId'], $mulai, $selesai, $jumlahHari, trim($p['alasan']), trim($p['alamatCuti']), trim($p['nomorTelepon']), 'MENUNGGU_VERIFIKASI', $id]);
        tambahRiwayat($id, 'MENUNGGU_VERIFIKASI', 'Pegawai memperbaiki pengajuan, dikirim ulang untuk verifikasi', (int)$user['id']);
        foreach (semuaAdminAktif() as $a) {
            buatNotifikasi((int)$a['id'], 'Pengajuan Diperbaiki', "{$r['nama']} memperbaiki pengajuan {$r['nomorPengajuan']}. Mohon verifikasi ulang.");
        }
        $pimId = isset($r['pimpinanId']) && $r['pimpinanId'] !== null ? (int)$r['pimpinanId'] : 0;
        $uidAtasan = null;
        if ($pimId > 0) {
            $stP = pdo()->prepare('SELECT userId FROM pimpinan WHERE id=?');
            $stP->execute([$pimId]);
            $v = $stP->fetchColumn();
            if ($v !== false && $v !== null) {
                $uidAtasan = (int)$v;
                buatNotifikasi($uidAtasan, 'Pengajuan Diperbaiki (Atasan)', "{$r['nama']} memperbaiki pengajuan {$r['nomorPengajuan']}. Mohon periksa ulang dan beri tanda tangan digital.");
            }
        }
        $ketua = pimpinanKetua();
        if ($ketua && ($ketua['userId'] ?? null) !== null && (int)$ketua['userId'] !== $uidAtasan) {
            buatNotifikasi((int)$ketua['userId'], 'Pengajuan Diperbaiki (Ketua)', "{$r['nama']} memperbaiki pengajuan {$r['nomorPengajuan']}. Mohon periksa ulang.");
        }
        kirimWaAdmin(waIntro('🔄 PENGAJUAN DIPERBAIKI')
            . "\nNo: {$r['nomorPengajuan']}\nPegawai: {$r['nama']}\nPerbaikan telah dikirim ulang. Mohon verifikasi ulang di aplikasi e-CUTI.");
        json(['message' => 'Pengajuan berhasil diperbaiki dan dikirim ulang.', 'data' => pengajuanWithPrivateFileUrls(ambilPengajuan($id) ?? [])]);
    }

    jsonError('Akses ditolak.', 403);
}

// ---------------- DELETE: batalkan ----------------
if ($method === 'DELETE') {
    $st = pdo()->prepare('SELECT * FROM leave_requests WHERE id=?');
    $st->execute([$id]);
    $existing = $st->fetch();
    if (!$existing) jsonError('Pengajuan tidak ditemukan.', 404);
    if (bolehAlurPegawai($user) && (int)$existing['employeeId'] !== (int)$user['employeeId']) jsonError('Akses ditolak.', 403);
    if ($existing['status'] !== 'MENUNGGU_VERIFIKASI') jsonError('Hanya pengajuan yang belum diverifikasi yang dapat dibatalkan.');
    $privatePaths = privateFilePathsForRequest($id);
    $delete = pdo()->prepare('DELETE FROM leave_requests WHERE id=?');
    $delete->execute([$id]);
    if ($delete->rowCount() !== 1) jsonError('Pengajuan tidak ditemukan.', 404);
    deletePrivateStoredFiles($privatePaths);
    json(['message' => 'Pengajuan berhasil dibatalkan.']);
}

jsonError('Metode tidak didukung.', 405);
