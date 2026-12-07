<?php

namespace App\Services;

use App\Models\SuperAdmin;
use DOMDocument;
use DOMXPath;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;
use Throwable;
use ZipArchive;

class SuperAdminMassImportService
{
  private const MAX_OCR_IMAGES = 8;
  private const MAX_PREVIEW_ROWS = 300;
  private const REQUEST_TIMEOUT_SEC = 45;
  private const EXTRACT_CACHE_MINUTES = 5;

  /** @var array<string, array<string, object>> */
  private array $columnMetaCache = [];

  public function __construct(
    private readonly SuperAdminAuditService $audit
  ) {}

  public function isGeminiConfigured(): bool
  {
    return (bool) config('services.gemini.enabled', false)
      && filled(config('services.gemini.api_key'))
      && count($this->configuredModels()) > 0;
  }

  /**
   * Memprioritaskan model Flash / Flash-Lite agar ekstraksi & OCR berjalan paling cepat.
   *
   * @return array<int, string>
   */
  private function configuredModels(): array
  {
    $models = config('services.gemini.models', []);
    if (!is_array($models)) {
      return [];
    }

    $clean = array_values(array_unique(array_filter(array_map('trim', $models))));
    usort($clean, static function (string $a, string $b): int {
      $score = static function (string $m): int {
        $low = strtolower($m);
        if (str_contains($low, 'flash-lite')) {
          return 0;
        }
        if (str_contains($low, 'flash')) {
          return 1;
        }

        return 2;
      };

      return $score($a) <=> $score($b);
    });

    return $clean;
  }

    // =========================================================================
    // 1. EKSTRAKSI BERKAS OTOMATIS (NON-OCR & OCR MULTIMODAL)
    // =========================================================================

  /**
   * Mendeteksi otomatis jenis berkas & kebutuhan OCR, lalu mengembalikan baris siap pratinjau.
   *
   * @param  array<int, string>  $clientOcrImages
   * @return array<string, mixed>
   */
  public function extractForPreview(
    string $target,
    ?UploadedFile $file,
    ?string $clientPdfText = null,
    array $clientOcrImages = []
  ): array {
    @set_time_limit(120);

    if (!in_array($target, ['petugas', 'mahasiswa'], true)) {
      throw new RuntimeException('Target impor tidak valid.');
    }

    $categories = $this->getActiveCategories();
    $startedAt = microtime(true);

    $fileName = $file ? $file->getClientOriginalName() : 'dokumen-import.pdf';
    $ext = $file ? strtolower($file->getClientOriginalExtension()) : 'pdf';
    $cleanPdfText = trim((string) $clientPdfText);

    $extractionMode = '';
    $extractionNote = '';
    $rawRows = [];

    // Jalur A: PDF Hibrida (sebagian halaman teks digital + sebagian halaman scan OCR)
    if ($clientOcrImages !== [] && $cleanPdfText !== '') {
      $inlineParts = $this->normalizeClientImages($clientOcrImages);
      if ($inlineParts === []) {
        throw new RuntimeException('Gambar halaman PDF untuk proses OCR tidak valid.');
      }

      $cacheKey = 'sa_import_ext:' . $target . ':' . sha1($cleanPdfText . '|' . count($inlineParts) . '|' . substr($inlineParts[0]['data'], 0, 128));
      $extractionMode = 'PDF Hibrida (Teks + OCR Otomatis)';
      $extractionNote = 'Menggabungkan teks digital dan ' . count($inlineParts) . ' halaman scan OCR dalam satu analisis cepat.';
      $rawRows = $this->rememberExtraction($cacheKey, fn(): array => $this->extractViaGeminiHybrid($target, $cleanPdfText, $inlineParts, $categories));
    }
    // Jalur B: PDF Scan murni (halaman gambar hasil render paralel PDF.js)
    elseif ($clientOcrImages !== []) {
      $inlineParts = $this->normalizeClientImages($clientOcrImages);
      if ($inlineParts === []) {
        throw new RuntimeException('Gambar halaman PDF untuk proses OCR tidak valid.');
      }

      $fingerprint = implode('|', array_map(static fn(array $p): string => sha1(substr($p['data'], 0, 256) . strlen($p['data'])), $inlineParts));
      $cacheKey = 'sa_import_ext:' . $target . ':' . sha1($fingerprint);
      $extractionMode = 'PDF Scan (OCR Otomatis)';
      $extractionNote = 'Terdeteksi sebagai PDF scan — diekstrak dari ' . count($inlineParts) . ' halaman gambar menggunakan Gemini Vision OCR.';
      $rawRows = $this->rememberExtraction($cacheKey, fn(): array => $this->extractViaGeminiVision($target, $inlineParts, $categories));
    }
    // Jalur C: PDF Digital berteks (Non-OCR)
    elseif ($cleanPdfText !== '') {
      $parsedLocal = $this->parseTabularTextDeterministically($target, $cleanPdfText);
      if ($parsedLocal !== []) {
        $extractionMode = 'PDF Digital (Ekstraksi Cepat Non-OCR)';
        $extractionNote = 'Tabel teks PDF dikenali langsung secara instan tanpa proses OCR.';
        $rawRows = $parsedLocal;
      } else {
        $cacheKey = 'sa_import_ext:' . $target . ':' . sha1($cleanPdfText);
        $extractionMode = 'PDF Digital (Pemetaan Teks Cerdas)';
        $extractionNote = 'Teks diekstrak langsung dari lapisan digital PDF lalu dipetakan otomatis ke kolom akun.';
        $rawRows = $this->rememberExtraction($cacheKey, fn(): array => $this->extractViaGeminiText($target, $cleanPdfText, $categories));
      }
    }
    // Jalur D: Berkas unggahan langsung (Excel, CSV, Word .docx, atau Gambar)
    elseif ($file !== null) {
      if ($ext === 'doc') {
        throw new RuntimeException('Format .doc lawas belum didukung langsung. Simpan ulang dokumen sebagai .docx atau PDF lalu unggah kembali.');
      }

      if (!in_array($ext, ['xlsx', 'xls', 'csv', 'docx', 'jpg', 'jpeg', 'png', 'webp'], true)) {
        throw new RuntimeException("Format berkas .{$ext} tidak didukung. Gunakan Excel (.xlsx/.xls/.csv), Word (.docx), PDF, atau Gambar (.jpg/.png).");
      }

      $localPath = $this->materializeUploadedFile($file, $ext);

      try {
        if (in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
          [$rawRows, $extractionMode, $extractionNote] = $this->extractFromSpreadsheet($target, $localPath, $categories);
        } elseif ($ext === 'docx') {
          [$rawRows, $extractionMode, $extractionNote] = $this->extractFromWordDocx($target, $localPath, $fileName, $categories);
        } else {
          $fileHash = @hash_file('sha256', $localPath) ?: sha1($fileName . (@filesize($localPath) ?: 0));
          $inlinePart = $this->fileToCompressedInlineImage($localPath);
          if ($inlinePart === null) {
            throw new RuntimeException('Gagal membaca berkas gambar untuk proses OCR.');
          }
          $extractionMode = 'Gambar (OCR Otomatis)';
          $extractionNote = 'Terdeteksi sebagai berkas gambar — diekstrak otomatis menggunakan Gemini Vision OCR.';
          $rawRows = $this->rememberExtraction(
            'sa_import_ext:' . $target . ':' . $fileHash,
            fn(): array => $this->extractViaGeminiVision($target, [$inlinePart], $categories)
          );
        }
      } finally {
        $tmpPrefix = storage_path('framework/cache/mass-import-tmp');
        if (str_starts_with($localPath, $tmpPrefix) && is_file($localPath)) {
          @unlink($localPath);
        }
      }
    } else {
      throw new RuntimeException('Pilih berkas terlebih dahulu untuk memulai proses impor.');
    }

    if ($rawRows === []) {
      throw new RuntimeException(
        'Tidak ada baris data akun yang berhasil dikenali dari dokumen ini. Pastikan berkas memuat daftar nama beserta NIP/NIM yang terbaca jelas.'
      );
    }

    $limitedRows = array_slice($rawRows, 0, self::MAX_PREVIEW_ROWS);
    $evaluated = $this->normalizeAndValidateRows($target, $limitedRows, $categories);

    return [
      'target' => $target,
      'file_name' => $fileName,
      'extraction_mode' => $extractionMode,
      'extraction_note' => $extractionNote,
      'duration_sec' => round(microtime(true) - $startedAt, 2),
      'truncated' => count($rawRows) > self::MAX_PREVIEW_ROWS,
      'categories' => $categories,
      'summary' => $evaluated['summary'],
      'rows' => $evaluated['rows'],
    ];
  }

