<?php
/**
 * Word (.docx) Formulir Permintaan dan Pemberian Cuti.
 * Memakai src/templates/formulir-cuti.docx sebagai template tetap,
 * lalu mengisi sel/paragraf per posisi via DOM + ZipArchive.
 */

declare(strict_types=1);

namespace App;

const DOCX_NS = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
const DOCX_RELS_NS = 'http://schemas.openxmlformats.org/package/2006/relationships';
const DOCX_REL_IMAGE = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships/image';

/** Ambil teks gabungan sebuah <w:p>. */
function docxParaGet(\DOMElement $p): string
{
    $t = '';
    foreach ($p->getElementsByTagNameNS(DOCX_NS, 't') as $tt) $t .= $tt->nodeValue;
    return $t;
}

/** Ambil salinan rPr dari run pertama paragraf (atau null). */
function docxFirstRpr(\DOMDocument $doc, \DOMElement $p): ?\DOMElement
{
    foreach ($p->childNodes as $ch) {
        if ($ch instanceof \DOMElement && $ch->localName === 'r') {
            foreach ($ch->childNodes as $g) {
                if ($g instanceof \DOMElement && $g->localName === 'rPr') return $g->cloneNode(true);
            }
            return null;
        }
    }
    return null;
}

/** Tulis ulang isi teks sebuah <w:p> (pPr dipertahankan). */
function docxParaSet(\DOMDocument $doc, \DOMElement $p, string $text): void
{
    $rpr = docxFirstRpr($doc, $p);
    foreach (iterator_to_array($p->childNodes) as $ch) {
        if ($ch instanceof \DOMElement && $ch->localName === 'r') $p->removeChild($ch);
    }
    $r = $doc->createElementNS(DOCX_NS, 'w:r');
    if ($rpr !== null) $r->appendChild($rpr);
    $t = $doc->createElementNS(DOCX_NS, 'w:t');
    if ($text !== trim($text)) $t->setAttribute('xml:space', 'preserve');
    $t->appendChild($doc->createTextNode($text));
    $r->appendChild($t);
    $p->appendChild($r);
}

/** Tulis ulang sel <w:tc> dengan daftar baris (paragraf yg ada dipakai ulang). */
function docxCellSet(\DOMDocument $doc, \DOMElement $tc, array $lines): void
{
    $paras = [];
    foreach ($tc->childNodes as $ch) {
        if ($ch instanceof \DOMElement && $ch->localName === 'p') $paras[] = $ch;
    }
    if (count($paras) === 0) {
        $paras[] = $doc->createElementNS(DOCX_NS, 'w:p');
        $tc->appendChild($paras[0]);
    }
    while (count($paras) < count($lines)) {
        /** @var \DOMElement $clone */
        $clone = $paras[count($paras) - 1]->cloneNode(true);
        $tc->appendChild($clone);
        $paras[] = $clone;
    }
    foreach ($paras as $i => $p) {
        docxParaSet($doc, $p, $i < count($lines) ? (string)$lines[$i] : '');
    }
}

/** Pastikan paragraf sel rata tengah (untuk NIP penanda tangan). */
function docxParaCenter(\DOMDocument $doc, \DOMElement $p): void
{
    $ppr = null;
    foreach ($p->childNodes as $ch) {
        if ($ch instanceof \DOMElement && $ch->localName === 'pPr') { $ppr = $ch; break; }
    }
    if ($ppr === null) {
        $ppr = $doc->createElementNS(DOCX_NS, 'w:pPr');
        $p->insertBefore($ppr, $p->firstChild);
    }
    $jc = null;
    foreach ($ppr->childNodes as $ch) {
        if ($ch instanceof \DOMElement && $ch->localName === 'jc') { $jc = $ch; break; }
    }
    if ($jc === null) {
        $jc = $doc->createElementNS(DOCX_NS, 'w:jc');
        $ppr->appendChild($jc);
    }
    $jc->setAttribute('w:val', 'center');
}

/** Daftar elemen <w:p> di dalam sel <w:tc>. */
function docxCellParas(\DOMElement $tc): array
{
    $out = [];
    foreach ($tc->childNodes as $ch) {
        if ($ch instanceof \DOMElement && $ch->localName === 'p') $out[] = $ch;
    }
    return $out;
}

/**
 * Bangun fragmen <w:r> berisi gambar inline untuk tanda tangan.
 * $rId = id relasi gambar (mis. rId8). Ukuran dibatasi lebar 4,2 cm & tinggi 1,8 cm.
 */
