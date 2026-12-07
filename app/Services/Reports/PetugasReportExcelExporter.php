<?php

namespace App\Services\Reports;

use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\Response;

class PetugasReportExcelExporter
{
  private const COLOR_DEEP_FOREST = '0D2318';
  private const COLOR_EMERALD = '1A6B3C';
  private const COLOR_SOFT_MINT = 'EAF5EE';
  private const COLOR_ZEBRA = 'F8FBF9';
  private const COLOR_BORDER = 'D5E3DA';
  private const COLOR_TEXT_DARK = '1C2B22';
  private const COLOR_TEXT_MUTED = '5A6B60';

  public function __construct(
    private readonly ReportEvidenceThumbnailService $thumbnailService
  ) {}

  /**
   * Menghasilkan dan mengunduh file Excel (.xlsx) multi-sheet yang rapi dan anonim.
   *
   * @param  array<string, mixed>  $context
   */
  public function download(array $context): Response
  {
    $tab = (string) ($context['tab'] ?? 'complaints');
    $kategoriName = (string) ($context['kategori_name'] ?? 'Umum');
    $periodLabel = (string) ($context['period']['label'] ?? 'Semua Periode');
    $statusFilter = $context['status_filter'] ?? null;
    $petugas = $context['petugas'] ?? ['nama' => 'Petugas', 'jabatan' => 'Petugas Bidang'];
    $generatedAtLabel = (string) ($context['generated_at_label'] ?? now()->format('d M Y, H:i') . ' WIB');
    $anonymityNotice = (string) ($context['anonymity_notice'] ?? 'Dokumen ini bersifat anonim dan tidak memuat identitas mahasiswa pelapor.');
    $report = is_array($context['data'] ?? null) ? $context['data'] : [];
    $aiSummary = is_array($context['ai_summary'] ?? null) ? $context['ai_summary'] : null;

    [$docTitle, $fileSlug] = match ($tab) {
      'ai_consultations' => ['LAPORAN ANALITIK KONSULTASI CHATBOT AI', 'laporan-konsultasi-ai'],
      'knowledge_audit' => ['LAPORAN AUDIT & UTILISASI BASIS PENGETAHUAN', 'audit-basis-pengetahuan'],
      default => ['LAPORAN REKAPITULASI & KINERJA PENGADUAN', 'rekap-pengaduan'],
    };

    $spreadsheet = new Spreadsheet();
    $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);
    $spreadsheet->getProperties()
      ->setCreator('SILAPMA Prodi Sistem Informasi UINSU')
      ->setTitle($docTitle . ' - Bidang ' . $kategoriName)
      ->setSubject('Laporan Anonim SILAPMA')
      ->setDescription($anonymityNotice);

    // =====================================================================
    // SHEET 1: RINGKASAN, KPI, & RINGKASAN EKSEKUTIF AI
    // =====================================================================
    $summarySheet = $spreadsheet->getActiveSheet();
    $summarySheet->setTitle('Ringkasan & KPI');
    $this->buildSummarySheet(
      $summarySheet,
      $tab,
      $docTitle,
      $kategoriName,
      $periodLabel,
      $statusFilter,
      $petugas,
      $generatedAtLabel,
      $anonymityNotice,
      $report,
      $aiSummary
    );

    // =====================================================================
    // SHEET 2 & 3: RINCIAN DATA & REKAP PENDUKUNG PER JENIS LAPORAN
    // =====================================================================
    if ($tab === 'ai_consultations') {
      $detailSheet = $spreadsheet->createSheet();
      $detailSheet->setTitle('Log Konsultasi AI');
      $this->buildAiDetailSheet($detailSheet, $kategoriName, $periodLabel, $report['rows'] ?? []);

      $extraSheet = $spreadsheet->createSheet();
      $extraSheet->setTitle('Rujukan & Celah AI');
      $this->buildAiExtrasSheet(
        $extraSheet,
        $kategoriName,
        $periodLabel,
        $report['charts']['top_citations'] ?? [],
        $report['knowledge_gaps'] ?? []
      );
    } elseif ($tab === 'knowledge_audit') {
      $detailSheet = $spreadsheet->createSheet();
      $detailSheet->setTitle('Audit Butir Pedoman');
      $this->buildKnowledgeDetailSheet($detailSheet, $kategoriName, $periodLabel, $report['rows'] ?? []);

      $extraSheet = $spreadsheet->createSheet();
      $extraSheet->setTitle('Arsip Dokumen PDF');
      $this->buildKnowledgeDocsSheet($extraSheet, $kategoriName, $periodLabel, $report['source_documents'] ?? []);
    } else {
      $detailSheet = $spreadsheet->createSheet();
      $detailSheet->setTitle('Rincian Pengaduan');
      $this->buildComplaintsDetailSheet($detailSheet, $kategoriName, $periodLabel, $report['rows'] ?? []);

      $extraSheet = $spreadsheet->createSheet();
      $extraSheet->setTitle('Kontribusi Petugas');
      $this->buildComplaintsWorkloadSheet(
        $extraSheet,
        $kategoriName,
        $periodLabel,
        $report['charts']['petugas_workload'] ?? []
      );
    }

    $spreadsheet->setActiveSheetIndex(0);

    $tempPath = tempnam(sys_get_temp_dir(), 'silapma_xlsx_');
    if ($tempPath === false) {
      abort(500, 'Gagal membuat berkas sementara untuk ekspor Excel.');
    }

    try {
      $writer = new Xlsx($spreadsheet);
      $writer->save($tempPath);
      $binary = file_get_contents($tempPath);
    } finally {
      $spreadsheet->disconnectWorksheets();
      @unlink($tempPath);
    }

    $bidangSlug = Str::slug($kategoriName) ?: 'bidang';
    $filename = sprintf('SILAPMA-%s-%s-%s.xlsx', $fileSlug, $bidangSlug, now()->format('Ymd-Hi'));

