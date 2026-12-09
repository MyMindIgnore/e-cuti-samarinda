<?php
/** Unduh PDF Surat Izin Cuti (hanya untuk pengajuan DISETUJUI, owner atau admin). */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../../src/bootstrap.php';

$user = requireApiUser();
$id = (int)q('id');
if ($id <= 0) jsonError('ID tidak valid.');

$r = ambilPengajuan($id);
if (!$r) jsonError('Pengajuan tidak ditemukan.', 404);
if (bolehAlurPegawai($user) && (int)$r['employeeId'] !== (int)$user['employeeId']) jsonError('Akses ditolak.', 403);
if ($r['status'] !== 'DISETUJUI') jsonError('Surat cuti hanya tersedia untuk pengajuan yang disetujui.');

// Tanggal persetujuan = entri DISETUJUI terakhir di riwayat
$tglSetuju = null;
foreach ($r['histories'] as $h) {
    if ($h['status'] === 'DISETUJUI') $tglSetuju = $h['createdAt'];
}
$r['tanggalPersetujuan'] = $tglSetuju;

$pdf = buatSuratCutiPdf($r);
$filename = 'Surat-Cuti-' . preg_replace('/[^A-Za-z0-9._-]/', '_', $r['nomorPengajuan']) . '.pdf';
$pdf->Output('D', $filename);
exit;
