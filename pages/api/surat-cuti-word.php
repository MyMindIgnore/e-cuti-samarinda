<?php
/** Unduh Word Formulir Cuti (hanya untuk pengajuan DISETUJUI, owner atau admin). */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../../src/bootstrap.php';

$user = requireApiUser();
$id = (int)q('id');
if ($id <= 0) jsonError('ID tidak valid.');

$r = ambilPengajuan($id);
if (!$r) jsonError('Pengajuan tidak ditemukan.', 404);
if (bolehAlurPegawai($user) && (int)$r['employeeId'] !== (int)$user['employeeId']) jsonError('Akses ditolak.', 403);
if ($r['status'] !== 'DISETUJUI') jsonError('Formulir cuti hanya tersedia untuk pengajuan yang disetujui.');

// Tanggal persetujuan = entri DISETUJUI terakhir di riwayat
$tglSetuju = null;
foreach ($r['histories'] as $h) {
    if ($h['status'] === 'DISETUJUI') $tglSetuju = $h['createdAt'];
}
$r['tanggalPersetujuan'] = $tglSetuju;

// Lampirkan gambar tanda tangan digital dari storage privat (bila sudah ada).
foreach (['ATASAN' => 'ttdAtasan', 'KETUA' => 'ttdKetua', 'PEGAWAI' => 'ttdPegawai'] as $peran => $kunci) {
    $stored = $r['signatures'][$peran]['imagePath'] ?? null;
    $abs = is_string($stored) ? privateStoredFilePath($stored) : null;
    if ($abs !== null) $r[$kunci] = $abs;
}

$bin = buatSuratCutiDocx($r);
$filename = 'Formulir-Cuti-' . preg_replace('/[^A-Za-z0-9._-]/', '_', $r['nomorPengajuan']) . '.docx';
header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . strlen($bin));
echo $bin;
exit;
