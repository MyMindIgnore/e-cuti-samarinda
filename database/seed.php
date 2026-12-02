<?php
/**
 * Seed data demo e-CUTI (port dari prisma/seed.ts).
 * Jalankan: php database/seed.php
 * Aman diulang (upsert / insert-ignore), TIDAK menghapus data existing.
 */

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../src/config.php';
require __DIR__ . '/../src/db.php';

use function App\pdo;

if (App\APP_ENV === 'production') {
  fwrite(STDERR, "Ditolak: database/seed.php berisi data demo dan kredensial default. Gunakan jalur setup production yang sudah ditinjau.\n");
  exit(2);
}

$pdo = pdo();
$now = date('Y-m-d H:i:s');

// ---------- 1. Jenis cuti ----------
$types = [
  ['Cuti Tahunan', 'Cuti tahunan pegawai dengan hak 12 hari per tahun', 0, 12],
  ['Cuti Sakit', 'Cuti karena sakit, wajib melampirkan surat keterangan dokter', 1, 0],
  ['Cuti Besar', 'Cuti besar setelah masa kerja tertentu', 0, 0],
  ['Cuti Melahirkan', 'Cuti melahirkan selama 3 bulan', 1, 0],
  ['Cuti Karena Alasan Penting', 'Cuti karena alasan penting/mendesak', 1, 0],
  ['Cuti di Luar Tanggungan Negara', 'Cuti di luar tanggungan negara', 1, 0],
];
$typeIds = [];
foreach ($types as [$nama, $desk, $dok, $hak]) {
  $pdo->prepare('INSERT INTO leave_types (nama, deskripsi, membutuhkanDokumen, hakDefault, aktif, createdAt, updatedAt)
                 VALUES (?, ?, ?, ?, 1, ?, ?)
                 ON DUPLICATE KEY UPDATE deskripsi=VALUES(deskripsi), membutuhkanDokumen=VALUES(membutuhkanDokumen), hakDefault=VALUES(hakDefault)')
      ->execute([$nama, $desk, $dok, $hak, $now, $now]);
  $typeIds[$nama] = (int)$pdo->query("SELECT id FROM leave_types WHERE nama=" . $pdo->quote($nama))->fetchColumn();
}
echo "Jenis cuti: " . count($typeIds) . PHP_EOL;

// ---------- 2. Users + Employees ----------
function seedUser(PDO $pdo, string $username, string $password, string $role, array $emp): int {
  $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
  $pdo->prepare('INSERT INTO users (username, passwordHash, role, status) VALUES (?, ?, ?, 1)
                 ON DUPLICATE KEY UPDATE passwordHash=VALUES(passwordHash), role=VALUES(role)')
      ->execute([$username, $hash, $role]);
  $userId = (int)$pdo->query('SELECT id FROM users WHERE username=' . $pdo->quote($username))->fetchColumn();
  $pdo->prepare('INSERT INTO employees (userId, nip, nama, pangkat, golongan, jabatan, unitKerja, nomorTelepon, alamat)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE nama=VALUES(nama), pangkat=VALUES(pangkat), golongan=VALUES(golongan),
                   jabatan=VALUES(jabatan), unitKerja=VALUES(unitKerja), nomorTelepon=VALUES(nomorTelepon), alamat=VALUES(alamat)')
      ->execute([$userId, $emp['nip'], $emp['nama'], $emp['pangkat'], $emp['golongan'], $emp['jabatan'], $emp['unitKerja'], $emp['telp'], $emp['alamat']]);
  return (int)$pdo->query("SELECT id FROM employees WHERE nip=" . $pdo->quote($emp['nip']))->fetchColumn();
}

// ---------- 1b. Daftar pimpinan / atasan langsung (11 slot, nama+NIP+jabatan bisa diubah admin) ----------
// PIMPINAN urutan 1..5 (Ketua, Wakil Ketua, Panitera, Sekretaris, Bendahara), lalu PEJABAT urutan 6..11.
// Slot Wakil Ketua tetap KOSONG sampai diisi admin.
$dummies = [
  ['Drs. H. Mahmud Yunus', '196508171994031002', 'Ketua', 'PIMPINAN'],
  ['', '', 'Wakil Ketua', 'PIMPINAN'],
  ['H. Syamsul Bahri, S.H.', '197011251999031003', 'Panitera', 'PIMPINAN'],
  ['Hj. Ernawati, S.E., M.M.', '197406182009012001', 'Sekretaris', 'PIMPINAN'],
  ['', '', 'Bendahara', 'PIMPINAN'],
  ['Fahruddin, S.H.I.', '198209092011011004', 'Panitera Muda Hukum', 'PEJABAT'],
  ['Lina Marlina, A.Md.', '198512302014032002', 'Panitera Muda Permohonan', 'PEJABAT'],
  ['Hendra Gunawan, S.Kom.', '199001152019031005', 'Panitera Muda Gugatan', 'PEJABAT'],
  ['Dewi Sartika, S.H.', '199204212020012006', 'Kasubbag Organisasi dan Tata Laksana', 'PEJABAT'],
  ['Rudi Hartono, S.T.', '199307112022031007', 'Kasubbag Umum dan Keuangan', 'PEJABAT'],
  ['Siti Rahayu, S.E.', '199512012023022008', 'Kasubbag Perencanaan dan IT', 'PEJABAT'],
];
$jenisColAda = (bool)$pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='pimpinan' AND COLUMN_NAME='jenis'")->fetchColumn();
foreach ($dummies as $i => [$nama, $nip, $jabatan, $jenis]) {
  if ($jenisColAda) {
    $pdo->prepare('INSERT INTO pimpinan (nama, nip, jabatan, jenis, urutan, aktif, createdAt, updatedAt) VALUES (?, ?, ?, ?, ?, 1, ?, ?)
                   ON DUPLICATE KEY UPDATE updatedAt=VALUES(updatedAt)')
        ->execute([$nama, $nip !== '' ? $nip : null, $jabatan, $jenis, $i + 1, $now, $now]);
  } else {
    $pdo->prepare('INSERT INTO pimpinan (nama, nip, jabatan, urutan, aktif, createdAt, updatedAt) VALUES (?, ?, ?, ?, 1, ?, ?)
                   ON DUPLICATE KEY UPDATE updatedAt=VALUES(updatedAt)')
        ->execute([$nama, $nip !== '' ? $nip : null, $jabatan, $i + 1, $now, $now]);
  }
}
echo "Pimpinan: 11" . PHP_EOL;

// ---------- 1c. Akun login tiap pimpinan/pejabat (role sesuai jenis slot, untuk tanda tangan digital) ----------
// Username = slug kata pertama nama (mis. "Rukayah" -> "rukayah");
// bila kosong/duplikat dipakai fallback "pimpinan{urutan}". Password awal: pimpinan123.
$pimCols = $pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='pimpinan' AND COLUMN_NAME='userId'")->fetchColumn();
if ($pimCols) {
  $rows = $pdo->query('SELECT id, nama, nip, jabatan, urutan, userId FROM pimpinan ORDER BY urutan ASC, id ASC')->fetchAll();
  $usernames = [];
  $nAkun = 0;
  foreach ($rows as $p) {
    $pid = (int)$p['id'];
    if (trim((string)$p['nama']) === '') continue; // slot kosong (Wakil Ketua) — tanpa akun login
    $jenisAkun = (int)$p['urutan'] <= 5 ? 'PIMPINAN' : 'PEJABAT';
    $kata = preg_split('/\s+/', trim((string)$p['nama']));
    $depan = $kata[0] ?? '';
    $ascii = strtolower(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $depan) ?: $depan);
    $slug = preg_replace('/[^a-z0-9]/', '', $ascii ?? '');
    if (!$slug || strlen($slug) < 3 || in_array($slug, $usernames, true)) $slug = 'pimpinan' . (int)$p['urutan'];
    $usernames[] = $slug;
    if (!empty($p['userId'])) {
      $pdo->prepare('UPDATE users SET username=?, role=?, status=1 WHERE id=?')->execute([$slug, $jenisAkun, (int)$p['userId']]);
      $uidPim = (int)$p['userId'];
    } else {
      $ada = $pdo->query('SELECT id FROM users WHERE username=' . $pdo->quote($slug))->fetchColumn();
      if ($ada) {
        $uidPim = (int)$ada;
        $pdo->prepare('UPDATE users SET role=?, status=1 WHERE id=?')->execute([$jenisAkun, $uidPim]);
        $pdo->prepare('UPDATE pimpinan SET userId=? WHERE id=?')->execute([$uidPim, $pid]);
      } else {
        $pdo->prepare('INSERT INTO users (username, passwordHash, role, status) VALUES (?, ?, ?, 1)')
            ->execute([$slug, password_hash('pimpinan123', PASSWORD_BCRYPT, ['cost' => 10]), $jenisAkun]);
        $uidPim = (int)$pdo->lastInsertId();
        $pdo->prepare('UPDATE pimpinan SET userId=? WHERE id=?')->execute([$uidPim, $pid]);
      }
    }
    if ($jenisAkun === 'PEJABAT') {
      $stEmp = $pdo->prepare('SELECT id FROM employees WHERE userId=? LIMIT 1');
      $stEmp->execute([$uidPim]);
      $empIdPim = $stEmp->fetchColumn();
      $nipPim = trim((string)($p['nip'] ?? '')) ?: 'PEJABAT-' . $pid;
      if ($empIdPim) {
        $pdo->prepare('UPDATE employees SET nip=?, nama=?, jabatan=? WHERE id=?')
            ->execute([$nipPim, $p['nama'], $p['jabatan'] ?: '-', (int)$empIdPim]);
      } else {
        $pdo->prepare('INSERT INTO employees (userId, nip, nama, pangkat, golongan, jabatan, unitKerja) VALUES (?, ?, ?, ?, ?, ?, ?)')
            ->execute([$uidPim, $nipPim, $p['nama'], '-', '-', $p['jabatan'] ?: '-', '-']);
        $empIdPim = (int)$pdo->lastInsertId();
      }
      $pdo->prepare('INSERT INTO leave_entitlements (employeeId, leaveTypeId, tahun, hakCuti)
                     SELECT ?, id, ?, hakDefault FROM leave_types WHERE aktif=1
                     ON DUPLICATE KEY UPDATE hakCuti=hakCuti')->execute([(int)$empIdPim, (int)date('Y')]);
    }
    $nAkun++;
  }
  echo "Akun pimpinan: $nAkun (password awal: pimpinan123)" . PHP_EOL;
}

$adminId = (int)$pdo->query("SELECT id FROM users WHERE username='admin'")->fetchColumn();
if (!$adminId) {
  $pdo->prepare('INSERT INTO users (username, passwordHash, role, status) VALUES (?, ?, ?, 1)')
      ->execute(['admin', password_hash('admin123', PASSWORD_BCRYPT, ['cost' => 10]), 'ADMIN']);
  $adminId = (int)$pdo->lastInsertId();
}
echo "Admin id: $adminId" . PHP_EOL;

$emp1 = seedUser($pdo, 'pegawai01', 'pegawai123', 'PEGAWAI', [
  'nip' => '198103152005011001', 'nama' => 'Ahmad Fauzi', 'pangkat' => 'Penata Muda Tk. I',
  'golongan' => 'III/b', 'jabatan' => 'Panitera Muda', 'unitKerja' => 'Kepaniteraan',
  'telp' => '081254321001', 'alamat' => 'Jl. Juanda No. 21, Samarinda',
]);
$emp2 = seedUser($pdo, 'pegawai02', 'pegawai123', 'PEGAWAI', [
  'nip' => '199005102015032002', 'nama' => 'Siti Aminah', 'pangkat' => 'Penata',
  'golongan' => 'III/c', 'jabatan' => 'Kasubbag Umum dan Keuangan', 'unitKerja' => 'Kesekretariatan',
  'telp' => '081254321002', 'alamat' => 'Jl. Suryanata No. 8, Samarinda',
]);
$user1 = (int)$pdo->query("SELECT id FROM users WHERE username='pegawai01'")->fetchColumn();
echo "Employees: $emp1, $emp2" . PHP_EOL;

// ---------- 2b. Atasan langsung default per pegawai contoh ----------
$empAtasanColAda = (bool)$pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='employees' AND COLUMN_NAME='atasanPimpinanId'")->fetchColumn();
if ($empAtasanColAda) {
  // Ahmad Fauzi -> Panitera (slot 3), Siti Aminah -> Panitera Muda Hukum (slot 5, selaras contoh pengajuan)
  $mapAtasan = [$emp1 => 3, $emp2 => 5];
  foreach ($mapAtasan as $eid => $urutan) {
    $pid = $pdo->query('SELECT id FROM pimpinan WHERE urutan=' . (int)$urutan . ' LIMIT 1')->fetchColumn();
    if ($pid) $pdo->prepare('UPDATE employees SET atasanPimpinanId=? WHERE id=?')->execute([(int)$pid, (int)$eid]);
  }
  echo "Atasan default pegawai contoh diset." . PHP_EOL;
}

// ---------- 3. Jatah cuti tahunan 2026 ----------
$tahun = 2026;
foreach ([$emp1, $emp2] as $eid) {
  $pdo->prepare('INSERT INTO leave_entitlements (employeeId, leaveTypeId, tahun, hakCuti) VALUES (?, ?, ?, 12)
                 ON DUPLICATE KEY UPDATE hakCuti=VALUES(hakCuti)')
      ->execute([$eid, $typeIds['Cuti Tahunan'], $tahun]);
}
echo "Entitlements seeded." . PHP_EOL;

// ---------- 4. Contoh pengajuan ----------
// Elemen terakhir tiap baris = urutan pimpinan / atasan langsung yang dituju.
$pimColAda = (bool)$pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='leave_requests' AND COLUMN_NAME='pimpinanId'")->fetchColumn();
$pimByUrutan = [];
if ($pimColAda) {
  foreach ($pdo->query('SELECT id, nama, nip, jabatan, urutan FROM pimpinan ORDER BY urutan ASC, id ASC')->fetchAll() as $pp) {
    $pimByUrutan[(int)$pp['urutan']] = $pp;
  }
}
$requests = [
  ['CUTI-2026-00001', $emp1, '2026-02-10', '2026-02-13', 4, 'Acara keluarga di luar kota', 'Jl. Pahlawan No. 45, Balikpapan', '081254321001', 'DISETUJUI', 'Disetujui. Selamat berlibur.', null, 3],
  ['CUTI-2026-00002', $emp1, '2026-07-06', '2026-07-07', 2, 'Keperluan pribadi', 'Jl. Juanda No. 21, Samarinda', '081254321001', 'MENUNGGU_VERIFIKASI', null, null, 3],
  ['CUTI-2026-00003', $emp2, '2026-03-02', '2026-03-04', 3, 'Menjenguk orang tua sakit', 'Jl. Ahmad Yani No. 12, Tenggarong', '081254321002', 'DISETUJUI', 'Disetujui.', null, 5],
  ['CUTI-2026-00004', $emp2, '2026-05-11', '2026-05-12', 2, 'Liburan keluarga', 'Jl. Suryanata No. 8, Samarinda', '081254321002', 'DITOLAK', null, 'Jadwal sidang padat pada tanggal tersebut, mohon ajukan ulang di lain waktu.', 5],
];
foreach ($requests as [$nomor, $eid, $mulai, $selesai, $hari, $alasan, $alamatCuti, $telp, $status, $catatan, $tolak, $urutanPim]) {
  $exists = $pdo->query('SELECT id FROM leave_requests WHERE nomorPengajuan=' . $pdo->quote($nomor))->fetchColumn();
  $pim = $pimByUrutan[(int)$urutanPim] ?? null;
  if ($exists) {
    // Baris sudah ada (data lama): isi pimpinan hanya bila masih kosong, jangan timpa pilihan manual.
    if ($pimColAda && $pim) {
      $pdo->prepare('UPDATE leave_requests SET pimpinanId=?, atasanNama=?, atasanNip=?, atasanJabatan=?
                      WHERE id=? AND pimpinanId IS NULL')
          ->execute([(int)$pim['id'], (string)$pim['nama'], $pim['nip'], $pim['jabatan'], (int)$exists]);
    }
    continue;
  }
  if ($pimColAda && $pim) {
    $pdo->prepare('INSERT INTO leave_requests (nomorPengajuan, employeeId, leaveTypeId, tanggalMulai, tanggalSelesai, jumlahHari, alasan, alamatCuti, nomorTelepon, pimpinanId, atasanNama, atasanNip, atasanJabatan, status, catatanAdmin, alasanPenolakan)
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$nomor, $eid, $typeIds['Cuti Tahunan'], $mulai, $selesai, $hari, $alasan, $alamatCuti, $telp,
                   (int)$pim['id'], (string)$pim['nama'], $pim['nip'], $pim['jabatan'], $status, $catatan, $tolak]);
  } else {
    $pdo->prepare('INSERT INTO leave_requests (nomorPengajuan, employeeId, leaveTypeId, tanggalMulai, tanggalSelesai, jumlahHari, alasan, alamatCuti, nomorTelepon, status, catatanAdmin, alasanPenolakan)
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$nomor, $eid, $typeIds['Cuti Tahunan'], $mulai, $selesai, $hari, $alasan, $alamatCuti, $telp, $status, $catatan, $tolak]);
  }
  $rid = (int)$pdo->lastInsertId();
  $flow = $status === 'MENUNGGU_VERIFIKASI' ? ['MENUNGGU_VERIFIKASI'] :
    ($status === 'DITOLAK'
      ? ['MENUNGGU_VERIFIKASI', 'SEDANG_DIVERIFIKASI', 'DITOLAK']
      : ['MENUNGGU_VERIFIKASI', 'SEDANG_DIVERIFIKASI', 'DISETUJUI']);
  foreach ($flow as $i => $st) {
    $ket = $i === 0 ? 'Pengajuan dibuat oleh pegawai'
      : ($i === count($flow) - 1 ? 'Keputusan admin' : 'Sedang diverifikasi admin');
    $pdo->prepare('INSERT INTO leave_status_histories (leaveRequestId, status, keterangan, userId, createdAt) VALUES (?, ?, ?, ?, ?)')
        ->execute([$rid, $st, $ket, $adminId, date('Y-m-d H:i:s', strtotime($mulai . " +{$i} hours"))]);
  }
}
echo "Sample requests seeded." . PHP_EOL;

// ---------- 5. Notifikasi contoh ----------
$pimNotifUser = (!empty($pimCols))
  ? $pdo->query('SELECT userId FROM pimpinan WHERE urutan=3 LIMIT 1')->fetchColumn()
  : false;
$notifs = [
  [$user1, 'Pengajuan Disetujui', 'Pengajuan CUTI-2026-00001 Anda telah disetujui. Surat cuti dapat diunduh.'],
  [$user1, 'Pengajuan Diterima', 'Pengajuan CUTI-2026-00002 Anda telah diterima dan menunggu verifikasi.'],
  [$adminId, 'Pengajuan Baru', 'Ada pengajuan baru CUTI-2026-00002 dari Ahmad Fauzi yang perlu diverifikasi.'],
];
if ($pimNotifUser) {
  $notifs[] = [(int)$pimNotifUser, 'Pengajuan Cuti Baru (Atasan)',
    'Ahmad Fauzi mengajukan CUTI-2026-00002 dengan Anda sebagai atasan langsung. Silakan beri tanda tangan digital di aplikasi e-CUTI.'];
}
foreach ($notifs as [$uid, $title, $msg]) {
  $c = $pdo->query('SELECT COUNT(*) FROM notifications WHERE userId=' . (int)$uid . ' AND title=' . $pdo->quote($title))->fetchColumn();
  if (!$c) {
    $pdo->prepare('INSERT INTO notifications (userId, title, message, isRead) VALUES (?, ?, ?, 0)')->execute([$uid, $title, $msg]);
  }
}

// ---------- 6. Audit contoh ----------
$c = $pdo->query("SELECT COUNT(*) FROM audit_logs WHERE action='SETUJUI_CUTI'")->fetchColumn();
if (!$c) {
  $pdo->prepare('INSERT INTO audit_logs (userId, action, description) VALUES (?, ?, ?)')
      ->execute([$adminId, 'SETUJUI_CUTI', 'Menyetujui pengajuan CUTI-2026-00001 milik Ahmad Fauzi']);
}

echo "SEED SELESAI." . PHP_EOL;
