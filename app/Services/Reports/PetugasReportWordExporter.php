<?php

namespace App\Services\Reports;

use Illuminate\Support\Str;
use PhpOffice\PhpWord\Element\Cell;
use PhpOffice\PhpWord\Element\Section;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\SimpleType\Jc;
use PhpOffice\PhpWord\SimpleType\JcTable;
use PhpOffice\PhpWord\SimpleType\TblWidth;
use Symfony\Component\HttpFoundation\Response;

class PetugasReportWordExporter
{
  private const COLOR_DEEP_FOREST = '0D2318';
  private const COLOR_EMERALD = '1A6B3C';
  private const COLOR_SOFT_MINT = 'EAF5EE';
  private const COLOR_ZEBRA = 'F8FBF9';
  private const COLOR_BORDER = 'D5E3DA';
  private const COLOR_TEXT_DARK = '1C2B22';
  private const COLOR_TEXT_MUTED = '5A6B60';

  /** Total lebar efektif tabel pada A4 Landscape (margin 0,5 inci kiri & kanan) */
  private const FULL_TABLE_WIDTH = 15200;

  public function __construct(
    private readonly ReportEvidenceThumbnailService $thumbnailService
  ) {}

  /**
   * Menghasilkan dan mengunduh dokumen Microsoft Word (.docx) yang rapi dan siap sunting.
   *
   * @param  array<string, mixed>  $context
   */
  public function download(array $context): Response
  {
    $tempPath = null;
    $previousHandler = null;
    $previousHandler = set_error_handler(
      static function (int $errno, string $errstr, string $errfile = '', int $errline = 0) use (&$previousHandler): bool {
        if (
          $errno === E_DEPRECATED
          && str_contains(str_replace('\\', '/', $errfile), '/vendor/phpoffice/phpword/')
        ) {
          return true;
        }

        if ($previousHandler !== null) {
          return (bool) $previousHandler($errno, $errstr, $errfile, $errline);
        }

        return false;
      }
    );

    try {
      Settings::setOutputEscapingEnabled(true);

      $tempDir = storage_path('framework/tmp/phpword');
      if (!is_dir($tempDir)) {
        @mkdir($tempDir, 0755, true);
      }
      Settings::setTempDir($tempDir);

      $tab = (string) ($context['tab'] ?? 'complaints');
      $kategoriName = (string) ($context['kategori_name'] ?? 'Umum');
      $periodLabel = (string) ($context['period']['label'] ?? 'Semua Periode');
      $statusFilter = $context['status_filter'] ?? null;
      $petugas = $context['petugas'] ?? ['nama' => 'Petugas', 'jabatan' => 'Petugas Bidang'];
      $generatedAtLabel = (string) ($context['generated_at_label'] ?? now()->format('d M Y, H:i') . ' WIB');
      $anonymityNotice = (string) ($context['anonymity_notice'] ?? 'Dokumen ini bersifat anonim dan tidak memuat identitas mahasiswa pelapor.');
      $report = is_array($context['data'] ?? null) ? $context['data'] : [];
      $aiSummary = is_array($context['ai_summary'] ?? null) ? $context['ai_summary'] : null;

      [$docTitle, $docSubtitle, $fileSlug] = match ($tab) {
        'ai_consultations' => [
          'Laporan Analitik Konsultasi Chatbot AI',
          'Evaluasi efektivitas jawaban asisten, rasio defleksi, rujukan pedoman, dan celah pengetahuan.',
          'laporan-konsultasi-ai',
        ],
        'knowledge_audit' => [
          'Laporan Audit & Utilisasi Basis Pengetahuan',
          'Evaluasi keaktifan butir pedoman, frekuensi rujukan AI, dan kelengkapan dokumen sumber PDF.',
          'audit-basis-pengetahuan',
        ],
        default => [
          'Laporan Rekapitulasi & Kinerja Pengaduan',
          'Rekapitulasi pengaduan anonim, capaian penyelesaian (SLA), kontribusi tim, dan rincian tanggapan.',
          'rekap-pengaduan',
        ],
      };

      $phpWord = new PhpWord();
      $phpWord->setDefaultFontName('Calibri');
      $phpWord->setDefaultFontSize(9.5);
      $phpWord->getDocInfo()
        ->setCreator('SILAPMA Prodi Sistem Informasi UINSU')
        ->setTitle($docTitle . ' — Bidang ' . $kategoriName)
        ->setSubject('Laporan Resmi Anonim SILAPMA');

      $section = $phpWord->addSection([
        'paperSize' => 'A4',
        'orientation' => 'landscape',
        'marginTop' => 700,
        'marginBottom' => 760,
        'marginLeft' => 720,
        'marginRight' => 720,
        'footerHeight' => 380,
      ]);

      $footer = $section->addFooter();
      $footer->addPreserveText(
        $this->cleanText("SILAPMA Prodi Sistem Informasi UINSU  |  Bidang {$kategoriName}  |  Dokumen Anonim  —  Halaman {PAGE} dari {NUMPAGES}"),
        ['name' => 'Calibri', 'size' => 8, 'color' => self::COLOR_TEXT_MUTED],
        ['alignment' => Jc::RIGHT, 'spaceBefore' => 40, 'spaceAfter' => 0]
      );

      $this->addHeaderBanner(
        $section,
        $docTitle,
        $docSubtitle,
        $kategoriName,
        $periodLabel,
        $statusFilter,
        $petugas,
        $generatedAtLabel
      );

      $this->addKpiStrip($section, $tab, $report);

      if ($aiSummary !== null && in_array($tab, ['complaints', 'ai_consultations'], true)) {
        $this->addAiSummarySection($section, $tab, $aiSummary);
      }

      if ($tab === 'ai_consultations') {
        $this->addAiTables($section, $kategoriName, $report);
      } elseif ($tab === 'knowledge_audit') {
        $this->addKnowledgeTables($section, $kategoriName, $report);
      } else {
        $this->addComplaintsTables($section, $kategoriName, $report);
      }

      $this->addPrivacyNoticeBox($section, $anonymityNotice, $generatedAtLabel);

      $tempPath = tempnam($tempDir, 'silapma_docx_');
      if ($tempPath === false) {
        abort(500, 'Gagal membuat berkas sementara untuk ekspor Word.');
      }

      $writer = IOFactory::createWriter($phpWord, 'Word2007');
      $writer->save($tempPath);
      $binary = file_get_contents($tempPath);
    } finally {
      restore_error_handler();
      if (is_string($tempPath) && $tempPath !== '') {
        @unlink($tempPath);
      }
    }

    $bidangSlug = Str::slug($kategoriName) ?: 'bidang';
    $filename = sprintf('SILAPMA-%s-%s-%s.docx', $fileSlug, $bidangSlug, now()->format('Ymd-Hi'));

    return response($binary ?: '', 200, [
      'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
      'Content-Disposition' => 'attachment; filename="' . $filename . '"',
      'Cache-Control' => 'private, max-age=0, must-revalidate',
    ]);
  }

