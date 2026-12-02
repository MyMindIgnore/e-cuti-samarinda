<?php
/** Populate non-personal master data for a blank production database. CLI only; never creates users. */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../src/config.php';
require __DIR__ . '/../src/db.php';

if (App\APP_ENV !== 'production') {
    fwrite(STDERR, "APP_ENV harus production untuk memakai bootstrap ini.\n");
    exit(2);
}

$pdo = App\pdo();
foreach (['users', 'employees', 'leave_requests', 'pimpinan', 'leave_types'] as $table) {
    if ((int)$pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn() !== 0) {
        fwrite(STDERR, "Database tidak kosong ($table); bootstrap master dihentikan tanpa perubahan.\n");
        exit(3);
    }
}

$leaveTypes = [
    ['Cuti Tahunan', 'Cuti tahunan pegawai dengan hak dasar 12 hari per tahun.', 0, 12],
    ['Cuti Sakit', 'Cuti karena sakit; lampirkan surat keterangan dokter.', 1, 0],
    ['Cuti Besar', 'Cuti besar sesuai ketentuan yang berlaku.', 0, 0],
    ['Cuti Melahirkan', 'Cuti melahirkan sesuai ketentuan yang berlaku.', 1, 0],
    ['Cuti Karena Alasan Penting', 'Cuti karena alasan penting/mendesak.', 1, 0],
    ['Cuti di Luar Tanggungan Negara', 'Cuti di luar tanggungan negara.', 1, 0],
];
$slots = [
    [1, 'PIMPINAN', 'Ketua'], [2, 'PIMPINAN', 'Wakil Ketua'],
    [3, 'PIMPINAN', 'Panitera'], [4, 'PIMPINAN', 'Sekretaris'], [5, 'PIMPINAN', 'Bendahara'],
    [6, 'PEJABAT', 'Panitera Muda Hukum'], [7, 'PEJABAT', 'Panitera Muda Permohonan'],
    [8, 'PEJABAT', 'Panitera Muda Gugatan'], [9, 'PEJABAT', 'Kasubbag Organisasi dan Tata Laksana'],
    [10, 'PEJABAT', 'Kasubbag Umum dan Keuangan'], [11, 'PEJABAT', 'Kasubbag Perencanaan dan IT'],
];

try {
    $pdo->beginTransaction();
    $typeSt = $pdo->prepare('INSERT INTO leave_types (nama,deskripsi,membutuhkanDokumen,hakDefault,aktif) VALUES (?,?,?,?,1) ON DUPLICATE KEY UPDATE deskripsi=VALUES(deskripsi),membutuhkanDokumen=VALUES(membutuhkanDokumen),hakDefault=VALUES(hakDefault)');
    foreach ($leaveTypes as $type) $typeSt->execute($type);
    $slotSt = $pdo->prepare('INSERT INTO pimpinan (nama,nip,jabatan,jenis,urutan,aktif) VALUES (\'\',NULL,?,?,?,1) ON DUPLICATE KEY UPDATE jabatan=VALUES(jabatan),jenis=VALUES(jenis),aktif=1');
    foreach ($slots as [$order, $kind, $job]) $slotSt->execute([$job,$kind,$order]);
    $pdo->commit();
    fwrite(STDOUT, "Master production siap: 6 jenis cuti dan 11 slot jabatan kosong; belum ada user atau akun demo.\n");
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR, "Bootstrap master gagal; tidak ada akun yang dibuat. Periksa log PHP dan skema database.\n");
    exit(4);
}
