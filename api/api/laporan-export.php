<?php
/** API export laporan ke Excel (.xlsx via PhpSpreadsheet). Parameter via JSON body: tahun, bulan, pegawai, jenis, status. */

declare(strict_types=1);

namespace App;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

require_once __DIR__ . '/../../src/bootstrap.php';

$user = requireApiUser();
requireApiAdmin($user);

$body = json_decode(file_get_contents('php://input'), true) ?? [];
$rows = ambilDataLaporan([
    'tahun' => (string)($body['tahun'] ?? ''), 'bulan' => (string)($body['bulan'] ?? ''),
    'pegawai' => (string)($body['pegawai'] ?? ''), 'jenis' => (string)($body['jenis'] ?? ''),
    'status' => (string)($body['status'] ?? ''),
]);

$wb = new Spreadsheet();
$ws = $wb->getActiveSheet();
$ws->setTitle('Laporan Cuti');

$ws->mergeCells('A1:L1');
$ws->getCell('A1')->setValue('LAPORAN REKAPITULASI CUTI PEGAWAI');
$ws->getStyle('A1')->getFont()->setBold(true)->setSize(14);
$ws->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
$ws->mergeCells('A2:L2');
$ws->getCell('A2')->setValue(INSTANSI);
$ws->getStyle('A2')->getFont()->setBold(true)->setSize(12);
$ws->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

$header = ['No', 'Nomor Pengajuan', 'Tgl Pengajuan', 'Nama', 'NIP', 'Jabatan', 'Unit Kerja', 'Jenis Cuti', 'Tgl Mulai', 'Tgl Selesai', 'Jml Hari', 'Status'];
$ws->fromArray($header, null, 'A3');
$ws->getStyle('A3:L3')->applyFromArray([
    'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF800000']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
]);

$rowNo = 4;
foreach ($rows as $i => $r) {
    $ws->fromArray([
        $i + 1, $r['nomorPengajuan'], formatTanggal($r['createdAt']), $r['nama'], $r['nip'],
        $r['jabatan'], $r['unitKerja'], $r['jenisNama'], formatTanggal($r['tanggalMulai']),
        formatTanggal($r['tanggalSelesai']), (int)$r['jumlahHari'], statusLabel($r['status']),
    ], null, "A$rowNo");
    $rowNo++;
}
$last = $rowNo - 1;
if ($last >= 4) {
    $ws->getStyle("A3:L$last")->applyFromArray([
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFBBBBBB']]],
    ]);
}
foreach (range('A', 'L') as $col) $ws->getColumnDimension($col)->setWidth(20);
$ws->getColumnDimension('A')->setWidth(6);
$ws->getColumnDimension('D')->setWidth(25);

catatAudit((int)$user['id'], 'EXPORT_LAPORAN', 'Mengekspor laporan cuti ke Excel (' . count($rows) . ' baris)');

$filename = 'laporan-cuti-' . time() . '.xlsx';
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');
(new Xlsx($wb))->save('php://output');
exit;
