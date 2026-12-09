<?php
/** Serve private leave documents and signatures after checking session and request access. */
declare(strict_types=1);

namespace App;

require_once __DIR__ . '/../../src/bootstrap.php';
$user = requireApiUser();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') jsonError('Metode tidak didukung.', 405);

$requestId = (int)q('requestId');
$type = q('type');
if ($requestId <= 0 || !in_array($type, ['document', 'signature'], true)) jsonError('Parameter file tidak valid.', 400);

$request = ambilPengajuan($requestId);
if (!$request) jsonError('Pengajuan tidak ditemukan.', 404);

if (!bolehAksesPengajuan($user, $request)) jsonError('Akses ditolak.', 403);

$storedPath = '';
$downloadName = '';
$inline = false;
if ($type === 'document') {
    $documentId = (int)q('documentId');
    if ($documentId <= 0) jsonError('ID dokumen tidak valid.', 400);
    $st = pdo()->prepare('SELECT namaFile,filePath,tipeFile FROM leave_documents WHERE id=? AND leaveRequestId=?');
    $st->execute([$documentId, $requestId]);
    $document = $st->fetch();
    if (!$document) jsonError('Dokumen tidak ditemukan.', 404);
    $storedPath = (string)$document['filePath'];
    $downloadName = (string)$document['namaFile'];
} else {
    $role = strtoupper(q('peran'));
    if (!in_array($role, ['PEGAWAI', 'ATASAN', 'KETUA'], true)) jsonError('Jenis tanda tangan tidak valid.', 400);
    $st = pdo()->prepare('SELECT imagePath FROM signatures WHERE leaveRequestId=? AND peran=? LIMIT 1');
    $st->execute([$requestId, $role]);
    $storedPath = (string)($st->fetchColumn() ?: '');
    if ($storedPath === '') jsonError('Tanda tangan tidak ditemukan.', 404);
    $downloadName = 'ttd-' . strtolower($role) . '.png';
    $inline = true;
}

$path = privateStoredFilePath($storedPath);
if ($path === null) jsonError('File tidak ditemukan.', 404);
$finfo = new \finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($path) ?: 'application/octet-stream';
if ($type === 'signature' && $mime !== 'image/png') jsonError('Format tanda tangan tidak valid.', 415);
if ($type === 'document' && !in_array($mime, ['application/pdf', 'image/jpeg', 'image/png'], true)) jsonError('Format dokumen tidak didukung.', 415);

$downloadName = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($downloadName)) ?: 'dokumen';
header('Content-Type: ' . $mime);
header('Content-Length: ' . (string)filesize($path));
header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $downloadName . '"');
header('Cache-Control: private, no-store, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');
readfile($path);
exit;
