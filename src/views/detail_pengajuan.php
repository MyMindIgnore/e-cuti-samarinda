<?php
/**
 * Partial: kartu detail pengajuan + timeline + dokumen + tombol surat (port dari DetailPengajuan.tsx + Timeline.tsx).
 * Variabel: $r (array ambilPengajuan), $bolehSurat (bool tampilkan tombol unduh surat bila DISETUJUI).
 */

use function App\e;
use function App\privateFileUrl;
use function App\formatTanggal;
use function App\formatPeriode;
use function App\formatDateTime;
use function App\formatFileSize;
use function App\statusBadge;
use function App\statusLabel;
use function App\cardOpen;
use function App\cardHeader;

$icons = [
  'MENUNGGU_VERIFIKASI' => 'clock', 'SEDANG_DIVERIFIKASI' => 'file-check',
  'PERLU_PERBAIKAN' => 'alert-circle', 'DISETUJUI' => 'check', 'DITOLAK' => 'x-circle',
];
$colors = [
  'MENUNGGU_VERIFIKASI' => 'bg-amber-500', 'SEDANG_DIVERIFIKASI' => 'bg-blue-500',
  'PERLU_PERBAIKAN' => 'bg-orange-500', 'DISETUJUI' => 'bg-green-500', 'DITOLAK' => 'bg-red-500',
];
?>
<div class="grid lg:grid-cols-3 gap-5">
  <div class="lg:col-span-2 space-y-5">
    <?= cardOpen() ?>
      <?= cardHeader('<div class="flex flex-wrap items-center justify-between gap-2"><h3 class="text-base font-semibold text-gray-800 font-mono">' . e($r['nomorPengajuan']) . '</h3>' . statusBadge($r['status']) . '</div>') ?>
      <div class="px-5 py-4">
        <h4 class="text-sm font-semibold text-maroon-800 mb-2">Data Pegawai</h4>
        <dl class="grid sm:grid-cols-2 gap-x-6 gap-y-2 text-sm mb-5">
          <div><dt class="text-xs text-gray-500">Nama</dt><dd class="font-medium"><?= e($r['nama']) ?></dd></div>
          <div><dt class="text-xs text-gray-500">NIP</dt><dd class="font-medium font-mono"><?= e($r['nip']) ?></dd></div>
          <div><dt class="text-xs text-gray-500">Pangkat / Golongan</dt><dd class="font-medium"><?= e($r['pangkat']) ?> / <?= e($r['golongan']) ?></dd></div>
          <div><dt class="text-xs text-gray-500">Jabatan</dt><dd class="font-medium"><?= e($r['jabatan']) ?></dd></div>
          <div class="sm:col-span-2"><dt class="text-xs text-gray-500">Unit Kerja</dt><dd class="font-medium"><?= e($r['unitKerja']) ?></dd></div>
        </dl>
        <h4 class="text-sm font-semibold text-maroon-800 mb-2">Data Cuti</h4>
        <dl class="grid sm:grid-cols-2 gap-x-6 gap-y-2 text-sm">
          <div><dt class="text-xs text-gray-500">Jenis Cuti</dt><dd class="font-medium"><?= e($r['jenisNama']) ?></dd></div>
          <div><dt class="text-xs text-gray-500">Jumlah Hari</dt><dd class="font-medium"><?= (int)$r['jumlahHari'] ?> hari</dd></div>
          <div><dt class="text-xs text-gray-500">Tanggal Mulai</dt><dd class="font-medium"><?= formatTanggal($r['tanggalMulai']) ?></dd></div>
          <div><dt class="text-xs text-gray-500">Tanggal Selesai</dt><dd class="font-medium"><?= formatTanggal($r['tanggalSelesai']) ?></dd></div>
          <div class="sm:col-span-2"><dt class="text-xs text-gray-500">Periode</dt><dd class="font-medium"><?= formatPeriode($r['tanggalMulai'], $r['tanggalSelesai']) ?></dd></div>
          <div class="sm:col-span-2"><dt class="text-xs text-gray-500">Alasan / Keperluan</dt><dd class="font-medium"><?= e($r['alasan']) ?></dd></div>
          <div class="sm:col-span-2"><dt class="text-xs text-gray-500">Alamat Selama Cuti</dt><dd class="font-medium"><?= e($r['alamatCuti']) ?></dd></div>
          <div><dt class="text-xs text-gray-500">No. Telepon</dt><dd class="font-medium"><?= e($r['nomorTelepon']) ?></dd></div>
          <div><dt class="text-xs text-gray-500">Pimpinan / Atasan Langsung</dt><dd class="font-medium"><?= e($r['atasanNama'] ?? '-') ?><?php if (!empty($r['atasanJabatan'])): ?><span class="block font-normal text-xs text-gray-500"><?= e($r['atasanJabatan']) ?></span><?php endif; ?><?php if (!empty($r['atasanNip'])): ?><span class="block font-normal font-mono text-[11px] text-gray-400">NIP. <?= e($r['atasanNip']) ?></span><?php endif; ?></dd></div>
          <div><dt class="text-xs text-gray-500">Diajukan Pada</dt><dd class="font-medium"><?= formatDateTime($r['createdAt']) ?></dd></div>
        </dl>
        <?php
        $sigRow = $r['signatures'] ?? [];
        $ttdAtasan = $sigRow['ATASAN'] ?? null;
        $ttdKetua = $sigRow['KETUA'] ?? null;
        $ttdPemohon = $sigRow['PEGAWAI'] ?? null;
        $ketuaInfo = null;
        try { $ketuaInfo = \App\pimpinanKetua(); } catch (\Throwable) { $ketuaInfo = null; }
        $namaKetuaTtd = $ketuaInfo ? (string)$ketuaInfo['nama'] : \App\KETUA_NAMA;
        ?>
        <h4 class="text-sm font-semibold text-maroon-800 mb-2 mt-5">Tanda Tangan Digital</h4>
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3 text-sm">
          <div class="border border-gray-200 rounded-lg p-3">
            <p class="text-xs text-gray-500">Pemohon — Yang Mengajukan</p>
            <p class="font-medium mt-0.5"><?= e($r['nama'] ?? '-') ?></p>
            <?php if ($ttdPemohon): ?>
              <p class="mt-1.5 inline-flex items-center gap-1 text-xs font-medium text-green-700"><i data-lucide="check-circle-2" class="w-4 h-4"></i>Sudah ditandatangani</p>
              <img src="<?= e(privateFileUrl((int)$r['id'], 'signature', 'PEGAWAI')) ?>" alt="TTD pemohon" class="mt-2 max-h-20 w-auto border border-gray-100 rounded bg-white">
              <p class="text-[11px] text-gray-400 mt-1"><?= formatDateTime($ttdPemohon['createdAt']) ?></p>
            <?php else: ?>
              <p class="mt-1.5 inline-flex items-center gap-1 text-xs font-medium text-amber-700"><i data-lucide="pen-line" class="w-4 h-4"></i>Belum ditandatangani</p>
            <?php endif; ?>
          </div>
          <div class="border border-gray-200 rounded-lg p-3">
            <p class="text-xs text-gray-500">Pertimbangan — Atasan Langsung</p>
            <p class="font-medium mt-0.5"><?= e($r['atasanNama'] ?? '-') ?></p>
            <?php if ($ttdAtasan): ?>
              <p class="mt-1.5 inline-flex items-center gap-1 text-xs font-medium text-green-700"><i data-lucide="check-circle-2" class="w-4 h-4"></i>Sudah ditandatangani</p>
              <img src="<?= e(privateFileUrl((int)$r['id'], 'signature', 'ATASAN')) ?>" alt="TTD atasan" class="mt-2 max-h-20 w-auto border border-gray-100 rounded bg-white">
              <p class="text-[11px] text-gray-400 mt-1"><?= formatDateTime($ttdAtasan['createdAt']) ?></p>
            <?php else: ?>
              <p class="mt-1.5 inline-flex items-center gap-1 text-xs font-medium text-amber-700"><i data-lucide="pen-line" class="w-4 h-4"></i>Belum ditandatangani</p>
            <?php endif; ?>
          </div>
          <div class="border border-gray-200 rounded-lg p-3">
            <p class="text-xs text-gray-500">Keputusan — Ketua</p>
            <p class="font-medium mt-0.5"><?= e($namaKetuaTtd) ?></p>
            <?php if ($ttdKetua): ?>
              <p class="mt-1.5 inline-flex items-center gap-1 text-xs font-medium text-green-700"><i data-lucide="check-circle-2" class="w-4 h-4"></i>Sudah ditandatangani</p>
              <img src="<?= e(privateFileUrl((int)$r['id'], 'signature', 'KETUA')) ?>" alt="TTD ketua" class="mt-2 max-h-20 w-auto border border-gray-100 rounded bg-white">
              <p class="text-[11px] text-gray-400 mt-1"><?= formatDateTime($ttdKetua['createdAt']) ?></p>
            <?php else: ?>
              <p class="mt-1.5 inline-flex items-center gap-1 text-xs font-medium text-amber-700"><i data-lucide="pen-line" class="w-4 h-4"></i>Belum ditandatangani</p>
            <?php endif; ?>
          </div>
        </div>
        <?php if (!empty($r['catatanAdmin'])): ?>
        <div class="mt-4 px-4 py-3 rounded-lg bg-orange-50 border border-orange-200 text-sm">
          <p class="font-semibold text-orange-800">Catatan Admin</p>
          <p class="text-orange-900 mt-0.5"><?= e($r['catatanAdmin']) ?></p>
        </div>
        <?php endif; ?>
        <?php if (!empty($r['alasanPenolakan'])): ?>
        <div class="mt-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-sm">
          <p class="font-semibold text-red-800">Alasan Penolakan</p>
          <p class="text-red-900 mt-0.5"><?= e($r['alasanPenolakan']) ?></p>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <?= cardOpen() ?>
      <?= cardHeader('<h3 class="text-base font-semibold text-gray-800">Dokumen Pendukung</h3>') ?>
      <div class="px-5 py-4">
        <?php if (empty($r['documents'])): ?>
        <p class="text-sm text-gray-500">Tidak ada dokumen lampiran.</p>
        <?php else: ?>
        <ul class="space-y-2">
          <?php foreach ($r['documents'] as $d): ?>
          <li>
            <a href="<?= e(privateFileUrl((int)$r['id'], 'document', (string)$d['id'])) ?>" target="_blank" class="flex items-center gap-2.5 border border-gray-200 rounded-lg px-3 py-2.5 hover:border-maroon-300 hover:bg-maroon-50/50 transition-colors">
              <i data-lucide="file-text" class="w-5 h-5 text-maroon-700 flex-shrink-0"></i>
              <span class="min-w-0 flex-1"><span class="block text-sm font-medium truncate"><?= e($d['namaFile']) ?></span>
              <span class="block text-xs text-gray-400"><?= e($d['tipeFile']) ?> • <?= formatFileSize((int)$d['ukuran']) ?></span></span>
              <i data-lucide="external-link" class="w-4 h-4 text-gray-400 flex-shrink-0"></i>
            </a>
          </li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
      </div>
    </div>

    <?php if (($bolehSurat ?? false) && $r['status'] === 'DISETUJUI'): ?>
    <a href="/api/surat-cuti.php?id=<?= (int)$r['id'] ?>" class="flex items-center justify-center gap-2 w-full font-medium rounded-lg px-4 py-2.5 text-sm bg-green-600 hover:bg-green-700 text-white">
      <i data-lucide="download" class="w-4 h-4"></i> Unduh Surat Cuti (PDF)
    </a>
    <a href="/api/surat-cuti-word.php?id=<?= (int)$r['id'] ?>" class="mt-2 flex items-center justify-center gap-2 w-full font-medium rounded-lg px-4 py-2.5 text-sm bg-blue-600 hover:bg-blue-700 text-white">
      <i data-lucide="download" class="w-4 h-4"></i> Unduh Formulir Cuti (Word)
    </a>
    <?php endif; ?>
  </div>

  <div>
    <?= cardOpen() ?>
      <?= cardHeader('<h3 class="text-base font-semibold text-gray-800">Riwayat Proses</h3>') ?>
      <div class="px-5 py-4">
        <?php if (empty($r['histories'])): ?>
        <p class="text-sm text-gray-500">Belum ada riwayat proses.</p>
        <?php else: ?>
        <ol class="relative border-l-2 border-gray-200 ml-2 space-y-5">
          <?php foreach ($r['histories'] as $h): ?>
          <li class="ml-6 relative">
            <span class="absolute -left-[31px] top-0 w-6 h-6 rounded-full flex items-center justify-center text-white <?= $colors[$h['status']] ?? 'bg-gray-400' ?>">
              <i data-lucide="<?= $icons[$h['status']] ?? 'clock' ?>" class="w-[13px] h-[13px]"></i>
            </span>
            <p class="text-sm font-semibold text-gray-800"><?= e(statusLabel($h['status'])) ?></p>
            <?php if (!empty($h['keterangan'])): ?><p class="text-sm text-gray-600 mt-0.5"><?= e($h['keterangan']) ?></p><?php endif; ?>
            <p class="text-xs text-gray-400 mt-0.5"><?= formatDateTime($h['createdAt']) ?></p>
          </li>
          <?php endforeach; ?>
        </ol>
        <?php endif; ?>
      </div>
    </div>
    <?= $slotAksi ?? '' ?>
  </div>
</div>