  /**
   * Memindahkan/menyalin berkas unggahan ke folder sementara storage Laravel
   * agar jalur file selalu valid di Windows/Laragon dan mempertahankan ekstensi asli.
   */
  private function materializeUploadedFile(UploadedFile $file, string $ext): string
  {
    if (!$file->isValid()) {
      throw new RuntimeException('Unggahan berkas gagal: ' . $file->getErrorMessage());
    }

    $tmpDir = storage_path('framework/cache/mass-import-tmp');
    if (!is_dir($tmpDir) && !@mkdir($tmpDir, 0755, true) && !is_dir($tmpDir)) {
      throw new RuntimeException('Direktori sementara storage tidak dapat dibuat. Periksa izin folder storage/framework/cache.');
    }

    $safeExt = preg_replace('/[^a-z0-9]/', '', strtolower($ext)) ?: 'bin';
    $tmpName = 'imp_' . date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $safeExt;
    $targetPath = $tmpDir . DIRECTORY_SEPARATOR . $tmpName;

    try {
      $moved = $file->move($tmpDir, $tmpName);
      $movedPath = (string) $moved->getPathname();
      if ($movedPath !== '' && is_file($movedPath) && is_readable($movedPath)) {
        return $movedPath;
      }
    } catch (Throwable) {
      // Lanjut ke fallback
    }

    $rawPath = (string) $file->getPathname();
    if ($rawPath !== '' && is_file($rawPath) && is_readable($rawPath)) {
      if (@copy($rawPath, $targetPath) && is_file($targetPath)) {
        return $targetPath;
      }

      return $rawPath;
    }

    try {
      $content = $file->getContent();
      if ($content !== '' && @file_put_contents($targetPath, $content) !== false && is_file($targetPath)) {
        return $targetPath;
      }
    } catch (Throwable) {
      // Jatuh ke error di bawah
    }

    throw new RuntimeException('Berkas sementara unggahan tidak dapat dibaca oleh server. Periksa konfigurasi upload_tmp_dir pada PHP Laragon.');
  }

  /**
   * Pembacaan Excel/CSV ultra-cepat (readDataOnly + skip empty cells).
   *
   * @param  array<int, array{id: int, nama: string}>  $categories
   * @return array{0: array<int, array<string, mixed>>, 1: string, 2: string}
   */
  private function extractFromSpreadsheet(string $target, string $localPath, array $categories): array
  {
    try {
      $reader = IOFactory::createReaderForFile($localPath);
      if (method_exists($reader, 'setReadDataOnly')) {
        $reader->setReadDataOnly(true);
      }
      if (method_exists($reader, 'setReadEmptyCells')) {
        $reader->setReadEmptyCells(false);
      }

      $spreadsheet = $reader->load($localPath);
      $sheet = $spreadsheet->getActiveSheet();
      $matrix = $sheet->toArray(null, true, false, false);
      $spreadsheet->disconnectWorksheets();
      unset($spreadsheet);
    } catch (Throwable $e) {
      throw new RuntimeException('Gagal membaca file spreadsheet: ' . $e->getMessage());
    }

    $parsed = $this->parseMatrixDeterministically($target, $matrix);
    if ($parsed !== []) {
      return [
        $parsed,
        'Spreadsheet Langsung (Non-OCR Cepat)',
        'Kolom spreadsheet berhasil dipetakan langsung tanpa OCR.',
      ];
    }

    $textLines = [];
    foreach (array_slice($matrix, 0, 260) as $row) {
      $cells = array_map(static fn($v): string => trim((string) ($v ?? '')), $row);
      if (implode('', $cells) !== '') {
        $textLines[] = implode(' | ', $cells);
      }
    }

    if ($textLines === []) {
      return [[], 'Spreadsheet Kosong', 'Tidak ada data terbaca pada lembar kerja aktif.'];
    }

    $joined = implode("\n", $textLines);
    $cacheKey = 'sa_import_ext:' . $target . ':' . sha1($joined);
    $rows = $this->rememberExtraction($cacheKey, fn(): array => $this->extractViaGeminiText($target, $joined, $categories));

    return [
      $rows,
      'Spreadsheet + Pemetaan Cerdas AI',
      'Format kolom tidak standar sehingga dirapikan otomatis oleh Gemini AI.',
    ];
  }

  /**
   * Membaca Word (.docx) dengan deteksi otomatis tabel teks vs dokumen berisi gambar scan (OCR).
   *
   * @param  array<int, array{id: int, nama: string}>  $categories
   * @return array{0: array<int, array<string, mixed>>, 1: string, 2: string}
   */
  private function extractFromWordDocx(string $target, string $localPath, string $fileName, array $categories): array
  {
    if (!class_exists(ZipArchive::class)) {
      throw new RuntimeException('Ekstensi PHP ZipArchive diperlukan untuk membaca berkas Word (.docx).');
    }

    if ($localPath === '' || !is_file($localPath) || !is_readable($localPath)) {
      throw new RuntimeException('Berkas Word (.docx) tidak dapat dibaca dari penyimpanan sementara.');
    }

    $fileHash = @hash_file('sha256', $localPath) ?: sha1($fileName . (@filesize($localPath) ?: 0));

    $zip = new ZipArchive();
    if ($zip->open($localPath) !== true) {
      throw new RuntimeException('Berkas Word (.docx) rusak atau tidak dapat dibuka.');
    }

    $docXml = $zip->getFromName('word/document.xml') ?: '';
    $embeddedImages = [];

    for ($i = 0; $i < $zip->numFiles; $i++) {
      $entry = (string) $zip->getNameIndex($i);
      if (str_starts_with($entry, 'word/media/')) {
        $imgExt = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
        if (in_array($imgExt, ['jpg', 'jpeg', 'png', 'webp'], true)) {
          $binary = $zip->getFromIndex($i);
          if (is_string($binary) && strlen($binary) > 3072) {
            $embeddedImages[] = $binary;
          }
        }
      }
    }
    $zip->close();

    [$tables, $plainText] = $this->parseWordXml($docXml);

    if ($tables !== []) {
      $combinedRows = [];
      foreach ($tables as $matrix) {
        $parsed = $this->parseMatrixDeterministically($target, $matrix);
        if ($parsed !== []) {
          $combinedRows = array_merge($combinedRows, $parsed);
        }
      }

      if ($combinedRows !== []) {
        return [
          $combinedRows,
          'Tabel Word Langsung (Non-OCR Cepat)',
          'Tabel di dalam dokumen Word berhasil dipetakan langsung tanpa OCR.',
        ];
      }
    }

    $textLength = mb_strlen(preg_replace('/\s+/u', '', $plainText) ?? '');
    if ($embeddedImages !== [] && ($textLength < 80 || ($tables === [] && $textLength < 260))) {
      $inlineParts = [];
      foreach (array_slice($embeddedImages, 0, self::MAX_OCR_IMAGES) as $bin) {
        $part = $this->binaryToCompressedInlineImage($bin);
        if ($part !== null) {
          $inlineParts[] = $part;
        }
      }

      if ($inlineParts !== []) {
        $rows = $this->rememberExtraction(
          'sa_import_ext:' . $target . ':' . $fileHash,
          fn(): array => $this->extractViaGeminiVision($target, $inlineParts, $categories)
        );

        return [
          $rows,
          'Word Scan (OCR Otomatis)',
          'Terdeteksi ' . count($inlineParts) . ' gambar hasil scan di dalam berkas Word — diekstrak dengan Gemini Vision OCR.',
        ];
      }
    }

    if ($textLength < 15) {
      throw new RuntimeException('Dokumen Word tidak memiliki teks maupun gambar scan yang dapat dibaca.');
    }

    $parsedTextLocal = $this->parseTabularTextDeterministically($target, $plainText);
    if ($parsedTextLocal !== []) {
      return [
        $parsedTextLocal,
        'Dokumen Word (Ekstraksi Cepat Non-OCR)',
        'Daftar akun pada dokumen Word berhasil dipetakan langsung tanpa OCR.',
      ];
    }

    $rows = $this->rememberExtraction(
      'sa_import_ext:' . $target . ':' . $fileHash,
      fn(): array => $this->extractViaGeminiText($target, $plainText, $categories)
    );

    return [
      $rows,
      'Dokumen Word + Pemetaan Cerdas AI',
      'Teks dokumen Word tidak berbentuk tabel standar sehingga dirapikan otomatis oleh Gemini AI.',
    ];
  }