  /**
   * @param  array<string, mixed>  $petugas
   */
  private function addHeaderBanner(
    Section $section,
    string $docTitle,
    string $docSubtitle,
    string $kategoriName,
    string $periodLabel,
    ?string $statusFilter,
    array $petugas,
    string $generatedAtLabel
  ): void {
    $table = $section->addTable([
      'width' => self::FULL_TABLE_WIDTH,
      'unit' => TblWidth::TWIP,
      'borderTopSize' => 24,
      'borderTopColor' => self::COLOR_DEEP_FOREST,
      'borderBottomSize' => 12,
      'borderBottomColor' => self::COLOR_EMERALD,
      'borderLeftSize' => 0,
      'borderRightSize' => 0,
      'borderInsideHSize' => 0,
      'borderInsideVSize' => 0,
      'cellMarginTop' => 110,
      'cellMarginBottom' => 110,
      'cellMarginLeft' => 140,
      'cellMarginRight' => 140,
    ]);

    $table->addRow(null, ['cantSplit' => true]);

    $leftCell = $table->addCell(9300, ['bgColor' => self::COLOR_ZEBRA, 'valign' => 'top']);
    $leftCell->addText(
      'SILAPMA · SISTEM INFORMASI LAYANAN PENGADUAN MAHASISWA',
      ['bold' => true, 'size' => 8, 'color' => self::COLOR_EMERALD],
      ['spaceBefore' => 0, 'spaceAfter' => 40]
    );
    $leftCell->addText(
      $this->cleanText($docTitle),
      ['bold' => true, 'size' => 16, 'color' => self::COLOR_DEEP_FOREST],
      ['spaceBefore' => 0, 'spaceAfter' => 40]
    );
    $leftCell->addText(
      $this->cleanText($docSubtitle),
      ['size' => 9, 'color' => self::COLOR_TEXT_MUTED],
      ['spaceBefore' => 0, 'spaceAfter' => 0]
    );

    $rightCell = $table->addCell(5900, ['bgColor' => self::COLOR_ZEBRA, 'valign' => 'top']);
    $this->addMetaLine($rightCell, 'Bidang Layanan: ', $kategoriName);
    $this->addMetaLine($rightCell, 'Periode: ', $periodLabel);
    if ($statusFilter !== null && $statusFilter !== '') {
      $this->addMetaLine($rightCell, 'Filter Status: ', strtoupper(str_replace('_', ' ', $statusFilter)));
    }
    $this->addMetaLine($rightCell, 'Dicetak Oleh: ', ($petugas['nama'] ?? 'Petugas') . ' (' . ($petugas['jabatan'] ?? 'Petugas') . ')');
    $this->addMetaLine($rightCell, 'Waktu Cetak: ', $generatedAtLabel);
    $rightCell->addText(
      'DOKUMEN ANONIM · TANPA IDENTITAS MAHASISWA',
      ['bold' => true, 'size' => 7.5, 'color' => self::COLOR_EMERALD],
      ['alignment' => Jc::RIGHT, 'spaceBefore' => 50, 'spaceAfter' => 0]
    );

    $section->addTextBreak(1, null, ['spaceBefore' => 0, 'spaceAfter' => 40]);
  }

  /**
   * @param  array<string, mixed>  $report
   */
  private function addKpiStrip(Section $section, string $tab, array $report): void
  {
    $cards = $this->buildKpiCards($tab, $report);

    $table = $section->addTable([
      'width' => self::FULL_TABLE_WIDTH,
      'unit' => TblWidth::TWIP,
      'borderSize' => 6,
      'borderColor' => self::COLOR_BORDER,
      'cellMarginTop' => 100,
      'cellMarginBottom' => 100,
      'cellMarginLeft' => 130,
      'cellMarginRight' => 130,
    ]);

    $table->addRow(null, ['cantSplit' => true]);
    $colWidth = (int) (self::FULL_TABLE_WIDTH / 4);

    foreach ($cards as $idx => $card) {
      $isAnchor = $idx === 0;
      $cell = $table->addCell($colWidth, [
        'bgColor' => $isAnchor ? self::COLOR_DEEP_FOREST : 'FFFFFF',
        'valign' => 'top',
      ]);

      $cell->addText(
        strtoupper($card['label']),
        ['bold' => true, 'size' => 7.5, 'color' => $isAnchor ? 'A7DFC0' : self::COLOR_TEXT_MUTED],
        ['spaceBefore' => 0, 'spaceAfter' => 50]
      );
      $cell->addText(
        $this->cleanText($card['value']),
        ['bold' => true, 'size' => 15, 'color' => $isAnchor ? 'FFFFFF' : ($card['valueColor'] ?? self::COLOR_DEEP_FOREST)],
        ['spaceBefore' => 0, 'spaceAfter' => 40]
      );
      $cell->addText(
        $this->cleanText($card['sub']),
        ['size' => 8, 'color' => $isAnchor ? 'CDE8D8' : self::COLOR_TEXT_MUTED],
        ['spaceBefore' => 0, 'spaceAfter' => 0]
      );
    }

    $section->addTextBreak(1, null, ['spaceBefore' => 0, 'spaceAfter' => 40]);
  }

