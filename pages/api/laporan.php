<?php
/** API data rekap laporan (JSON, admin). Filter: tahun, bulan, pegawai, jenis, status. */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../../src/bootstrap.php';

$user = requireApiUser();
requireApiAdmin($user);

$rows = ambilDataLaporan(['tahun' => q('tahun'), 'bulan' => q('bulan'), 'pegawai' => q('pegawai'), 'jenis' => q('jenis'), 'status' => q('status')]);
$data = [];
foreach ($rows as $i => $r) {
    $data[] = [
        'no' => $i + 1, 'nomorPengajuan' => $r['nomorPengajuan'], 'tanggalPengajuan' => $r['createdAt'],
        'nama' => $r['nama'], 'nip' => $r['nip'], 'pangkatGolongan' => $r['pangkat'] . ' / ' . $r['golongan'],
        'jabatan' => $r['jabatan'], 'unitKerja' => $r['unitKerja'], 'jenisCuti' => $r['jenisNama'],
        'tanggalMulai' => $r['tanggalMulai'], 'tanggalSelesai' => $r['tanggalSelesai'],
        'jumlahHari' => (int)$r['jumlahHari'], 'status' => $r['status'],
        'statusLabel' => statusLabel($r['status']), 'alasan' => $r['alasan'],
    ];
}
json(['data' => $data, 'total' => count($data)]);
