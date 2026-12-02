<?php
/** Konstanta aplikasi (port dari lib/constants.ts + WARNA_JENIS). */

declare(strict_types=1);

namespace App;

const STATUS_LIST = ['MENUNGGU_VERIFIKASI', 'SEDANG_DIVERIFIKASI', 'PERLU_PERBAIKAN', 'DISETUJUI', 'DITOLAK'];

const STATUS_LABEL = [
  'MENUNGGU_VERIFIKASI' => 'Menunggu Verifikasi',
  'SEDANG_DIVERIFIKASI' => 'Sedang Diverifikasi',
  'PERLU_PERBAIKAN'     => 'Perlu Perbaikan',
  'DISETUJUI'           => 'Disetujui',
  'DITOLAK'             => 'Ditolak',
];

// Kelas Tailwind untuk badge status
const STATUS_BADGE = [
  'MENUNGGU_VERIFIKASI' => 'bg-amber-100 text-amber-800 border-amber-200',
  'SEDANG_DIVERIFIKASI' => 'bg-blue-100 text-blue-800 border-blue-200',
  'PERLU_PERBAIKAN'     => 'bg-orange-100 text-orange-800 border-orange-200',
  'DISETUJUI'           => 'bg-green-100 text-green-800 border-green-200',
  'DITOLAK'             => 'bg-red-100 text-red-800 border-red-200',
];

const STATUS_DOT = [
  'MENUNGGU_VERIFIKASI' => 'bg-amber-500',
  'SEDANG_DIVERIFIKASI' => 'bg-blue-500',
  'PERLU_PERBAIKAN'     => 'bg-orange-500',
  'DISETUJUI'           => 'bg-green-500',
  'DITOLAK'             => 'bg-red-500',
];

const STATUS_DIPROSES = ['MENUNGGU_VERIFIKASI', 'SEDANG_DIVERIFIKASI', 'PERLU_PERBAIKAN'];
const STATUS_FINAL    = ['DISETUJUI', 'DITOLAK'];

const HAK_CUTI_TAHUNAN_DEFAULT = 12;
const MAX_FILE_SIZE = 5 * 1024 * 1024; // 5 MB
const ALLOWED_FILE_TYPES = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png'];
const ALLOWED_FILE_EXT   = ['pdf', 'jpg', 'jpeg', 'png'];

const NAMA_BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const NAMA_HARI  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

// Warna per jenis cuti untuk kalender (port dari CalendarView.tsx)
const WARNA_JENIS = [
  'Cuti Tahunan'                => 'bg-green-100 text-green-800 border-green-300',
  'Cuti Sakit'                  => 'bg-red-100 text-red-800 border-red-300',
  'Cuti Besar'                  => 'bg-purple-100 text-purple-800 border-purple-300',
  'Cuti Melahirkan'             => 'bg-pink-100 text-pink-800 border-pink-300',
  'Cuti Karena Alasan Penting'  => 'bg-orange-100 text-orange-800 border-orange-300',
  'Cuti di Luar Tanggungan Negara' => 'bg-gray-200 text-gray-800 border-gray-400',
];
const WARNA_JENIS_DEFAULT = 'bg-gray-100 text-gray-700 border-gray-300';

function statusLabel(string $status): string
{
    return STATUS_LABEL[$status] ?? $status;
}

function statusBadgeClass(string $status): string
{
    return STATUS_BADGE[$status] ?? 'bg-gray-100 text-gray-700 border-gray-300';
}

function warnaJenis(string $nama): string
{
    return WARNA_JENIS[$nama] ?? WARNA_JENIS_DEFAULT;
}