  /**
   * @param  array<string, mixed>  $aiSummary
   */
  private function addAiSummarySection(Section $section, string $tab, array $aiSummary): void
  {
    $editedTag = !empty($aiSummary['is_edited'])
      ? '  [Disunting oleh ' . ($aiSummary['edited_by'] ?? 'Petugas') . ']'
      : '';

    $this->addSectionHeading(
      $section,
      'RINGKASAN EKSEKUTIF AI' . ($tab === 'ai_consultations' ? ' (KONSULTASI CHATBOT)' : ' (PENGADUAN BIDANG)'),
      'Disusun ' . ($aiSummary['generated_at_label'] ?? '') . $editedTag
    );

    // I. Ringkasan Umum dalam Callout Box
    $box = $section->addTable([
      'width' => self::FULL_TABLE_WIDTH,
      'unit' => TblWidth::TWIP,
      'borderTopSize' => 4,
      'borderTopColor' => self::COLOR_BORDER,
      'borderBottomSize' => 4,
      'borderBottomColor' => self::COLOR_BORDER,
      'borderRightSize' => 4,
      'borderRightColor' => self::COLOR_BORDER,
      'borderLeftSize' => 24,
      'borderLeftColor' => self::COLOR_EMERALD,
      'cellMarginTop' => 100,
      'cellMarginBottom' => 100,
      'cellMarginLeft' => 150,
      'cellMarginRight' => 140,
    ]);
    $box->addRow(null, ['cantSplit' => true]);
    $cell = $box->addCell(self::FULL_TABLE_WIDTH, ['bgColor' => self::COLOR_ZEBRA]);
    $cell->addText(
      'I. RINGKASAN UMUM',
      ['bold' => true, 'size' => 8.5, 'color' => self::COLOR_EMERALD],
      ['spaceBefore' => 0, 'spaceAfter' => 40]
    );
    $this->addMultilineText(
      $cell,
      (string) ($aiSummary['ringkasan_umum'] ?? ''),
      ['size' => 9.5, 'color' => self::COLOR_TEXT_DARK],
      ['spaceBefore' => 0, 'spaceAfter' => 20, 'lineHeight' => 1.2]
    );

    $section->addTextBreak(1, null, ['spaceBefore' => 0, 'spaceAfter' => 20]);

    // II & III Berdampingan dalam 2 Kolom Rapi
    $twoCol = $section->addTable([
      'width' => self::FULL_TABLE_WIDTH,
      'unit' => TblWidth::TWIP,
      'borderSize' => 6,
      'borderColor' => self::COLOR_BORDER,
      'cellMarginTop' => 90,
      'cellMarginBottom' => 90,
      'cellMarginLeft' => 130,
      'cellMarginRight' => 130,
    ]);

    $twoCol->addRow(null, ['tblHeader' => true, 'cantSplit' => true]);
    $hLeft = $twoCol->addCell(7600, ['bgColor' => self::COLOR_SOFT_MINT]);
    $hLeft->addText(
      $tab === 'ai_consultations' ? 'II. POLA PERTANYAAN & KEBUTUHAN DOMINAN' : 'II. POLA MASALAH DOMINAN',
      ['bold' => true, 'size' => 8.5, 'color' => self::COLOR_DEEP_FOREST],
      ['spaceBefore' => 0, 'spaceAfter' => 0]
    );
    $hRight = $twoCol->addCell(7600, ['bgColor' => self::COLOR_SOFT_MINT]);
    $hRight->addText(
      'III. REKOMENDASI TINDAK LANJUT & SOLUSI PETUGAS',
      ['bold' => true, 'size' => 8.5, 'color' => self::COLOR_DEEP_FOREST],
      ['spaceBefore' => 0, 'spaceAfter' => 0]
    );

    $twoCol->addRow(null, ['cantSplit' => false]);
    $leftBody = $twoCol->addCell(7600, ['bgColor' => 'FFFFFF', 'valign' => 'top']);
    foreach (($aiSummary['pola_dominan'] ?? []) as $idx => $pola) {
      $leftBody->addText(
        '0' . ($idx + 1) . '. ' . $this->cleanText((string) ($pola['judul'] ?? '')),
        ['bold' => true, 'size' => 9, 'color' => self::COLOR_DEEP_FOREST],
        ['spaceBefore' => $idx === 0 ? 0 : 70, 'spaceAfter' => 20]
      );
      $this->addMultilineText(
        $leftBody,
        (string) ($pola['uraian'] ?? ''),
        ['size' => 8.5, 'color' => self::COLOR_TEXT_DARK],
        ['spaceBefore' => 0, 'spaceAfter' => 20]
      );
    }

    $rightBody = $twoCol->addCell(7600, ['bgColor' => 'FFFFFF', 'valign' => 'top']);
    foreach (($aiSummary['rekomendasi_tindak_lanjut'] ?? []) as $idx => $rec) {
      $prioritas = (string) ($rec['prioritas'] ?? 'Sedang');
      $pColor = match ($prioritas) {
        'Tinggi' => 'BE123C',
        'Sedang' => 'B45309',
        default => self::COLOR_EMERALD,
      };

      $run = $rightBody->addTextRun(['spaceBefore' => $idx === 0 ? 0 : 70, 'spaceAfter' => 20]);
      $run->addText($this->cleanText((string) ($rec['aksi'] ?? '')) . '  ', ['bold' => true, 'size' => 9, 'color' => self::COLOR_DEEP_FOREST]);
      $run->addText('[' . strtoupper($prioritas) . ']', ['bold' => true, 'size' => 7.5, 'color' => $pColor]);

      $this->addMultilineText(
        $rightBody,
        (string) ($rec['solusi'] ?? ''),
        ['size' => 8.5, 'color' => self::COLOR_TEXT_DARK],
        ['spaceBefore' => 0, 'spaceAfter' => 20]
      );
    }

    $section->addTextBreak(1, null, ['spaceBefore' => 0, 'spaceAfter' => 40]);
  }

