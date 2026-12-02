<?php
/** API ringkasan jatah cuti pegawai yang login (?tahun=). */

declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../../src/bootstrap.php';

$user = requireApiUser();
if (!$user['employeeId']) jsonError('Akun admin tidak memiliki jatah cuti.', 400);
$tahun = (int)(q('tahun') ?: date('Y'));
json(['data' => ringkasanJatahPegawai((int)$user['employeeId'], $tahun), 'tahun' => $tahun]);