  /**
   * @return array{0: array<int, array<int, array<int, string>>>, 1: string}
   */
  private function parseWordXml(string $xml): array
  {
    if (trim($xml) === '') {
      return [[], ''];
    }

    $dom = new DOMDocument();
    $prevUseErrors = libxml_use_internal_errors(true);
    $loaded = @$dom->loadXML($xml);
    libxml_clear_errors();
    libxml_use_internal_errors($prevUseErrors);

    if (!$loaded) {
      return [[], strip_tags($xml)];
    }

    $xpath = new DOMXPath($dom);
    $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

    $tables = [];
    $tableNodes = $xpath->query('//w:tbl');
    if ($tableNodes !== false) {
      foreach ($tableNodes as $tblNode) {
        $matrix = [];
        $rowNodes = $xpath->query('.//w:tr', $tblNode);
        if ($rowNodes === false) {
          continue;
        }
        foreach ($rowNodes as $trNode) {
          $cells = [];
          $cellNodes = $xpath->query('./w:tc', $trNode);
          if ($cellNodes === false) {
            continue;
          }
          foreach ($cellNodes as $tcNode) {
            $tNodes = $xpath->query('.//w:t', $tcNode);
            $parts = [];
            if ($tNodes !== false) {
              foreach ($tNodes as $tNode) {
                $parts[] = $tNode->textContent;
              }
            }
            $cells[] = trim(preg_replace('/\s+/u', ' ', implode(' ', $parts)) ?? '');
          }
          if (implode('', $cells) !== '') {
            $matrix[] = $cells;
          }
        }
        if (count($matrix) >= 2) {
          $tables[] = $matrix;
        }
      }
    }

    $lines = [];
    $pNodes = $xpath->query('//w:p');
    if ($pNodes !== false) {
      foreach ($pNodes as $pNode) {
        $tNodes = $xpath->query('.//w:t', $pNode);
        $parts = [];
        if ($tNodes !== false) {
          foreach ($tNodes as $tNode) {
            $parts[] = $tNode->textContent;
          }
        }
        $line = trim(preg_replace('/\s+/u', ' ', implode(' ', $parts)) ?? '');
        if ($line !== '') {
          $lines[] = $line;
        }
      }
    }

    return [$tables, implode("\n", $lines)];
  }

  /**
   * Parser teks tabular lokal untuk PDF/Word yang barisnya terpisah rapi oleh pipe (|) atau tab.
   *
   * @return array<int, array<string, mixed>>
   */
  private function parseTabularTextDeterministically(string $target, string $text): array
  {
    $rawLines = preg_split('/\R/u', $text) ?: [];
    $matrix = [];

    foreach ($rawLines as $line) {
      $clean = trim($line);
      if ($clean === '' || str_starts_with($clean, '--- HALAMAN')) {
        continue;
      }

      if (str_contains($clean, '|')) {
        $cells = array_map('trim', explode('|', $clean));
      } elseif (str_contains($clean, "\t")) {
        $cells = array_map('trim', explode("\t", $clean));
      } else {
        continue;
      }

      $cells = array_values(array_filter($cells, static fn(string $c): bool => $c !== '' || count($cells) >= 3));
      if (count($cells) >= 3) {
        $matrix[] = $cells;
      }
    }

    if (count($matrix) < 2) {
      return [];
    }

    $parsed = $this->parseMatrixDeterministically($target, $matrix);
    if ($parsed === []) {
      return [];
    }

    $idKey = $target === 'petugas' ? 'nip' : 'nim';
    $nameKey = $target === 'petugas' ? 'nama_petugas' : 'nama_mhs';
    $good = 0;

    foreach ($parsed as $row) {
      $idVal = $this->cleanIdentifier((string) ($row[$idKey] ?? ''));
      $nameVal = trim((string) ($row[$nameKey] ?? ''));
      if (mb_strlen($idVal) >= 5 && mb_strlen($nameVal) >= 3) {
        $good++;
      }
    }

    return ($good / count($parsed)) >= 0.8 ? $parsed : [];
  }

  /**
   * Pemetaan header kolom cerdas (mendukung variasi penulisan kolom Excel & Tabel Word).
   *
   * @param  array<int, array<int, mixed>>  $matrix
   * @return array<int, array<string, mixed>>
   */
  private function parseMatrixDeterministically(string $target, array $matrix): array
  {
    if (count($matrix) < 2) {
      return [];
    }

    $aliasMap = $target === 'petugas'
      ? [
        'nip' => ['nip', 'nomor induk pegawai', 'no induk pegawai', 'no induk', 'id pegawai', 'nidn', 'nip nidn'],
        'nama_petugas' => ['nama petugas', 'nama lengkap', 'nama pegawai', 'nama', 'petugas', 'pegawai'],
        'jabatan' => ['jabatan', 'posisi', 'peran', 'tugas'],
        'bidang' => ['bidang layanan', 'bidang tugas', 'bidang', 'kategori', 'unit', 'divisi'],
        'email' => ['email institusi', 'alamat email', 'email', 'e mail', 'surel'],
        'no_hp' => ['no hp', 'nomor hp', 'no wa', 'whatsapp', 'telepon', 'telp', 'kontak', 'hp', 'wa'],
      ]
      : [
        'nim' => ['nim', 'nomor induk mahasiswa', 'no induk mahasiswa', 'no induk', 'npm', 'stb', 'nim npm'],
        'nama_mhs' => ['nama mahasiswa', 'nama lengkap', 'nama mhs', 'nama', 'mahasiswa'],
        'jenis_kelamin' => ['jenis kelamin', 'kelamin', 'gender', 'jk', 'j k', 'l p'],
        'angkatan' => ['angkatan', 'tahun masuk', 'stambuk', 'tahun'],
        'semester' => ['semester', 'smt', 'sem'],
        'kelas' => ['kelas', 'kls', 'grup', 'rombel'],
        'email' => ['email aktif', 'alamat email', 'email', 'e mail', 'surel'],
        'no_hp' => ['no hp', 'nomor hp', 'no wa', 'whatsapp', 'telepon', 'telp', 'kontak', 'hp', 'wa'],
        'alamat' => ['alamat', 'domisili', 'tempat tinggal'],
        'status_mhs' => ['status mahasiswa', 'status mhs', 'status aktif', 'status', 'keterangan', 'ket'],
      ];

    $headerRowIndex = null;
    $columnMap = [];
    $scanLimit = min(14, count($matrix));

    for ($r = 0; $r < $scanLimit; $r++) {
      $candidateMap = [];

      foreach ($matrix[$r] as $colIdx => $cellVal) {
        $norm = $this->normalizeHeaderLabel((string) ($cellVal ?? ''));
        if ($norm === '' || $norm === 'no' || $norm === 'nomor') {
          continue;
        }
        foreach ($aliasMap as $field => $aliases) {
          if (isset($candidateMap[$field])) {
            continue;
          }
          if (in_array($norm, $aliases, true)) {
            $candidateMap[$field] = $colIdx;
            break;
          }
        }
      }

      foreach ($matrix[$r] as $colIdx => $cellVal) {
        if (in_array($colIdx, $candidateMap, true)) {
          continue;
        }
        $norm = $this->normalizeHeaderLabel((string) ($cellVal ?? ''));
        if ($norm === '' || $norm === 'no' || $norm === 'nomor') {
          continue;
        }
        foreach ($aliasMap as $field => $aliases) {
          if (isset($candidateMap[$field])) {
            continue;
          }
          foreach ($aliases as $alias) {
            if (mb_strlen($alias) >= 3 && str_contains($norm, $alias)) {
              $candidateMap[$field] = $colIdx;
              break 2;
            }
          }
        }
      }

      $idField = $target === 'petugas' ? 'nip' : 'nim';
      $nameField = $target === 'petugas' ? 'nama_petugas' : 'nama_mhs';

      if (isset($candidateMap[$nameField]) && (isset($candidateMap[$idField]) || isset($candidateMap['email']))) {
        $headerRowIndex = $r;
        $columnMap = $candidateMap;
        break;
      }
    }

    if ($headerRowIndex === null) {
      return [];
    }

    $extracted = [];
    $totalRows = count($matrix);
    $idField = $target === 'petugas' ? 'nip' : 'nim';
    $nameField = $target === 'petugas' ? 'nama_petugas' : 'nama_mhs';

    for ($r = $headerRowIndex + 1; $r < $totalRows; $r++) {
      $rowCells = $matrix[$r];
      $item = [];
      $hasContent = false;

      foreach ($columnMap as $field => $colIdx) {
        $val = trim((string) ($rowCells[$colIdx] ?? ''));
        if ($val !== '') {
          $hasContent = true;
        }
        $item[$field] = $val;
      }

      if (!$hasContent) {
        continue;
      }

      $nameVal = trim((string) ($item[$nameField] ?? ''));
      $idVal = trim((string) ($item[$idField] ?? ''));

      if ($nameVal === '' && $idVal === '') {
        continue;
      }
      if (in_array(mb_strtolower($nameVal), ['nama', 'nama lengkap', 'nama mahasiswa', 'nama petugas', 'total', 'jumlah'], true)) {
        continue;
      }

      $extracted[] = $item;
    }

    return $extracted;
  }

