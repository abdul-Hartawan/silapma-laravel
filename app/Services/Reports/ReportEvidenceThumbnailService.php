<?php

namespace App\Services\Reports;

use Illuminate\Support\Facades\Storage;

class ReportEvidenceThumbnailService
{
  private const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

  /**
   * Menghasilkan metadata lampiran pengaduan untuk UI modal dan ketiga exporter.
   *
   * @return array{
   *     has_evidence: bool,
   *     evidence_exists: bool,
   *     evidence_label: string,
   *     evidence_path: string|null,
   *     evidence_name: string|null,
   *     evidence_ext: string|null,
   *     evidence_size_label: string|null,
   *     evidence_is_image: bool,
   *     evidence_is_pdf: bool,
   *     evidence_preview_url: string|null,
   *     evidence_download_url: string|null
   * }
   */
  public function resolveMetadata(?string $relativePath, int $idPengaduan): array
  {
    $cleanPath = trim((string) $relativePath);
    if ($cleanPath === '') {
      return [
        'has_evidence' => false,
        'evidence_exists' => false,
        'evidence_label' => 'Tanpa Lampiran',
        'evidence_path' => null,
        'evidence_name' => null,
        'evidence_ext' => null,
        'evidence_size_label' => null,
        'evidence_is_image' => false,
        'evidence_is_pdf' => false,
        'evidence_preview_url' => null,
        'evidence_download_url' => null,
      ];
    }

    $filename = basename($cleanPath);
    $extLower = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    $isImage = in_array($extLower, self::IMAGE_EXTENSIONS, true);
    $isPdf = $extLower === 'pdf';

    $disk = Storage::disk('local');
    $exists = $disk->exists($cleanPath);
    $sizeLabel = null;

    if ($exists) {
      $absolutePath = $disk->path($cleanPath);
      $bytes = @filesize($absolutePath);
      if ($bytes !== false) {
        $sizeLabel = $this->formatBytes((int) $bytes);
      }
    }

    $label = match (true) {
      $isPdf => 'Lampiran PDF',
      $isImage => 'Lampiran Gambar',
      default => 'Ada Lampiran',
    };

    return [
      'has_evidence' => true,
      'evidence_exists' => $exists,
      'evidence_label' => $label,
      'evidence_path' => $cleanPath,
      'evidence_name' => $filename,
      'evidence_ext' => $extLower !== '' ? strtoupper($extLower) : 'FILE',
      'evidence_size_label' => $sizeLabel,
      'evidence_is_image' => $isImage,
      'evidence_is_pdf' => $isPdf,
      'evidence_preview_url' => $exists
        ? route('petugas.pengaduan.evidence.preview', ['pengaduan' => $idPengaduan])
        : null,
      'evidence_download_url' => $exists
        ? route('petugas.pengaduan.evidence', ['pengaduan' => $idPengaduan])
        : null,
    ];
  }

  /**
   * Menghasilkan (atau membaca dari cache disk) thumbnail JPEG ringan untuk ekspor Excel/Word/PDF.
   *
   * @return array{path: string, width: int, height: int, mime: string}|null
   */
  public function getThumbnail(?string $relativePath, int $maxWidth = 220, int $maxHeight = 140): ?array
  {
    $cleanPath = trim((string) $relativePath);
    if ($cleanPath === '') {
      return null;
    }

    $extLower = strtolower(pathinfo($cleanPath, PATHINFO_EXTENSION));
    if (!in_array($extLower, self::IMAGE_EXTENSIONS, true)) {
      return null;
    }

    $disk = Storage::disk('local');
    if (!$disk->exists($cleanPath)) {
      return null;
    }

    $sourcePath = $disk->path($cleanPath);
    if (!is_file($sourcePath) || !is_readable($sourcePath)) {
      return null;
    }

    $mtime = (int) (@filemtime($sourcePath) ?: 0);
    $size = (int) (@filesize($sourcePath) ?: 0);

    $cacheDir = storage_path('framework/cache/report-thumbs');
    if (!is_dir($cacheDir)) {
      @mkdir($cacheDir, 0755, true);
    }

    $cacheKey = md5($cleanPath . '|' . $mtime . '|' . $size . '|' . $maxWidth . 'x' . $maxHeight);
    $thumbPath = $cacheDir . DIRECTORY_SEPARATOR . $cacheKey . '.jpg';

    if (is_file($thumbPath)) {
      $cachedInfo = @getimagesize($thumbPath);
      if ($cachedInfo !== false) {
        return [
          'path' => $thumbPath,
          'width' => (int) $cachedInfo[0],
          'height' => (int) $cachedInfo[1],
          'mime' => 'image/jpeg',
        ];
      }
    }

    if (!extension_loaded('gd')) {
      return null;
    }

    $info = @getimagesize($sourcePath);
    if ($info === false) {
      return null;
    }

    $origW = (int) $info[0];
    $origH = (int) $info[1];
    $type = (int) $info[2];

    if ($origW <= 0 || $origH <= 0) {
      return null;
    }

    $src = match ($type) {
      IMAGETYPE_JPEG => @imagecreatefromjpeg($sourcePath),
      IMAGETYPE_PNG => @imagecreatefrompng($sourcePath),
      IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($sourcePath) : false,
      IMAGETYPE_GIF => @imagecreatefromgif($sourcePath),
      default => false,
    };

    if ($src === false) {
      return null;
    }

    $scale = min($maxWidth / $origW, $maxHeight / $origH, 1.0);
    $targetW = max(1, (int) round($origW * $scale));
    $targetH = max(1, (int) round($origH * $scale));

    $dst = imagecreatetruecolor($targetW, $targetH);
    if ($dst === false) {
      unset($src);
      return null;
    }

    // Latar putih bersih agar PNG/WEBP transparan tetap rapi di hasil cetak
    $white = imagecolorallocate($dst, 255, 255, 255);
    imagefill($dst, 0, 0, $white);

    imagecopyresampled($dst, $src, 0, 0, 0, 0, $targetW, $targetH, $origW, $origH);
    $saved = @imagejpeg($dst, $thumbPath, 74);

    unset($src, $dst);

    if (!$saved || !is_file($thumbPath)) {
      return null;
    }

    return [
      'path' => $thumbPath,
      'width' => $targetW,
      'height' => $targetH,
      'mime' => 'image/jpeg',
    ];
  }

  /**
   * Mengembalikan data URI base64 thumbnail ringan khusus untuk render cepat di DomPDF.
   */
  public function getThumbnailDataUri(?string $relativePath, int $maxWidth = 180, int $maxHeight = 110): ?string
  {
    $thumb = $this->getThumbnail($relativePath, $maxWidth, $maxHeight);
    if ($thumb === null) {
      return null;
    }

    $binary = @file_get_contents($thumb['path']);
    if ($binary === false || $binary === '') {
      return null;
    }

    return 'data:image/jpeg;base64,' . base64_encode($binary);
  }

  public function formatBytes(int $bytes): string
  {
    if ($bytes >= 1048576) {
      return number_format($bytes / 1048576, 2, ',', '.') . ' MB';
    }
    if ($bytes >= 1024) {
      return number_format($bytes / 1024, 1, ',', '.') . ' KB';
    }

    return $bytes . ' B';
  }
}
