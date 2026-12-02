<?php
/** Helper format & utilitas umum (port dari lib/utils.ts). */

declare(strict_types=1);

namespace App;

use DateTime;

/** Escape HTML. */
function e(?string $s): string
{
    return htmlspecialchars((string)($s ?? ''), ENT_QUOTES, 'UTF-8');
}

function toDate(string|DateTime $t): DateTime
{
    return $t instanceof DateTime ? $t : new DateTime($t);
}

/** "10 Februari 2026" */
function formatTanggal(string|DateTime|null $t): string
{
    if (!$t) return '-';
    $d = toDate($t);
    return ((int)$d->format('j')) . ' ' . NAMA_BULAN[(int)$d->format('n') - 1] . ' ' . $d->format('Y');
}

/** "Senin, 10 Februari 2026" */
function formatTanggalHari(string|DateTime|null $t): string
{
    if (!$t) return '-';
    $d = toDate($t);
    return NAMA_HARI[(int)$d->format('w')] . ', ' . formatTanggal($d);
}

/** "10 Feb 2026 - 13 Feb 2026" */
function formatPeriode(string|DateTime $mulai, string|DateTime $selesai): string
{
    $f = function (DateTime $d): string {
        return ((int)$d->format('j')) . ' ' . mb_substr(NAMA_BULAN[(int)$d->format('n') - 1], 0, 3) . ' ' . $d->format('Y');
    };
    return $f(toDate($mulai)) . ' - ' . $f(toDate($selesai));
}

/** "17 Sep 2026, 14:30" */
function formatDateTime(string|DateTime|null $t): string
{
    if (!$t) return '-';
    $d = toDate($t);
    return ((int)$d->format('j')) . ' ' . mb_substr(NAMA_BULAN[(int)$d->format('n') - 1], 0, 3) . ' ' . $d->format('Y') . ', ' . $d->format('H:i');
}

/** "2026-02-10" — format untuk <input type="date"> */
function toInputDate(string|DateTime|null $t): string
{
    if (!$t) return '';
    return toDate($t)->format('Y-m-d');
}

/** Jumlah hari inklusif. */
function hitungJumlahHari(string|DateTime $mulai, string|DateTime $selesai): int
{
    $m = toDate($mulai)->setTime(0, 0, 0);
    $s = toDate($selesai)->setTime(0, 0, 0);
    $diff = (int)floor(($s->getTimestamp() - $m->getTimestamp()) / 86400) + 1;
    return $diff > 0 ? $diff : 0;
}

function formatFileSize(int $bytes): string
{
    if ($bytes < 1024) return $bytes . ' B';
    if ($bytes < 1024 * 1024) return number_format($bytes / 1024, 1) . ' KB';
    return number_format($bytes / 1024 / 1024, 2) . ' MB';
}

/** Terbilang Indonesia 0-99 (untuk surat cuti). */
function terbilang(int $n): string
{
    $kata = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
    if ($n < 12) return $kata[$n];
    if ($n < 20) return terbilang($n - 10) . ' belas';
    if ($n < 100) {
        $s = terbilang((int)($n / 10)) . ' puluh';
        $r = $n % 10;
        return $r ? $s . ' ' . terbilang($r) : $s;
    }
    return (string)$n;
}

/** Pesan kilat untuk halaman berikutnya (ditampilkan sebagai toast). */
function setFlash(string $msg, string $type = 'success'): void
{
    startSession();
    $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
}

/** Redirect + hentikan eksekusi. */
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/** Nilai query string yang aman. */
function q(string $key, string $default = ''): string
{
    $v = $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

/** Nilai POST yang aman. */
function post(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

/** Respon JSON + hentikan eksekusi. */
function json(mixed $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Respon error JSON. */
function jsonError(string $message, int $status = 400): void
{
    json(['error' => $message], $status);
}