function docxTtdRunXml(string $rId, int $docPrId, string $nama, int $pxW, int $pxH): string
{
    $cx = max(1, (int)($pxW * 9525));
    $cy = max(1, (int)($pxH * 9525));
    $skala = min(1512000 / $cx, 648000 / $cy, 1.0);
    $cx = (int)($cx * $skala);
    $cy = (int)($cy * $skala);
    $nm = htmlspecialchars($nama, ENT_XML1 | ENT_COMPAT, 'UTF-8');
    return '<w:r xmlns:w="' . DOCX_NS . '"'
        . ' xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing"'
        . ' xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"'
        . ' xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture"'
        . ' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<w:drawing><wp:inline distT="0" distB="0" distL="0" distR="0">'
        . '<wp:extent cx="' . $cx . '" cy="' . $cy . '"/>'
        . '<wp:docPr id="' . $docPrId . '" name="' . $nm . '"/>'
        . '<a:graphic><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture">'
        . '<pic:pic><pic:nvPicPr><pic:cNvPr id="' . $docPrId . '" name="' . $nm . '"/>'
        . '<pic:cNvPicPr/></pic:nvPicPr>'
        . '<pic:blipFill><a:blip r:embed="' . $rId . '"/>'
        . '<a:stretch><a:fillRect/></a:stretch></pic:blipFill>'
        . '<pic:spPr><a:xfrm><a:off x="0" y="0"/>'
        . '<a:ext cx="' . $cx . '" cy="' . $cy . '"/>'
        . '</a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr>'
        . '</pic:pic></a:graphicData></a:graphic>'
        . '</wp:inline></w:drawing></w:r>';
}

/** Ganti isi paragraf dengan satu run gambar (paragraf ikut rata tengah). */
function docxParaSetImage(\DOMDocument $doc, \DOMElement $p, string $runXml): void
{
    foreach (iterator_to_array($p->childNodes) as $ch) {
        if ($ch instanceof \DOMElement && $ch->localName === 'r') $p->removeChild($ch);
    }
    $tmp = new \DOMDocument('1.0', 'UTF-8');
    if (!@$tmp->loadXML($runXml)) throw new \RuntimeException('Fragmen gambar tidak valid.');
    $imp = $doc->importNode($tmp->documentElement, true);
    if ($imp instanceof \DOMElement) $p->appendChild($imp);
    docxParaCenter($doc, $p);
}

/**
 * Isi template formulir cuti dan kembalikan biner .docx.
 */