    return response($binary ?: '', 200, [
      'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
      'Content-Disposition' => 'attachment; filename="' . $filename . '"',
      'Cache-Control' => 'private, max-age=0, must-revalidate',
    ]);
  }

  /**
   * @param  array<string, mixed>  $petugas
   * @param  array<string, mixed>  $report
   * @param  array<string, mixed>|null  $aiSummary
   */
  private function buildSummarySheet(
    Worksheet $sheet,
    string $tab,
    string $docTitle,
    string $kategoriName,
    string $periodLabel,
    ?string $statusFilter,
    array $petugas,
    string $generatedAtLabel,
    string $anonymityNotice,
    array $report,
    ?array $aiSummary
  ): void {
    $this->configureSheetDefaults($sheet, [
      'A' => 26,
      'B' => 30,
      'C' => 28,
      'D' => 42,
    ]);

    // Banner Judul Institusi
    $sheet->mergeCells('A1:D1');
    $this->setString($sheet, 'A1', 'SILAPMA · SISTEM INFORMASI LAYANAN PENGADUAN MAHASISWA');
    $sheet->getStyle('A1:D1')->applyFromArray([
      'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => 'A7DFC0']],
      'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_DEEP_FOREST]],
      'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
    ]);
    $sheet->getRowDimension(1)->setRowHeight(22);

    $sheet->mergeCells('A2:D2');
    $this->setString($sheet, 'A2', $docTitle);
    $sheet->getStyle('A2:D2')->applyFromArray([
      'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
      'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_DEEP_FOREST]],
      'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
    ]);
    $sheet->getRowDimension(2)->setRowHeight(28);

    // Metadata Laporan
    $metaRows = [
      ['Bidang Layanan', $kategoriName, 'Dicetak Oleh', ($petugas['nama'] ?? 'Petugas') . ' (' . ($petugas['jabatan'] ?? 'Petugas') . ')'],
      ['Periode Laporan', $periodLabel, 'Waktu Cetak', $generatedAtLabel],
    ];
    if ($statusFilter !== null && $statusFilter !== '') {
      $metaRows[] = ['Filter Status', strtoupper(str_replace('_', ' ', $statusFilter)), 'Sifat Dokumen', 'Anonim (Tanpa Identitas Pelapor)'];
    } else {
      $metaRows[] = ['Sifat Dokumen', 'Anonim (Tanpa Identitas Pelapor)', 'Institusi', 'Prodi Sistem Informasi FST UINSU'];
    }

    $row = 4;
    foreach ($metaRows as $m) {
      $this->setString($sheet, "A{$row}", $m[0]);
      $this->setString($sheet, "B{$row}", $m[1]);
      $this->setString($sheet, "C{$row}", $m[2]);
      $this->setString($sheet, "D{$row}", $m[3]);

      $sheet->getStyle("A{$row}")->getFont()->setBold(true)->getColor()->setRGB(self::COLOR_TEXT_MUTED);
      $sheet->getStyle("C{$row}")->getFont()->setBold(true)->getColor()->setRGB(self::COLOR_TEXT_MUTED);
      $sheet->getStyle("B{$row}")->getFont()->setBold(true)->getColor()->setRGB(self::COLOR_DEEP_FOREST);
      $sheet->getStyle("D{$row}")->getFont()->setBold(true)->getColor()->setRGB(self::COLOR_DEEP_FOREST);
      $sheet->getStyle("A{$row}:D{$row}")->applyFromArray($this->softBoxStyle(self::COLOR_ZEBRA));
      $sheet->getRowDimension($row)->setRowHeight(20);
      $row++;
    }

    // Bagian KPI Utama
    $row++;
    $row = $this->writeSectionHeader($sheet, $row, 'A', 'D', 'INDIKATOR KINERJA UTAMA (KPI)');

    $kpis = is_array($report['kpis'] ?? null) ? $report['kpis'] : [];
    $kpiRows = $this->buildKpiSummaryRows($tab, $report);

    $this->writeTableHeader($sheet, $row, ['Indikator', 'Nilai', 'Keterangan / Konteks']);
    $sheet->mergeCells("C{$row}:D{$row}");
    $row++;

    foreach ($kpiRows as $idx => $kpi) {
      $sheet->mergeCells("C{$row}:D{$row}");
      $this->setString($sheet, "A{$row}", $kpi[0]);
      $this->setString($sheet, "B{$row}", $kpi[1]);
      $this->setString($sheet, "C{$row}", $kpi[2]);

      $fillColor = $idx % 2 === 1 ? self::COLOR_ZEBRA : 'FFFFFF';
      $sheet->getStyle("A{$row}:D{$row}")->applyFromArray($this->cellStyle($fillColor));
      $sheet->getStyle("A{$row}")->getFont()->setBold(true);
      $sheet->getStyle("B{$row}")->getFont()->setBold(true)->getColor()->setRGB(self::COLOR_EMERALD);
      $sheet->getStyle("B{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
      $sheet->getRowDimension($row)->setRowHeight(21);
      $row++;
    }

    // Bagian Ringkasan Eksekutif AI (Jika Ada)
    if ($aiSummary !== null) {
      $row++;
      $editedNote = !empty($aiSummary['is_edited'])
        ? ' [Disunting oleh ' . ($aiSummary['edited_by'] ?? 'Petugas') . ']'
        : '';
      $row = $this->writeSectionHeader(
        $sheet,
        $row,
        'A',
        'D',
        'RINGKASAN EKSEKUTIF AI (' . ($aiSummary['generated_at_label'] ?? '') . ')' . $editedNote
      );

      // I. Ringkasan Umum
      $sheet->mergeCells("A{$row}:D{$row}");
      $this->setString($sheet, "A{$row}", 'I. Ringkasan Umum');
      $sheet->getStyle("A{$row}:D{$row}")->applyFromArray($this->subHeaderStyle());
      $sheet->getRowDimension($row)->setRowHeight(20);
      $row++;

      $sheet->mergeCells("A{$row}:D{$row}");
      $ringkasanText = (string) ($aiSummary['ringkasan_umum'] ?? '');
      $this->setString($sheet, "A{$row}", $ringkasanText);
      $sheet->getStyle("A{$row}:D{$row}")->applyFromArray($this->cellStyle('FFFFFF'));
      $sheet->getRowDimension($row)->setRowHeight($this->estimateRowHeight($ringkasanText, 115, 36));
      $row += 2;

      // II. Pola Dominan
      $sheet->mergeCells("A{$row}:D{$row}");
      $polaTitle = $tab === 'ai_consultations' ? 'II. Pola Pertanyaan & Kebutuhan Dominan' : 'II. Pola Masalah Dominan';
      $this->setString($sheet, "A{$row}", $polaTitle);
      $sheet->getStyle("A{$row}:D{$row}")->applyFromArray($this->subHeaderStyle());
      $sheet->getRowDimension($row)->setRowHeight(20);
      $row++;

      $this->writeTableHeader($sheet, $row, ['No', 'Judul Pola Temuan', 'Uraian Berbasis Data']);
      $sheet->mergeCells("C{$row}:D{$row}");
      $row++;

      foreach (($aiSummary['pola_dominan'] ?? []) as $idx => $pola) {
        $sheet->mergeCells("C{$row}:D{$row}");
        $this->setString($sheet, "A{$row}", '0' . ($idx + 1));
        $this->setString($sheet, "B{$row}", (string) ($pola['judul'] ?? ''));
        $this->setString($sheet, "C{$row}", (string) ($pola['uraian'] ?? ''));

        $fill = $idx % 2 === 1 ? self::COLOR_ZEBRA : 'FFFFFF';
        $sheet->getStyle("A{$row}:D{$row}")->applyFromArray($this->cellStyle($fill));
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("A{$row}:B{$row}")->getFont()->setBold(true);
        $sheet->getRowDimension($row)->setRowHeight($this->estimateRowHeight((string) ($pola['uraian'] ?? ''), 70, 26));
        $row++;
      }

      // III. Rekomendasi Tindak Lanjut & Solusi Petugas
      $row++;
      $sheet->mergeCells("A{$row}:D{$row}");
      $this->setString($sheet, "A{$row}", 'III. Rekomendasi Tindak Lanjut & Solusi untuk Petugas');
      $sheet->getStyle("A{$row}:D{$row}")->applyFromArray($this->subHeaderStyle());
      $sheet->getRowDimension($row)->setRowHeight(20);
      $row++;

      $this->writeTableHeader($sheet, $row, ['Prioritas', 'Langkah Tindak Lanjut', 'Solusi Konkret Petugas']);
      $sheet->mergeCells("C{$row}:D{$row}");
      $row++;

      foreach (($aiSummary['rekomendasi_tindak_lanjut'] ?? []) as $idx => $rec) {
        $sheet->mergeCells("C{$row}:D{$row}");
        $prioritas = (string) ($rec['prioritas'] ?? 'Sedang');
        $this->setString($sheet, "A{$row}", $prioritas);
        $this->setString($sheet, "B{$row}", (string) ($rec['aksi'] ?? ''));
        $this->setString($sheet, "C{$row}", (string) ($rec['solusi'] ?? ''));

        $fill = $idx % 2 === 1 ? self::COLOR_ZEBRA : 'FFFFFF';
        $sheet->getStyle("A{$row}:D{$row}")->applyFromArray($this->cellStyle($fill));
        $sheet->getStyle("B{$row}")->getFont()->setBold(true);
        $this->applyBadgeCellStyle($sheet, "A{$row}", $this->priorityColors($prioritas));
        $sheet->getRowDimension($row)->setRowHeight($this->estimateRowHeight((string) ($rec['solusi'] ?? ''), 70, 28));
        $row++;
      }
    }

    // Catatan Privasi
    $row++;
    $sheet->mergeCells("A{$row}:D{$row}");
    $this->setString($sheet, "A{$row}", 'Catatan Privasi: ' . $anonymityNotice);
    $sheet->getStyle("A{$row}:D{$row}")->applyFromArray([
      'font' => ['italic' => true, 'size' => 9, 'color' => ['rgb' => self::COLOR_TEXT_MUTED]],
      'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_SOFT_MINT]],
      'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_BORDER]]],
      'alignment' => ['wrapText' => true, 'vertical' => Alignment::VERTICAL_CENTER],
    ]);
    $sheet->getRowDimension($row)->setRowHeight(24);
  }

  /**
   * @param  array<int, array<string, mixed>>  $rows
   */
  private function buildComplaintsDetailSheet(
    Worksheet $sheet,
    string $kategoriName,
    string $periodLabel,
    array $rows
  ): void {
    $this->configureSheetDefaults($sheet, [
      'A' => 6,
      'B' => 13,
      'C' => 14,
      'D' => 28,
      'E' => 40,
      'F' => 14,
      'G' => 24,
      'H' => 15,
      'I' => 20,
      'J' => 15,
      'K' => 36,
    ]);

    $this->writeSubSheetBanner(
      $sheet,
      'A',
      'K',
      'RINCIAN PENGADUAN ANONIM — BIDANG ' . strtoupper($kategoriName),
      'Periode: ' . $periodLabel . ' | Total: ' . count($rows) . ' pengaduan'
    );

    $headerRow = 4;
    $this->writeTableHeader($sheet, $headerRow, [
      'No',
      'Kode Pengaduan',
      'Tgl Masuk',
      'Perihal Pengaduan',
      'Uraian Pengaduan (Anonim)',
      'Status',
      'Bukti Lampiran',
      'Durasi / SLA',
      'Petugas Penanggap',
      'Tgl Tanggapan',
      'Tanggapan Resmi',
    ]);

    $row = 5;
    if ($rows === []) {
      $sheet->mergeCells("A{$row}:K{$row}");
      $this->setString($sheet, "A{$row}", 'Tidak ada data pengaduan pada periode dan filter yang dipilih.');
      $sheet->getStyle("A{$row}:K{$row}")->applyFromArray($this->emptyRowStyle());
      $sheet->getRowDimension($row)->setRowHeight(26);
    } else {
      foreach ($rows as $idx => $item) {
        $fill = $idx % 2 === 1 ? self::COLOR_ZEBRA : 'FFFFFF';

        $sheet->setCellValue("A{$row}", $idx + 1);
        $this->setString($sheet, "B{$row}", (string) ($item['kode_pengaduan'] ?? ''));
        $this->setString($sheet, "C{$row}", (string) ($item['tanggal_label'] ?? ''));
        $this->setString($sheet, "D{$row}", (string) ($item['judul'] ?? ''));
        $this->setString($sheet, "E{$row}", (string) ($item['isi_lengkap'] ?? ''));
        $this->setString($sheet, "F{$row}", (string) ($item['status_label'] ?? ''));
        $this->setString($sheet, "H{$row}", (string) ($item['durasi_label'] ?? ''));
        $this->setString($sheet, "I{$row}", (string) ($item['petugas_penanggap'] ?: '–'));
        $this->setString($sheet, "J{$row}", (string) ($item['tanggal_tanggapan_label'] ?? ''));
        $this->setString($sheet, "K{$row}", (string) ($item['tanggapan'] ?: '–'));

        // Terapkan style dasar baris dulu agar badge status & PDF tidak tertimpa
        $sheet->getStyle("A{$row}:K{$row}")->applyFromArray($this->cellStyle($fill));
        $sheet->getStyle("A{$row}:C{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("H{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("J{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("B{$row}")->getFont()->setBold(true);
        $sheet->getStyle("D{$row}")->getFont()->setBold(true);
        $this->applyBadgeCellStyle($sheet, "F{$row}", $this->complaintStatusColors((string) ($item['status'] ?? '')));

        // Isi kolom G (Bukti Lampiran): Thumbnail Gambar / Lencana PDF / File lain
        $minThumbRowHeight = 24;
        if (
          !empty($item['evidence_is_image'])
          && !empty($item['evidence_exists'])
          && !empty($item['evidence_path'])
        ) {
          $thumb = $this->thumbnailService->getThumbnail((string) $item['evidence_path'], 160, 100);
          if ($thumb !== null) {
            $scale = min(116 / max(1, $thumb['width']), 68 / max(1, $thumb['height']), 1.0);
            $dispW = max(1, (int) round($thumb['width'] * $scale));
            $dispH = max(1, (int) round($thumb['height'] * $scale));

            $drawing = new Drawing();
            $drawing->setName((string) ($item['kode_pengaduan'] ?? 'Bukti'));
            $drawing->setDescription((string) ($item['evidence_name'] ?? 'Lampiran Bukti'));
            $drawing->setPath($thumb['path']);
            $drawing->setResizeProportional(false);
            $drawing->setWidth($dispW);
            $drawing->setHeight($dispH);
            $drawing->setCoordinates("G{$row}");
            $drawing->setOffsetX(max(8, (int) round((168 - $dispW) / 2)));
            $drawing->setOffsetY(6);
            $drawing->setWorksheet($sheet);

            $minThumbRowHeight = (int) ceil($dispH * 0.78) + 14;
          } else {
            $this->setString($sheet, "G{$row}", '[IMG] ' . (string) ($item['evidence_name'] ?? 'Lampiran'));
            $sheet->getStyle("G{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
          }
        } elseif (!empty($item['evidence_is_pdf'])) {
          $pdfLabel = '[PDF] ' . (string) ($item['evidence_name'] ?? 'Dokumen.pdf');
          if (!empty($item['evidence_size_label'])) {
            $pdfLabel .= ' (' . $item['evidence_size_label'] . ')';
          }
          $this->setString($sheet, "G{$row}", $pdfLabel);
          $this->applyBadgeCellStyle($sheet, "G{$row}", ['bg' => 'FFE4E6', 'fg' => 'BE123C']);
        } elseif (!empty($item['has_evidence'])) {
          $extTag = strtoupper((string) ($item['evidence_ext'] ?? 'FILE'));
          $fileLabel = "[{$extTag}] " . (string) ($item['evidence_name'] ?? 'Lampiran');
          if (!empty($item['evidence_size_label'])) {
            $fileLabel .= ' (' . $item['evidence_size_label'] . ')';
          }
          $this->setString($sheet, "G{$row}", $fileLabel);
          $sheet->getStyle("G{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        } else {
          $this->setString($sheet, "G{$row}", '–');
          $sheet->getStyle("G{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
          $sheet->getStyle("G{$row}")->getFont()->getColor()->setRGB(self::COLOR_TEXT_MUTED);
        }

        $maxH = max(
          $minThumbRowHeight,
          $this->estimateRowHeight((string) ($item['isi_lengkap'] ?? ''), 42, 24),
          $this->estimateRowHeight((string) ($item['tanggapan'] ?? ''), 38, 24)
        );
        $sheet->getRowDimension($row)->setRowHeight(min(135, $maxH));
        $row++;
      }
    }

    $lastDataRow = max($headerRow, $row - 1);
    $sheet->freezePane('A5');
    $sheet->setAutoFilter("A{$headerRow}:K{$lastDataRow}");
  }

  /**
   * @param  array<int, array<string, mixed>>  $workload
   */
  private function buildComplaintsWorkloadSheet(
    Worksheet $sheet,
    string $kategoriName,
    string $periodLabel,
    array $workload
  ): void {
    $this->configureSheetDefaults($sheet, [
      'A' => 7,
      'B' => 30,
      'C' => 26,
      'D' => 18,
      'E' => 14,
      'F' => 14,
      'G' => 18,
    ]);

    $this->writeSubSheetBanner($sheet, 'A', 'G', 'KONTRIBUSI PENANGANAN TIM PETUGAS — BIDANG ' . strtoupper($kategoriName), 'Periode: ' . $periodLabel);

    $headerRow = 4;
    $this->writeTableHeader($sheet, $headerRow, [
      'No',
      'Nama Petugas',
      'Jabatan',
      'Total Ditangani',
      'Selesai',
      'Tidak Valid',
      'Rasio Selesai (%)',
    ]);

    $row = 5;
    if ($workload === []) {
      $sheet->mergeCells("A{$row}:G{$row}");
      $this->setString($sheet, "A{$row}", 'Belum ada tanggapan resmi petugas tercatat pada periode ini.');
      $sheet->getStyle("A{$row}:G{$row}")->applyFromArray($this->emptyRowStyle());
      $sheet->getRowDimension($row)->setRowHeight(26);
    } else {
      foreach ($workload as $idx => $member) {
        $fill = $idx % 2 === 1 ? self::COLOR_ZEBRA : 'FFFFFF';
        $total = (int) ($member['total_ditangani'] ?? 0);
        $selesai = (int) ($member['selesai'] ?? 0);
        $invalid = (int) ($member['tidak_valid'] ?? 0);

        $sheet->setCellValue("A{$row}", $idx + 1);
        $this->setString($sheet, "B{$row}", (string) ($member['nama'] ?? ''));
        $this->setString($sheet, "C{$row}", (string) ($member['jabatan'] ?? ''));
        $sheet->setCellValue("D{$row}", $total);
        $sheet->setCellValue("E{$row}", $selesai);
        $sheet->setCellValue("F{$row}", $invalid);
        $sheet->setCellValue("G{$row}", $total > 0 ? "=ROUND((E{$row}/D{$row})*100,1)" : 0);

        $sheet->getStyle("A{$row}:G{$row}")->applyFromArray($this->cellStyle($fill));
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("D{$row}:G{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("B{$row}")->getFont()->setBold(true);
        $sheet->getStyle("E{$row}")->getFont()->setBold(true)->getColor()->setRGB(self::COLOR_EMERALD);
        $sheet->getRowDimension($row)->setRowHeight(22);
        $row++;
      }

      // Baris Total Dinamis dengan Rumus SUM
      $lastItemRow = $row - 1;
      $sheet->mergeCells("A{$row}:C{$row}");
      $this->setString($sheet, "A{$row}", 'TOTAL KONTRIBUSI BIDANG');
      $sheet->setCellValue("D{$row}", "=SUM(D5:D{$lastItemRow})");
      $sheet->setCellValue("E{$row}", "=SUM(E5:E{$lastItemRow})");
      $sheet->setCellValue("F{$row}", "=SUM(F5:F{$lastItemRow})");
      $sheet->setCellValue("G{$row}", "=IF(D{$row}>0,ROUND((E{$row}/D{$row})*100,1),0)");

      $sheet->getStyle("A{$row}:G{$row}")->applyFromArray($this->totalRowStyle());
      $sheet->getStyle("D{$row}:G{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
      $sheet->getRowDimension($row)->setRowHeight(24);
    }

    $sheet->freezePane('A5');
  }

  /**
   * @param  array<int, array<string, mixed>>  $rows
   */
  private function buildAiDetailSheet(
    Worksheet $sheet,
    string $kategoriName,
    string $periodLabel,
    array $rows
  ): void {
    $this->configureSheetDefaults($sheet, [
      'A' => 6,
      'B' => 14,
      'C' => 19,
      'D' => 38,
      'E' => 46,
      'F' => 18,
      'G' => 20,
      'H' => 18,
      'I' => 24,
    ]);

    $this->writeSubSheetBanner($sheet, 'A', 'I', 'LOG KONSULTASI CHATBOT AI TERSENSOR — BIDANG ' . strtoupper($kategoriName), 'Periode: ' . $periodLabel . ' | Total: ' . count($rows) . ' percakapan');

    $headerRow = 4;
    $this->writeTableHeader($sheet, $headerRow, [
      'No',
      'Kode Sesi',
      'Waktu',
      'Pertanyaan Mahasiswa (Anonim)',
      'Jawaban Asisten AI (Tersensor)',
      'Rujukan Pedoman',
      'Status Resolusi',
      'Sumber Pemetaan',
      'Saran Judul Pengaduan',
    ]);

    $row = 5;
    if ($rows === []) {
      $sheet->mergeCells("A{$row}:I{$row}");
      $this->setString($sheet, "A{$row}", 'Tidak terdapat data konsultasi AI pada periode yang dipilih.');
      $sheet->getStyle("A{$row}:I{$row}")->applyFromArray($this->emptyRowStyle());
      $sheet->getRowDimension($row)->setRowHeight(26);
    } else {
      foreach ($rows as $idx => $item) {
        $fill = $idx % 2 === 1 ? self::COLOR_ZEBRA : 'FFFFFF';

        $sheet->setCellValue("A{$row}", $idx + 1);
        $this->setString($sheet, "B{$row}", (string) ($item['kode_sesi'] ?? ''));
        $this->setString($sheet, "C{$row}", (string) ($item['waktu_label'] ?? ''));
        $this->setString($sheet, "D{$row}", (string) ($item['pertanyaan'] ?? ''));
        $this->setString($sheet, "E{$row}", (string) ($item['jawaban_lengkap'] ?? ''));
        $this->setString($sheet, "F{$row}", (string) ($item['citations_label'] ?? 'Tanpa rujukan'));
        $this->setString($sheet, "G{$row}", (string) ($item['status_label'] ?? ''));
        $this->setString($sheet, "H{$row}", (string) ($item['match_source_label'] ?? ''));
        $this->setString($sheet, "I{$row}", (string) ($item['suggested_title'] ?: '–'));

        $sheet->getStyle("A{$row}:I{$row}")->applyFromArray($this->cellStyle($fill));
        $sheet->getStyle("A{$row}:C{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("B{$row}")->getFont()->setBold(true);
        $sheet->getStyle("D{$row}")->getFont()->setBold(true);
        $this->applyBadgeCellStyle($sheet, "G{$row}", $this->aiResolutionColors((string) ($item['status_resolusi'] ?? '')));

        $maxH = max(
          $this->estimateRowHeight((string) ($item['pertanyaan'] ?? ''), 38, 24),
          $this->estimateRowHeight((string) ($item['jawaban_lengkap'] ?? ''), 48, 24)
        );
        $sheet->getRowDimension($row)->setRowHeight(min(130, $maxH));
        $row++;
      }
    }

    $lastDataRow = max($headerRow, $row - 1);
    $sheet->freezePane('A5');
    $sheet->setAutoFilter("A{$headerRow}:I{$lastDataRow}");
  }

  /**
   * @param  array<int, array<string, mixed>>  $topCitations
   * @param  array<int, array<string, mixed>>  $gaps
   */
  private function buildAiExtrasSheet(
    Worksheet $sheet,
    string $kategoriName,
    string $periodLabel,
    array $topCitations,
    array $gaps
  ): void {
    $this->configureSheetDefaults($sheet, [
      'A' => 10,
      'B' => 18,
      'C' => 54,
      'D' => 28,
    ]);

    $this->writeSubSheetBanner($sheet, 'A', 'D', 'RUJUKAN TERATAS & CELAH PENGETAHUAN — BIDANG ' . strtoupper($kategoriName), 'Periode: ' . $periodLabel);

    $row = 4;
    $row = $this->writeSectionHeader($sheet, $row, 'A', 'D', 'PERINGKAT RUJUKAN PEDOMAN & FAQ TERATAS');
    $this->writeTableHeader($sheet, $row, ['Rank', 'Kode', 'Judul Butir / FAQ', 'Frekuensi Dirujuk']);
    $row++;

    if ($topCitations === []) {
      $sheet->mergeCells("A{$row}:D{$row}");
      $this->setString($sheet, "A{$row}", 'Belum ada rujukan tercatat pada periode ini.');
      $sheet->getStyle("A{$row}:D{$row}")->applyFromArray($this->emptyRowStyle());
      $sheet->getRowDimension($row)->setRowHeight(24);
      $row++;
    } else {
      foreach ($topCitations as $idx => $cite) {
        $fill = $idx % 2 === 1 ? self::COLOR_ZEBRA : 'FFFFFF';
        $sheet->setCellValue("A{$row}", $idx + 1);
        $this->setString($sheet, "B{$row}", (string) ($cite['code'] ?? ''));
        $this->setString($sheet, "C{$row}", (string) ($cite['label'] ?? ''));
        $sheet->setCellValue("D{$row}", (int) ($cite['count'] ?? 0));

        $sheet->getStyle("A{$row}:D{$row}")->applyFromArray($this->cellStyle($fill));
        $sheet->getStyle("A{$row}:B{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("D{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("B{$row}")->getFont()->setBold(true)->getColor()->setRGB(self::COLOR_EMERALD);
        $sheet->getStyle("D{$row}")->getFont()->setBold(true);
        $sheet->getRowDimension($row)->setRowHeight(22);
        $row++;
      }
    }

    $row += 2;
    $row = $this->writeSectionHeader($sheet, $row, 'A', 'D', 'DAFTAR PERTANYAAN CELAH PENGETAHUAN (TANPA RUJUKAN)');
    $this->writeTableHeader($sheet, $row, ['No', 'Kode Sesi', 'Pertanyaan Mahasiswa (Anonim)', 'Keterangan Celah']);
    $row++;

    if ($gaps === []) {
      $sheet->mergeCells("A{$row}:D{$row}");
      $this->setString($sheet, "A{$row}", 'Tidak ditemukan pertanyaan celah pengetahuan pada periode ini.');
      $sheet->getStyle("A{$row}:D{$row}")->applyFromArray($this->emptyRowStyle());
      $sheet->getRowDimension($row)->setRowHeight(24);
    } else {
      foreach ($gaps as $idx => $gap) {
        $fill = $idx % 2 === 1 ? self::COLOR_ZEBRA : 'FFFFFF';
        $sheet->setCellValue("A{$row}", $idx + 1);
        $this->setString($sheet, "B{$row}", (string) ($gap['kode_sesi'] ?? ''));
        $this->setString($sheet, "C{$row}", (string) ($gap['pertanyaan'] ?? ''));
        $this->setString($sheet, "D{$row}", (string) ($gap['alasan'] ?? ''));

        $sheet->getStyle("A{$row}:D{$row}")->applyFromArray($this->cellStyle($fill));
        $sheet->getStyle("A{$row}:B{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("C{$row}")->getFont()->setBold(true);
        $sheet->getRowDimension($row)->setRowHeight($this->estimateRowHeight((string) ($gap['pertanyaan'] ?? ''), 52, 24));
        $row++;
      }
    }
  }

  /**
   * @param  array<int, array<string, mixed>>  $rows
   */
  private function buildKnowledgeDetailSheet(
    Worksheet $sheet,
    string $kategoriName,
    string $periodLabel,
    array $rows
  ): void {
    $this->configureSheetDefaults($sheet, [
      'A' => 6,
      'B' => 11,
      'C' => 30,
      'D' => 34,
      'E' => 20,
      'F' => 18,
      'G' => 14,
      'H' => 14,
      'I' => 28,
      'J' => 16,
    ]);

    $this->writeSubSheetBanner($sheet, 'A', 'J', 'AUDIT BUTIR BASIS PENGETAHUAN — BIDANG ' . strtoupper($kategoriName), 'Periode Rujukan: ' . $periodLabel . ' | Total: ' . count($rows) . ' butir');

    $headerRow = 4;
    $this->writeTableHeader($sheet, $headerRow, [
      'No',
      'Kode',
      'Judul Butir Pedoman',
      'Sumber Pedoman',
      'Pengelola',
      'Status Audit',
      'Dirujuk (Periode)',
      'Dirujuk (Total)',
      'Dokumen Sumber PDF',
      'Terakhir Diperbarui',
    ]);

    $row = 5;
    if ($rows === []) {
      $sheet->mergeCells("A{$row}:J{$row}");
      $this->setString($sheet, "A{$row}", 'Belum ada butir Basis Pengetahuan terdaftar pada bidang ini.');
      $sheet->getStyle("A{$row}:J{$row}")->applyFromArray($this->emptyRowStyle());
      $sheet->getRowDimension($row)->setRowHeight(26);
    } else {
      foreach ($rows as $idx => $item) {
        $fill = $idx % 2 === 1 ? self::COLOR_ZEBRA : 'FFFFFF';

        $sheet->setCellValue("A{$row}", $idx + 1);
        $this->setString($sheet, "B{$row}", (string) ($item['kode_butir'] ?? ''));
        $this->setString($sheet, "C{$row}", (string) ($item['judul'] ?? ''));
        $this->setString($sheet, "D{$row}", (string) ($item['sumber_pedoman'] ?? ''));
        $this->setString($sheet, "E{$row}", (string) ($item['pengelola_label'] ?? ''));
        $this->setString($sheet, "F{$row}", (string) ($item['health_label'] ?? ''));
        $sheet->setCellValue("G{$row}", (int) ($item['citation_count_period'] ?? 0));
        $sheet->setCellValue("H{$row}", (int) ($item['citation_count_total'] ?? 0));
        $this->setString($sheet, "I{$row}", !empty($item['has_document']) ? (string) ($item['source_file_name'] ?? '') : 'Input manual');
        $this->setString($sheet, "J{$row}", (string) ($item['updated_at_label'] ?? ''));

        $sheet->getStyle("A{$row}:J{$row}")->applyFromArray($this->cellStyle($fill));
        $sheet->getStyle("A{$row}:B{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("G{$row}:H{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("J{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("B{$row}")->getFont()->setBold(true)->getColor()->setRGB(self::COLOR_EMERALD);
        $sheet->getStyle("C{$row}")->getFont()->setBold(true);
        $this->applyBadgeCellStyle($sheet, "F{$row}", $this->kbHealthColors((string) ($item['health_status'] ?? '')));
        $sheet->getRowDimension($row)->setRowHeight($this->estimateRowHeight((string) ($item['sumber_pedoman'] ?? ''), 34, 24));
        $row++;
      }
    }

    $lastDataRow = max($headerRow, $row - 1);
    $sheet->freezePane('A5');
    $sheet->setAutoFilter("A{$headerRow}:J{$lastDataRow}");
  }

  /**
   * @param  array<int, array<string, mixed>>  $docs
   */
  private function buildKnowledgeDocsSheet(
    Worksheet $sheet,
    string $kategoriName,
    string $periodLabel,
    array $docs
  ): void {
    $this->configureSheetDefaults($sheet, [
      'A' => 7,
      'B' => 46,
      'C' => 14,
      'D' => 15,
      'E' => 30,
      'F' => 18,
    ]);

    $this->writeSubSheetBanner($sheet, 'A', 'F', 'ARSIP DOKUMEN SUMBER PEDOMAN — BIDANG ' . strtoupper($kategoriName), 'Periode: ' . $periodLabel);

    $headerRow = 4;
    $this->writeTableHeader($sheet, $headerRow, [
      'No',
      'Nama Berkas Sumber',
      'Ukuran',
      'Jumlah Butir',
      'Kode Butir Terkait',
      'Tanggal Unggah',
    ]);

    $row = 5;
    if ($docs === []) {
      $sheet->mergeCells("A{$row}:F{$row}");
      $this->setString($sheet, "A{$row}", 'Belum ada berkas PDF/gambar sumber yang terlampir.');
      $sheet->getStyle("A{$row}:F{$row}")->applyFromArray($this->emptyRowStyle());
      $sheet->getRowDimension($row)->setRowHeight(26);
    } else {
      foreach ($docs as $idx => $doc) {
        $fill = $idx % 2 === 1 ? self::COLOR_ZEBRA : 'FFFFFF';

        $sheet->setCellValue("A{$row}", $idx + 1);
        $this->setString($sheet, "B{$row}", (string) ($doc['file_name'] ?? ''));
        $this->setString($sheet, "C{$row}", (string) ($doc['size_label'] ?? '–'));
        $sheet->setCellValue("D{$row}", (int) ($doc['items_count'] ?? 0));
        $this->setString($sheet, "E{$row}", implode(', ', $doc['codes'] ?? []));
        $this->setString($sheet, "F{$row}", (string) ($doc['uploaded_at_label'] ?? '–'));

        $sheet->getStyle("A{$row}:F{$row}")->applyFromArray($this->cellStyle($fill));
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("C{$row}:D{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("F{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("B{$row}")->getFont()->setBold(true);
        $sheet->getStyle("D{$row}")->getFont()->setBold(true)->getColor()->setRGB(self::COLOR_EMERALD);
        $sheet->getRowDimension($row)->setRowHeight(24);
        $row++;
      }
    }

    $sheet->freezePane('A5');
  }

  /**
   * @param  array<string, mixed>  $report
   * @return array<int, array{0: string, 1: string, 2: string}>
   */
  private function buildKpiSummaryRows(string $tab, array $report): array
  {
    $kpis = is_array($report['kpis'] ?? null) ? $report['kpis'] : [];
    $rows = is_array($report['rows'] ?? null) ? $report['rows'] : [];

    if ($tab === 'ai_consultations') {
      return [
        ['Total Pertanyaan', ($kpis['total_turns'] ?? 0) . ' pertanyaan', ($kpis['total_sessions'] ?? 0) . ' sesi (rata-rata ' . ($kpis['avg_turns_per_session'] ?? 0) . ' pertanyaan/sesi)'],
        ['Tuntas di Chatbot', ($kpis['deflection_rate'] ?? 0) . '%', ($kpis['deflection_count'] ?? 0) . ' dari ' . ($kpis['total_turns'] ?? 0) . ' pertanyaan selesai tanpa perlu melapor'],
        ['Sesuai Pedoman', ($kpis['citation_coverage_rate'] ?? 0) . '%', ($kpis['cited_turns_count'] ?? 0) . ' jawaban mengutip pedoman atau FAQ resmi'],
        ['Belum Ada Pedoman', ($kpis['knowledge_gap_count'] ?? 0) . ' pertanyaan', ($kpis['escalated_count'] ?? 0) . ' diarahkan melapor (' . ($kpis['escalation_rate'] ?? 0) . '%)'],
      ];
    }

    if ($tab === 'knowledge_audit') {
      return [
        ['Total Pedoman', ($kpis['total_items'] ?? 0) . ' pedoman', ($kpis['active_items'] ?? 0) . ' aktif, ' . ($kpis['inactive_items'] ?? 0) . ' nonaktif, ' . ($kpis['locked_items'] ?? 0) . ' terkunci Super Admin'],
        ['Pedoman Terpakai AI', ($kpis['utilization_pct'] ?? 0) . '%', ($kpis['total_citations_period'] ?? 0) . ' kali dikutip periode ini (akumulasi ' . ($kpis['total_citations_all'] ?? 0) . 'x)'],
        ['Ada Dokumen PDF', ($kpis['document_coverage_pct'] ?? 0) . '%', ($kpis['with_document_items'] ?? 0) . ' pedoman dari ' . ($kpis['unique_source_documents'] ?? 0) . ' berkas sumber'],
        ['Belum Terpakai AI', ($kpis['unused_active_items'] ?? 0) . ' pedoman', 'Pedoman aktif yang belum pernah dikutip oleh Asisten AI'],
      ];
    }

    $validCount = max(0, (int) ($kpis['total'] ?? 0) - (int) ($kpis['tidak_valid'] ?? 0));
    $withEvidenceCount = (int) ($kpis['with_evidence'] ?? count(array_filter(
      $rows,
      static fn(array $r): bool => !empty($r['has_evidence'])
    )));

    return [
      ['Total Pengaduan', ($kpis['total'] ?? 0) . ' pengaduan', $validCount . ' valid & ' . ($kpis['tidak_valid'] ?? 0) . ' tidak valid'],
      ['Persentase Selesai', ($kpis['completion_rate'] ?? 0) . '%', ($kpis['selesai'] ?? 0) . ' selesai dari ' . $validCount . ' pengaduan valid'],
      ['Ada Bukti Lampiran', $withEvidenceCount . ' pengaduan', ($kpis['with_evidence_pct'] ?? 0) . '% melampirkan bukti pendukung'],
      ['Belum Selesai', ($kpis['active_backlog'] ?? 0) . ' pengaduan', ($kpis['pending'] ?? 0) . ' menunggu & ' . ($kpis['diproses'] ?? 0) . ' sedang diproses'],
    ];
  }

  /**
   * @param  array<string, float|int>  $widths
   */
  private function configureSheetDefaults(Worksheet $sheet, array $widths): void
  {
    foreach ($widths as $col => $width) {
      $sheet->getColumnDimension($col)->setWidth($width);
    }

    $sheet->setShowGridlines(true);
    $sheet->getPageSetup()
      ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
      ->setPaperSize(PageSetup::PAPERSIZE_A4)
      ->setFitToPage(true)
      ->setFitToWidth(1)
      ->setFitToHeight(0);
  }

  private function writeSubSheetBanner(
    Worksheet $sheet,
    string $startCol,
    string $endCol,
    string $title,
    string $subtitle
  ): void {
    $sheet->mergeCells("{$startCol}1:{$endCol}1");
    $this->setString($sheet, "{$startCol}1", $title);
    $sheet->getStyle("{$startCol}1:{$endCol}1")->applyFromArray([
      'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => 'FFFFFF']],
      'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_DEEP_FOREST]],
      'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
    ]);
    $sheet->getRowDimension(1)->setRowHeight(26);

    $sheet->mergeCells("{$startCol}2:{$endCol}2");
    $this->setString($sheet, "{$startCol}2", $subtitle . '  |  Dokumen Anonim SILAPMA UINSU');
    $sheet->getStyle("{$startCol}2:{$endCol}2")->applyFromArray([
      'font' => ['size' => 9, 'italic' => true, 'color' => ['rgb' => self::COLOR_EMERALD]],
      'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_SOFT_MINT]],
      'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
    ]);
    $sheet->getRowDimension(2)->setRowHeight(19);
  }

  private function writeSectionHeader(
    Worksheet $sheet,
    int $row,
    string $startCol,
    string $endCol,
    string $title
  ): int {
    $sheet->mergeCells("{$startCol}{$row}:{$endCol}{$row}");
    $this->setString($sheet, "{$startCol}{$row}", $title);
    $sheet->getStyle("{$startCol}{$row}:{$endCol}{$row}")->applyFromArray([
      'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => self::COLOR_DEEP_FOREST]],
      'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_SOFT_MINT]],
      'borders' => [
        'bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => self::COLOR_EMERALD]],
      ],
      'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
    ]);
    $sheet->getRowDimension($row)->setRowHeight(22);

    return $row + 1;
  }

  /**
   * @param  array<int, string>  $headers
   */
  private function writeTableHeader(Worksheet $sheet, int $row, array $headers): void
  {
    foreach ($headers as $idx => $label) {
      $col = Coordinate::stringFromColumnIndex($idx + 1);
      $this->setString($sheet, "{$col}{$row}", $label);
    }

    $lastCol = Coordinate::stringFromColumnIndex(count($headers));
    $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray([
      'font' => ['bold' => true, 'size' => 9.5, 'color' => ['rgb' => 'FFFFFF']],
      'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_DEEP_FOREST]],
      'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_DEEP_FOREST]]],
      'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
    ]);
    $sheet->getRowDimension($row)->setRowHeight(24);
  }

  private function setString(Worksheet $sheet, string $cell, string $value): void
  {
    $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';
    $sheet->setCellValueExplicit($cell, $clean, DataType::TYPE_STRING);
  }

  /**
   * @return array<string, mixed>
   */
  private function cellStyle(string $fillHex): array
  {
    return [
      'font' => ['size' => 9.5, 'color' => ['rgb' => self::COLOR_TEXT_DARK]],
      'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $fillHex]],
      'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_BORDER]]],
      'alignment' => ['vertical' => Alignment::VERTICAL_TOP, 'wrapText' => true],
    ];
  }

  /**
   * @return array<string, mixed>
   */
  private function softBoxStyle(string $fillHex): array
  {
    return [
      'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $fillHex]],
      'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_BORDER]]],
      'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
    ];
  }

  /**
   * @return array<string, mixed>
   */
  private function subHeaderStyle(): array
  {
    return [
      'font' => ['bold' => true, 'size' => 9.5, 'color' => ['rgb' => self::COLOR_EMERALD]],
      'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_ZEBRA]],
      'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_BORDER]]],
      'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
    ];
  }

  /**
   * @return array<string, mixed>
   */
  private function emptyRowStyle(): array
  {
    return [
      'font' => ['italic' => true, 'size' => 9.5, 'color' => ['rgb' => self::COLOR_TEXT_MUTED]],
      'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_BORDER]]],
      'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
    ];
  }

  /**
   * @return array<string, mixed>
   */
  private function totalRowStyle(): array
  {
    return [
      'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => self::COLOR_DEEP_FOREST]],
      'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_SOFT_MINT]],
      'borders' => [
        'top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => self::COLOR_EMERALD]],
        'bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => self::COLOR_EMERALD]],
        'left' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_BORDER]],
        'right' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_BORDER]],
      ],
      'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
    ];
  }

  /**
   * @param  array{bg: string, fg: string}  $colors
   */
  private function applyBadgeCellStyle(Worksheet $sheet, string $cell, array $colors): void
  {
    $sheet->getStyle($cell)->applyFromArray([
      'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => $colors['fg']]],
      'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $colors['bg']]],
      'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
    ]);
  }

  /**
   * @return array{bg: string, fg: string}
   */
  private function complaintStatusColors(string $status): array
  {
    return match ($status) {
      'selesai' => ['bg' => 'E6F5EC', 'fg' => '145931'],
      'diproses' => ['bg' => 'E0F2FE', 'fg' => '0369A1'],
      'pending' => ['bg' => 'FEF3C7', 'fg' => '92400E'],
      'tidak_valid' => ['bg' => 'FFE4E6', 'fg' => 'BE123C'],
      default => ['bg' => 'F1F5F9', 'fg' => '475569'],
    };
  }

  /**
   * @return array{bg: string, fg: string}
   */
  private function aiResolutionColors(string $status): array
  {
    return match ($status) {
      'tuntas_ai' => ['bg' => 'E6F5EC', 'fg' => '145931'],
      'eskalasi_pengaduan' => ['bg' => 'FEF3C7', 'fg' => '92400E'],
      default => ['bg' => 'F1F5F9', 'fg' => '475569'],
    };
  }

  /**
   * @return array{bg: string, fg: string}
   */
  private function kbHealthColors(string $status): array
  {
    return match ($status) {
      'optimal' => ['bg' => 'E6F5EC', 'fg' => '145931'],
      'perlu_dokumen' => ['bg' => 'E0F2FE', 'fg' => '0369A1'],
      'belum_dirujuk' => ['bg' => 'FEF3C7', 'fg' => '92400E'],
      default => ['bg' => 'F1F5F9', 'fg' => '475569'],
    };
  }

  /**
   * @return array{bg: string, fg: string}
   */
  private function priorityColors(string $priority): array
  {
    return match ($priority) {
      'Tinggi' => ['bg' => 'FFE4E6', 'fg' => 'BE123C'],
      'Sedang' => ['bg' => 'FEF3C7', 'fg' => '92400E'],
      default => ['bg' => 'E6F5EC', 'fg' => '145931'],
    };
  }

  private function estimateRowHeight(string $text, int $charsPerLine, int $minHeight = 22): int
  {
    $clean = trim($text);
    if ($clean === '') {
      return $minHeight;
    }

    $paragraphs = preg_split('/\r\n|\r|\n/', $clean) ?: [$clean];
    $lines = 0;
    foreach ($paragraphs as $p) {
      $lines += max(1, (int) ceil(mb_strlen($p) / max(15, $charsPerLine)));
    }

    return max($minHeight, ($lines * 14) + 10);
  }
}
