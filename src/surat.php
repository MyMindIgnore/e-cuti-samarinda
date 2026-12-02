<?php
/**
 * PDF Surat Izin Cuti via FPDF (gaya surat resmi).
 * Mengikuti template Surat-Cuti-*.docx: kop + garis ganda, judul,
 * nomor, pembuka, daftar data, penutup, ttd Ketua, tembusan.
 */

declare(strict_types=1);

namespace App;

function buatSuratCutiPdf(array $d): \Fpdf\Fpdf
{
    $pdf = new \Fpdf\Fpdf('P', 'mm', 'A4');
    $pdf->SetAutoPageBreak(true, 15);
    $pdf->SetMargins(15, 10, 15);
    $pdf->AddPage();

    $X = 15;
    $W = 180;

    // ---------------- Kop + logo ----------------
    $logoH = 22.0;
    $logoFile = dirname(__DIR__) . '/public/assets/img/logo-pa-samarinda.png';
    if (is_file($logoFile)) {
        $pdf->Image($logoFile, $X, 10, 0, $logoH);
    }
    $pdf->SetY(10 + ($logoH - 16) / 2);
    $pdf->SetFont('Times', 'B', 13);
    $pdf->SetX($X);
    $pdf->Cell($W, 6, INSTANSI, 0, 1, 'C');
    $pdf->SetFont('Times', '', 10);
    $pdf->SetX($X);
    $pdf->Cell($W, 5, 'Jl. Juanda No. 64, Samarinda, Kalimantan Timur', 0, 1, 'C');
    $pdf->SetX($X);
    $pdf->Cell($W, 5, 'Telp. (0541) 742018 | Email: pa.samarinda@gmail.com', 0, 1, 'C');
    $y = 10 + $logoH + 1;
    $pdf->SetLineWidth(0.8);
    $pdf->Line($X, $y, $X + $W, $y);
    $pdf->SetLineWidth(0.3);
    $pdf->Line($X, $y + 1.5, $X + $W, $y + 1.5);
    $pdf->SetY($y + 3.5);

    // ---------------- Judul + Nomor ----------------
    $pdf->SetFont('Times', 'B', 13);
    $pdf->SetX($X);
    $pdf->Cell($W, 6, 'SURAT IZIN CUTI', 0, 1, 'C');
    $tglSetuju = !empty($d['tanggalPersetujuan']) ? toDate($d['tanggalPersetujuan']) : new \DateTime();
    $tglStr = (int)$tglSetuju->format('j') . ' ' . NAMA_BULAN[(int)$tglSetuju->format('n') - 1] . ' ' . $tglSetuju->format('Y');
    $pdf->SetFont('Times', '', 11);
    $pdf->SetX($X);
    $pdf->Cell($W, 6, 'Nomor: ' . (string)$d['nomorPengajuan'] . '/KPA.W17-A1/' . $tglSetuju->format('Y'), 0, 1, 'C');
    $pdf->Ln(2);

    // ---------------- Pembuka ----------------
    $pdf->SetX($X);
    $pdf->MultiCell($W, 5.5, 'Yang bertanda tangan di bawah ini, Ketua Pengadilan Agama Samarinda Kelas I-A, memberikan izin cuti kepada:', 0, 'L');
    $pdf->Ln(1);

    // ---------------- Data ----------------
    $mulai = toDate($d['tanggalMulai']);
    $selesai = toDate($d['tanggalSelesai']);
    $hari = (int)$d['jumlahHari'];
    $pkt = trim((string)$d['pangkat']);
    $golRuang = ($pkt !== '' && $pkt !== '-') ? $pkt . '/ ' . (string)$d['golongan'] : (string)$d['golongan'];
    $baris = function (string $label, string $value) use ($pdf, $X, $W) {
        $pdf->SetFont('Times', '', 11);
        $pdf->SetX($X);
        $pdf->Cell(42, 5.5, $label);
        $pdf->MultiCell($W - 42, 5.5, ': ' . $value, 0, 'L');
    };
    $baris('Nama', (string)$d['nama']);
    $baris('NIP', (string)$d['nip']);
    $baris('Pangkat / Golongan', $golRuang);
    $baris('Jabatan', (string)$d['jabatan']);
    $baris('Unit Kerja', (string)$d['unitKerja']);
    $baris('Jenis Cuti', (string)$d['jenisNama']);
    $baris('Lama Cuti', $hari . '(' . trim(terbilang($hari)) . ') hari kerja');
    $baris('Tanggal Cuti', formatTanggal($mulai) . ' s.d. ' . formatTanggal($selesai));
    $baris('Keperluan / Alasan', (string)$d['alasan']);
    $baris('Pimpinan yang Dituju', trim((string)($d['atasanNama'] ?? '')) !== '' ? (string)$d['atasanNama'] : '-');
    $baris('Alamat Selama Cuti', (string)$d['alamatCuti']);
    $baris('No. Telepon', (string)$d['nomorTelepon']);
    $pdf->Ln(1);

    // ---------------- Penutup ----------------
    $pdf->SetX($X);
    $pdf->MultiCell($W, 5.5, 'Demikian surat izin cuti ini dibuat untuk dipergunakan sebagaimana mestinya. Selama menjalankan cuti, yang bersangkutan tetap dapat dihubungi pada alamat dan nomor telepon di atas.', 0, 'L');
    $pdf->Ln(1);

    // ---------------- TTD pemohon (rata kanan) ----------------
    $pdf->SetX($X);
    $pdf->Cell($W, 5.5, 'Samarinda, ' . $tglStr, 0, 1, 'R');
    $pdf->SetX($X);
    $pdf->Cell($W, 5.5, 'Yang mengajukan cuti,', 0, 1, 'R');
    $pdf->Ln(15);
    $pdf->SetFont('Times', 'BU', 11);
    $pdf->SetX($X);
    $pdf->Cell($W, 5.5, '(' . (string)$d['nama'] . ')', 0, 1, 'R');
    $pdf->SetFont('Times', '', 11);
    $pdf->SetX($X);
    $pdf->Cell($W, 5.5, 'NIP. ' . (string)$d['nip'], 0, 1, 'R');
    $pdf->Ln(2);

    // ---------------- Tembusan ----------------
    $pdf->SetFont('Times', '', 10);
    $pdf->SetX($X);
    $pdf->Cell($W, 5, 'Tembusan:', 0, 1, 'L');
    $pdf->SetX($X);
    $pdf->Cell($W, 5, '1. Arsip', 0, 1, 'L');

    return $pdf;
}
