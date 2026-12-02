<?php
/** Kalender hari libur & cuti bersama 2026 (port dari lib/hariLibur.ts, SKB 3 Menteri 19 Sep 2025). */

declare(strict_types=1);

namespace App;

const LIBUR_NASIONAL_2026 = [
  '01-01' => 'Tahun Baru 2026 Masehi',
  '01-16' => 'Isra Mikraj Nabi Muhammad SAW',
  '02-17' => 'Tahun Baru Imlek 2577 Kongzili',
  '03-19' => 'Hari Suci Nyepi (Tahun Baru Saka 1948)',
  '03-21' => 'Idulfitri 1447 H',
  '03-22' => 'Idulfitri 1447 H',
  '04-03' => 'Wafat Yesus Kristus',
  '04-05' => 'Kebangkitan Yesus Kristus (Paskah)',
  '05-01' => 'Hari Buruh Internasional',
  '05-14' => 'Kenaikan Yesus Kristus',
  '05-27' => 'Iduladha 1447 H',
  '05-31' => 'Hari Raya Waisak 2570 BE',
  '06-01' => 'Hari Lahir Pancasila',
  '06-16' => '1 Muharam Tahun Baru Islam 1448 H',
  '08-17' => 'Proklamasi Kemerdekaan',
  '08-25' => 'Maulid Nabi Muhammad SAW',
  '12-25' => 'Kelahiran Yesus Kristus',
];

const CUTI_BERSAMA_2026 = [
  '02-16' => 'Cuti Bersama Imlek',
  '03-18' => 'Cuti Bersama Nyepi',
  '03-20' => 'Cuti Bersama Idulfitri',
  '03-23' => 'Cuti Bersama Idulfitri',
  '03-24' => 'Cuti Bersama Idulfitri',
  '05-15' => 'Cuti Bersama Kenaikan Yesus Kristus',
  '05-28' => 'Cuti Bersama Iduladha',
  '12-24' => 'Cuti Bersama Natal',
];

/**
 * Info libur untuk tanggal tertentu.
 * @return array{nama:string,jenis:'NASIONAL'|'BERSAMA'}|null
 */
function detailHariLibur(int $tahun, int $bulan, int $tgl): ?array
{
    if ($tahun !== 2026) return null;
    $key = sprintf('%02d-%02d', $bulan, $tgl);
    if (isset(LIBUR_NASIONAL_2026[$key])) return ['nama' => LIBUR_NASIONAL_2026[$key], 'jenis' => 'NASIONAL'];
    if (isset(CUTI_BERSAMA_2026[$key])) return ['nama' => CUTI_BERSAMA_2026[$key], 'jenis' => 'BERSAMA'];
    return null;
}
