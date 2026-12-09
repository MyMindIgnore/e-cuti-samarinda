<?php
/**
 * API Pengajuan cuti.
 * GET  — daftar (pegawai: milik sendiri; admin: semua + filter tahun/status/jenis/q/employeeId, page/limit)
 * POST — ajukan cuti baru (pegawai; JSON atau multipart dengan file "dokumen")
 */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../../src/bootstrap.php';

$user = requireApiUser();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// ---------------- GET: daftar ----------------
if ($method === 'GET') {
    $tahun = q('tahun'); $status = q('status'); $jenis = q('jenis');
    $qq = q('q'); $employeeId = q('employeeId');
    $page = max(1, (int)(q('page', '1')));
    $limit = min(100, max(1, (int)(q('limit', '20'))));

    $where = []; $params = [];
    if (bolehAlurPegawai($user)) {
        if (!$user['employeeId']) json(['data' => [], 'total' => 0]);
        $where[] = 'r.employeeId=?';
        $params[] = $user['employeeId'];
    } else {
        if ($employeeId !== '') { $where[] = 'r.employeeId=?'; $params[] = (int)$employeeId; }
        if ($qq !== '') {
            $where[] = '(r.nomorPengajuan LIKE ? OR e.nama LIKE ? OR e.nip LIKE ?)';
            $params[] = "%$qq%"; $params[] = "%$qq%"; $params[] = "%$qq%";
        }
    }
    if ($tahun !== '') { $where[] = 'r.tanggalMulai>=? AND r.tanggalMulai<?'; $params[] = "$tahun-01-01"; $params[] = ((int)$tahun + 1) . '-01-01'; }
    if ($status !== '') { $where[] = 'r.status=?'; $params[] = $status; }
    if ($jenis !== '') { $where[] = 'r.leaveTypeId=?'; $params[] = (int)$jenis; }

    $w = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
    $base = "FROM leave_requests r JOIN employees e ON e.id=r.employeeId JOIN leave_types t ON t.id=r.leaveTypeId $w";
    $st = pdo()->prepare("SELECT COUNT(*) $base");
    $st->execute($params);
    $total = (int)$st->fetchColumn();

    $st = pdo()->prepare("SELECT r.*, e.id AS empId, e.nama AS empNama, e.nip AS empNip, e.jabatan AS empJabatan, e.unitKerja AS empUnit,
                                 t.id AS typeId, t.nama AS typeNama
                          $base ORDER BY r.createdAt DESC LIMIT ? OFFSET ?");
    $params[] = $limit; $params[] = ($page - 1) * $limit;
    $st->execute($params);
    $rows = $st->fetchAll();
    $data = [];
    foreach ($rows as $r) {
        $d = $r;
        $d['employee'] = ['id' => (int)$r['empId'], 'nama' => $r['empNama'], 'nip' => $r['empNip'], 'jabatan' => $r['empJabatan'], 'unitKerja' => $r['empUnit']];
        $d['leaveType'] = ['id' => (int)$r['typeId'], 'nama' => $r['typeNama']];
        $st2 = pdo()->prepare('SELECT id, namaFile, ukuran, tipeFile FROM leave_documents WHERE leaveRequestId=? ORDER BY id ASC');
        $st2->execute([(int)$r['id']]);
        $d['documents'] = $st2->fetchAll();
        $data[] = $d;
    }
    json(['data' => $data, 'total' => $total, 'page' => $page, 'limit' => $limit]);
}

// ---------------- POST: ajukan ----------------
if ($method === 'POST') {
    if (!bolehAlurPegawai($user) || !$user['employeeId']) jsonError('Hanya pegawai, pejabat, atau sekretaris yang dapat mengajukan cuti.', 403);

    $ct = $_SERVER['CONTENT_TYPE'] ?? '';
    if (str_contains($ct, 'multipart/form-data')) {
        $body = [
            'leaveTypeId' => post('leaveTypeId'), 'tanggalMulai' => post('tanggalMulai'),
            'tanggalSelesai' => post('tanggalSelesai'), 'alasan' => post('alasan'),
            'alamatCuti' => post('alamatCuti'), 'nomorTelepon' => post('nomorTelepon'),
            'pimpinanId' => post('pimpinanId'), 'ttdPegawai' => post('ttdPegawai'),
        ];
        $files = [];
        if (!empty($_FILES['dokumen'])) {
            $f = $_FILES['dokumen'];
            if (is_array($f['name'])) {
                foreach ($f['name'] as $i => $nm) {
                    if ((int)$f['error'][$i] === UPLOAD_ERR_OK && (int)$f['size'][$i] > 0) {
                        $files[] = ['name' => $nm, 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
                    }
                }
            } elseif ((int)$f['error'] === UPLOAD_ERR_OK && (int)$f['size'] > 0) {
                $files[] = $f;
            }
        }
    } else {
        $raw = json_decode(file_get_contents('php://input'), true) ?? [];
        $body = is_array($raw) ? $raw : [];
        $files = [];
    }

    $err = validasiCuti([
        'leaveTypeId' => $body['leaveTypeId'] ?? '', 'tanggalMulai' => $body['tanggalMulai'] ?? '',
        'tanggalSelesai' => $body['tanggalSelesai'] ?? '', 'alasan' => $body['alasan'] ?? '',
        'alamatCuti' => $body['alamatCuti'] ?? '', 'nomorTelepon' => $body['nomorTelepon'] ?? '',
    ]);
    if ($err) jsonError($err[0]);

    $leaveTypeId = (int)$body['leaveTypeId'];
    $mulai = $body['tanggalMulai']; $selesai = $body['tanggalSelesai'];
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $mulai) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $selesai)) jsonError('Format tanggal tidak valid.');
    if ($selesai < $mulai) jsonError('Tanggal selesai tidak boleh sebelum tanggal mulai.');

    $jumlahHari = hitungJumlahHari($mulai, $selesai);
    $tahun = (int)substr($mulai, 0, 4);

    $st = pdo()->prepare('SELECT * FROM leave_types WHERE id=?');
    $st->execute([$leaveTypeId]);
    $jenis = $st->fetch();
    if (!$jenis || !(int)$jenis['aktif']) jsonError('Jenis cuti tidak valid.');

    $pimpinanId = (int)($body['pimpinanId'] ?? 0);
    $st = pdo()->prepare('SELECT id, nama, nip, jabatan, userId FROM pimpinan WHERE id=? AND aktif=1');
    $st->execute([$pimpinanId]);
    $pim = $st->fetch();
    if ($pimpinanId <= 0 || !$pim) jsonError('Pimpinan / atasan langsung wajib dipilih.');
    // Batas hirarki: Kasubbag wajib ke Sekretaris; Sekretaris wajib ke Ketua;
    // PEJABAT selain Kasubbag wajib ke Panitera atau Sekretaris.
    $stPeg = pdo()->prepare('SELECT jabatan FROM employees WHERE id=?');
    $stPeg->execute([(int)$user['employeeId']]);
    $modeAtasan = modeAtasanUntukPengaju($user, ['jabatan' => (string)($stPeg->fetchColumn() ?: '')]);
    if ($modeAtasan === 'sekretaris' && !pimpinanAdalahSekretaris($pim)) {
        jsonError('Untuk Kasubbag, atasan langsung wajib Sekretaris.');
    }
    if ($modeAtasan === 'ketua' && !pimpinanAdalahKetua($pim)) {
        jsonError('Atasan langsung wajib Ketua.');
    }
    if ($modeAtasan === 'panitera-sekretaris' && !pimpinanAdalahPanitera($pim) && !pimpinanAdalahSekretaris($pim)) {
        jsonError('Atasan langsung wajib Panitera atau Sekretaris.');
    }
    $atasanNama = (string)$pim['nama'];
    $atasanNip = $pim['nip'] !== null && $pim['nip'] !== '' ? (string)$pim['nip'] : null;
    $atasanJabatan = $pim['jabatan'] !== null && $pim['jabatan'] !== '' ? (string)$pim['jabatan'] : null;

    // TTD pemohon (opsional): data URL PNG dari kanvas/upload di form
    $binTtdPegawai = null;
    $ttdPegawaiRaw = trim((string)($body['ttdPegawai'] ?? ''));
    if ($ttdPegawaiRaw !== '') {
        if (!preg_match('#^data:image/png;base64,([A-Za-z0-9+/=\r\n]+)$#', $ttdPegawaiRaw, $mTtd)) {
            jsonError('Format tanda tangan pemohon tidak valid (harus PNG).');
        }
        $binTtdPegawai = base64_decode($mTtd[1], true);
        $errTtd = is_string($binTtdPegawai) ? validasiGambarTtd($binTtdPegawai) : 'Gambar tanda tangan pemohon tidak valid.';
        if ($errTtd) jsonError($errTtd);
    }
    if ((int)$jenis['membutuhkanDokumen'] && count($files) === 0) {
        jsonError("Jenis cuti \"{$jenis['nama']}\" wajib melampirkan dokumen pendukung.");
    }

    $jatah = hitungJatah((int)$user['employeeId'], $leaveTypeId, $tahun);
    if ($jatah['hak'] > 0 && $jumlahHari > $jatah['sisa']) {
        jsonError("Jumlah hari ($jumlahHari) melebihi sisa jatah {$jenis['nama']} Anda ({$jatah['sisa']} hari).");
    }

    if ($tabrak = cekTabrakan((int)$user['employeeId'], $mulai, $selesai)) {
        jsonError("Periode cuti bertabrakan dengan pengajuan $tabrak.");
    }

    // Simpan file
    $savedDocs = [];
    foreach ($files as $f) {
        $r = simpanDokumen($f, privateStorageDirectory('documents'));
        if (is_string($r)) jsonError($r);
        $savedDocs[] = $r;
    }

    try {
        $pdo = pdo();
        $pdo->beginTransaction();
        $nomor = generateNomorPengajuan();
        $adaKolomPim = (bool)$pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA=current_database() AND TABLE_NAME='leave_requests' AND COLUMN_NAME='pimpinanId")->fetchColumn();
        if ($adaKolomPim) {
            $st = $pdo->prepare('INSERT INTO leave_requests (nomorPengajuan, employeeId, leaveTypeId, tanggalMulai, tanggalSelesai, jumlahHari, alasan, alamatCuti, nomorTelepon, pimpinanId, atasanNama, atasanNip, atasanJabatan, status)
                                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $st->execute([$nomor, $user['employeeId'], $leaveTypeId, $mulai, $selesai, $jumlahHari,
                          trim($body['alasan']), trim($body['alamatCuti']), trim($body['nomorTelepon']), $pimpinanId, $atasanNama, $atasanNip, $atasanJabatan, 'MENUNGGU_VERIFIKASI']);
        } else {
            $st = $pdo->prepare('INSERT INTO leave_requests (nomorPengajuan, employeeId, leaveTypeId, tanggalMulai, tanggalSelesai, jumlahHari, alasan, alamatCuti, nomorTelepon, atasanNama, atasanNip, atasanJabatan, status)
                                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $st->execute([$nomor, $user['employeeId'], $leaveTypeId, $mulai, $selesai, $jumlahHari,
                          trim($body['alasan']), trim($body['alamatCuti']), trim($body['nomorTelepon']), $atasanNama, $atasanNip, $atasanJabatan, 'MENUNGGU_VERIFIKASI']);
        }
        $rid = (int)$pdo->lastInsertId();
        if ($savedDocs) {
            $st = $pdo->prepare('INSERT INTO leave_documents (leaveRequestId, namaFile, filePath, tipeFile, ukuran) VALUES (?, ?, ?, ?, ?)');
            foreach ($savedDocs as $d) $st->execute([$rid, $d['namaFile'], $d['filePath'], $d['tipeFile'], $d['ukuran']]);
        }
        if ($binTtdPegawai !== null && tabelSignaturesAda()) {
            $relTtd = simpanGambarTtd($binTtdPegawai, 'ttd_' . $rid . '_pegawai.png');
            $st = $pdo->prepare("INSERT INTO signatures (leaveRequestId, pimpinanId, peran, imagePath) VALUES (?, NULL, 'PEGAWAI', ?)
                                 ON DUPLICATE KEY UPDATE imagePath=VALUES(imagePath), createdAt=CURRENT_TIMESTAMP");
            $st->execute([$rid, $relTtd]);
        }
        tambahRiwayat($rid, 'MENUNGGU_VERIFIKASI', 'Pengajuan dibuat oleh pegawai', (int)$user['id']);
        buatNotifikasi((int)$user['id'], 'Pengajuan Berhasil Dibuat',
            "Pengajuan $nomor ({$jenis['nama']}, $jumlahHari hari) berhasil dibuat dan menunggu verifikasi admin.");

        $st = $pdo->prepare('SELECT nama, nomorTelepon FROM employees WHERE id=?');
        $st->execute([$user['employeeId']]);
        $emp = $st->fetch();
        foreach (semuaAdminAktif() as $a) {
            buatNotifikasi((int)$a['id'], 'Pengajuan Cuti Baru',
                'Pengajuan baru ' . $nomor . ' dari ' . ($emp['nama'] ?? 'pegawai') . " ({$jenis['nama']}, $mulai s.d. $selesai) perlu diverifikasi.");
        }
        // Notifikasi ke atasan langsung yang dituju (hanya pengajuan yang memilihnya)
        $uidAtasan = ($pim['userId'] ?? null) !== null ? (int)$pim['userId'] : null;
        if ($uidAtasan) {
            buatNotifikasi($uidAtasan, 'Pengajuan Cuti Baru (Atasan)',
                'Pengajuan baru ' . $nomor . ' dari ' . ($emp['nama'] ?? 'pegawai') . " ({$jenis['nama']}, $mulai s.d. $selesai) memilih Anda sebagai atasan langsung. Silakan beri tanda tangan digital di aplikasi e-CUTI.");
        }
        // Notifikasi ke Ketua (menerima SEMUA pengajuan)
        $ketua = pimpinanKetua();
        if ($ketua && ($ketua['userId'] ?? null) !== null && (int)$ketua['userId'] !== $uidAtasan) {
            buatNotifikasi((int)$ketua['userId'], 'Pengajuan Cuti Baru (Ketua)',
                'Pengajuan baru ' . $nomor . ' dari ' . ($emp['nama'] ?? 'pegawai') . " ({$jenis['nama']}, $mulai s.d. $selesai). Atasan langsung: $atasanNama. Silakan beri tanda tangan digital di aplikasi e-CUTI.");
        }
        $pdo->commit();

        kirimWaAdmin(waIntro('📥 PENGAJUAN CUTI BARU')
            . "\nNo: $nomor\nPegawai: " . ($emp['nama'] ?? 'pegawai') . "\nJenis: {$jenis['nama']}"
            . "\nPeriode: " . formatPeriode($mulai, $selesai) . " ($jumlahHari hari)\nMohon segera diverifikasi di aplikasi e-CUTI.");
        kirimWa($emp['nomorTelepon'] ?? null, waIntro('✅ PENGAJUAN DITERIMA')
            . "\nNo: $nomor\nJenis: {$jenis['nama']}"
            . "\nPeriode: " . formatPeriode($mulai, $selesai) . " ($jumlahHari hari)"
            . "\nStatus: MENUNGGU VERIFIKASI.\nSetiap perkembangan akan dikabari lewat WA ini.");

        json(['message' => 'Permohonan cuti berhasil diajukan.', 'data' => pengajuanWithPrivateFileUrls(ambilPengajuan($rid) ?? [])], 201);
    } catch (\Throwable $e) {
        if (pdo()->inTransaction()) pdo()->rollBack();
        if (str_contains($e->getMessage(), 'Duplicate') || (int)($e->getCode() ?? 0) === 23000) {
            jsonError('Nomor pengajuan bentrok, silakan coba lagi.');
        }
        jsonError('Terjadi kesalahan server.');
    }
}

jsonError('Metode tidak didukung.', 405);