    // =========================================================================
    // 2. EKSTRAKSI CERDAS VIA GEMINI (TEKS, VISION OCR, & HIBRIDA)
    // =========================================================================

  /**
   * @param  array<int, array{id: int, nama: string}>  $categories
   * @return array<int, array<string, mixed>>
   */
  private function extractViaGeminiText(string $target, string $text, array $categories): array
  {
    if (!$this->isGeminiConfigured()) {
      throw new RuntimeException('Layanan Gemini AI belum dikonfigurasi. Periksa GEMINI_API_KEY di .env atau gunakan template Excel standar.');
    }

    $compacted = $this->compactTextForAi($text, 24000);
    $parts = [
      ['text' => $this->buildGeminiPrompt($target, $categories) . "\n\nDATA:\n" . $compacted],
    ];

    return $this->callGeminiStructured($target, $parts);
  }

  /**
   * @param  array<int, array{mime_type: string, data: string}>  $inlineImages
   * @param  array<int, array{id: int, nama: string}>  $categories
   * @return array<int, array<string, mixed>>
   */
  private function extractViaGeminiVision(string $target, array $inlineImages, array $categories): array
  {
    if (!$this->isGeminiConfigured()) {
      throw new RuntimeException('Layanan Gemini Vision OCR belum aktif. Periksa GEMINI_API_KEY di .env.');
    }

    $parts = [
      ['text' => $this->buildGeminiPrompt($target, $categories)],
    ];

    foreach ($inlineImages as $img) {
      $parts[] = [
        'inline_data' => [
          'mime_type' => $img['mime_type'],
          'data' => $img['data'],
        ],
      ];
    }

    return $this->callGeminiStructured($target, $parts);
  }

  /**
   * @param  array<int, array{mime_type: string, data: string}>  $inlineImages
   * @param  array<int, array{id: int, nama: string}>  $categories
   * @return array<int, array<string, mixed>>
   */
  private function extractViaGeminiHybrid(string $target, string $text, array $inlineImages, array $categories): array
  {
    if (!$this->isGeminiConfigured()) {
      throw new RuntimeException('Layanan Gemini AI/OCR belum aktif. Periksa GEMINI_API_KEY di .env.');
    }

    $compacted = $this->compactTextForAi($text, 16000);
    $parts = [
      ['text' => $this->buildGeminiPrompt($target, $categories) . "\n\nTEKS HALAMAN DIGITAL:\n" . $compacted],
    ];

    foreach ($inlineImages as $img) {
      $parts[] = [
        'inline_data' => [
          'mime_type' => $img['mime_type'],
          'data' => $img['data'],
        ],
      ];
    }

    return $this->callGeminiStructured($target, $parts);
  }

  /**
   * @param  array<int, array{id: int, nama: string}>  $categories
   */
  private function buildGeminiPrompt(string $target, array $categories): string
  {
    if ($target === 'petugas') {
      $catNames = implode(', ', array_column($categories, 'nama'));

      return "Ekstrak seluruh baris data AKUN PETUGAS ke array JSON `rows`. Abaikan kop surat, nomor urut, total, dan tanda tangan. Bersihkan spasi/tanda strip pada NIP. Cocokkan `bidang` ke salah satu [{$catNames}] bila relevan. Kosongkan (\"\") field yang tidak tercantum, jangan mengarang data.";
    }

    return 'Ekstrak seluruh baris data AKUN MAHASISWA ke array JSON `rows`. Abaikan kop surat, nomor urut, total, dan tanda tangan. Bersihkan spasi/tanda strip pada NIM. `jenis_kelamin`="L"/"P"/"". `angkatan`=4 digit tahun. `semester`="1"-"14"/"". `status_mhs`="aktif"|"cuti"|"lulus"|"do" (default "aktif"). Kosongkan ("") field yang tidak ada, jangan mengarang data.';
  }

  private function responseSchemaFor(string $target): array
  {
    $rowProps = $target === 'petugas'
      ? [
        'nip' => ['type' => 'STRING'],
        'nama_petugas' => ['type' => 'STRING'],
        'jabatan' => ['type' => 'STRING'],
        'bidang' => ['type' => 'STRING'],
        'email' => ['type' => 'STRING'],
        'no_hp' => ['type' => 'STRING'],
      ]
      : [
        'nim' => ['type' => 'STRING'],
        'nama_mhs' => ['type' => 'STRING'],
        'jenis_kelamin' => ['type' => 'STRING'],
        'angkatan' => ['type' => 'STRING'],
        'semester' => ['type' => 'STRING'],
        'kelas' => ['type' => 'STRING'],
        'email' => ['type' => 'STRING'],
        'no_hp' => ['type' => 'STRING'],
        'alamat' => ['type' => 'STRING'],
        'status_mhs' => ['type' => 'STRING'],
      ];

    return [
      'type' => 'OBJECT',
      'properties' => [
        'rows' => [
          'type' => 'ARRAY',
          'items' => [
            'type' => 'OBJECT',
            'properties' => $rowProps,
          ],
        ],
      ],
      'required' => ['rows'],
    ];
  }

  /**
   * @param  array<int, array<string, mixed>>  $parts
   * @return array<int, array<string, mixed>>
   */
  private function callGeminiStructured(string $target, array $parts): array
  {
    $baseUrl = rtrim((string) config('services.gemini.base_url'), '/');
    $apiKey = (string) config('services.gemini.api_key');

    $models = $this->configuredModels();
    $healthy = array_values(array_filter(
      $models,
      fn(string $m): bool => !Cache::has('gemini_model_cooldown:' . md5($m))
    ));
    $modelsToTry = $healthy !== [] ? $healthy : $models;

    $lastErr = 'Tidak ada model Gemini yang merespons.';

    foreach ($modelsToTry as $model) {
      $endpoint = "{$baseUrl}/{$model}:generateContent";
      $disableThinking = !Cache::has('gemini_no_thinking_cfg:' . md5($model));

      try {
        $response = $this->sendGeminiPayload($endpoint, $apiKey, $parts, $this->responseSchemaFor($target), $disableThinking);

        if (
          !$response->successful()
          && $response->status() === 400
          && $disableThinking
          && str_contains(strtolower($response->body()), 'thinking')
        ) {
          Cache::put('gemini_no_thinking_cfg:' . md5($model), true, now()->addDay());
          $response = $this->sendGeminiPayload($endpoint, $apiKey, $parts, $this->responseSchemaFor($target), false);
        }

        if (!$response->successful()) {
          $status = $response->status();
          $msg = (string) data_get($response->json(), 'error.message', $response->body());
          $lastErr = "HTTP {$status}: " . mb_substr($msg, 0, 180);

          if ($status === 429 || $status === 404) {
            Cache::put('gemini_model_cooldown:' . md5($model), true, now()->addSeconds(300));
          }
          continue;
        }

        $textParts = [];
        foreach ((array) data_get($response->json(), 'candidates.0.content.parts', []) as $p) {
          if (is_array($p) && isset($p['text']) && is_string($p['text'])) {
            $textParts[] = $p['text'];
          }
        }

        $rawJson = trim(implode("\n", $textParts));
        if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/su', $rawJson, $m)) {
          $rawJson = trim($m[1]);
        }

        $decoded = json_decode($rawJson, true);
        if (is_array($decoded) && is_array($decoded['rows'] ?? null)) {
          return array_values(array_filter($decoded['rows'], 'is_array'));
        }

        $lastErr = "Model {$model} mengembalikan struktur JSON tidak sesuai.";
      } catch (Throwable $e) {
        $lastErr = $e->getMessage();
        Log::warning('Ekstraksi impor massal Gemini gagal pada model ' . $model, [
          'target' => $target,
          'error' => $e->getMessage(),
        ]);
      }
    }

