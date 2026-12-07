<?php

namespace App\Services\Reports;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class PetugasReportPdfExporter
{
  public function __construct(
    private readonly ReportEvidenceThumbnailService $thumbnailService
  ) {}

  /**
   * Merender dan mengunduh dokumen PDF profesional untuk tab laporan aktif.
   *
   * @param  array<string, mixed>  $context
   */
  public function download(array $context): Response
  {
    $tab = (string) ($context['tab'] ?? 'complaints');

    [$viewName, $docTitle, $docSubtitle, $fileSlug] = match ($tab) {
      'ai_consultations' => [
        'petugas.reports.pdf.ai-consultations',
        'Laporan Analitik Konsultasi Chatbot AI',
        'Evaluasi jawaban chatbot, ketuntasan tanpa melapor, rujukan pedoman, dan pertanyaan belum ada pedoman.',
        'laporan-konsultasi-ai',
      ],
      'knowledge_audit' => [
        'petugas.reports.pdf.knowledge-audit',
        'Laporan Audit Basis Pengetahuan',
        'Evaluasi keaktifan pedoman, pemakaian oleh Asisten AI, dan kelengkapan dokumen sumber PDF.',
        'audit-basis-pengetahuan',
      ],
      default => [
        'petugas.reports.pdf.complaints',
        'Laporan Rekapitulasi Pengaduan',
        'Rekapitulasi pengaduan anonim, persentase penyelesaian, bukti lampiran, dan rincian tanggapan.',
        'rekap-pengaduan',
      ],
    };

    $reportData = is_array($context['data'] ?? null) ? $context['data'] : [];

    // Siapkan thumbnail gambar ringan (cached) hanya untuk laporan pengaduan
    if ($tab === 'complaints' && is_array($reportData['rows'] ?? null)) {
      foreach ($reportData['rows'] as &$row) {
        if (
          !empty($row['evidence_is_image'])
          && !empty($row['evidence_exists'])
          && !empty($row['evidence_path'])
        ) {
          $row['evidence_thumb_uri'] = $this->thumbnailService->getThumbnailDataUri(
            (string) $row['evidence_path'],
            180,
            110
          );
        } else {
          $row['evidence_thumb_uri'] = null;
        }
      }
      unset($row);
    }

    $viewData = [
      'docTitle' => $docTitle,
      'docSubtitle' => $docSubtitle,
      'tab' => $tab,
      'kategoriName' => (string) ($context['kategori_name'] ?? 'Umum'),
      'period' => $context['period'] ?? ['label' => 'Semua Periode'],
      'statusFilter' => $context['status_filter'] ?? null,
      'petugas' => $context['petugas'] ?? ['nama' => 'Petugas', 'jabatan' => 'Petugas Bidang', 'nip' => ''],
      'generatedAtLabel' => (string) ($context['generated_at_label'] ?? now()->format('d M Y, H:i') . ' WIB'),
      'anonymityNotice' => (string) ($context['anonymity_notice'] ?? 'Dokumen ini bersifat anonim dan tidak memuat identitas mahasiswa pelapor.'),
      'report' => $reportData,
      'aiSummary' => $context['ai_summary'] ?? null,
    ];

    $pdf = Pdf::loadView($viewName, $viewData)
      ->setPaper('a4', 'landscape')
      ->setOption([
        'defaultFont' => 'DejaVu Sans',
        'isHtml5ParserEnabled' => true,
        'isRemoteEnabled' => false,
        'isPhpEnabled' => false,
        'isFontSubsettingEnabled' => true,
        'dpi' => 96,
      ]);

    $pdf->render();

    // Penomoran halaman & keterangan kaki di setiap halaman via Canvas DomPDF
    $dompdf = $pdf->getDomPDF();
    $canvas = $dompdf->getCanvas();
    $font = $dompdf->getFontMetrics()->getFont('DejaVu Sans', 'normal');
    $footerY = $canvas->get_height() - 24;
    $footerColor = [0.39, 0.45, 0.41];

    $canvas->page_text(
      40,
      $footerY,
      'SILAPMA Prodi Sistem Informasi UINSU  |  Bidang ' . $viewData['kategoriName'] . '  |  Dokumen Anonim',
      $font,
      7.5,
      $footerColor
    );

    $canvas->page_text(
      $canvas->get_width() - 122,
      $footerY,
      'Halaman {PAGE_NUM} dari {PAGE_COUNT}',
      $font,
      7.5,
      $footerColor
    );

    $bidangSlug = Str::slug($viewData['kategoriName']) ?: 'bidang';
    $filename = sprintf('SILAPMA-%s-%s-%s.pdf', $fileSlug, $bidangSlug, now()->format('Ymd-Hi'));

    return response($pdf->output(), 200, [
      'Content-Type' => 'application/pdf',
      'Content-Disposition' => 'attachment; filename="' . $filename . '"',
      'Cache-Control' => 'private, max-age=0, must-revalidate',
    ]);
  }
}
