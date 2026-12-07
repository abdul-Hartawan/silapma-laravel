<?php

namespace App\Services;

use App\Models\SuperAdmin;
use App\Models\SystemSetting;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Response;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpWord\IOFactory as WordIOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings as WordSettings;
use PhpOffice\PhpWord\SimpleType\Jc;
use PhpOffice\PhpWord\SimpleType\JcTable;
use PhpOffice\PhpWord\SimpleType\TblWidth;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class SuperAdminReportExportService
{
  public function __construct(
    private readonly SuperAdminReportService $reportService,
    private readonly SuperAdminAuditService $audit
  ) {}

  /**
   * Titik masuk utama ekspor laporan resmi Super Admin (PDF, Word .docx, Excel .xlsx).
   *
   * @param  array<string, mixed>  $filters
   */
  public function export(
    string $type,
    string $format,
    array $filters,
    bool $includeAi,
    SuperAdmin $actor
  ): Response|BinaryFileResponse {
    @set_time_limit(120);

    if (!in_array($type, ['complaints', 'petugas', 'ai'], true)) {
      throw new RuntimeException('Jenis laporan tidak valid.');
    }

    if (!in_array($format, ['pdf', 'docx', 'xlsx'], true)) {
      throw new RuntimeException('Format ekspor tidak didukung.');
    }

    $payload = match ($type) {
      'complaints' => $this->reportService->buildComplaintsReportPayload($filters),
      'petugas' => $this->reportService->buildPetugasReportPayload($filters),
      default => $this->reportService->buildAiAuditReportPayload($filters),
    };

    // Gunakan fastMode = true agar proses AI saat ekspor berlangsung cepat & tidak pernah menggantung
    $aiSummary = $includeAi
      ? $this->reportService->generateExecutiveSummary($type, $payload, $actor, false, true)
      : null;

    $institution = $this->resolveInstitutionSettings();
    $meta = $this->buildDocumentMeta($type, $payload, $institution);
    $filename = $this->buildFilename($type, $format);

    $this->audit->record($actor, 'report.export', 'reports', null, [
      'report_type' => $type,
      'format' => strtoupper($format),
      'period' => (string) ($payload['period']['label'] ?? 'Semua Periode'),
      'include_ai' => $includeAi,
      'note' => 'Mengekspor ' . $meta['title'] . ' ke format ' . strtoupper($format) . ($includeAi ? ' (+ Ringkasan AI)' : ''),
    ]);

    return match ($format) {
      'pdf' => $this->exportPdf($type, $payload, $aiSummary, $institution, $meta, $filename),
      'docx' => $this->exportWord($type, $payload, $aiSummary, $institution, $meta, $filename),
      'xlsx' => $this->exportExcel($type, $payload, $aiSummary, $institution, $meta, $filename),
    };
  }

    // =========================================================================
    // 1. EKSPOR PDF (DOMPDF — KOP SURAT FST UINSU + BLOK TANDA TANGAN)
    // =========================================================================

  /**
   * @param  array<string, mixed>  $payload
   * @param  array<string, mixed>|null  $aiSummary
   * @param  array<string, mixed>  $institution
   * @param  array<string, string>  $meta
   */
  private function exportPdf(
    string $type,
    array $payload,
    ?array $aiSummary,
    array $institution,
    array $meta,
    string $filename
  ): Response {
    $dompdfTmp = $this->ensureStorageDir('framework/cache/dompdf-tmp');

    $pdf = Pdf::loadView('super-admin.reports.pdf.document', [
      'type' => $type,
      'payload' => $payload,
      'aiSummary' => $aiSummary,
      'institution' => $institution,
      'meta' => $meta,
    ])
      ->setOption([
        'tempDir' => $dompdfTmp,
        'fontCache' => $dompdfTmp,
        'isRemoteEnabled' => false,
        'isHtml5ParserEnabled' => true,
      ])
      ->setPaper('a4', 'portrait');

    return response($pdf->output(), 200, [
      'Content-Type' => 'application/pdf',
      'Content-Disposition' => 'attachment; filename="' . $filename . '"',
      'Cache-Control' => 'private, max-age=0, must-revalidate',
    ]);
  }

    // =========================================================================
    // 2. EKSPOR WORD (.DOCX — PHPWORD + WINDOWS-SAFE TEMP DIR)
    // =========================================================================

  /**
   * @param  array<string, mixed>  $payload
   * @param  array<string, mixed>|null  $aiSummary
   * @param  array<string, mixed>  $institution
   * @param  array<string, string>  $meta
   */
  private function exportWord(
    string $type,
    array $payload,
    ?array $aiSummary,
    array $institution,
    array $meta,
    string $filename
  ): BinaryFileResponse {
    // Arahkan folder sementara PhpWord ke storage Laravel agar bebas error "Access is denied" di C:\Windows\Temp
    $wordTmpDir = $this->ensureStorageDir('framework/cache/phpword-tmp');
    WordSettings::setTempDir($wordTmpDir);
    WordSettings::setOutputEscapingEnabled(true);

    $phpWord = new PhpWord();
    $phpWord->setDefaultFontName('Calibri');
    $phpWord->setDefaultFontSize(10);

    $section = $phpWord->addSection([
      'pageSizeW' => 11906,
      'pageSizeH' => 16838,
      'marginTop' => 900,
      'marginBottom' => 950,
      'marginLeft' => 1020,
      'marginRight' => 1020,
    ]);

    // Footer Nomor Halaman Resmi
    $footer = $section->addFooter();
    $footer->addPreserveText(
      'SILAPMA ' . $institution['department'] . ' · Dokumen Laporan Resmi (Anonim) · Halaman {PAGE} dari {NUMPAGES}',
      ['name' => 'Calibri', 'size' => 8, 'color' => '64748B'],
      ['alignment' => Jc::CENTER]
    );

    // --- A. KOP SURAT FST UINSU (LOGO KIRI + TEKS KANAN + GARIS HITAM TEBAL) ---
    $kopTable = $section->addTable([
      'width' => 9866,
      'unit' => TblWidth::TWIP,
      'alignment' => JcTable::CENTER,
      'borderSize' => 0,
      'borderColor' => 'FFFFFF',
      'cellMarginTop' => 0,
      'cellMarginBottom' => 110,
      'cellMarginLeft' => 40,
      'cellMarginRight' => 40,
    ]);

    $kopRow = $kopTable->addRow();
    $logoCell = $kopRow->addCell(1750, [
      'valign' => 'center',
      'borderBottomSize' => 32,
      'borderBottomColor' => '000000',
    ]);

    if (!empty($institution['logo_path']) && is_file($institution['logo_path'])) {
      $logoCell->addImage($institution['logo_path'], [
        'width' => 70,
        'alignment' => Jc::CENTER,
      ]);
    } else {
      $logoCell->addText('UINSU', ['name' => 'Arial', 'size' => 12, 'bold' => true], ['alignment' => Jc::CENTER]);
    }

    $textCell = $kopRow->addCell(8116, [
      'valign' => 'center',
      'borderBottomSize' => 32,
      'borderBottomColor' => '000000',
    ]);

    $centerCompact = ['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 20, 'lineHeight' => 1.05];
    $textCell->addText('KEMENTERIAN AGAMA REPUBLIK INDONESIA', ['name' => 'Arial', 'size' => 11, 'bold' => true, 'color' => '000000'], $centerCompact);
    $textCell->addText(mb_strtoupper($institution['university'], 'UTF-8'), ['name' => 'Arial', 'size' => 11.5, 'bold' => true, 'color' => '000000'], $centerCompact);
    $textCell->addText(mb_strtoupper($institution['faculty'], 'UTF-8'), ['name' => 'Arial', 'size' => 15.5, 'bold' => true, 'color' => '000000'], ['alignment' => Jc::CENTER, 'spaceBefore' => 15, 'spaceAfter' => 35, 'lineHeight' => 1.05]);

    foreach ($institution['address_lines'] as $addrLine) {
      $textCell->addText($addrLine, ['name' => 'Arial', 'size' => 8.2, 'bold' => true, 'color' => '000000'], ['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 10, 'lineHeight' => 1.05]);
    }
    if ($institution['contact'] !== '') {
      $textCell->addText($institution['contact'], ['name' => 'Arial', 'size' => 8.2, 'bold' => true, 'color' => '000000'], ['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 10, 'lineHeight' => 1.05]);
    }
    if ($institution['web_email'] !== '') {
      $textCell->addText($institution['web_email'], ['name' => 'Arial', 'size' => 8.2, 'bold' => true, 'color' => '000000'], ['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.05]);
    }

    // --- B. JUDUL LAPORAN & METADATA ---
    $section->addTextBreak(1);
    $section->addText(
      mb_strtoupper($meta['title'], 'UTF-8'),
      ['name' => 'Calibri', 'size' => 13, 'bold' => true, 'color' => '0F291A'],
      ['alignment' => Jc::CENTER, 'spaceAfter' => 30]
    );
    $section->addText(
      $institution['department'] . ' · Periode: ' . $meta['period_label'],
      ['name' => 'Calibri', 'size' => 10, 'color' => '475569'],
      ['alignment' => Jc::CENTER, 'spaceAfter' => 40]
    );
    $section->addText(
      'Dicetak: ' . $meta['printed_at'] . ($meta['filter_note'] !== '' ? ' · Filter: ' . $meta['filter_note'] : ''),
      ['name' => 'Calibri', 'size' => 8.5, 'italic' => true, 'color' => '64748B'],
      ['alignment' => Jc::CENTER, 'spaceAfter' => 160]
    );

    // --- C. RINGKASAN KPI UTAMA (4 KOTAK) ---
    $kpis = $this->extractSummaryKpiBoxes($type, $payload);
    $kpiTable = $section->addTable([
      'width' => 9866,
      'unit' => TblWidth::TWIP,
      'alignment' => JcTable::CENTER,
      'borderSize' => 6,
      'borderColor' => 'D2E4D9',
      'cellMarginTop' => 90,
      'cellMarginBottom' => 90,
      'cellMarginLeft' => 110,
      'cellMarginRight' => 110,
    ]);
    $kpiRow = $kpiTable->addRow();
    $colW = (int) floor(9866 / count($kpis));
    foreach ($kpis as $box) {
      $cell = $kpiRow->addCell($colW, ['bgColor' => 'F4FAF6', 'valign' => 'center']);
      $cell->addText(mb_strtoupper($box['label'], 'UTF-8'), ['size' => 7.5, 'bold' => true, 'color' => '475569'], ['alignment' => Jc::CENTER, 'spaceAfter' => 25]);
      $cell->addText((string) $box['value'], ['size' => 14, 'bold' => true, 'color' => '1A6B3C'], ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
      $cell->addText((string) $box['sub'], ['size' => 7.5, 'color' => '64748B'], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
    }

    // --- D. RINGKASAN EKSEKUTIF AI (BILA DISERTAKAN) ---
    if ($aiSummary !== null && !empty($aiSummary['paragraphs'])) {
      $this->addWordSectionHeading($section, 'I. RINGKASAN EKSEKUTIF & ANALISIS AI');

      foreach ($aiSummary['paragraphs'] as $para) {
        $section->addText(
          (string) $para,
          ['size' => 10, 'color' => '1E293B'],
          ['alignment' => Jc::BOTH, 'spaceAfter' => 100, 'lineHeight' => 1.25]
        );
      }

      if (!empty($aiSummary['report_highlights'])) {
        $section->addText('Rangkuman Isi Laporan:', ['size' => 10, 'bold' => true, 'color' => '1A6B3C'], ['spaceBefore' => 60, 'spaceAfter' => 50]);
        foreach ($aiSummary['report_highlights'] as $hl) {
          $section->addText(
            '•  ' . (string) $hl,
            ['size' => 9.5, 'color' => '1E293B'],
            ['alignment' => Jc::BOTH, 'indentation' => ['left' => 260, 'hanging' => 160], 'spaceAfter' => 45]
          );
        }
      }

      if (!empty($aiSummary['recommendations'])) {
        $section->addText('Solusi & Saran untuk Pihak Prodi:', ['size' => 10, 'bold' => true, 'color' => '8A651A'], ['spaceBefore' => 80, 'spaceAfter' => 50]);
        foreach ($aiSummary['recommendations'] as $idx => $rec) {
          $section->addText(
            ($idx + 1) . '.  ' . (string) $rec,
            ['size' => 9.5, 'color' => '1E293B'],
            ['alignment' => Jc::BOTH, 'indentation' => ['left' => 280, 'hanging' => 180], 'spaceAfter' => 45]
          );
        }
      }
    }

    $sectionNo = $aiSummary !== null ? 'II' : 'I';

    // --- E. TABEL DATA PER JENIS LAPORAN ---
    if ($type === 'complaints') {
      $this->addWordSectionHeading($section, "{$sectionNo}. REKAPITULASI KINERJA PER BIDANG LAYANAN");
      $catHeaders = ['No', 'Bidang Layanan', 'Masuk', 'Selesai', 'Diproses', 'Tunggu', 'Tdk Valid', '% Selesai', 'Rata-rata'];
      $catWidths = [520, 2600, 820, 860, 920, 860, 960, 1180, 1146];
      $catRows = [];
      foreach ($payload['category_rows'] ?? [] as $i => $r) {
        $catRows[] = [
          (string) ($i + 1),
          (string) $r['bidang'],
          (string) $r['total'],
          (string) $r['selesai'],
          (string) $r['diproses'],
          (string) $r['pending'],
          (string) $r['tidak_valid'],
          $r['completion_rate'] . '%',
          (string) $r['avg_days_label'],
        ];
      }
      $this->addWordDataTable($section, $catHeaders, $catRows, $catWidths, [1]);

      $nextNo = $aiSummary !== null ? 'III' : 'II';
      $this->addWordSectionHeading($section, "{$nextNo}. DAFTAR RINGKAS PENGADUAN (ANONIM)");
      $itemHeaders = ['No', 'Tanggal', 'Bidang', 'Perihal Pengaduan (Anonim)', 'Status', 'Durasi'];
      $itemWidths = [500, 1280, 1650, 3986, 1250, 1200];
      $itemRows = [];
      foreach ($payload['recent_items'] ?? [] as $i => $it) {
        $itemRows[] = [
          (string) ($i + 1),
          (string) $it['tanggal_label'],
          (string) $it['bidang'],
          (string) $it['judul'],
          (string) $it['status_label'],
          (string) $it['durasi_label'],
        ];
      }
      $this->addWordDataTable($section, $itemHeaders, $itemRows, $itemWidths, [2, 3]);
    } elseif ($type === 'petugas') {
      $this->addWordSectionHeading($section, "{$sectionNo}. EVALUASI KINERJA INDIVIDU PETUGAS");
      $headers = ['No', 'Nama Petugas & NIP', 'Bidang', 'Tanggapan', 'Selesai', 'Tdk Valid', 'Rata Respon', 'Kategori'];
      $widths = [480, 2686, 1550, 980, 820, 880, 1070, 1400];
      $rows = [];
      foreach ($payload['rows'] ?? [] as $i => $r) {
        $rows[] = [
          (string) ($i + 1),
          $r['nama_petugas'] . "\nNIP. " . ($r['nip'] ?: '-'),
          (string) $r['bidang'],
          (string) $r['total_tanggapan'],
          (string) $r['kasus_selesai'],
          (string) $r['kasus_tidak_valid'],
          (string) $r['avg_days_label'],
          (string) $r['rating_label'],
        ];
      }
      $this->addWordDataTable($section, $headers, $rows, $widths, [1, 2]);
    } else {
      $this->addWordSectionHeading($section, "{$sectionNo}. KESIAPAN BASIS PENGETAHUAN AI & FAQ PER CAKUPAN");
      $rdHeaders = ['No', 'Cakupan / Bidang', 'Pedoman AI', 'Terkunci', 'FAQ Aktif', 'Total', 'Status Kesiapan'];
      $rdWidths = [500, 3066, 1100, 1050, 1050, 1000, 2100];
      $rdRows = [];
      foreach ($payload['readiness_rows'] ?? [] as $i => $r) {
        $rdRows[] = [
          (string) ($i + 1),
          (string) $r['scope'],
          (string) $r['kb_aktif'],
          (string) $r['kb_terkunci'],
          (string) $r['faq_aktif'],
          (string) $r['total_rujukan'],
          (string) $r['status_label'],
        ];
      }
      $this->addWordDataTable($section, $rdHeaders, $rdRows, $rdWidths, [1]);

      $no2 = $aiSummary !== null ? 'III' : 'II';
      $this->addWordSectionHeading($section, "{$no2}. RIWAYAT CHAT KONSULTASI AI TERBARU (ANONIM)");
      $chHeaders = ['No', 'Waktu', 'Bidang', 'Pertanyaan Mahasiswa (Anonim)', 'Status'];
      $chWidths = [480, 1550, 1550, 4686, 1600];
      $chRows = [];
      foreach (array_slice($payload['chat_history'] ?? [], 0, 35) as $i => $ch) {
        $chRows[] = [
          (string) ($i + 1),
          $ch['tanggal_label'] . ' ' . $ch['waktu_label'],
          (string) $ch['bidang'],
          (string) $ch['pertanyaan_ringkas'],
          (string) $ch['status_label'],
        ];
      }
      $this->addWordDataTable($section, $chHeaders, $chRows, $chWidths, [2, 3]);

      $no3 = $aiSummary !== null ? 'IV' : 'III';
      $this->addWordSectionHeading($section, "{$no3}. JENIS AKTIVITAS AUDIT TERBANYAK");
      $auHeaders = ['No', 'Jenis Aktivitas', 'Modul', 'Frekuensi', 'Proporsi'];
      $auWidths = [520, 4246, 2300, 1400, 1400];
      $auRows = [];
      foreach ($payload['top_audit_actions'] ?? [] as $i => $act) {
        $auRows[] = [
          (string) ($i + 1),
          (string) $act['label'],
          (string) $act['module'],
          $act['count'] . 'x',
          $act['share_pct'] . '%',
        ];
      }
      $this->addWordDataTable($section, $auHeaders, $auRows, $auWidths, [1, 2]);
    }

    // --- F. BLOK TANDA TANGAN PEJABAT (KANAN BAWAH) ---
    $section->addTextBreak(1);
    $sigTable = $section->addTable([
      'width' => 9866,
      'unit' => TblWidth::TWIP,
      'alignment' => JcTable::CENTER,
      'borderSize' => 0,
      'borderColor' => 'FFFFFF',
    ]);
    $sigRow = $sigTable->addRow(null, ['cantSplit' => true]);
    $sigRow->addCell(5666);
    $sigCell = $sigRow->addCell(4200);
    $sigCell->addText('Medan, ' . $institution['today_indo'], ['name' => 'Times New Roman', 'size' => 11], ['spaceAfter' => 20]);
    $sigCell->addText($institution['signer_title'], ['name' => 'Times New Roman', 'size' => 11, 'bold' => true], ['spaceAfter' => 0]);
    $sigCell->addTextBreak(3);
    $sigCell->addText($institution['signer_name'], ['name' => 'Times New Roman', 'size' => 11, 'bold' => true, 'underline' => 'single'], ['spaceAfter' => 20]);
    $sigCell->addText('NIP. ' . $institution['signer_nip'], ['name' => 'Times New Roman', 'size' => 10.5], ['spaceAfter' => 0]);

    $tmpPath = $this->makeSafeTempPath('docx');
    $writer = WordIOFactory::createWriter($phpWord, 'Word2007');
    $writer->save($tmpPath);

    return response()->download($tmpPath, $filename, [
      'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
      'Cache-Control' => 'private, max-age=0, must-revalidate',
    ])->deleteFileAfterSend(true);
  }

  /**
   * @param  array<int, string>  $headers
   * @param  array<int, array<int, string>>  $rows
   * @param  array<int, int>  $widths
   * @param  array<int, int>  $leftAlignCols
   */
  private function addWordDataTable($section, array $headers, array $rows, array $widths, array $leftAlignCols = []): void
  {
    $table = $section->addTable([
      'width' => array_sum($widths),
      'unit' => TblWidth::TWIP,
      'alignment' => JcTable::CENTER,
      'borderSize' => 4,
      'borderColor' => 'D6E4DC',
      'cellMarginTop' => 65,
      'cellMarginBottom' => 65,
      'cellMarginLeft' => 85,
      'cellMarginRight' => 85,
    ]);

    $hRow = $table->addRow(null, ['tblHeader' => true, 'cantSplit' => true]);
    foreach ($headers as $idx => $label) {
      $cell = $hRow->addCell($widths[$idx], ['bgColor' => '1A6B3C', 'valign' => 'center']);
      $cell->addText($label, ['size' => 8.5, 'bold' => true, 'color' => 'FFFFFF'], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
    }

    if ($rows === []) {
      $eRow = $table->addRow();
      $eCell = $eRow->addCell(array_sum($widths), ['gridSpan' => count($headers)]);
      $eCell->addText('Tidak ada data pada periode dan filter terpilih.', ['size' => 9, 'italic' => true, 'color' => '64748B'], ['alignment' => Jc::CENTER]);

      return;
    }

    foreach ($rows as $rIdx => $row) {
      $bg = $rIdx % 2 === 1 ? 'F8FBF9' : 'FFFFFF';
      $dRow = $table->addRow(null, ['cantSplit' => true]);
      foreach ($row as $cIdx => $val) {
        $align = in_array($cIdx, $leftAlignCols, true) ? Jc::LEFT : Jc::CENTER;
        $cell = $dRow->addCell($widths[$cIdx], ['bgColor' => $bg, 'valign' => 'center']);
        $lines = explode("\n", (string) $val);
        foreach ($lines as $lIdx => $line) {
          $cell->addText(
            $line,
            ['size' => $lIdx === 0 ? 8.5 : 7.5, 'color' => $lIdx === 0 ? '1E293B' : '64748B'],
            ['alignment' => $align, 'spaceAfter' => 0]
          );
        }
      }
    }
  }

  private function addWordSectionHeading($section, string $title): void
  {
    $section->addText(
      $title,
      ['name' => 'Calibri', 'size' => 10.5, 'bold' => true, 'color' => '1A6B3C'],
      [
        'spaceBefore' => 200,
        'spaceAfter' => 80,
        'borderBottomSize' => 8,
        'borderBottomColor' => 'C3E6D1',
        'keepNext' => true,
      ]
    );
  }

    // =========================================================================
    // 3. EKSPOR EXCEL (.XLSX — MULTI-SHEET, KOP FST UINSU, KPI, AI, & TTD)
    // =========================================================================

  /**
   * @param  array<string, mixed>  $payload
   * @param  array<string, mixed>|null  $aiSummary
   * @param  array<string, mixed>  $institution
   * @param  array<string, string>  $meta
   */
  private function exportExcel(
    string $type,
    array $payload,
    ?array $aiSummary,
    array $institution,
    array $meta,
    string $filename
  ): BinaryFileResponse {
    $spreadsheet = new Spreadsheet();
    $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);

    $summarySheet = $spreadsheet->getActiveSheet();
    $summarySheet->setTitle('Ringkasan & KPI');
    $row = $this->writeExcelLetterhead($summarySheet, $institution, $meta, 'F');

    $summarySheet->setCellValue("A{$row}", 'RINGKASAN INDIKATOR UTAMA (KPI)');
    $summarySheet->mergeCells("A{$row}:F{$row}");
    $this->styleExcelSectionBar($summarySheet, "A{$row}:F{$row}");
    $row++;

    $this->writeExcelTableHeader($summarySheet, ['No', 'Indikator Kinerja', 'Capaian', 'Keterangan'], ['A', 'B', 'C', 'D'], $row, ['D' => 'F']);
    $row++;

    foreach ($this->extractSummaryKpiBoxes($type, $payload) as $idx => $box) {
      $summarySheet->setCellValue("A{$row}", $idx + 1);
      $summarySheet->setCellValue("B{$row}", $box['label']);
      $summarySheet->setCellValueExplicit("C{$row}", (string) $box['value'], DataType::TYPE_STRING);
      $summarySheet->setCellValue("D{$row}", $box['sub']);
      $summarySheet->mergeCells("D{$row}:F{$row}");
      $this->styleExcelBodyRow($summarySheet, "A{$row}:F{$row}", $idx % 2 === 1);
      $summarySheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
      $summarySheet->getStyle("C{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
      $summarySheet->getStyle("C{$row}")->getFont()->setBold(true)->getColor()->setRGB('1A6B3C');
      $row++;
    }

    if ($aiSummary !== null && !empty($aiSummary['paragraphs'])) {
      $row++;
      $summarySheet->setCellValue("A{$row}", 'ANALISIS & RINGKASAN EKSEKUTIF AI');
      $summarySheet->mergeCells("A{$row}:F{$row}");
      $this->styleExcelSectionBar($summarySheet, "A{$row}:F{$row}");
      $row++;

      $paraLabels = ['Ringkasan Umum', 'Analisis Detail & Teknis'];
      foreach ($aiSummary['paragraphs'] as $pIdx => $para) {
        $summarySheet->setCellValue("A{$row}", $paraLabels[$pIdx] ?? ('Paragraf ' . ($pIdx + 1)));
        $summarySheet->mergeCells("A{$row}:B{$row}");
        $summarySheet->setCellValue("C{$row}", (string) $para);
        $summarySheet->mergeCells("C{$row}:F{$row}");
        $summarySheet->getStyle("A{$row}:F{$row}")->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);
        $summarySheet->getStyle("A{$row}")->getFont()->setBold(true)->getColor()->setRGB('1A6B3C');
        $this->styleExcelBodyRow($summarySheet, "A{$row}:F{$row}", $pIdx % 2 === 1);
        $summarySheet->getRowDimension($row)->setRowHeight(max(56, (int) ceil(mb_strlen((string) $para) / 85) * 16));
        $row++;
      }

      if (!empty($aiSummary['report_highlights'])) {
        $row++;
        $summarySheet->setCellValue("A{$row}", 'RANGKUMAN ISI LAPORAN');
        $summarySheet->mergeCells("A{$row}:F{$row}");
        $this->styleExcelSectionBar($summarySheet, "A{$row}:F{$row}", '334155');
        $row++;

        foreach ($aiSummary['report_highlights'] as $i => $hl) {
          $summarySheet->setCellValue("A{$row}", $i + 1);
          $summarySheet->setCellValue("B{$row}", (string) $hl);
          $summarySheet->mergeCells("B{$row}:F{$row}");
          $summarySheet->getStyle("B{$row}:F{$row}")->getAlignment()->setWrapText(true);
          $summarySheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
          $this->styleExcelBodyRow($summarySheet, "A{$row}:F{$row}", $i % 2 === 1);
          $summarySheet->getRowDimension($row)->setRowHeight(max(24, (int) ceil(mb_strlen((string) $hl) / 95) * 16));
          $row++;
        }
      }

      if (!empty($aiSummary['recommendations'])) {
        $row++;
        $summarySheet->setCellValue("A{$row}", 'SOLUSI & SARAN UNTUK PIHAK PRODI');
        $summarySheet->mergeCells("A{$row}:F{$row}");
        $this->styleExcelSectionBar($summarySheet, "A{$row}:F{$row}", '8A651A');
        $row++;

        foreach ($aiSummary['recommendations'] as $i => $rec) {
          $summarySheet->setCellValue("A{$row}", $i + 1);
          $summarySheet->setCellValue("B{$row}", (string) $rec);
          $summarySheet->mergeCells("B{$row}:F{$row}");
          $summarySheet->getStyle("B{$row}:F{$row}")->getAlignment()->setWrapText(true);
          $summarySheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
          $this->styleExcelBodyRow($summarySheet, "A{$row}:F{$row}", $i % 2 === 1);
          $summarySheet->getRowDimension($row)->setRowHeight(max(24, (int) ceil(mb_strlen((string) $rec) / 95) * 16));
          $row++;
        }
      }
    }

    // Blok Tanda Tangan di Sheet 1
    $row += 2;
    $summarySheet->setCellValue("D{$row}", 'Medan, ' . $institution['today_indo']);
    $summarySheet->mergeCells("D{$row}:F{$row}");
    $row++;
    $summarySheet->setCellValue("D{$row}", $institution['signer_title']);
    $summarySheet->mergeCells("D{$row}:F{$row}");
    $summarySheet->getStyle("D{$row}")->getFont()->setBold(true);
    $row += 4;
    $summarySheet->setCellValue("D{$row}", $institution['signer_name']);
    $summarySheet->mergeCells("D{$row}:F{$row}");
    $summarySheet->getStyle("D{$row}")->getFont()->setBold(true)->setUnderline(true);
    $row++;
    $summarySheet->setCellValueExplicit("D{$row}", 'NIP. ' . $institution['signer_nip'], DataType::TYPE_STRING);
    $summarySheet->mergeCells("D{$row}:F{$row}");

    foreach (['A' => 7, 'B' => 28, 'C' => 20, 'D' => 20, 'E' => 20, 'F' => 22] as $col => $w) {
      $summarySheet->getColumnDimension($col)->setWidth($w);
    }

    if ($type === 'complaints') {
      $s2 = $spreadsheet->createSheet();
      $s2->setTitle('Rekap per Bidang');
      $this->populateSimpleExcelSheet(
        $s2,
        ['No', 'Bidang Layanan', 'Masuk', 'Selesai', 'Diproses', 'Menunggu', 'Tidak Valid', '% Selesai', 'Rata-rata', 'Berlampiran', 'Dialihkan'],
        array_map(static fn(array $r, int $i): array => [
          $i + 1,
          $r['bidang'],
          $r['total'],
          $r['selesai'],
          $r['diproses'],
          $r['pending'],
          $r['tidak_valid'],
          $r['completion_rate'] . '%',
          $r['avg_days_label'],
          $r['with_evidence'],
          $r['rerouted'],
        ], $payload['category_rows'] ?? [], array_keys($payload['category_rows'] ?? [])),
        [6, 28, 10, 10, 11, 11, 12, 12, 12, 12, 11]
      );

      $s3 = $spreadsheet->createSheet();
      $s3->setTitle('Daftar Pengaduan');
      $this->populateSimpleExcelSheet(
        $s3,
        ['No', 'Tanggal', 'Bidang', 'Perihal Pengaduan (Anonim)', 'Penanggap', 'Status', 'Durasi'],
        array_map(static fn(array $it, int $i): array => [
          $i + 1,
          $it['tanggal_label'],
          $it['bidang'],
          $it['judul'],
          $it['penanggap'],
          $it['status_label'],
          $it['durasi_label'],
        ], $payload['recent_items'] ?? [], array_keys($payload['recent_items'] ?? [])),
        [6, 15, 22, 46, 24, 15, 14]
      );
    } elseif ($type === 'petugas') {
      $s2 = $spreadsheet->createSheet();
      $s2->setTitle('Kinerja Petugas');
      $this->populateSimpleExcelSheet(
        $s2,
        ['No', 'NIP', 'Nama Petugas', 'Jabatan', 'Bidang', 'Tanggapan', 'Selesai', 'Tidak Valid', 'Rata Respon', 'Kategori Kinerja'],
        array_map(static fn(array $r, int $i): array => [
          $i + 1,
          (string) $r['nip'],
          $r['nama_petugas'],
          $r['jabatan'],
          $r['bidang'],
          $r['total_tanggapan'],
          $r['kasus_selesai'],
          $r['kasus_tidak_valid'],
          $r['avg_days_label'],
          $r['rating_label'],
        ], $payload['rows'] ?? [], array_keys($payload['rows'] ?? [])),
        [6, 22, 28, 24, 22, 12, 10, 12, 13, 20],
        [1]
      );
    } else {
      $s2 = $spreadsheet->createSheet();
      $s2->setTitle('Kesiapan AI & FAQ');
      $this->populateSimpleExcelSheet(
        $s2,
        ['No', 'Cakupan / Bidang', 'Pedoman AI Aktif', 'Aturan Terkunci', 'FAQ Aktif', 'Total Rujukan', 'Status Kesiapan'],
        array_map(static fn(array $r, int $i): array => [
          $i + 1,
          $r['scope'],
          $r['kb_aktif'],
          $r['kb_terkunci'],
          $r['faq_aktif'],
          $r['total_rujukan'],
          $r['status_label'],
        ], $payload['readiness_rows'] ?? [], array_keys($payload['readiness_rows'] ?? [])),
        [6, 30, 16, 16, 12, 14, 20]
      );

      $s3 = $spreadsheet->createSheet();
      $s3->setTitle('Riwayat Chat AI');
      $this->populateSimpleExcelSheet(
        $s3,
        ['No', 'Tanggal', 'Waktu', 'Sesi', 'Bidang / Topik', 'Pertanyaan Mahasiswa (Anonim)', 'Ringkasan Balasan AI', 'Status'],
        array_map(static fn(array $ch, int $i): array => [
          $i + 1,
          $ch['tanggal_label'],
          $ch['waktu_label'],
          $ch['session_code'],
          $ch['bidang'],
          $ch['pertanyaan'],
          $ch['jawaban_ringkas'],
          $ch['status_label'],
        ], $payload['chat_history'] ?? [], array_keys($payload['chat_history'] ?? [])),
        [6, 14, 12, 10, 20, 42, 46, 18]
      );

      $s4 = $spreadsheet->createSheet();
      $s4->setTitle('Aktivitas Audit');
      $this->populateSimpleExcelSheet(
        $s4,
        ['No', 'Jenis Aktivitas', 'Kode Aksi', 'Modul', 'Frekuensi', 'Proporsi'],
        array_map(static fn(array $a, int $i): array => [
          $i + 1,
          $a['label'],
          $a['action'],
          $a['module'],
          $a['count'],
          $a['share_pct'] . '%',
        ], $payload['top_audit_actions'] ?? [], array_keys($payload['top_audit_actions'] ?? [])),
        [6, 30, 22, 22, 12, 12]
      );
    }

    $spreadsheet->setActiveSheetIndex(0);

    $tmpPath = $this->makeSafeTempPath('xlsx');
    $writer = new Xlsx($spreadsheet);
    $writer->save($tmpPath);
    $spreadsheet->disconnectWorksheets();

    return response()->download($tmpPath, $filename, [
      'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
      'Cache-Control' => 'private, max-age=0, must-revalidate',
    ])->deleteFileAfterSend(true);
  }

  /**
   * @param  array<string, mixed>  $institution
   * @param  array<string, string>  $meta
   */
  private function writeExcelLetterhead(Worksheet $sheet, array $institution, array $meta, string $lastCol): int
  {
    if (!empty($institution['logo_path']) && is_file($institution['logo_path'])) {
      $drawing = new Drawing();
      $drawing->setName('Logo UINSU');
      $drawing->setPath($institution['logo_path']);
      $drawing->setHeight(78);
      $drawing->setCoordinates('A1');
      $drawing->setOffsetX(8);
      $drawing->setOffsetY(4);
      $drawing->setWorksheet($sheet);
    }

    $lines = [
      ['KEMENTERIAN AGAMA REPUBLIK INDONESIA', 11, true],
      [mb_strtoupper($institution['university'], 'UTF-8'), 11.5, true],
      [mb_strtoupper($institution['faculty'], 'UTF-8'), 14, true],
      [implode(' · ', $institution['address_lines']), 8.5, true],
      [trim($institution['contact'] . ($institution['web_email'] !== '' ? ' | ' . $institution['web_email'] : '')), 8.5, true],
    ];

    $r = 1;
    foreach ($lines as [$txt, $size, $bold]) {
      $sheet->setCellValue("B{$r}", $txt);
      $sheet->mergeCells("B{$r}:{$lastCol}{$r}");
      $sheet->getStyle("B{$r}:{$lastCol}{$r}")->applyFromArray([
        'font' => ['name' => 'Arial', 'size' => $size, 'bold' => $bold, 'color' => ['rgb' => '000000']],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
      ]);
      $sheet->getRowDimension($r)->setRowHeight($size >= 14 ? 22 : 17);
      $r++;
    }

    $bottomRow = $r - 1;
    $sheet->getStyle("A{$bottomRow}:{$lastCol}{$bottomRow}")->applyFromArray([
      'borders' => [
        'bottom' => ['borderStyle' => Border::BORDER_THICK, 'color' => ['rgb' => '000000']],
      ],
    ]);

    $r++;
    $sheet->setCellValue("A{$r}", mb_strtoupper($meta['title'], 'UTF-8'));
    $sheet->mergeCells("A{$r}:{$lastCol}{$r}");
    $sheet->getStyle("A{$r}")->applyFromArray([
      'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => '0F291A']],
      'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
    ]);
    $r++;

    $sheet->setCellValue("A{$r}", $institution['department'] . ' · Periode: ' . $meta['period_label'] . ' · Dicetak: ' . $meta['printed_at']);
    $sheet->mergeCells("A{$r}:{$lastCol}{$r}");
    $sheet->getStyle("A{$r}")->applyFromArray([
      'font' => ['italic' => true, 'size' => 9, 'color' => ['rgb' => '475569']],
      'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
    ]);

    return $r + 2;
  }

  /**
   * @param  array<int, string>  $headers
   * @param  array<int, array<int, mixed>>  $rows
   * @param  array<int, int>  $widths
   * @param  array<int, int>  $forceStringCols
   */
  private function populateSimpleExcelSheet(
    Worksheet $sheet,
    array $headers,
    array $rows,
    array $widths,
    array $forceStringCols = []
  ): void {
    $cols = [];
    foreach ($headers as $idx => $label) {
      $col = Coordinate::stringFromColumnIndex($idx + 1);
      $cols[] = $col;
      $sheet->setCellValue("{$col}1", $label);
      $sheet->getColumnDimension($col)->setWidth($widths[$idx] ?? 18);
    }

    $lastCol = end($cols);
    $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
      'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
      'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1A6B3C']],
      'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
    ]);
    $sheet->getRowDimension(1)->setRowHeight(26);
    $sheet->freezePane('A2');

    foreach ($rows as $rIdx => $rowVals) {
      $rNum = $rIdx + 2;
      foreach ($rowVals as $cIdx => $val) {
        $col = $cols[$cIdx];
        if (in_array($cIdx, $forceStringCols, true)) {
          $sheet->setCellValueExplicit("{$col}{$rNum}", (string) $val, DataType::TYPE_STRING);
        } else {
          $sheet->setCellValue("{$col}{$rNum}", $val);
        }
      }
      $this->styleExcelBodyRow($sheet, "A{$rNum}:{$lastCol}{$rNum}", $rIdx % 2 === 1);
      $sheet->getStyle("A{$rNum}:{$lastCol}{$rNum}")->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_CENTER);
      $sheet->getStyle("A{$rNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    }
  }

  private function styleExcelSectionBar(Worksheet $sheet, string $range, string $hexBg = '1A6B3C'): void
  {
    $sheet->getStyle($range)->applyFromArray([
      'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
      'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $hexBg]],
      'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
    ]);
    if (preg_match('/(\d+)/', $range, $m)) {
      $sheet->getRowDimension((int) $m[1])->setRowHeight(23);
    }
  }

  /**
   * @param  array<int, string>  $labels
   * @param  array<int, string>  $cols
   * @param  array<string, string>  $merges
   */
  private function writeExcelTableHeader(Worksheet $sheet, array $labels, array $cols, int $row, array $merges = []): void
  {
    foreach ($labels as $i => $txt) {
      $c = $cols[$i];
      $sheet->setCellValue("{$c}{$row}", $txt);
      if (isset($merges[$c])) {
        $sheet->mergeCells("{$c}{$row}:{$merges[$c]}{$row}");
      }
    }
    $endCol = $merges[end($cols)] ?? end($cols);
    $sheet->getStyle("A{$row}:{$endCol}{$row}")->applyFromArray([
      'font' => ['bold' => true, 'size' => 9.5, 'color' => ['rgb' => '0F291A']],
      'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E8F5EE']],
      'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'C3E6D1']]],
      'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
    ]);
    $sheet->getRowDimension($row)->setRowHeight(22);
  }

  private function styleExcelBodyRow(Worksheet $sheet, string $range, bool $striped): void
  {
    $style = [
      'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'DCE7E0']]],
    ];
    if ($striped) {
      $style['fill'] = ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8FBF9']];
    }
    $sheet->getStyle($range)->applyFromArray($style);
  }

    // =========================================================================
    // HELPER PENGATURAN INSTITUSI, OPTIMASI LOGO, & STORAGE WINDOWS-SAFE
    // =========================================================================

  /**
   * @return array<string, mixed>
   */
  private function resolveInstitutionSettings(): array
  {
    $map = SystemSetting::allMap();
    $defaults = array_map(static fn(array $d): string => $d['value'], SystemSetting::defaultDefinitions());

    $addressRaw = trim((string) ($map['institution_address'] ?? $defaults['institution_address'] ?? ''));
    $addressLines = array_values(array_filter(array_map('trim', preg_split('/\R/u', $addressRaw) ?: [])));

    $optLogoPath = $this->resolveOptimizedLogoPath();
    $logoBase64 = null;
    if ($optLogoPath !== null && is_file($optLogoPath) && is_readable($optLogoPath)) {
      $bin = @file_get_contents($optLogoPath);
      if (is_string($bin) && $bin !== '') {
        $logoBase64 = 'data:image/png;base64,' . base64_encode($bin);
      }
    }

    return [
      'university' => (string) ($map['institution_university'] ?? $defaults['institution_university']),
      'faculty' => (string) ($map['institution_faculty'] ?? $defaults['institution_faculty']),
      'department' => (string) ($map['institution_department'] ?? $defaults['institution_department']),
      'address_lines' => $addressLines,
      'contact' => (string) ($map['institution_contact'] ?? $defaults['institution_contact'] ?? ''),
      'web_email' => (string) ($map['institution_web_email'] ?? $defaults['institution_web_email'] ?? ''),
      'signer_title' => (string) ($map['report_signer_title'] ?? $defaults['report_signer_title']),
      'signer_name' => (string) ($map['report_signer_name'] ?? $defaults['report_signer_name']),
      'signer_nip' => (string) ($map['report_signer_nip'] ?? $defaults['report_signer_nip']),
      'logo_path' => $optLogoPath,
      'logo_base64' => $logoBase64,
      'today_indo' => $this->formatIndoDateLong(Carbon::today()),
    ];
  }

  /**
   * Membuat versi logo PNG transparan ringan (maks 240px) sekali pakai agar PDF/Word/Excel ter-render instan.
   */
  private function resolveOptimizedLogoPath(): ?string
  {
    $source = public_path('images/logo-uinsu.png');
    if (!is_file($source) || !is_readable($source)) {
      return null;
    }

    if (!extension_loaded('gd')) {
      return $source;
    }

    try {
      $cacheDir = $this->ensureStorageDir('framework/cache/report-exports');
      $cached = $cacheDir . DIRECTORY_SEPARATOR . 'logo-uinsu-opt.png';

      if (is_file($cached) && (@filemtime($cached) >= @filemtime($source))) {
        return $cached;
      }

      $srcImg = @imagecreatefrompng($source);
      if ($srcImg === false) {
        return $source;
      }

      $origW = imagesx($srcImg);
      $origH = imagesy($srcImg);
      $maxW = 240;

      if ($origW <= $maxW || $origW <= 0 || $origH <= 0) {
        unset($srcImg);

        return $source;
      }

      $ratio = $maxW / $origW;
      $newW = $maxW;
      $newH = max(1, (int) round($origH * $ratio));

      $dstImg = imagecreatetruecolor($newW, $newH);
      if ($dstImg === false) {
        unset($srcImg);

        return $source;
      }

      imagealphablending($dstImg, false);
      imagesavealpha($dstImg, true);
      $transparent = imagecolorallocatealpha($dstImg, 255, 255, 255, 127);
      imagefilledrectangle($dstImg, 0, 0, $newW, $newH, $transparent);
      imagecopyresampled($dstImg, $srcImg, 0, 0, 0, 0, $newW, $newH, $origW, $origH);
      imagepng($dstImg, $cached, 6);
      unset($srcImg, $dstImg);

      return is_file($cached) ? $cached : $source;
    } catch (Throwable) {
      return $source;
    }
  }

  /**
   * @param  array<string, mixed>  $payload
   * @param  array<string, mixed>  $institution
   * @return array<string, string>
   */
  private function buildDocumentMeta(string $type, array $payload, array $institution): array
  {
    $titles = [
      'complaints' => 'Laporan Rekapitulasi Pengaduan Mahasiswa',
      'petugas' => 'Laporan Evaluasi Kinerja Petugas Layanan',
      'ai' => 'Laporan Konsultasi Asisten AI & Audit Sistem',
    ];

    $notes = [];
    if (!empty($payload['filters']['kategori_id'])) {
      foreach ($payload['categories'] ?? [] as $c) {
        if ((int) $c['id'] === (int) $payload['filters']['kategori_id']) {
          $notes[] = 'Bidang ' . $c['nama'];
          break;
        }
      }
    }
    if (!empty($payload['filters']['status'])) {
      $notes[] = 'Status ' . ucwords(str_replace('_', ' ', (string) $payload['filters']['status']));
    }

    return [
      'title' => $titles[$type] ?? 'Laporan Konsolidasi SILAPMA',
      'period_label' => (string) ($payload['period']['label'] ?? 'Semua Periode'),
      'filter_note' => implode(' · ', $notes),
      'printed_at' => $institution['today_indo'] . ', ' . now()->format('H:i') . ' WIB',
    ];
  }

  /**
   * @param  array<string, mixed>  $payload
   * @return array<int, array{label: string, value: string, sub: string}>
   */
  private function extractSummaryKpiBoxes(string $type, array $payload): array
  {
    $k = $payload['kpis'] ?? [];

    if ($type === 'complaints') {
      return [
        ['label' => 'Total Pengaduan', 'value' => (string) ($k['total'] ?? 0), 'sub' => ($k['valid'] ?? 0) . ' valid · ' . ($k['tidak_valid'] ?? 0) . ' tdk valid'],
        ['label' => 'Persentase Selesai', 'value' => ($k['completion_rate'] ?? 0) . '%', 'sub' => ($k['selesai'] ?? 0) . ' pengaduan tuntas'],
        ['label' => 'Belum Selesai', 'value' => (string) ($k['belum_selesai'] ?? 0), 'sub' => ($k['pending'] ?? 0) . ' menunggu · ' . ($k['diproses'] ?? 0) . ' diproses'],
        ['label' => 'Rata-rata Tuntas', 'value' => (string) ($k['avg_days_label'] ?? '–'), 'sub' => ($k['with_evidence_pct'] ?? 0) . '% berlampiran'],
      ];
    }

    if ($type === 'petugas') {
      return [
        ['label' => 'Petugas Aktif', 'value' => (string) ($k['petugas_aktif'] ?? 0), 'sub' => ($k['petugas_produktif'] ?? 0) . ' aktif menanggapi'],
        ['label' => 'Tanggapan Resmi', 'value' => (string) ($k['total_tanggapan'] ?? 0), 'sub' => 'Total tanggapan tercatat'],
        ['label' => 'Kasus Selesai', 'value' => (string) ($k['total_selesai'] ?? 0), 'sub' => 'Pengaduan tuntas'],
        ['label' => 'Rata-rata Respon', 'value' => (string) ($k['avg_response_label'] ?? '–'), 'sub' => 'Sejak masuk s.d. tanggapan'],
      ];
    }

    return [
      ['label' => 'Interaksi Chatbot AI', 'value' => (string) ($k['ai_total_turns'] ?? 0), 'sub' => ($k['ai_tuntas_count'] ?? 0) . ' tuntas · ' . ($k['ai_escalated_count'] ?? 0) . ' eskalasi'],
      ['label' => 'Tuntas di Chatbot', 'value' => ($k['ai_tuntas_rate'] ?? 0) . '%', 'sub' => 'Selesai tanpa pengaduan'],
      ['label' => 'Rujukan AI & FAQ', 'value' => (string) (($k['kb_aktif'] ?? 0) + ($k['faq_aktif'] ?? 0)), 'sub' => ($k['kb_aktif'] ?? 0) . ' KB (' . ($k['kb_terkunci'] ?? 0) . ' kunci) · ' . ($k['faq_aktif'] ?? 0) . ' FAQ'],
      ['label' => 'Aktivitas Audit', 'value' => (string) ($k['audit_total'] ?? 0), 'sub' => 'Terekam periode terpilih'],
    ];
  }

  private function buildFilename(string $type, string $format): string
  {
    $slug = match ($type) {
      'complaints' => 'Laporan-Rekap-Pengaduan-SILAPMA',
      'petugas' => 'Laporan-Kinerja-Petugas-SILAPMA',
      default => 'Laporan-Konsultasi-AI-Audit-SILAPMA',
    };

    return $slug . '-' . date('Ymd-His') . '.' . $format;
  }

  private function ensureStorageDir(string $relative): string
  {
    $dir = storage_path($relative);
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
      throw new RuntimeException('Folder sementara storage tidak dapat dibuat: ' . $relative);
    }

    return $dir;
  }

  private function makeSafeTempPath(string $ext): string
  {
    $dir = $this->ensureStorageDir('framework/cache/report-exports');

    return $dir . DIRECTORY_SEPARATOR . 'exp_' . date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $ext;
  }

  private function formatIndoDateLong(Carbon $dt): string
  {
    $months = [
      1 => 'Januari',
      2 => 'Februari',
      3 => 'Maret',
      4 => 'April',
      5 => 'Mei',
      6 => 'Juni',
      7 => 'Juli',
      8 => 'Agustus',
      9 => 'September',
      10 => 'Oktober',
      11 => 'November',
      12 => 'Desember',
    ];

    return $dt->format('d') . ' ' . ($months[$dt->month] ?? $dt->format('F')) . ' ' . $dt->format('Y');
  }
}
