<?php
/** Data laporan rekap cuti (port dari lib/laporan.ts). */

declare(strict_types=1);

namespace App;

/**
 * Ambil data laporan dengan filter opsional:
 * tahun, bulan, pegawai (employeeId), jenis (leaveTypeId), status.
 * Mengembalikan array baris lengkap + relasi employee & leaveType.
 */
function ambilDataLaporan(array $f): array
{
    $where = [];
    $params = [];
    if (!empty($f['tahun'])) {
        $thn = (int)$f['tahun'];
        if (!empty($f['bulan'])) {
            $bln = max(1, min(12, (int)$f['bulan']));
            $dari = sprintf('%04d-%02d-01', $thn, $bln);
            $sampai = $bln === 12 ? sprintf('%04d-01-01', $thn + 1) : sprintf('%04d-%02d-01', $thn, $bln + 1);
            $where[] = 'r.tanggalMulai>=? AND r.tanggalMulai<?';
            $params[] = $dari;
            $params[] = $sampai;
        } else {
            $where[] = 'r.tanggalMulai>=? AND r.tanggalMulai<?';
            $params[] = "$thn-01-01";
            $params[] = ($thn + 1) . '-01-01';
        }
    }
    if (!empty($f['pegawai'])) {
        $where[] = 'r.employeeId=?';
        $params[] = (int)$f['pegawai'];
    }
    if (!empty($f['jenis'])) {
        $where[] = 'r.leaveTypeId=?';
        $params[] = (int)$f['jenis'];
    }
    if (!empty($f['status'])) {
        $where[] = 'r.status=?';
        $params[] = $f['status'];
    }
    $w = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
    $sql = "SELECT r.*, e.nama, e.nip, e.pangkat, e.golongan, e.jabatan, e.unitKerja,
                   t.nama AS jenisNama
            FROM leave_requests r
            JOIN employees e ON e.id=r.employeeId
            JOIN leave_types t ON t.id=r.leaveTypeId
            $w ORDER BY r.createdAt DESC";
    $st = pdo()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}