function buatSuratCutiDocx(array $d): string
{
    $tpl = __DIR__ . '/templates/formulir-cuti.docx';
    $zip = new \ZipArchive();
    if ($zip->open($tpl) !== true) throw new \RuntimeException('Template formulir tidak ditemukan.');
    $xml = $zip->getFromName('word/document.xml');
    $relsXml = $zip->getFromName('word/_rels/document.xml.rels');
    $files = [];
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = $zip->getNameIndex($i);
        if ($name === 'word/document.xml' || $name === 'word/_rels/document.xml.rels') continue;
        $files[$name] = $zip->getFromIndex($i);
    }
    $zip->close();
    if ($xml === false || $relsXml === false) throw new \RuntimeException('Isi template rusak.');

    $doc = new \DOMDocument('1.0', 'UTF-8');
    $doc->preserveWhiteSpace = false;
    if (!$doc->loadXML($xml)) throw new \RuntimeException('Isi template rusak.');
    $xp = new \DOMXPath($doc);
    $xp->registerNamespace('w', DOCX_NS);

    // Relasi dokumen (untuk mendaftarkan gambar tanda tangan)
    $rels = new \DOMDocument('1.0', 'UTF-8');
    $rels->preserveWhiteSpace = false;
    if (!$rels->loadXML($relsXml)) throw new \RuntimeException('Isi template rusak.');
    $rIdMax = 0;
    foreach ($rels->getElementsByTagNameNS(DOCX_RELS_NS, 'Relationship') as $rel) {
        /** @var \DOMElement $rel */
        if (preg_match('/^rId(\d+)$/', $rel->getAttribute('Id'), $m)) $rIdMax = max($rIdMax, (int)$m[1]);
    }
    $daftarkanGambar = function (string $namaFile, string $biner) use ($rels, &$rIdMax): string {
        $rIdMax++;
        $rId = 'rId' . $rIdMax;
        $el = $rels->createElementNS(DOCX_RELS_NS, 'Relationship');
        $el->setAttribute('Id', $rId);
        $el->setAttribute('Type', DOCX_REL_IMAGE);
        $el->setAttribute('Target', 'media/' . $namaFile);
        $rels->documentElement->appendChild($el);
        return $rId;
    };

    $tbl = function (int $n) use ($xp): \DOMElement {
        $el = $xp->query('(//w:tbl)[' . $n . ']')->item(0);
        if (!$el instanceof \DOMElement) throw new \RuntimeException('Struktur template berubah (T' . $n . ').');
        return $el;
    };
    $cell = function (\DOMElement $t, int $r, int $c) use ($xp): \DOMElement {
        $el = $xp->query('./w:tr[' . $r . ']/w:tc[' . $c . ']', $t)->item(0);
        if (!$el instanceof \DOMElement) throw new \RuntimeException('Struktur template berubah.');
        return $el;
    };

    $tglSetuju = !empty($d['tanggalPersetujuan']) ? toDate($d['tanggalPersetujuan']) : new \DateTime();
    $tglStr = (int)$tglSetuju->format('j') . ' ' . NAMA_BULAN[(int)$tglSetuju->format('n') - 1] . ' ' . $tglSetuju->format('Y');
    $mulai = toDate($d['tanggalMulai']);
    $selesai = toDate($d['tanggalSelesai']);
    $tahun = (int)$mulai->format('Y');

    // Kepala: tanggal + nomor blanko
    foreach ($xp->query('/w:document/w:body/w:p') as $p) {
        /** @var \DOMElement $p */
        $t = docxParaGet($p);
        if (str_starts_with($t, 'Samarinda,')) docxParaSet($doc, $p, 'Samarinda, ' . $tglStr);
        elseif (str_starts_with($t, 'NOMOR :')) docxParaSet($doc, $p, 'NOMOR : ............/KPA.W17-A1/KP5.3/............/' . $tglSetuju->format('Y'));
    }

    // T1 DATA PEGAWAI
    $t1 = $tbl(1);
    $pkt = trim((string)$d['pangkat']);
    $gol = ($pkt !== '' && $pkt !== '-') ? $pkt . ' / ' . (string)$d['golongan'] : (string)$d['golongan'];
    docxCellSet($doc, $cell($t1, 2, 2), [(string)$d['nama']]);
    docxCellSet($doc, $cell($t1, 2, 4), [(string)$d['nip']]);
    docxCellSet($doc, $cell($t1, 3, 2), [(string)$d['jabatan']]);
    docxCellSet($doc, $cell($t1, 3, 4), [$gol]);
    docxCellSet($doc, $cell($t1, 4, 2), [(string)$d['unitKerja']]);
    docxCellSet($doc, $cell($t1, 4, 4), ['-']);

    // T2 JENIS CUTI (√ pada yang dipilih)
    $norm = function (string $s): string { return strtoupper(str_replace(' ', '', $s)); };
    $dipilih = $norm((string)$d['jenisNama']);
    $daftar = ['CUTI TAHUNAN', 'CUTI BESAR', 'CUTI SAKIT', 'CUTI MELAHIRKAN', 'CUTI KARENA ALASAN PENTING', 'CUTI DILUAR TANGGUNGAN NEGARA'];
    $pos = [[2, 2], [2, 4], [3, 2], [3, 4], [4, 2], [4, 4]];
    $t2 = $tbl(2);
    foreach ($daftar as $k => $nama) {
        docxCellSet($doc, $cell($t2, $pos[$k][0], $pos[$k][1]), [$norm($nama) === $dipilih ? '√' : '']);
    }

    // T3 ALASAN
    docxCellSet($doc, $cell($tbl(3), 2, 1), [(string)$d['alasan']]);

    // T4 LAMANYA
    $t4 = $tbl(4);
    docxCellSet($doc, $cell($t4, 2, 2), [(int)$d['jumlahHari'] . ' Hari/Bulan/Tahun *']);
    docxCellSet($doc, $cell($t4, 2, 4), [formatTanggal($mulai)]);
    docxCellSet($doc, $cell($t4, 2, 6), [formatTanggal($selesai)]);

    // T5 CATATAN (tahun-2 s.d. tahun + sisa)
    $t5 = $tbl(5);
    foreach ([$tahun - 2, $tahun - 1, $tahun] as $i => $th) {
        $j = hitungJatah((int)$d['employeeId'], (int)$d['leaveTypeId'], $th);
        docxCellSet($doc, $cell($t5, 4 + $i, 1), [(string)$th]);
        docxCellSet($doc, $cell($t5, 4 + $i, 2), [$j['hak'] > 0 ? (string)$j['sisa'] : '-']);
    }

    // T6 ALAMAT + TTD pemohon
    $t6 = $tbl(6);
    docxCellSet($doc, $cell($t6, 3, 1), ['', (string)$d['alamatCuti']]);
    docxCellSet($doc, $cell($t6, 3, 2), [(string)$d['nomorTelepon']]);
    $sigPemohon = $cell($t6, 2, 3);
    docxCellSet($doc, $sigPemohon, ['Hormat saya,', '', '', '', '', '(' . (string)$d['nama'] . ')', 'NIP. ' . (string)$d['nip']]);
    $parasPemohon = docxCellParas($sigPemohon);
    if (isset($parasPemohon[6])) docxParaCenter($doc, $parasPemohon[6]);

    // Gambar tanda tangan (opsional): $d['ttdAtasan'] / $d['ttdKetua'] / $d['ttdPegawai'] = path file PNG
    $ttdAtasan = null;
    $ttdKetua = null;
    $ttdPegawai = null;
    foreach (['ttdAtasan' => 'ttd_atasan.png', 'ttdKetua' => 'ttd_ketua.png', 'ttdPegawai' => 'ttd_pegawai.png'] as $kunci => $namaFile) {
        $jalur = $d[$kunci] ?? null;
        if (!is_string($jalur) || !is_file($jalur)) continue;
        $bin = @file_get_contents($jalur);
        $uk = $bin !== false ? @getimagesizefromstring($bin) : false;
        if ($bin === false || $uk === false || ($uk[0] ?? 0) < 1 || ($uk[1] ?? 0) < 1) continue;
        $files['word/media/' . $namaFile] = $bin;
        $rid = $daftarkanGambar($namaFile, $bin);
        if ($kunci === 'ttdAtasan') $ttdAtasan = [$rid, (int)$uk[0], (int)$uk[1]];
        elseif ($kunci === 'ttdKetua') $ttdKetua = [$rid, (int)$uk[0], (int)$uk[1]];
        else $ttdPegawai = [$rid, (int)$uk[0], (int)$uk[1]];
    }
    if ($ttdPegawai !== null && isset($parasPemohon[4])) {
        docxParaSetImage($doc, $parasPemohon[4], docxTtdRunXml($ttdPegawai[0], 1000, 'Tanda Tangan Pemohon', $ttdPegawai[1], $ttdPegawai[2]));
    }

    // T7 PERTIMBANGAN ATASAN
    $jabAtasan = trim((string)($d['atasanJabatan'] ?? ''));
    if ($jabAtasan === '' || $jabAtasan === '-') $jabAtasan = 'Atasan Langsung';
    $t7 = $tbl(7);
    docxCellSet($doc, $cell($t7, 3, 1), ['√']);
    $selAtasan = $cell($t7, 4, 2);
    docxCellSet($doc, $selAtasan, [$jabAtasan, '', '', '', '', '(' . (string)($d['atasanNama'] ?? '-') . ')', 'NIP. ' . (string)($d['atasanNip'] ?? '-')]);
    if ($ttdAtasan !== null) {
        $paras = docxCellParas($selAtasan);
        if (isset($paras[4])) docxParaSetImage($doc, $paras[4], docxTtdRunXml($ttdAtasan[0], 1001, 'Tanda Tangan Atasan', $ttdAtasan[1], $ttdAtasan[2]));
    }

    // T8 KEPUTUSAN PEJABAT (nama Ketua diambil dari data pimpinan berjabatan Ketua bila ada)
    $t8 = $tbl(8);
    docxCellSet($doc, $cell($t8, 3, 1), ['√']);
    $ketuaRow = null;
    try { $ketuaRow = pimpinanKetua(); } catch (\Throwable) { $ketuaRow = null; }
    $namaKetua = $ketuaRow ? (string)$ketuaRow['nama'] : KETUA_NAMA;
    $nipKetua = ($ketuaRow && trim((string)($ketuaRow['nip'] ?? '')) !== '') ? (string)$ketuaRow['nip'] : KETUA_NIP;
    $selKetua = $cell($t8, 4, 2);
    docxCellSet($doc, $selKetua, ['Ketua P.A Samarinda', '', '', '', '', '(' . $namaKetua . ')', 'NIP. ' . $nipKetua]);
    if ($ttdKetua !== null) {
        $paras = docxCellParas($selKetua);
        if (isset($paras[4])) docxParaSetImage($doc, $paras[4], docxTtdRunXml($ttdKetua[0], 1002, 'Tanda Tangan Ketua', $ttdKetua[1], $ttdKetua[2]));
    }

    $files['word/_rels/document.xml.rels'] = $rels->saveXML();
    $baru = $doc->saveXML();
    $tmp = tempnam(sys_get_temp_dir(), 'cuti') . '.docx';
    $out = new \ZipArchive();
    if ($out->open($tmp, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) throw new \RuntimeException('Gagal membuat berkas Word.');
    foreach ($files as $name => $data) {
        if (str_ends_with($name, '/')) continue;
        $out->addFromString($name, $data);
    }
    $out->addFromString('word/document.xml', $baru);
    $out->close();
    $bin = file_get_contents($tmp);
    @unlink($tmp);
    if ($bin === false) throw new \RuntimeException('Gagal membuat berkas Word.');
    return $bin;
}