    throw new RuntimeException('Proses ekstraksi AI/OCR gagal sementara (' . $lastErr . '). Silakan coba lagi atau gunakan template Excel.');
  }

  /**
   * @param  array<int, array<string, mixed>>  $parts
   * @param  array<string, mixed>  $schema
   */
  private function sendGeminiPayload(string $endpoint, string $apiKey, array $parts, array $schema, bool $disableThinking)
  {
    $genConfig = [
      'temperature' => 0.0,
      'maxOutputTokens' => 8192,
      'responseMimeType' => 'application/json',
      'responseSchema' => $schema,
    ];

    if ($disableThinking) {
      $genConfig['thinkingConfig'] = ['thinkingBudget' => 0];
    }

    return Http::withOptions([
      'force_ip_resolve' => 'v4',
      'version' => '1.1',
    ])
      ->withHeaders([
        'Content-Type' => 'application/json',
        'X-goog-api-key' => $apiKey,
        'Expect' => '',
      ])
      ->acceptJson()
      ->connectTimeout(8)
      ->timeout(self::REQUEST_TIMEOUT_SEC)
      ->post($endpoint, [
        'contents' => [
          [
            'role' => 'user',
            'parts' => $parts,
          ],
        ],
        'generationConfig' => $genConfig,
      ]);
  }

    // =========================================================================
    // 3. NORMALISASI & VALIDASI DUPLIKAT UNTUK LAYAR PREVIEW
    // =========================================================================

  /**
   * @param  array<int, array<string, mixed>>  $rawRows
   * @param  array<int, array{id: int, nama: string}>  $categories
   * @return array{summary: array<string, int>, rows: array<int, array<string, mixed>>}
   */
  private function normalizeAndValidateRows(string $target, array $rawRows, array $categories): array
  {
    $existingIds = [];
    $existingEmails = [];
    $maxIdLen = $target === 'petugas'
      ? $this->getColumnMaxLength('petugas', 'nip', 30)
      : $this->getColumnMaxLength('mahasiswa', 'nim', 30);

    if ($target === 'petugas') {
      foreach (DB::table('petugas')->select(['nip', 'email'])->get() as $r) {
        $nip = $this->cleanIdentifier((string) ($r->nip ?? ''));
        $email = mb_strtolower(trim((string) ($r->email ?? '')));
        if ($nip !== '') {
          $existingIds[$nip] = true;
        }
        if ($email !== '') {
          $existingEmails[$email] = true;
        }
      }
    } else {
      foreach (DB::table('mahasiswa')->select(['nim', 'email'])->get() as $r) {
        $nim = $this->cleanIdentifier((string) ($r->nim ?? ''));
        $email = mb_strtolower(trim((string) ($r->email ?? '')));
        if ($nim !== '') {
          $existingIds[$nim] = true;
        }
        if ($email !== '') {
          $existingEmails[$email] = true;
        }
      }
    }

    $seenIds = [];
    $seenEmails = [];
    $rows = [];
    $validCount = 0;
    $duplicateCount = 0;
    $invalidCount = 0;

    foreach ($rawRows as $index => $raw) {
      $errors = [];
      $isDuplicate = false;

      if ($target === 'petugas') {
        $nip = $this->cleanIdentifier((string) ($raw['nip'] ?? ''));
        $nama = $this->formatPersonName((string) ($raw['nama_petugas'] ?? $raw['nama'] ?? ''));
        $jabatan = trim((string) ($raw['jabatan'] ?? '')) ?: 'Staf Bidang';
        $bidangRaw = trim((string) ($raw['bidang'] ?? ''));
        $email = mb_strtolower(trim((string) ($raw['email'] ?? '')));
        $noHp = $this->cleanPhone((string) ($raw['no_hp'] ?? ''));
        $matchedCatId = $this->matchCategoryId($bidangRaw, $categories);

        if ($nip === '' || mb_strlen($nip) < 5) {
          $errors[] = 'NIP wajib diisi (min. 5 karakter)';
        } elseif (mb_strlen($nip) > $maxIdLen) {
          $errors[] = "NIP melebihi batas maksimal {$maxIdLen} karakter";
        }
        if ($nama === '' || mb_strlen($nama) < 3) {
          $errors[] = 'Nama lengkap wajib diisi';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
          $errors[] = 'Email tidak valid / kosong';
        }
        if ($matchedCatId === null) {
          $errors[] = 'Pilih bidang penugasan';
        }

        if ($nip !== '' && isset($existingIds[$nip])) {
          $isDuplicate = true;
          $errors[] = 'NIP sudah terdaftar di sistem';
        } elseif ($nip !== '' && isset($seenIds[$nip])) {
          $isDuplicate = true;
          $errors[] = 'NIP ganda dalam berkas ini';
        }

        if ($email !== '' && isset($existingEmails[$email])) {
          $isDuplicate = true;
          $errors[] = 'Email sudah terdaftar di sistem';
        } elseif ($email !== '' && isset($seenEmails[$email])) {
          $isDuplicate = true;
          $errors[] = 'Email ganda dalam berkas ini';
        }

        if ($nip !== '') {
          $seenIds[$nip] = true;
        }
        if ($email !== '') {
          $seenEmails[$email] = true;
        }

        $status = $isDuplicate ? 'duplicate' : ($errors !== [] ? 'invalid' : 'valid');
        if ($status === 'valid') {
          $validCount++;
        } elseif ($status === 'duplicate') {
          $duplicateCount++;
        } else {
          $invalidCount++;
        }

        $rows[] = [
          '_uid' => 'row-' . ($index + 1) . '-' . substr(md5((string) $index . $nip . $nama), 0, 6),
          'selected' => $status === 'valid',
          'status' => $status,
          'errors' => $errors,
          'nip' => $nip,
          'nama_petugas' => $nama,
          'jabatan' => $jabatan,
          'id_kategori' => $matchedCatId ? (string) $matchedCatId : '',
          'bidang_raw' => $bidangRaw,
          'email' => $email,
          'no_hp' => $noHp,
        ];
      } else {
        $nim = $this->cleanIdentifier((string) ($raw['nim'] ?? ''));
        $nama = $this->formatPersonName((string) ($raw['nama_mhs'] ?? $raw['nama'] ?? ''));
        $jk = $this->normalizeGenderShort((string) ($raw['jenis_kelamin'] ?? ''));
        $angkatan = $this->normalizeAngkatan((string) ($raw['angkatan'] ?? ''), $nim);
        $semester = $this->normalizeSemester((string) ($raw['semester'] ?? ''));
        $kelas = $this->normalizeKelas((string) ($raw['kelas'] ?? ''));
        $email = mb_strtolower(trim((string) ($raw['email'] ?? '')));
        $noHp = $this->cleanPhone((string) ($raw['no_hp'] ?? ''));
        $alamat = trim((string) ($raw['alamat'] ?? ''));
        $statusMhs = $this->normalizeStudentStatus((string) ($raw['status_mhs'] ?? 'aktif'));

        if ($nim === '' || mb_strlen($nim) < 5) {
          $errors[] = 'NIM wajib diisi (min. 5 karakter)';
        } elseif (mb_strlen($nim) > $maxIdLen) {
          $errors[] = "NIM melebihi batas maksimal {$maxIdLen} karakter";
        }
        if ($nama === '' || mb_strlen($nama) < 3) {
          $errors[] = 'Nama mahasiswa wajib diisi';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
          $errors[] = 'Email tidak valid / kosong';
        }

        if ($nim !== '' && isset($existingIds[$nim])) {
          $isDuplicate = true;
          $errors[] = 'NIM sudah terdaftar di sistem';
        } elseif ($nim !== '' && isset($seenIds[$nim])) {
          $isDuplicate = true;
          $errors[] = 'NIM ganda dalam berkas ini';
        }

        if ($email !== '' && isset($existingEmails[$email])) {
          $isDuplicate = true;
          $errors[] = 'Email sudah terdaftar di sistem';
        } elseif ($email !== '' && isset($seenEmails[$email])) {
          $isDuplicate = true;
          $errors[] = 'Email ganda dalam berkas ini';
        }

        if ($nim !== '') {
          $seenIds[$nim] = true;
        }
        if ($email !== '') {
          $seenEmails[$email] = true;
        }

        $status = $isDuplicate ? 'duplicate' : ($errors !== [] ? 'invalid' : 'valid');
        if ($status === 'valid') {
          $validCount++;
        } elseif ($status === 'duplicate') {
          $duplicateCount++;
        } else {
          $invalidCount++;
        }

        $rows[] = [
          '_uid' => 'row-' . ($index + 1) . '-' . substr(md5((string) $index . $nim . $nama), 0, 6),
          'selected' => $status === 'valid',
          'status' => $status,
          'errors' => $errors,
          'nim' => $nim,
          'nama_mhs' => $nama,
          'jenis_kelamin' => $jk,
          'angkatan' => $angkatan,
          'semester' => (string) $semester,
          'kelas' => $kelas,
          'email' => $email,
          'no_hp' => $noHp,
          'alamat' => $alamat,
          'status_mhs' => $statusMhs,
        ];
      }
    }

    return [
      'summary' => [
        'total' => count($rows),
        'valid' => $validCount,
        'duplicate' => $duplicateCount,
        'invalid' => $invalidCount,
      ],
      'rows' => $rows,
    ];
  }

    // =========================================================================
    // 4. SIMPAN MASSAL (BULK INSERT PER 100 BARIS + AUDIT LOG)
    // =========================================================================

  /**
   * @param  array<int, array<string, mixed>>  $rows
   * @return array{inserted: int, skipped: int, skipped_details: array<int, string>}
   */
  public function commitImport(
    string $target,
    array $rows,
    string $passwordMode,
    ?string $customPassword,
    SuperAdmin $actor
  ): array {
    if (!in_array($target, ['petugas', 'mahasiswa'], true)) {
      throw new RuntimeException('Target impor tidak valid.');
    }

    if ($rows === []) {
      throw new RuntimeException('Tidak ada baris terpilih untuk disimpan.');
    }

    if ($passwordMode === 'custom' && mb_strlen(trim((string) $customPassword)) < 6) {
      throw new RuntimeException('Kata sandi seragam minimal 6 karakter.');
    }

    $inserted = 0;
    $skipped = 0;
    $skippedDetails = [];

    $customHash = $passwordMode === 'custom'
      ? Hash::make(trim((string) $customPassword))
      : null;

    DB::transaction(function () use (
      $target,
      $rows,
      $passwordMode,
      $customHash,
      &$inserted,
      &$skipped,
      &$skippedDetails
    ): void {
      $batch = [];

      if ($target === 'petugas') {
        $existingNips = DB::table('petugas')
          ->pluck('nip')
          ->map(fn($v) => $this->cleanIdentifier((string) $v))
          ->flip()
          ->all();
        $existingEmails = DB::table('petugas')
          ->pluck('email')
          ->map(fn($v) => mb_strtolower(trim((string) $v)))
          ->flip()
          ->all();
        $validCats = DB::table('kategori_pengaduan')
          ->when(Schema::hasColumn('kategori_pengaduan', 'deleted_at'), fn($q) => $q->whereNull('deleted_at'))
          ->pluck('id_kategori')
          ->map(fn($id) => (int) $id)
          ->flip()
          ->all();

        $verifiedVal = $this->resolveVerifiedEmailValue('petugas');
        $hasIsActive = Schema::hasColumn('petugas', 'is_active');
        $maxNipLen = $this->getColumnMaxLength('petugas', 'nip', 30);

        foreach ($rows as $i => $row) {
          $line = $i + 1;
          $nip = $this->cleanIdentifier((string) ($row['nip'] ?? ''));
          $nama = $this->formatPersonName((string) ($row['nama_petugas'] ?? ''));
          $jabatan = trim((string) ($row['jabatan'] ?? '')) ?: 'Staf Bidang';
          $kategoriId = (int) ($row['id_kategori'] ?? 0);
          $email = mb_strtolower(trim((string) ($row['email'] ?? '')));
          $noHp = $this->cleanPhone((string) ($row['no_hp'] ?? ''));

          if (
            $nip === ''
            || mb_strlen($nip) < 5
            || mb_strlen($nip) > $maxNipLen
            || $nama === ''
            || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || !isset($validCats[$kategoriId])
          ) {
            $skipped++;
            $skippedDetails[] = "Baris #{$line} ({$nama}): data wajib tidak valid atau melebihi batas kolom.";
            continue;
          }

          if (isset($existingNips[$nip]) || isset($existingEmails[$email])) {
            $skipped++;
            $skippedDetails[] = "Baris #{$line} ({$nama}): NIP atau email sudah terdaftar.";
            continue;
          }

          $plainPw = $passwordMode === 'identifier'
            ? (mb_strlen($nip) >= 6 ? $nip : str_pad($nip, 6, '0'))
            : '';

          $payload = [
            'nip' => $this->truncateToColumn('petugas', 'nip', $nip, 30),
            'nama_petugas' => $this->truncateToColumn('petugas', 'nama_petugas', $nama, 120),
            'jabatan' => $this->truncateToColumn('petugas', 'jabatan', $jabatan, 100),
            'id_kategori' => $kategoriId,
            'no_hp' => $this->truncateToColumn('petugas', 'no_hp', $noHp, 25),
            'email' => $this->truncateToColumn('petugas', 'email', $email, 150),
            'password' => $customHash ?? Hash::make($plainPw),
            'verifikasi_email' => $verifiedVal,
          ];

          if ($hasIsActive) {
            $payload['is_active'] = true;
          }

          $batch[] = $payload;
          $existingNips[$nip] = true;
          $existingEmails[$email] = true;
          $inserted++;
        }

        foreach (array_chunk($batch, 100) as $chunk) {
          DB::table('petugas')->insert($chunk);
        }
      } else {
        $existingNims = DB::table('mahasiswa')
          ->pluck('nim')
          ->map(fn($v) => $this->cleanIdentifier((string) $v))
          ->flip()
          ->all();
        $existingEmails = DB::table('mahasiswa')
          ->pluck('email')
          ->map(fn($v) => mb_strtolower(trim((string) $v)))
          ->flip()
          ->all();

        $verifiedVal = $this->resolveVerifiedEmailValue('mahasiswa');
        $hasIsActive = Schema::hasColumn('mahasiswa', 'is_active');
        $otpNullable = $this->isColumnNullable('mahasiswa', 'kode_otp');
        $maxNimLen = $this->getColumnMaxLength('mahasiswa', 'nim', 30);

        foreach ($rows as $i => $row) {
          $line = $i + 1;
          $nim = $this->cleanIdentifier((string) ($row['nim'] ?? ''));
          $nama = $this->formatPersonName((string) ($row['nama_mhs'] ?? ''));
          $email = mb_strtolower(trim((string) ($row['email'] ?? '')));

          if (
            $nim === ''
            || mb_strlen($nim) < 5
            || mb_strlen($nim) > $maxNimLen
            || $nama === ''
            || !filter_var($email, FILTER_VALIDATE_EMAIL)
          ) {
            $skipped++;
            $skippedDetails[] = "Baris #{$line} ({$nama}): NIM, nama, atau email tidak valid.";
            continue;
          }

          if (isset($existingNims[$nim]) || isset($existingEmails[$email])) {
            $skipped++;
            $skippedDetails[] = "Baris #{$line} ({$nama}): NIM atau email sudah terdaftar.";
            continue;
          }

          $plainPw = $passwordMode === 'identifier'
            ? (mb_strlen($nim) >= 6 ? $nim : str_pad($nim, 6, '0'))
            : '';

          $kelas = $this->normalizeKelas((string) ($row['kelas'] ?? ''));
          $noHp = $this->cleanPhone((string) ($row['no_hp'] ?? ''));
          $alamat = trim((string) ($row['alamat'] ?? '')) ?: '-';

          $payload = [
            'nim' => $this->truncateToColumn('mahasiswa', 'nim', $nim, 30),
            'nama_mhs' => $this->truncateToColumn('mahasiswa', 'nama_mhs', $nama, 120),
            'jenis_kelamin' => $this->resolveGenderColumnValue((string) ($row['jenis_kelamin'] ?? 'L')),
            'angkatan' => $this->normalizeAngkatan((string) ($row['angkatan'] ?? ''), $nim),
            'semester' => $this->normalizeSemester((string) ($row['semester'] ?? '1')),
            'kelas' => $this->truncateToColumn('mahasiswa', 'kelas', $kelas, 30),
            'no_hp' => $this->truncateToColumn('mahasiswa', 'no_hp', $noHp, 25),
            'alamat' => $this->truncateToColumn('mahasiswa', 'alamat', $alamat, 255),
            'status_mhs' => $this->normalizeStudentStatus((string) ($row['status_mhs'] ?? 'aktif')),
            'email' => $this->truncateToColumn('mahasiswa', 'email', $email, 150),
            'password' => $customHash ?? Hash::make($plainPw),
            'verifikasi_email' => $verifiedVal,
            'kode_otp' => $otpNullable ? null : '',
          ];

          if ($hasIsActive) {
            $payload['is_active'] = true;
          }

          $batch[] = $payload;
          $existingNims[$nim] = true;
          $existingEmails[$email] = true;
          $inserted++;
        }

        foreach (array_chunk($batch, 100) as $chunk) {
          DB::table('mahasiswa')->insert($chunk);
        }
      }
    });

    if ($inserted > 0) {
      $action = $target === 'petugas' ? 'petugas.import' : 'mahasiswa.import';
      $label = $target === 'petugas' ? 'petugas' : 'mahasiswa';

      $this->audit->record($actor, $action, $target, null, [
        'inserted' => $inserted,
        'skipped' => $skipped,
        'password_mode' => $passwordMode,
        'note' => "Impor massal {$inserted} akun {$label}" . ($skipped > 0 ? " ({$skipped} dilewati)" : ''),
      ]);
    }

    return [
      'inserted' => $inserted,
      'skipped' => $skipped,
      'skipped_details' => array_slice($skippedDetails, 0, 10),
    ];
  }

    // =========================================================================
    // 5. GENERATOR TEMPLATE EXCEL RESMI (.xlsx)
    // =========================================================================

  /**
   * @return array{filename: string, content: string}
   */
  public function generateExcelTemplate(string $target): array
  {
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();

    if ($target === 'petugas') {
      $sheet->setTitle('Template Petugas');
      $headers = ['NIP', 'Nama Petugas', 'Jabatan', 'Bidang', 'Email', 'No HP'];
      $sampleCat = (string) (DB::table('kategori_pengaduan')
        ->when(Schema::hasColumn('kategori_pengaduan', 'deleted_at'), fn($q) => $q->whereNull('deleted_at'))
        ->value('nama_kategori') ?? 'Akademik');
      $samples = [
        ['198804122015031001', 'Budi Santoso, S.Kom.', 'Staf Layanan Akademik', $sampleCat, 'budi.santoso@uinsu.ac.id', '081260001234'],
        ['199007192018032002', 'Siti Rahmah, M.Kom.', 'Koordinator Bidang', $sampleCat, 'siti.rahmah@uinsu.ac.id', '081370005678'],
      ];
      $widths = ['A' => 24, 'B' => 28, 'C' => 26, 'D' => 22, 'E' => 28, 'F' => 18];
      $filename = 'Template-Import-Petugas-SILAPMA.xlsx';
    } else {
      $sheet->setTitle('Template Mahasiswa');
      $headers = ['NIM', 'Nama Mahasiswa', 'Jenis Kelamin', 'Angkatan', 'Semester', 'Kelas', 'Email', 'No HP', 'Alamat', 'Status'];
      $samples = [
        ['0702242001', 'Ahmad Rizki Pratama', 'L', '2024', '5', 'SI-1', 'ahmad.rizki@uinsu.ac.id', '081261112233', 'Medan Tuntungan', 'aktif'],
        ['0702242002', 'Nadia Putri Siregar', 'P', '2024', '5', 'SI-2', 'nadia.putri@uinsu.ac.id', '081362223344', 'Medan Johor', 'aktif'],
      ];
      $widths = ['A' => 18, 'B' => 28, 'C' => 15, 'D' => 12, 'E' => 11, 'F' => 10, 'G' => 28, 'H' => 17, 'I' => 24, 'J' => 12];
      $filename = 'Template-Import-Mahasiswa-SILAPMA.xlsx';
    }

    $colLetters = array_keys($widths);
    foreach ($headers as $idx => $label) {
      $col = $colLetters[$idx];
      $sheet->setCellValue("{$col}1", $label);
      $sheet->getColumnDimension($col)->setWidth($widths[$col]);
    }

    $lastCol = end($colLetters);
    $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
      'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
      'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1A6B3C']],
      'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
    ]);
    $sheet->getRowDimension(1)->setRowHeight(26);

    foreach ($samples as $rIdx => $rowValues) {
      $rowNum = $rIdx + 2;
      foreach ($rowValues as $cIdx => $val) {
        $col = $colLetters[$cIdx];
        $sheet->setCellValueExplicit("{$col}{$rowNum}", (string) $val, DataType::TYPE_STRING);
      }
      $sheet->getStyle("A{$rowNum}:{$lastCol}{$rowNum}")->applyFromArray([
        'borders' => [
          'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'DCE7E0']],
        ],
        'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
      ]);
      $sheet->getRowDimension($rowNum)->setRowHeight(22);
    }

    $sheet->freezePane('A2');

    $tmpFile = tempnam(sys_get_temp_dir(), 'silapma_tpl_');
    if ($tmpFile === false) {
      throw new RuntimeException('Gagal membuat berkas sementara untuk template Excel.');
    }

    try {
      $writer = new Xlsx($spreadsheet);
      $writer->save($tmpFile);
      $binary = (string) file_get_contents($tmpFile);
    } finally {
      @unlink($tmpFile);
      $spreadsheet->disconnectWorksheets();
    }

    return [
      'filename' => $filename,
      'content' => $binary,
    ];
  }

    // =========================================================================
    // HELPER INTERNAL
    // =========================================================================

  /**
   * @param  callable(): array<int, array<string, mixed>>  $callback
   * @return array<int, array<string, mixed>>
   */
  private function rememberExtraction(string $cacheKey, callable $callback): array
  {
    $cached = Cache::get($cacheKey);
    if (is_array($cached) && $cached !== []) {
      return $cached;
    }

    $result = $callback();
    if ($result !== []) {
      Cache::put($cacheKey, $result, now()->addMinutes(self::EXTRACT_CACHE_MINUTES));
    }

    return $result;
  }

  private function compactTextForAi(string $text, int $maxChars): string
  {
    $lines = preg_split('/\R/u', $text) ?: [];
    $kept = [];
    foreach ($lines as $line) {
      $clean = trim(preg_replace('/[ \t]+/u', ' ', $line) ?? $line);
      if ($clean !== '') {
        $kept[] = $clean;
      }
    }

    return mb_substr(implode("\n", $kept), 0, $maxChars);
  }

  /**
   * @return array<int, array{id: int, nama: string}>
   */
  private function getActiveCategories(): array
  {
    $q = DB::table('kategori_pengaduan')->orderBy('nama_kategori');
    if (Schema::hasColumn('kategori_pengaduan', 'deleted_at')) {
      $q->whereNull('deleted_at');
    }
    if (Schema::hasColumn('kategori_pengaduan', 'is_active')) {
      $q->where('is_active', true);
    }

    return $q->get()->map(static fn(object $c): array => [
      'id' => (int) $c->id_kategori,
      'nama' => (string) $c->nama_kategori,
    ])->values()->all();
  }

  /**
   * Memetakan nama bidang dari berkas ke ID bidang resmi.
   * Menyamakan variasi "&", "/", "+", singkatan "sarpras", dan awalan "Bidang/Bagian"
   * (misal "Sarana & Prasarana" -> "Sarana dan Prasarana").
   *
   * @param  array<int, array{id: int, nama: string}>  $categories
   */
  private function matchCategoryId(string $rawName, array $categories): ?int
  {
    $needle = $this->normalizeCategoryText($rawName);
    if ($needle === '') {
      return null;
    }

    $needleCore = $this->stripCategoryConnectors($needle);

    foreach ($categories as $cat) {
      if ($this->normalizeCategoryText($cat['nama']) === $needle) {
        return $cat['id'];
      }
    }

    if ($needleCore !== '') {
      foreach ($categories as $cat) {
        if ($this->stripCategoryConnectors($this->normalizeCategoryText($cat['nama'])) === $needleCore) {
          return $cat['id'];
        }
      }
    }

    foreach ($categories as $cat) {
      $hay = $this->normalizeCategoryText($cat['nama']);
      $hayCore = $this->stripCategoryConnectors($hay);

      if (
        str_contains($hay, $needle)
        || str_contains($needle, $hay)
        || ($needleCore !== '' && $hayCore !== '' && (str_contains($hayCore, $needleCore) || str_contains($needleCore, $hayCore)))
      ) {
        return $cat['id'];
      }
    }

    return null;
  }

  /**
   * Mengubah nama menjadi Title Case (huruf awal setiap kata kapital),
   * tetap rapi untuk gelar akademik (S.Kom., M.Kom., Dr.) dan apostrof nama Indonesia.
   */
  private function formatPersonName(string $raw): string
  {
    $clean = trim(preg_replace('/\s+/u', ' ', $raw) ?? $raw);
    if ($clean === '') {
      return '';
    }

    $clean = preg_replace('/\s+,/u', ',', $clean) ?? $clean;
    $titled = mb_convert_case($clean, MB_CASE_TITLE, 'UTF-8');

    $titled = preg_replace_callback(
      "/(\p{L})['’](\p{L}+)/u",
      static fn(array $m): string => $m[1] . "'" . mb_strtolower($m[2], 'UTF-8'),
      $titled
    ) ?? $titled;

    return $titled;
  }

  private function normalizeCategoryText(string $raw): string
  {
    $clean = mb_strtolower(trim($raw), 'UTF-8');
    if ($clean === '') {
      return '';
    }

    $clean = preg_replace('/^(?:bidang|bagian|divisi|unit)\s+/u', '', $clean) ?? $clean;
    $clean = preg_replace('/\s*(?:&amp;|&|\/|\+)\s*/u', ' dan ', $clean) ?? $clean;
    $clean = preg_replace('/\bsarpras\b/u', 'sarana dan prasarana', $clean) ?? $clean;
    $clean = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $clean) ?? $clean;

    return trim(preg_replace('/\s+/u', ' ', $clean) ?? $clean);
  }

  private function stripCategoryConnectors(string $normalized): string
  {
    $stripped = preg_replace('/\b(?:dan|atau|serta)\b/u', ' ', $normalized) ?? $normalized;

    return trim(preg_replace('/\s+/u', ' ', $stripped) ?? $stripped);
  }

  /**
   * @param  array<int, string>  $dataUris
   * @return array<int, array{mime_type: string, data: string}>
   */
  private function normalizeClientImages(array $dataUris): array
  {
    $parts = [];
    foreach (array_slice($dataUris, 0, self::MAX_OCR_IMAGES) as $uri) {
      if (!is_string($uri)) {
        continue;
      }
      if (preg_match('/^data:(image\/(?:jpeg|jpg|png|webp));base64,(.+)$/i', trim($uri), $m)) {
        $mime = strtolower($m[1]) === 'image/jpg' ? 'image/jpeg' : strtolower($m[1]);
        $b64 = trim($m[2]);
        if ($b64 !== '') {
          $parts[] = ['mime_type' => $mime, 'data' => $b64];
        }
      }
    }

    return $parts;
  }

  /**
   * @return array{mime_type: string, data: string}|null
   */
  private function fileToCompressedInlineImage(string $path): ?array
  {
    $binary = @file_get_contents($path);
    if (!is_string($binary) || $binary === '') {
      return null;
    }

    return $this->binaryToCompressedInlineImage($binary);
  }

  /**
   * Memperkecil gambar scan ke maks 1280px JPEG q74 agar OCR cepat namun teks tetap tajam.
   *
   * @return array{mime_type: string, data: string}|null
   */
  private function binaryToCompressedInlineImage(string $binary): ?array
  {
    if (extension_loaded('gd')) {
      $src = @imagecreatefromstring($binary);
      if ($src !== false) {
        $origW = imagesx($src);
        $origH = imagesy($src);
        $maxSide = 1280;

        if ($origW > 0 && $origH > 0) {
          $scale = min($maxSide / $origW, $maxSide / $origH, 1.0);
          $w = max(1, (int) round($origW * $scale));
          $h = max(1, (int) round($origH * $scale));

          $dst = imagecreatetruecolor($w, $h);
          if ($dst !== false) {
            $white = imagecolorallocate($dst, 255, 255, 255);
            imagefill($dst, 0, 0, $white);
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $w, $h, $origW, $origH);

            ob_start();
            imagejpeg($dst, null, 74);
            $jpegBin = (string) ob_get_clean();
            unset($src, $dst);

            if ($jpegBin !== '') {
              return [
                'mime_type' => 'image/jpeg',
                'data' => base64_encode($jpegBin),
              ];
            }
          } else {
            unset($src);
          }
        } else {
          unset($src);
        }
      }
    }

    return [
      'mime_type' => 'image/jpeg',
      'data' => base64_encode($binary),
    ];
  }

  private function normalizeHeaderLabel(string $raw): string
  {
    $clean = mb_strtolower(trim($raw));
    $clean = preg_replace('/[^a-z0-9\s]+/u', ' ', $clean) ?? $clean;

    return trim(preg_replace('/\s+/u', ' ', $clean) ?? $clean);
  }

  /**
   * Menghapus tanda strip, spasi, titik, dan simbol pemisah dari NIM/NIP
   * (misal "0702-2382-15" -> "0702238215").
   */
  private function cleanIdentifier(string $raw): string
  {
    return preg_replace('/[^a-zA-Z0-9]/', '', trim($raw)) ?? '';
  }

  /**
   * Menyeragamkan nomor HP Indonesia (misal "+62812..." -> "0812...") agar aman terhadap panjang kolom DB.
   */
  private function cleanPhone(string $raw): string
  {
    $digits = preg_replace('/\D+/', '', trim($raw)) ?? '';
    if ($digits === '') {
      return '';
    }

    if (str_starts_with($digits, '628')) {
      $digits = '0' . substr($digits, 2);
    }

    return $digits;
  }

  /**
   * Menyeragamkan format kelas (misal "si-3", "SI 5" -> "SI-3", "SI-5").
   */
  private function normalizeKelas(string $raw): string
  {
    $clean = trim(preg_replace('/\s+/u', ' ', $raw) ?? $raw);
    if ($clean === '' || $clean === '-') {
      return '-';
    }

    $upper = mb_strtoupper($clean, 'UTF-8');

    return preg_replace('/^([A-Z]{1,5})\s*[-]?\s*(\d+[A-Z]?)$/u', '$1-$2', $upper) ?? $upper;
  }

  private function normalizeGenderShort(string $raw): string
  {
    $low = mb_strtolower(trim($raw));
    if ($low === '' || str_starts_with($low, 'l') || str_contains($low, 'pria') || str_contains($low, 'male')) {
      return 'L';
    }
    if (str_starts_with($low, 'p') || str_contains($low, 'wanita') || str_contains($low, 'female')) {
      return 'P';
    }

    return 'L';
  }

  private function normalizeAngkatan(string $raw, string $nim): string
  {
    if (preg_match('/\b(20\d{2})\b/', $raw, $m)) {
      return $m[1];
    }
    if (preg_match('/^070\d(\d{2})\d+$/', $nim, $m)) {
      return '20' . $m[1];
    }

    return date('Y');
  }

  private function normalizeSemester(string $raw): int
  {
    if (preg_match('/\d+/', $raw, $m)) {
      $num = (int) $m[0];
      if ($num >= 1 && $num <= 14) {
        return $num;
      }
    }

    return 1;
  }

  private function normalizeStudentStatus(string $raw): string
  {
    $low = mb_strtolower(trim($raw));
    if (str_contains($low, 'cuti')) {
      return 'cuti';
    }
    if (str_contains($low, 'lulus')) {
      return 'lulus';
    }
    if ($low === 'do' || str_contains($low, 'drop') || str_contains($low, 'keluar')) {
      return 'do';
    }

    return 'aktif';
  }

  private function getColumnMeta(string $table, string $column): ?object
  {
    if (!isset($this->columnMetaCache[$table])) {
      $cols = DB::select("SHOW COLUMNS FROM `{$table}`");
      $map = [];
      foreach ($cols as $c) {
        $map[(string) $c->Field] = $c;
      }
      $this->columnMetaCache[$table] = $map;
    }

    return $this->columnMetaCache[$table][$column] ?? null;
  }

  private function getColumnMaxLength(string $table, string $column, int $fallback = 255): int
  {
    $col = $this->getColumnMeta($table, $column);
    if (!$col) {
      return $fallback;
    }

    $type = strtolower((string) ($col->Type ?? ''));
    if (preg_match('/(?:var)?char\((\d+)\)/', $type, $m)) {
      return max(1, (int) $m[1]);
    }

    return $fallback;
  }

  private function truncateToColumn(string $table, string $column, string $value, int $fallback = 255): string
  {
    $max = $this->getColumnMaxLength($table, $column, $fallback);

    return mb_substr($value, 0, $max);
  }

  private function isColumnNullable(string $table, string $column): bool
  {
    $col = $this->getColumnMeta($table, $column);

    return $col ? strtoupper((string) ($col->Null ?? 'YES')) === 'YES' : true;
  }

  private function resolveGenderColumnValue(string $short): string
  {
    $isFemale = strtoupper(trim($short)) === 'P';
    $col = $this->getColumnMeta('mahasiswa', 'jenis_kelamin');
    $type = (string) ($col->Type ?? '');

    if (str_contains(strtolower($type), 'enum(') && preg_match_all("/'([^']+)'/", $type, $m) && !empty($m[1])) {
      foreach ($m[1] as $opt) {
        $low = mb_strtolower($opt);
        if (!$isFemale && (str_starts_with($low, 'l') || str_contains($low, 'pria'))) {
          return $opt;
        }
        if ($isFemale && (str_starts_with($low, 'p') || str_contains($low, 'wanita'))) {
          return $opt;
        }
      }

      return $m[1][0];
    }

    return $isFemale ? 'P' : 'L';
  }

  private function resolveVerifiedEmailValue(string $table): mixed
  {
    $col = $this->getColumnMeta($table, 'verifikasi_email');
    if (!$col) {
      return 1;
    }

    $type = strtolower(trim((string) ($col->Type ?? '')));

    if ($type === 'date') {
      return now()->toDateString();
    }

    if (str_contains($type, 'timestamp') || str_contains($type, 'datetime')) {
      return now()->toDateTimeString();
    }

    if (str_contains($type, 'enum(') && preg_match_all("/'([^']+)'/", (string) $col->Type, $m) && !empty($m[1])) {
      foreach ($m[1] as $opt) {
        $low = strtolower($opt);
        if (in_array($low, ['sudah', 'terverifikasi', 'verified', 'ya', 'yes', 'aktif', '1'], true)) {
          return $opt;
        }
      }

      return end($m[1]);
    }

    return 1;
  }
}
