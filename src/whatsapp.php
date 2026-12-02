<?php
/** Notifikasi WhatsApp via Fonnte (port dari lib/whatsapp.ts). */

declare(strict_types=1);

namespace App;

/** Normalisasi nomor ke format 62xxx; null bila tidak valid. */
function normalisasiNomorWa(?string $nomor): ?string
{
    if ($nomor === null || $nomor === '') return null;
    $n = preg_replace('/[\s\-()+.]/', '', $nomor);
    if (str_starts_with($n, '0')) $n = '62' . substr($n, 1);
    elseif (str_starts_with($n, '8')) $n = '62' . $n;
    return preg_match('/^62\d{9,13}$/', $n) ? $n : null;
}

/** Kirim satu pesan WA. Tidak melempar error; false bila dilewati/gagal. */
function kirimWa(?string $nomor, string $pesan): bool
{
    $token = WA_FONTTE_TOKEN;
    if ($token === '') return false; // token kosong -> dilewati diam-diam
    $target = normalisasiNomorWa($nomor);
    if (!$target) return false;
    try {
        $ch = curl_init(WA_FONTTE_URL);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query(['target' => $target, 'message' => $pesan]),
            CURLOPT_HTTPHEADER => ['Authorization: ' . $token],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 8,
        ]);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($code < 200 || $code >= 300) return false;
        $json = json_decode((string)$res, true);
        return is_array($json) && ($json['status'] ?? false) === true;
    } catch (\Throwable) {
        return false;
    }
}

/** Kirim pesan ke semua nomor admin di WA_ADMIN_PHONES. */
function kirimWaAdmin(string $pesan): void
{
    foreach (explode(',', WA_ADMIN_PHONES) as $nomor) {
        $nomor = trim($nomor);
        if ($nomor !== '') kirimWa($nomor, $pesan);
    }
}

/** Kepala pesan e-CUTI. */
function waIntro(string $judul): string
{
    return "*e-CUTI PA SAMARINDA*\n$judul\n" . str_repeat('─', 27);
}