  /**
   * @param  array<string, mixed>  $report
   */
  private function addComplaintsTables(Section $section, string $kategoriName, array $report): void
  {
    $rows = is_array($report['rows'] ?? null) ? $report['rows'] : [];
    $workload = is_array($report['charts']['petugas_workload'] ?? null) ? $report['charts']['petugas_workload'] : [];

    $this->addSectionHeading(
      $section,
      'DAFTAR RINCIAN PENGADUAN ANONIM (' . count($rows) . ' PENGADUAN)',
      'Seluruh pengaduan bidang ' . $kategoriName . ' tanpa mencantumkan identitas pelapor.'
    );

    $widths = [550, 1500, 3600, 2200, 1350, 1250, 1650, 3100]; // Total: 15200 twip
    $table = $this->createDataTable($section, $widths, [
      ['No', Jc::CENTER],
      ['Kode & Tgl', Jc::LEFT],
      ['Perihal & Uraian Ringkas', Jc::LEFT],
      ['Bukti Lampiran', Jc::CENTER],
      ['Status', Jc::CENTER],
      ['Durasi / SLA', Jc::CENTER],
      ['Penanggap', Jc::LEFT],
      ['Ringkas Tanggapan', Jc::LEFT],
    ]);

    if ($rows === []) {
      $this->addEmptyTableRow($table, self::FULL_TABLE_WIDTH, count($widths), 'Tidak terdapat data pengaduan pada periode dan filter yang dipilih.');
    } else {
      foreach ($rows as $idx => $item) {
        $bg = $idx % 2 === 1 ? self::COLOR_ZEBRA : 'FFFFFF';
        $table->addRow(null, ['cantSplit' => true]);

        $c0 = $table->addCell($widths[0], ['bgColor' => $bg, 'valign' => 'top']);
        $c0->addText((string) ($idx + 1), ['size' => 8.5, 'color' => self::COLOR_TEXT_DARK], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);

        $c1 = $table->addCell($widths[1], ['bgColor' => $bg, 'valign' => 'top']);
        $c1->addText($this->cleanText((string) ($item['kode_pengaduan'] ?? '')), ['bold' => true, 'size' => 8.5, 'color' => self::COLOR_DEEP_FOREST], ['spaceAfter' => 20]);
        $c1->addText($this->cleanText((string) ($item['tanggal_label'] ?? '')), ['size' => 7.5, 'color' => self::COLOR_TEXT_MUTED], ['spaceAfter' => 0]);

        $c2 = $table->addCell($widths[2], ['bgColor' => $bg, 'valign' => 'top']);
        $c2->addText($this->cleanText((string) ($item['judul'] ?? '')), ['bold' => true, 'size' => 8.5, 'color' => self::COLOR_DEEP_FOREST], ['spaceAfter' => 25]);
        $this->addMultilineText($c2, (string) ($item['isi_ringkas'] ?? ''), ['size' => 8, 'color' => self::COLOR_TEXT_DARK], ['spaceAfter' => 0]);

        // Kolom 3: Bukti Lampiran (Thumbnail Gambar / Lencana PDF / Berkas lain)
        $c3 = $table->addCell($widths[3], ['bgColor' => $bg, 'valign' => 'center']);
        if (
          !empty($item['evidence_is_image'])
          && !empty($item['evidence_exists'])
          && !empty($item['evidence_path'])
        ) {
          $thumb = $this->thumbnailService->getThumbnail((string) $item['evidence_path'], 180, 115);
          if ($thumb !== null) {
            $scale = min(92 / max(1, $thumb['width']), 56 / max(1, $thumb['height']), 1.0);
            $wPt = max(12, (int) round($thumb['width'] * $scale));
            $hPt = max(12, (int) round($thumb['height'] * $scale));

            $c3->addImage($thumb['path'], [
              'width' => $wPt,
              'height' => $hPt,
              'alignment' => Jc::CENTER,
            ]);

            if (!empty($item['evidence_size_label'])) {
              $c3->addText(
                $this->cleanText(($item['evidence_ext'] ?? 'IMG') . ' · ' . $item['evidence_size_label']),
                ['size' => 6.8, 'color' => self::COLOR_TEXT_MUTED],
                ['alignment' => Jc::CENTER, 'spaceBefore' => 20, 'spaceAfter' => 0]
              );
            }
          } else {
            $c3->addText(
              '[IMG] ' . $this->cleanText((string) ($item['evidence_name'] ?? 'Lampiran')),
              ['size' => 7.5, 'color' => self::COLOR_DEEP_FOREST],
              ['alignment' => Jc::CENTER, 'spaceAfter' => 0]
            );
          }
        } elseif (!empty($item['evidence_is_pdf'])) {
          $pdfRun = $c3->addTextRun(['alignment' => Jc::LEFT, 'spaceBefore' => 0, 'spaceAfter' => 20]);
          $pdfRun->addText('[PDF] ', ['bold' => true, 'size' => 7.5, 'color' => 'BE123C']);
          $pdfRun->addText(
            $this->cleanText((string) ($item['evidence_name'] ?? 'Dokumen.pdf')),
            ['bold' => true, 'size' => 7.5, 'color' => self::COLOR_DEEP_FOREST]
          );
          if (!empty($item['evidence_size_label'])) {
            $c3->addText(
              $this->cleanText((string) $item['evidence_size_label'] . ' · Tersimpan di portal'),
              ['size' => 6.8, 'color' => self::COLOR_TEXT_MUTED],
              ['spaceAfter' => 0]
            );
          }
        } elseif (!empty($item['has_evidence'])) {
          $extTag = strtoupper((string) ($item['evidence_ext'] ?? 'FILE'));
          $fRun = $c3->addTextRun(['spaceAfter' => 0]);
          $fRun->addText("[{$extTag}] ", ['bold' => true, 'size' => 7.5, 'color' => self::COLOR_EMERALD]);
          $fRun->addText($this->cleanText((string) ($item['evidence_name'] ?? 'Lampiran')), ['size' => 7.5, 'color' => self::COLOR_DEEP_FOREST]);
        } else {
          $c3->addText('–', ['size' => 8, 'color' => self::COLOR_TEXT_MUTED], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        }

        $statusColor = match ((string) ($item['status'] ?? '')) {
          'selesai' => self::COLOR_EMERALD,
          'diproses' => '0369A1',
          'pending' => 'B45309',
          'tidak_valid' => 'BE123C',
          default => self::COLOR_TEXT_DARK,
        };
        $c4 = $table->addCell($widths[4], ['bgColor' => $bg, 'valign' => 'top']);
        $c4->addText($this->cleanText((string) ($item['status_label'] ?? '')), ['bold' => true, 'size' => 8.2, 'color' => $statusColor], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);

        $c5 = $table->addCell($widths[5], ['bgColor' => $bg, 'valign' => 'top']);
        $c5->addText($this->cleanText((string) ($item['durasi_label'] ?? '–')), ['bold' => true, 'size' => 8.2, 'color' => self::COLOR_TEXT_DARK], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);

        $c6 = $table->addCell($widths[6], ['bgColor' => $bg, 'valign' => 'top']);
        $c6->addText($this->cleanText((string) ($item['petugas_penanggap'] ?: '–')), ['bold' => true, 'size' => 8.2, 'color' => self::COLOR_TEXT_DARK], ['spaceAfter' => 20]);
        $c6->addText($this->cleanText((string) ($item['tanggal_tanggapan_label'] ?? '')), ['size' => 7.3, 'color' => self::COLOR_TEXT_MUTED], ['spaceAfter' => 0]);

        $c7 = $table->addCell($widths[7], ['bgColor' => $bg, 'valign' => 'top']);
        $this->addMultilineText($c7, (string) ($item['tanggapan_ringkas'] ?? '–'), ['size' => 8, 'color' => self::COLOR_TEXT_DARK], ['spaceAfter' => 0]);
      }
    }

    // Tabel Kontribusi Tim Petugas
    if ($workload !== []) {
      $section->addTextBreak(1, null, ['spaceBefore' => 40, 'spaceAfter' => 20]);
      $this->addSectionHeading(
        $section,
        'REKAPITULASI KONTRIBUSI TIM PETUGAS',
        'Distribusi penyelesaian tanggapan resmi pada bidang ' . $kategoriName . '.'
      );

      $wWidths = [900, 4800, 3900, 2000, 1800, 1800]; // Total: 15200
      $wTable = $this->createDataTable($section, $wWidths, [
        ['No', Jc::CENTER],
        ['Nama Petugas', Jc::LEFT],
        ['Jabatan', Jc::LEFT],
        ['Total Ditangani', Jc::CENTER],
        ['Selesai', Jc::CENTER],
        ['Tidak Valid', Jc::CENTER],
      ]);

      foreach ($workload as $idx => $member) {
        $bg = $idx % 2 === 1 ? self::COLOR_ZEBRA : 'FFFFFF';
        $wTable->addRow(null, ['cantSplit' => true]);
        $wTable->addCell($wWidths[0], ['bgColor' => $bg])->addText((string) ($idx + 1), ['size' => 8.5], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $wTable->addCell($wWidths[1], ['bgColor' => $bg])->addText($this->cleanText((string) ($member['nama'] ?? '')), ['bold' => true, 'size' => 8.5, 'color' => self::COLOR_DEEP_FOREST], ['spaceAfter' => 0]);
        $wTable->addCell($wWidths[2], ['bgColor' => $bg])->addText($this->cleanText((string) ($member['jabatan'] ?? '')), ['size' => 8.5], ['spaceAfter' => 0]);
        $wTable->addCell($wWidths[3], ['bgColor' => $bg])->addText((string) ($member['total_ditangani'] ?? 0), ['bold' => true, 'size' => 8.5], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $wTable->addCell($wWidths[4], ['bgColor' => $bg])->addText((string) ($member['selesai'] ?? 0), ['bold' => true, 'size' => 8.5, 'color' => self::COLOR_EMERALD], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $wTable->addCell($wWidths[5], ['bgColor' => $bg])->addText((string) ($member['tidak_valid'] ?? 0), ['size' => 8.5, 'color' => 'BE123C'], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
      }
    }
  }

  /**
   * @param  array<string, mixed>  $report
   */
  private function addAiTables(Section $section, string $kategoriName, array $report): void
  {
    $rows = is_array($report['rows'] ?? null) ? $report['rows'] : [];
    $topCitations = is_array($report['charts']['top_citations'] ?? null) ? $report['charts']['top_citations'] : [];
    $gaps = is_array($report['knowledge_gaps'] ?? null) ? $report['knowledge_gaps'] : [];

    $this->addSectionHeading(
      $section,
      'LOG KONSULTASI CHATBOT AI TERSENSOR (' . count($rows) . ' PERCAKAPAN)',
      'Seluruh identitas mahasiswa dalam transkrip bidang ' . $kategoriName . ' otomatis disensor.'
    );

    $widths = [650, 2000, 3850, 4450, 1950, 2300]; // Total: 15200
    $table = $this->createDataTable($section, $widths, [
      ['No', Jc::CENTER],
      ['Sesi & Waktu', Jc::LEFT],
      ['Pertanyaan Mahasiswa (Anonim)', Jc::LEFT],
      ['Ringkasan Jawaban AI', Jc::LEFT],
      ['Rujukan', Jc::LEFT],
      ['Status Resolusi', Jc::CENTER],
    ]);

    if ($rows === []) {
      $this->addEmptyTableRow($table, self::FULL_TABLE_WIDTH, count($widths), 'Tidak terdapat data konsultasi AI pada periode yang dipilih.');
    } else {
      foreach ($rows as $idx => $item) {
        $bg = $idx % 2 === 1 ? self::COLOR_ZEBRA : 'FFFFFF';
        $table->addRow(null, ['cantSplit' => true]);

        $table->addCell($widths[0], ['bgColor' => $bg, 'valign' => 'top'])->addText((string) ($idx + 1), ['size' => 8.5], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);

        $c1 = $table->addCell($widths[1], ['bgColor' => $bg, 'valign' => 'top']);
        $c1->addText($this->cleanText((string) ($item['kode_sesi'] ?? '')), ['bold' => true, 'size' => 8.5, 'color' => self::COLOR_DEEP_FOREST], ['spaceAfter' => 20]);
        $c1->addText($this->cleanText((string) ($item['waktu_label'] ?? '')), ['size' => 7.5, 'color' => self::COLOR_TEXT_MUTED], ['spaceAfter' => 15]);
        $c1->addText($this->cleanText((string) ($item['match_source_label'] ?? '')), ['size' => 7.2, 'color' => self::COLOR_TEXT_MUTED], ['spaceAfter' => 0]);

        $c2 = $table->addCell($widths[2], ['bgColor' => $bg, 'valign' => 'top']);
        $this->addMultilineText($c2, (string) ($item['pertanyaan_ringkas'] ?? ''), ['bold' => true, 'size' => 8.3, 'color' => self::COLOR_DEEP_FOREST], ['spaceAfter' => 0]);

        $c3 = $table->addCell($widths[3], ['bgColor' => $bg, 'valign' => 'top']);
        $this->addMultilineText($c3, (string) ($item['jawaban_ringkas'] ?? ''), ['size' => 8, 'color' => self::COLOR_TEXT_DARK], ['spaceAfter' => 0]);

        $c4 = $table->addCell($widths[4], ['bgColor' => $bg, 'valign' => 'top']);
        $c4->addText($this->cleanText((string) ($item['citations_label'] ?? 'Tanpa rujukan')), ['bold' => !empty($item['citations']), 'size' => 8, 'color' => !empty($item['citations']) ? self::COLOR_EMERALD : self::COLOR_TEXT_MUTED], ['spaceAfter' => 0]);

        $resColor = match ((string) ($item['status_resolusi'] ?? '')) {
          'tuntas_ai' => self::COLOR_EMERALD,
          'eskalasi_pengaduan' => 'B45309',
          default => '475569',
        };
        $c5 = $table->addCell($widths[5], ['bgColor' => $bg, 'valign' => 'top']);
        $c5->addText($this->cleanText((string) ($item['status_label'] ?? '')), ['bold' => true, 'size' => 8.3, 'color' => $resColor], ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        if (!empty($item['suggest_complaint']) && !empty($item['suggested_title'])) {
          $c5->addText('Saran: ' . $this->cleanText((string) $item['suggested_title']), ['size' => 7.2, 'color' => 'B45309'], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        }
      }
    }

    if ($topCitations !== []) {
      $section->addTextBreak(1, null, ['spaceBefore' => 40, 'spaceAfter' => 20]);
      $this->addSectionHeading($section, 'PERINGKAT RUJUKAN PEDOMAN & FAQ TERATAS', 'Materi pedoman yang paling sering dirujuk Asisten AI.');

      $cWidths = [1100, 2100, 9600, 2400]; // Total: 15200
      $cTable = $this->createDataTable($section, $cWidths, [
        ['Rank', Jc::CENTER],
        ['Kode', Jc::CENTER],
        ['Judul Butir / FAQ', Jc::LEFT],
        ['Frekuensi Dirujuk', Jc::CENTER],
      ]);

      foreach ($topCitations as $idx => $cite) {
        $bg = $idx % 2 === 1 ? self::COLOR_ZEBRA : 'FFFFFF';
        $cTable->addRow(null, ['cantSplit' => true]);
        $cTable->addCell($cWidths[0], ['bgColor' => $bg])->addText('0' . ($idx + 1), ['bold' => true, 'size' => 8.5, 'color' => self::COLOR_EMERALD], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $cTable->addCell($cWidths[1], ['bgColor' => $bg])->addText($this->cleanText((string) ($cite['code'] ?? '')), ['bold' => true, 'size' => 8.5], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $cTable->addCell($cWidths[2], ['bgColor' => $bg])->addText($this->cleanText((string) ($cite['label'] ?? '')), ['bold' => true, 'size' => 8.5, 'color' => self::COLOR_DEEP_FOREST], ['spaceAfter' => 0]);
        $cTable->addCell($cWidths[3], ['bgColor' => $bg])->addText((string) ($cite['count'] ?? 0) . 'x', ['bold' => true, 'size' => 8.5], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
      }
    }

    if ($gaps !== []) {
      $section->addTextBreak(1, null, ['spaceBefore' => 40, 'spaceAfter' => 20]);
      $this->addSectionHeading($section, 'DAFTAR CELAH PENGETAHUAN (' . count($gaps) . ' TEMUAN)', 'Pertanyaan mahasiswa yang belum memiliki rujukan pedoman resmi.');

      $gWidths = [900, 2500, 7200, 4600]; // Total: 15200
      $gTable = $this->createDataTable($section, $gWidths, [
        ['No', Jc::CENTER],
        ['Sesi & Waktu', Jc::LEFT],
        ['Pertanyaan Mahasiswa (Anonim)', Jc::LEFT],
        ['Keterangan Celah', Jc::LEFT],
      ]);

      foreach ($gaps as $idx => $gap) {
        $bg = $idx % 2 === 1 ? self::COLOR_ZEBRA : 'FFFFFF';
        $gTable->addRow(null, ['cantSplit' => true]);
        $gTable->addCell($gWidths[0], ['bgColor' => $bg, 'valign' => 'top'])->addText((string) ($idx + 1), ['size' => 8.5], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);

        $gc1 = $gTable->addCell($gWidths[1], ['bgColor' => $bg, 'valign' => 'top']);
        $gc1->addText($this->cleanText((string) ($gap['kode_sesi'] ?? '')), ['bold' => true, 'size' => 8.5], ['spaceAfter' => 15]);
        $gc1->addText($this->cleanText((string) ($gap['waktu_label'] ?? '')), ['size' => 7.5, 'color' => self::COLOR_TEXT_MUTED], ['spaceAfter' => 0]);

        $gc2 = $gTable->addCell($gWidths[2], ['bgColor' => $bg, 'valign' => 'top']);
        $this->addMultilineText($gc2, (string) ($gap['pertanyaan'] ?? ''), ['bold' => true, 'size' => 8.3, 'color' => self::COLOR_DEEP_FOREST], ['spaceAfter' => 0]);

        $gc3 = $gTable->addCell($gWidths[3], ['bgColor' => $bg, 'valign' => 'top']);
        $this->addMultilineText($gc3, (string) ($gap['alasan'] ?? ''), ['size' => 8.2, 'color' => self::COLOR_TEXT_DARK], ['spaceAfter' => 0]);
      }
    }
  }

  /**
   * @param  array<string, mixed>  $report
   */
  private function addKnowledgeTables(Section $section, string $kategoriName, array $report): void
  {
    $rows = is_array($report['rows'] ?? null) ? $report['rows'] : [];
    $docs = is_array($report['source_documents'] ?? null) ? $report['source_documents'] : [];

    $this->addSectionHeading(
      $section,
      'DAFTAR AUDIT BASIS PENGETAHUAN (' . count($rows) . ' BUTIR)',
      'Status audit, pengelola, frekuensi rujukan AI, dan kelengkapan berkas PDF bidang ' . $kategoriName . '.'
    );

    $widths = [650, 1250, 4350, 2100, 1950, 1650, 3250]; // Total: 15200
    $table = $this->createDataTable($section, $widths, [
      ['No', Jc::CENTER],
      ['Kode', Jc::CENTER],
      ['Judul Butir & Sumber Pedoman', Jc::LEFT],
      ['Pengelola & Update', Jc::LEFT],
      ['Status Audit', Jc::CENTER],
      ['Dirujuk AI', Jc::CENTER],
      ['Dokumen Sumber PDF', Jc::LEFT],
    ]);

    if ($rows === []) {
      $this->addEmptyTableRow($table, self::FULL_TABLE_WIDTH, count($widths), 'Belum ada butir Basis Pengetahuan terdaftar pada bidang ini.');
    } else {
      foreach ($rows as $idx => $item) {
        $bg = $idx % 2 === 1 ? self::COLOR_ZEBRA : 'FFFFFF';
        $table->addRow(null, ['cantSplit' => true]);

        $table->addCell($widths[0], ['bgColor' => $bg, 'valign' => 'top'])->addText((string) ($idx + 1), ['size' => 8.5], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $table->addCell($widths[1], ['bgColor' => $bg, 'valign' => 'top'])->addText($this->cleanText((string) ($item['kode_butir'] ?? '')), ['bold' => true, 'size' => 8.5, 'color' => self::COLOR_EMERALD], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);

        $c2 = $table->addCell($widths[2], ['bgColor' => $bg, 'valign' => 'top']);
        $c2->addText($this->cleanText((string) ($item['judul'] ?? '')), ['bold' => true, 'size' => 8.5, 'color' => self::COLOR_DEEP_FOREST], ['spaceAfter' => 20]);
        $c2->addText($this->cleanText((string) ($item['sumber_pedoman'] ?? '')), ['size' => 7.5, 'color' => self::COLOR_TEXT_MUTED], ['spaceAfter' => 0]);

        $c3 = $table->addCell($widths[3], ['bgColor' => $bg, 'valign' => 'top']);
        $c3->addText($this->cleanText((string) ($item['pengelola_label'] ?? '')), ['size' => 8.2], ['spaceAfter' => 15]);
        $c3->addText('Update: ' . $this->cleanText((string) ($item['updated_at_label'] ?? '–')), ['size' => 7.2, 'color' => self::COLOR_TEXT_MUTED], ['spaceAfter' => 0]);

        $hColor = match ((string) ($item['health_status'] ?? '')) {
          'optimal' => self::COLOR_EMERALD,
          'perlu_dokumen' => '0369A1',
          'belum_dirujuk' => 'B45309',
          default => '64748B',
        };
        $table->addCell($widths[4], ['bgColor' => $bg, 'valign' => 'top'])->addText($this->cleanText((string) ($item['health_label'] ?? '')), ['bold' => true, 'size' => 8.2, 'color' => $hColor], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);

        $c5 = $table->addCell($widths[5], ['bgColor' => $bg, 'valign' => 'top']);
        $c5->addText((string) ($item['citation_count_total'] ?? 0) . 'x', ['bold' => true, 'size' => 8.5, 'color' => self::COLOR_DEEP_FOREST], ['alignment' => Jc::CENTER, 'spaceAfter' => 15]);
        $c5->addText('Periode: ' . (string) ($item['citation_count_period'] ?? 0) . 'x', ['size' => 7.2, 'color' => self::COLOR_TEXT_MUTED], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);

        $c6 = $table->addCell($widths[6], ['bgColor' => $bg, 'valign' => 'top']);
        if (!empty($item['has_document'])) {
          $c6->addText($this->cleanText((string) ($item['source_file_name'] ?? '')), ['bold' => true, 'size' => 8, 'color' => self::COLOR_EMERALD], ['spaceAfter' => 15]);
          $c6->addText($this->cleanText((string) ($item['source_file_size_label'] ?? '')), ['size' => 7.2, 'color' => self::COLOR_TEXT_MUTED], ['spaceAfter' => 0]);
        } else {
          $c6->addText('Input manual (tanpa berkas)', ['italic' => true, 'size' => 8, 'color' => self::COLOR_TEXT_MUTED], ['spaceAfter' => 0]);
        }
      }
    }

    if ($docs !== []) {
      $section->addTextBreak(1, null, ['spaceBefore' => 40, 'spaceAfter' => 20]);
      $this->addSectionHeading($section, 'ARSIP DOKUMEN SUMBER PEDOMAN (' . count($docs) . ' BERKAS)', 'Daftar dokumen PDF/gambar yang telah diekstrak ke Basis Pengetahuan AI.');

      $dWidths = [800, 6200, 1600, 1600, 3200, 1800]; // Total: 15200
      $dTable = $this->createDataTable($section, $dWidths, [
        ['No', Jc::CENTER],
        ['Nama Berkas Sumber', Jc::LEFT],
        ['Ukuran', Jc::CENTER],
        ['Jumlah Butir', Jc::CENTER],
        ['Kode Butir Terkait', Jc::LEFT],
        ['Tgl Unggah', Jc::CENTER],
      ]);

      foreach ($docs as $idx => $doc) {
        $bg = $idx % 2 === 1 ? self::COLOR_ZEBRA : 'FFFFFF';
        $dTable->addRow(null, ['cantSplit' => true]);
        $dTable->addCell($dWidths[0], ['bgColor' => $bg])->addText((string) ($idx + 1), ['size' => 8.5], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $dTable->addCell($dWidths[1], ['bgColor' => $bg])->addText($this->cleanText((string) ($doc['file_name'] ?? '')), ['bold' => true, 'size' => 8.5, 'color' => self::COLOR_DEEP_FOREST], ['spaceAfter' => 0]);
        $dTable->addCell($dWidths[2], ['bgColor' => $bg])->addText($this->cleanText((string) ($doc['size_label'] ?? '–')), ['size' => 8.5], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $dTable->addCell($dWidths[3], ['bgColor' => $bg])->addText((string) ($doc['items_count'] ?? 0) . ' butir', ['bold' => true, 'size' => 8.5, 'color' => self::COLOR_EMERALD], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $dTable->addCell($dWidths[4], ['bgColor' => $bg])->addText($this->cleanText(implode(', ', $doc['codes'] ?? [])), ['size' => 8], ['spaceAfter' => 0]);
        $dTable->addCell($dWidths[5], ['bgColor' => $bg])->addText($this->cleanText((string) ($doc['uploaded_at_label'] ?? '–')), ['size' => 8.2], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
      }
    }
  }

  private function addPrivacyNoticeBox(Section $section, string $anonymityNotice, string $generatedAtLabel): void
  {
    $section->addTextBreak(1, null, ['spaceBefore' => 40, 'spaceAfter' => 20]);

    $table = $section->addTable([
      'width' => self::FULL_TABLE_WIDTH,
      'unit' => TblWidth::TWIP,
      'borderSize' => 4,
      'borderColor' => self::COLOR_BORDER,
      'cellMarginTop' => 80,
      'cellMarginBottom' => 80,
      'cellMarginLeft' => 130,
      'cellMarginRight' => 130,
    ]);
    $table->addRow(null, ['cantSplit' => true]);
    $cell = $table->addCell(self::FULL_TABLE_WIDTH, ['bgColor' => self::COLOR_SOFT_MINT]);
    $run = $cell->addTextRun(['spaceBefore' => 0, 'spaceAfter' => 0]);
    $run->addText('Catatan Tata Kelola & Privasi: ', ['bold' => true, 'size' => 8, 'color' => self::COLOR_DEEP_FOREST]);
    $run->addText(
      $this->cleanText($anonymityNotice . ' Dokumen dihasilkan otomatis oleh portal petugas SILAPMA Prodi Sistem Informasi UINSU pada ' . $generatedAtLabel . '.'),
      ['size' => 8, 'color' => self::COLOR_TEXT_MUTED]
    );
  }

  private function addSectionHeading(Section $section, string $title, string $note): void
  {
    $section->addText(
      $this->cleanText($title),
      ['bold' => true, 'size' => 10, 'color' => self::COLOR_DEEP_FOREST],
      [
        'spaceBefore' => 80,
        'spaceAfter' => 20,
        'keepNext' => true,
        'borderBottomSize' => 12,
        'borderBottomColor' => self::COLOR_EMERALD,
      ]
    );
    $section->addText(
      $this->cleanText($note),
      ['size' => 8, 'italic' => true, 'color' => self::COLOR_TEXT_MUTED],
      ['spaceBefore' => 20, 'spaceAfter' => 60, 'keepNext' => true]
    );
  }

  /**
   * @param  array<int, int>  $widths
   * @param  array<int, array{0: string, 1: string}>  $headers
   */
  private function createDataTable(Section $section, array $widths, array $headers)
  {
    $table = $section->addTable([
      'width' => self::FULL_TABLE_WIDTH,
      'unit' => TblWidth::TWIP,
      'alignment' => JcTable::CENTER,
      'borderSize' => 4,
      'borderColor' => self::COLOR_BORDER,
      'cellMarginTop' => 75,
      'cellMarginBottom' => 75,
      'cellMarginLeft' => 95,
      'cellMarginRight' => 95,
    ]);

    $table->addRow(null, ['tblHeader' => true, 'cantSplit' => true]);
    foreach ($headers as $idx => $h) {
      $cell = $table->addCell($widths[$idx], ['bgColor' => self::COLOR_DEEP_FOREST, 'valign' => 'center']);
      $cell->addText(
        strtoupper($h[0]),
        ['bold' => true, 'size' => 8, 'color' => 'FFFFFF'],
        ['alignment' => $h[1], 'spaceBefore' => 0, 'spaceAfter' => 0]
      );
    }

    return $table;
  }

  private function addEmptyTableRow($table, int $totalWidth, int $colSpan, string $message): void
  {
    $table->addRow(null, ['cantSplit' => true]);
    $cell = $table->addCell($totalWidth, ['gridSpan' => $colSpan, 'bgColor' => 'FFFFFF']);
    $cell->addText(
      $this->cleanText($message),
      ['italic' => true, 'size' => 8.5, 'color' => self::COLOR_TEXT_MUTED],
      ['alignment' => Jc::CENTER, 'spaceBefore' => 80, 'spaceAfter' => 80]
    );
  }

  private function addMetaLine(Cell $cell, string $label, string $value): void
  {
    $run = $cell->addTextRun(['alignment' => Jc::RIGHT, 'spaceBefore' => 0, 'spaceAfter' => 18]);
    $run->addText($label, ['size' => 8, 'color' => self::COLOR_TEXT_MUTED]);
    $run->addText($this->cleanText($value), ['bold' => true, 'size' => 8, 'color' => self::COLOR_DEEP_FOREST]);
  }

  /**
   * @param  array<string, mixed>  $fontStyle
   * @param  array<string, mixed>  $paragraphStyle
   */
  private function addMultilineText(Cell $cell, string $text, array $fontStyle, array $paragraphStyle): void
  {
    $clean = $this->cleanText($text);
    $lines = preg_split('/\r\n|\r|\n/', $clean) ?: [''];
    $lastIndex = count($lines) - 1;

    foreach ($lines as $i => $line) {
      $pStyle = $paragraphStyle;
      if ($i < $lastIndex) {
        $pStyle['spaceAfter'] = 25;
      }
      $cell->addText($line, $fontStyle, $pStyle);
    }
  }

  /**
   * @param  array<string, mixed>  $report
   * @return array<int, array{label: string, value: string, sub: string, valueColor?: string}>
   */
  private function buildKpiCards(string $tab, array $report): array
  {
    $kpis = is_array($report['kpis'] ?? null) ? $report['kpis'] : [];
    $rows = is_array($report['rows'] ?? null) ? $report['rows'] : [];

    if ($tab === 'ai_consultations') {
      return [
        [
          'label' => 'Tuntas di Chatbot',
          'value' => ($kpis['deflection_rate'] ?? 0) . '%',
          'sub' => ($kpis['deflection_count'] ?? 0) . ' dari ' . ($kpis['total_turns'] ?? 0) . ' selesai tanpa melapor',
        ],
        [
          'label' => 'Total Pertanyaan',
          'value' => ($kpis['total_turns'] ?? 0) . ' tanya',
          'sub' => ($kpis['total_sessions'] ?? 0) . ' sesi · rata-rata ' . ($kpis['avg_turns_per_session'] ?? 0) . '/sesi',
        ],
        [
          'label' => 'Sesuai Pedoman',
          'value' => ($kpis['citation_coverage_rate'] ?? 0) . '%',
          'sub' => ($kpis['cited_turns_count'] ?? 0) . ' mengutip pedoman atau FAQ',
        ],
        [
          'label' => 'Belum Ada Pedoman',
          'value' => ($kpis['knowledge_gap_count'] ?? 0) . ' tanya',
          'sub' => ($kpis['escalated_count'] ?? 0) . ' diarahkan melapor (' . ($kpis['escalation_rate'] ?? 0) . '%)',
          'valueColor' => 'B45309',
        ],
      ];
    }

    if ($tab === 'knowledge_audit') {
      return [
        [
          'label' => 'Pedoman Terpakai AI',
          'value' => ($kpis['utilization_pct'] ?? 0) . '%',
          'sub' => ($kpis['total_citations_period'] ?? 0) . ' kali dikutip · ' . ($kpis['total_citations_all'] ?? 0) . ' total',
        ],
        [
          'label' => 'Total Pedoman',
          'value' => ($kpis['total_items'] ?? 0) . ' pedoman',
          'sub' => ($kpis['active_items'] ?? 0) . ' aktif · ' . ($kpis['locked_items'] ?? 0) . ' terkunci',
        ],
        [
          'label' => 'Ada Dokumen PDF',
          'value' => ($kpis['document_coverage_pct'] ?? 0) . '%',
          'sub' => ($kpis['with_document_items'] ?? 0) . ' pedoman · ' . ($kpis['unique_source_documents'] ?? 0) . ' berkas',
        ],
        [
          'label' => 'Belum Terpakai AI',
          'value' => ($kpis['unused_active_items'] ?? 0) . ' pedoman',
          'sub' => 'Pedoman aktif belum dikutip AI',
          'valueColor' => 'B45309',
        ],
      ];
    }

    $validCount = max(0, (int) ($kpis['total'] ?? 0) - (int) ($kpis['tidak_valid'] ?? 0));
    $withEvidenceCount = (int) ($kpis['with_evidence'] ?? count(array_filter(
      $rows,
      static fn(array $r): bool => !empty($r['has_evidence'])
    )));

    return [
      [
        'label' => 'Persentase Selesai',
        'value' => ($kpis['completion_rate'] ?? 0) . '%',
        'sub' => ($kpis['selesai'] ?? 0) . ' selesai dari ' . $validCount . ' pengaduan valid',
      ],
      [
        'label' => 'Total Pengaduan',
        'value' => ($kpis['total'] ?? 0) . ' pengaduan',
        'sub' => $validCount . ' valid · ' . ($kpis['tidak_valid'] ?? 0) . ' tidak valid',
      ],
      [
        'label' => 'Ada Bukti Lampiran',
        'value' => $withEvidenceCount . ' pengaduan',
        'sub' => ($kpis['with_evidence_pct'] ?? 0) . '% melampirkan bukti pendukung',
      ],
      [
        'label' => 'Belum Selesai',
        'value' => ($kpis['active_backlog'] ?? 0) . ' pengaduan',
        'sub' => ($kpis['pending'] ?? 0) . ' menunggu · ' . ($kpis['diproses'] ?? 0) . ' diproses',
        'valueColor' => 'B45309',
      ],
    ];
  }

  private function cleanText(string $value): string
  {
    return trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '');
  }
}
