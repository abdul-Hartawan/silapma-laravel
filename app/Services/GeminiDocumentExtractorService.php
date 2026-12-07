<?php

namespace App\Services;

use App\Models\AiKnowledgeBase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Smalot\PdfParser\Config as PdfParserConfig;
use Smalot\PdfParser\Parser as PdfParser;
use Throwable;

class GeminiDocumentExtractorService
{
  private const MAX_BYTES = 8388608; // 8 MB
  private const MAX_TEXT_CHARS = 45000;
  private const INLINE_IMAGE_THRESHOLD_BYTES = 900000; // ~900 KB

  public function __construct(
    private readonly AiResponseFormatter $formatter
  ) {}

  public function isConfigured(): bool
  {
    return (bool) config('services.gemini.enabled', false)
      && filled(config('services.gemini.api_key'))
      && count($this->configuredModels()) > 0;
  }

  /**
   * Mengurutkan model tercepat (flash-lite -> flash-latest -> flash -> lainnya).
   *
   * @return array<int, string>
   */
  public function configuredModels(): array
  {
    $models = config('services.gemini.models', []);
    if (!is_array($models)) {
      return [];
    }

    $clean = array_values(array_unique(array_filter(array_map('trim', $models))));

    usort($clean, static function (string $a, string $b): int {
      $rank = static function (string $m): int {
        $low = strtolower($m);
        if (str_contains($low, 'flash-lite')) {
          return 0;
        }
        if (str_contains($low, 'flash-latest')) {
          return 1;
        }
        if (str_contains($low, 'flash')) {
          return 2;
        }

        return 3;
      };

      return $rank($a) <=> $rank($b);
    });

    return $clean;
  }

  /**
   * @param  array<int, array{mime: string, data: string}>  $preRenderedPages
   */
  public function extractFromUploadedFile(
    UploadedFile $file,
    string $categoryName,
    ?string $sourceHint = null,
    ?string $focusNote = null,
    ?int $categoryId = null,
    array $preRenderedPages = [],
    ?string $externalExtractedText = null
  ): array {
    $sourcePath = $file->getPathname();
    if ($sourcePath === '') {
      $realPath = $file->getRealPath();
      $sourcePath = is_string($realPath) ? $realPath : '';
    }

    if ($sourcePath === '' || !is_readable($sourcePath)) {
      return $this->fail('Berkas tidak dapat dibaca oleh server. Silakan unggah ulang.');
    }

    $mimeType = $this->resolveAllowedMime($file->getMimeType(), $file->getClientOriginalExtension());
    if ($mimeType === null) {
      return $this->fail('Format berkas tidak didukung. Gunakan file PDF, JPG, atau PNG.');
    }

    return $this->extractFromPath(
      $sourcePath,
      $mimeType,
      $file->getClientOriginalName(),
      $categoryName,
      $sourceHint,
      $focusNote,
      $categoryId,
      $preRenderedPages,
      $externalExtractedText
    );
  }

  /**
   * @param  array<int, array{mime: string, data: string}>  $preRenderedPages
   */
  public function extractFromPath(
    string $absolutePath,
    string $mimeType,
    string $originalName,
    string $categoryName,
    ?string $sourceHint = null,
    ?string $focusNote = null,
    ?int $categoryId = null,
    array $preRenderedPages = [],
    ?string $externalExtractedText = null
  ): array {
    $startedAt = microtime(true);

    if (!is_file($absolutePath) || !is_readable($absolutePath)) {
      return $this->fail('Berkas dokumen tidak dapat dibaca dari penyimpanan sementara.');
    }

    $fileSize = (int) filesize($absolutePath);
    if ($fileSize <= 0) {
      return $this->fail('Berkas yang diunggah kosong.');
    }
    if ($fileSize > self::MAX_BYTES) {
      return $this->fail('Ukuran berkas melebihi batas maksimal 8 MB.');
    }

    // 1. Kumpulkan teks lokal terlebih dahulu (dari OCR/PDF.js browser atau smalot/pdfparser server)
    $availableText = $this->normalizeExternalText($externalExtractedText);
    $textFromClientOcr = $availableText !== null;

    if ($availableText === null && $mimeType === 'application/pdf') {
      $availableText = $this->extractPdfTextLocally($absolutePath);
    }

    // 2. Cek apakah Gemini siap atau sedang cooldown kuota harian seluruhnya
    $models = $this->configuredModels();
    $healthyModels = array_values(array_filter(
      $models,
      fn(string $model): bool => !$this->isInCooldown($model)
    ));

    $allDailyExhausted = !$this->isConfigured() || ($healthyModels === []
      && array_values(array_filter($models, fn(string $m): bool => !$this->isDailyQuotaExhausted($m))) === []
    );

    if ($allDailyExhausted) {
      if ($availableText !== null) {
        Log::info('Seluruh model Gemini sedang cooldown kuota harian, mengekstrak dokumen via Parser Lokal SILAPMA.', [
          'file_name' => $originalName,
          'source' => $textFromClientOcr ? 'client_ocr' : 'local_pdf_parser',
        ]);

        return $this->buildLocalExtractionFallback(
          $availableText,
          $originalName,
          $sourceHint,
          $categoryId,
          $categoryName,
          $startedAt,
          $textFromClientOcr ? 'local_ocr_fallback' : 'local_pdf_fallback'
        );
      }

      return $this->fail(
        'Kuota Gemini API sedang mencapai batas harian sementara. Mengalihkan ke OCR lokal browser...',
        true
      );
    }

    $modelsToTry = $healthyModels !== []
      ? array_slice($healthyModels, 0, 2)
      : array_slice(
        array_values(array_filter($models, fn(string $m): bool => !$this->isDailyQuotaExhausted($m))),
        0,
        1
      );

    // 3. Siapkan payload optimal
    $baseUrl = rtrim((string) config('services.gemini.base_url'), '/');
    $apiOrigin = $this->resolveApiOrigin($baseUrl);
    $apiKey = (string) config('services.gemini.api_key');

    $inlineMediaParts = [];
    $uploadedFileUri = null;
    $uploadedFileName = null;
    $uploadedFileMime = null;
    $extractionMode = 'pdf_text_fast';
    $timeout = 18;

    if ($availableText !== null) {
      $extractionMode = $textFromClientOcr ? 'ocr_text_fast' : 'pdf_text_fast';
      $timeout = 18;
    } elseif ($preRenderedPages !== []) {
      if (function_exists('set_time_limit')) {
        @set_time_limit(90);
      }
      $inlineMediaParts = $preRenderedPages;
      $extractionMode = 'multimodal_pages_fast';
      $timeout = 32;
    } elseif ($mimeType === 'application/pdf') {
      if (function_exists('set_time_limit')) {
        @set_time_limit(90);
      }
      $binary = file_get_contents($absolutePath);
      if ($binary === false) {
        return $this->fail('Gagal membaca isi berkas dokumen.');
      }

      $uploaded = $this->uploadToGeminiFilesApi($apiOrigin, $apiKey, $binary, $mimeType, $originalName);
      if ($uploaded !== null) {
        $uploadedFileUri = $uploaded['uri'];
        $uploadedFileName = $uploaded['name'];
        $uploadedFileMime = $mimeType;
        $extractionMode = 'multimodal_files_api';
      } else {
        $inlineMediaParts[] = [
          'mime' => $mimeType,
          'data' => base64_encode($binary),
        ];
        $extractionMode = 'multimodal_inline';
      }
      $timeout = 45;
    } else {
      if (function_exists('set_time_limit')) {
        @set_time_limit(75);
      }
      $binary = file_get_contents($absolutePath);
      if ($binary === false) {
        return $this->fail('Gagal membaca isi berkas gambar.');
      }

      $optimized = $this->optimizeImageForAi($binary, $mimeType);
      $sendBinary = $optimized['binary'];
      $sendMime = $optimized['mime'];

      if (strlen($sendBinary) <= self::INLINE_IMAGE_THRESHOLD_BYTES) {
        $inlineMediaParts[] = [
          'mime' => $sendMime,
          'data' => base64_encode($sendBinary),
        ];
        $extractionMode = 'multimodal_image_fast';
        $timeout = 28;
      } else {
        $uploaded = $this->uploadToGeminiFilesApi($apiOrigin, $apiKey, $sendBinary, $sendMime, $originalName);
        if ($uploaded !== null) {
          $uploadedFileUri = $uploaded['uri'];
          $uploadedFileName = $uploaded['name'];
          $uploadedFileMime = $sendMime;
          $extractionMode = 'multimodal_files_api';
        } else {
          $inlineMediaParts[] = [
            'mime' => $sendMime,
            'data' => base64_encode($sendBinary),
          ];
          $extractionMode = 'multimodal_inline';
        }
        $timeout = 40;
      }
    }

    if ($uploadedFileName !== null) {
      $fileToDelete = $uploadedFileName;
      app()->terminating(function () use ($apiOrigin, $apiKey, $fileToDelete): void {
        $this->deleteGeminiFileQuietly($apiOrigin, $apiKey, $fileToDelete);
      });
    }

    $systemInstruction = $this->buildSystemInstruction($categoryName);
    $userPrompt = $this->buildUserPrompt(
      $originalName,
      $categoryName,
      $sourceHint,
      $focusNote,
      $availableText
    );

    $lastFailureReason = 'Tidak ada model Gemini yang merespons.';

    foreach ($modelsToTry as $model) {
      $endpoint = "{$baseUrl}/{$model}:generateContent";
      $disableThinking = !$this->isNoThinkingConfig($model);

      try {
        $response = $this->sendGeminiRequest(
          $endpoint,
          $apiKey,
          $timeout,
          $systemInstruction,
          $userPrompt,
          $uploadedFileUri,
          $uploadedFileMime,
          $inlineMediaParts,
          $disableThinking
        );

        if (
          !$response->successful()
          && $response->status() === 400
          && $disableThinking
          && str_contains(strtolower($response->body()), 'thinking')
        ) {
          $this->rememberNoThinkingConfig($model);
          $response = $this->sendGeminiRequest(
            $endpoint,
            $apiKey,
            $timeout,
            $systemInstruction,
            $userPrompt,
            $uploadedFileUri,
            $uploadedFileMime,
            $inlineMediaParts,
            false
          );
        }

        if (!$response->successful()) {
          $status = $response->status();
          $errorMessage = (string) data_get($response->json(), 'error.message', $response->body());
          $lastFailureReason = "Model {$model} HTTP {$status}: {$errorMessage}";

          Log::warning('Ekstraksi dokumen Gemini gagal, mencoba model cadangan.', [
            'model' => $model,
            'mode' => $extractionMode,
            'http_status' => $status,
            'message' => mb_substr($errorMessage, 0, 240),
          ]);

          if ($status === 400 && str_contains(strtoupper($errorMessage), 'API_KEY_INVALID')) {
            break;
          }

          $this->applySmartCooldown($model, $status, $errorMessage);
          continue;
        }

        $rawText = $this->extractCandidateText($response->json());
        if ($rawText === '') {
          $lastFailureReason = "Model {$model} mengembalikan hasil kosong.";
          $this->markModelCooldown($model, 45);
          continue;
        }

        $durationSec = round(microtime(true) - $startedAt, 2);
        $parsed = $this->parseExtractionPayload(
          $rawText,
          $model,
          $extractionMode,
          $durationSec,
          $originalName,
          $sourceHint,
          $categoryId,
          $categoryName
        );

        if ($parsed['items'] === []) {
          $lastFailureReason = "Model {$model} tidak menemukan butir informasi valid pada dokumen.";
          Log::warning($lastFailureReason, ['model' => $model, 'mode' => $extractionMode]);
          continue;
        }

        Log::info('Ekstraksi dokumen basis pengetahuan berhasil via Gemini.', [
          'model' => $model,
          'mode' => $extractionMode,
          'duration_sec' => $durationSec,
          'items_count' => count($parsed['items']),
          'file_name' => $originalName,
        ]);

        return $parsed;
      } catch (Throwable $exception) {
        $lastFailureReason = "Model {$model} exception: {$exception->getMessage()}";
        Log::warning('Koneksi ekstraksi dokumen Gemini bermasalah, beralih ke cadangan.', [
          'model' => $model,
          'mode' => $extractionMode,
          'exception' => $exception->getMessage(),
        ]);
        $this->markModelCooldown($model, 45);
        continue;
      }
    }

    // 4. Fallback Otomatis bila seluruh model Gemini gagal (503/429/timeout)
    Log::warning('Seluruh model Gemini gagal mengekstrak dokumen, beralih ke jalur cadangan lokal.', [
      'models_tried' => $modelsToTry,
      'mode' => $extractionMode,
      'has_local_text' => $availableText !== null,
      'file_name' => $originalName,
      'last_failure' => mb_substr($lastFailureReason, 0, 240),
    ]);

    if ($availableText !== null) {
      return $this->buildLocalExtractionFallback(
        $availableText,
        $originalName,
        $sourceHint,
        $categoryId,
        $categoryName,
        $startedAt,
        $textFromClientOcr ? 'local_ocr_fallback' : 'local_pdf_fallback'
      );
    }

    return $this->fail(
      'Layanan Gemini AI sedang sibuk sementara. Menjalankan pembacaan OCR lokal di browser...',
      true
    );
  }

  private function buildLocalExtractionFallback(
    string $rawText,
    string $originalName,
    ?string $sourceHint,
    ?int $categoryId,
    string $categoryName,
    float $startedAt,
    string $mode
  ): array {
    $cleanedLines = $this->cleanDocumentNoiseLines($rawText);
    if ($cleanedLines === []) {
      return $this->fail('Teks terbaca pada dokumen terlalu sedikit untuk disusun menjadi basis pengetahuan.');
    }

    $fallbackSource = filled($sourceHint)
      ? trim((string) $sourceHint)
      : $this->detectSourceTitleFromLines($cleanedLines, $originalName);
    $finalSource = $this->cleanSourceTitle($fallbackSource);

    $sections = $this->splitLinesIntoThematicSections($cleanedLines, $finalSource, $categoryName);
    if ($sections === []) {
      return $this->fail('Tidak ditemukan uraian informasi yang memadai pada dokumen.');
    }

    $codePlan = $this->resolveNextCodePattern($categoryId, $categoryName);
    $allExistingCodes = $codePlan['existing_codes'];
    $prefix = $codePlan['prefix'];
    $separator = $codePlan['separator'];
    $padLength = $codePlan['pad_length'];
    $nextNumber = $codePlan['next_number'];
    $usedInBatch = [];

    $normalizedItems = [];
    foreach (array_slice($sections, 0, 8) as $sec) {
      $judul = mb_substr(trim($this->formatter->sanitize($sec['judul'])), 0, 150);
      $konten = mb_substr(trim($this->formatter->sanitize($sec['konten'])), 0, 5000);

      if (mb_strlen($judul) < 4) {
        $judul = mb_substr($finalSource . ' — Bagian ' . (count($normalizedItems) + 1), 0, 150);
      }
      if (mb_strlen($konten) < 10) {
        continue;
      }

      $assignedCode = $this->allocateNextUniqueCode(
        $prefix,
        $separator,
        $padLength,
        $nextNumber,
        $allExistingCodes,
        $usedInBatch
      );

      $normalizedItems[] = [
        'kode_butir' => $assignedCode,
        'judul' => $judul,
        'konten' => $konten,
        'sumber_pedoman' => $finalSource,
        'is_active' => true,
        'selected' => true,
      ];
    }

    if ($normalizedItems === []) {
      return $this->fail('Isi teks dokumen tidak mencukupi untuk membentuk butir pengetahuan.');
    }

    $durationSec = max(0.05, round(microtime(true) - $startedAt, 2));
    $modeLabel = $mode === 'local_ocr_fallback'
      ? 'OCR Lokal Browser + Parser SILAPMA'
      : 'Parser PDF Lokal SILAPMA (Mode Cadangan)';

    $summary = sprintf(
      'Dokumen "%s" berhasil diekstrak menjadi %d draf butir pengetahuan bidang %s menggunakan %s (silakan tinjau dan rapikan bila diperlukan).',
      $finalSource,
      count($normalizedItems),
      $categoryName,
      $mode === 'local_ocr_fallback' ? 'OCR lokal' : 'parser teks lokal'
    );

    return [
      'success' => true,
      'error' => null,
      'model_used' => $modeLabel,
      'extraction_mode' => $mode,
      'duration_sec' => $durationSec,
      'document_summary' => mb_substr($summary, 0, 350),
      'detected_source' => $finalSource,
      'items' => $normalizedItems,
    ];
  }

  /**
   * @return array<int, string>
   */
  private function cleanDocumentNoiseLines(string $rawText): array
  {
    $normalized = str_replace(["\r\n", "\r"], "\n", $rawText);
    $rawLines = explode("\n", $normalized);

    $noisePatterns = [
      '/^\[Halaman\s+\d+\]$/iu',
      '/^(?:Halaman|Hal\.?|Page)\s+\d+(?:\s*(?:dari|\/|of)\s*\d+)?$/iu',
      '/^\d{1,3}$/',
      '/^KEMENTERIAN\s+AGAMA/iu',
      '/^Telp\.?\s*\(?\d+/iu',
      '/^URL\s*:/iu',
      '/^www\.[a-z0-9.-]+/iu',
      '/^[-_=•·]{3,}$/u',
    ];

    $clean = [];
    $fallbackAll = [];
    foreach ($rawLines as $line) {
      $trimmed = preg_replace('/[ \t]+/u', ' ', trim($line)) ?? '';
      if ($trimmed === '') {
        continue;
      }
      $fallbackAll[] = $trimmed;

      $isNoise = false;
      foreach ($noisePatterns as $pat) {
        if (preg_match($pat, $trimmed) === 1) {
          $isNoise = true;
          break;
        }
      }

      if (!$isNoise) {
        $clean[] = $trimmed;
      }
    }

    return count($clean) >= 2 ? $clean : $fallbackAll;
  }

  /**
   * @param  array<int, string>  $lines
   */
  private function detectSourceTitleFromLines(array $lines, string $originalName): string
  {
    $fileBase = trim((string) pathinfo($originalName, PATHINFO_FILENAME));
    $fileBase = preg_replace('/[_-]+/', ' ', $fileBase) ?? $fileBase;

    foreach (array_slice($lines, 0, 8) as $line) {
      $len = mb_strlen($line);
      if ($len < 12 || $len > 110) {
        continue;
      }
      if (preg_match('/^(?:PEDOMAN|PANDUAN|SURAT\s+EDARAN|PENGUMUMAN|KEPUTUSAN|PERATURAN|KETENTUAN|SOP|JADWAL|TATA\s+TERTIB)/iu', $line)) {
        return $line;
      }
    }

    return $fileBase !== '' ? $fileBase : 'Dokumen Pedoman SILAPMA';
  }

  /**
   * @param  array<int, string>  $lines
   * @return array<int, array{judul: string, konten: string}>
   */
  private function splitLinesIntoThematicSections(array $lines, string $docTitle, string $categoryName): array
  {
    $fullText = implode("\n", $lines);
    $totalChars = mb_strlen($fullText);

    if ($totalChars <= 1400) {
      return [[
        'judul' => mb_substr($docTitle, 0, 140),
        'konten' => $this->formatLinesAsCleanContent($lines),
      ]];
    }

    $sections = [];
    $currentTitle = $docTitle;
    $currentBody = [];

    foreach ($lines as $line) {
      if ($this->looksLikeSectionHeading($line) && count($currentBody) >= 2) {
        $sections[] = [
          'judul' => $currentTitle,
          'body_lines' => $currentBody,
        ];
        $currentTitle = $this->cleanHeadingText($line);
        $currentBody = [];
      } else {
        $currentBody[] = $line;
      }
    }

    if ($currentBody !== []) {
      $sections[] = [
        'judul' => $currentTitle,
        'body_lines' => $currentBody,
      ];
    }

    if (count($sections) <= 1 && $totalChars > 2200) {
      $sections = $this->chunkFlatLinesBalanced($lines, $docTitle, 1300, 6);
    }

    $merged = [];
    foreach ($sections as $sec) {
      $content = $this->formatLinesAsCleanContent($sec['body_lines']);
      if (mb_strlen($content) < 80 && $merged !== []) {
        $lastIdx = count($merged) - 1;
        $merged[$lastIdx]['konten'] .= "\n\n" . $sec['judul'] . "\n" . $content;
        continue;
      }
      $merged[] = [
        'judul' => mb_substr($sec['judul'] ?: "Ketentuan {$categoryName}", 0, 140),
        'konten' => $content,
      ];
    }

    while (count($merged) > 8) {
      $last = array_pop($merged);
      $prevIdx = count($merged) - 1;
      $merged[$prevIdx]['konten'] = mb_substr(
        $merged[$prevIdx]['konten'] . "\n\n" . $last['judul'] . "\n" . $last['konten'],
        0,
        4800
      );
    }

    return $merged;
  }

  private function looksLikeSectionHeading(string $line): bool
  {
    $len = mb_strlen($line);
    if ($len < 6 || $len > 95) {
      return false;
    }
    if (str_ends_with($line, '.') && !preg_match('/^(?:BAB|PASAL|BAGIAN)\s+/iu', $line)) {
      return false;
    }
    if (preg_match('/^(?:BAB\s+[IVX0-9]+|PASAL\s+\d+|BUTIR\s+[A-Z0-9]+|[IVX]{1,4}\.\s+[A-Z]|[A-Z]\.\s+[A-Z]|\d{1,2}\.\s+[A-Z][^\n]{3,70})$/u', $line)) {
      return true;
    }
    if ($len >= 8 && $len <= 70 && $line === mb_strtoupper($line, 'UTF-8') && preg_match('/[A-Z]{4,}/', $line)) {
      return true;
    }

    return false;
  }

  private function cleanHeadingText(string $heading): string
  {
    $clean = preg_replace('/^(?:[IVX]{1,4}\.|[A-Z]\.|\d{1,2}\.)\s*/u', '', trim($heading)) ?? $heading;
    $clean = trim($clean, " \t\n\r\0\x0B:-");
    if ($clean === mb_strtoupper($clean, 'UTF-8') && mb_strlen($clean) > 10) {
      $clean = mb_convert_case(mb_strtolower($clean, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
    }

    return $clean !== '' ? $clean : trim($heading);
  }

  /**
   * @param  array<int, string>  $lines
   * @return array<int, array{judul: string, body_lines: array<int, string>}>
   */
  private function chunkFlatLinesBalanced(array $lines, string $docTitle, int $targetChars, int $maxChunks): array
  {
    $chunks = [];
    $buf = [];
    $len = 0;

    foreach ($lines as $line) {
      $buf[] = $line;
      $len += mb_strlen($line) + 1;
      if ($len >= $targetChars && count($chunks) < $maxChunks - 1) {
        $chunks[] = [
          'judul' => $this->deriveChunkTitle($buf, $docTitle, count($chunks) + 1),
          'body_lines' => $buf,
        ];
        $buf = [];
        $len = 0;
      }
    }

    if ($buf !== []) {
      $chunks[] = [
        'judul' => $this->deriveChunkTitle($buf, $docTitle, count($chunks) + 1),
        'body_lines' => $buf,
      ];
    }

    return $chunks;
  }

  /**
   * @param  array<int, string>  $buf
   */
  private function deriveChunkTitle(array $buf, string $docTitle, int $partNum): string
  {
    $first = trim((string) ($buf[0] ?? ''));
    if (mb_strlen($first) >= 8 && mb_strlen($first) <= 90) {
      return $this->cleanHeadingText($first);
    }

    return mb_substr("{$docTitle} (Bagian {$partNum})", 0, 140);
  }

  /**
   * @param  array<int, string>  $lines
   */
  private function formatLinesAsCleanContent(array $lines): string
  {
    $out = [];
    foreach ($lines as $line) {
      if (preg_match('/^([•·o*]|-|\d+\)|[a-z]\))\s+(.+)$/u', $line, $m)) {
        $out[] = '- ' . trim($m[2]);
      } else {
        $out[] = $line;
      }
    }

    return trim(implode("\n", $out));
  }

  private function normalizeExternalText(?string $raw): ?string
  {
    if (!filled($raw)) {
      return null;
    }

    $cleaned = $this->cleanExtractedPdfPageText((string) $raw);
    $alnum = preg_replace('/[^\p{L}\p{N}]/u', '', $cleaned) ?? '';
    if (mb_strlen($alnum) < 40) {
      return null;
    }

    if (mb_strlen($cleaned) > self::MAX_TEXT_CHARS) {
      $cleaned = mb_substr($cleaned, 0, self::MAX_TEXT_CHARS)
        . "\n\n[Catatan: sebagian teks lanjutan dipotong otomatis karena dokumen sangat panjang.]";
    }

    return $cleaned;
  }

  public function resolveAllowedMime(?string $detectedMime, ?string $extension = null): ?string
  {
    $mime = strtolower(trim((string) $detectedMime));
    $ext = strtolower(trim((string) $extension));

    if ($mime === 'application/pdf' || $ext === 'pdf') {
      return 'application/pdf';
    }
    if (in_array($mime, ['image/jpeg', 'image/jpg', 'image/pjpeg'], true) || in_array($ext, ['jpg', 'jpeg'], true)) {
      return 'image/jpeg';
    }
    if ($mime === 'image/png' || $ext === 'png') {
      return 'image/png';
    }

    return null;
  }

  /**
   * @return array{binary: string, mime: string}
   */
  private function optimizeImageForAi(string $binary, string $mimeType): array
  {
    $fallback = ['binary' => $binary, 'mime' => $mimeType];

    if (strlen($binary) <= 220000 || !extension_loaded('gd') || !function_exists('imagecreatefromstring')) {
      return $fallback;
    }

    try {
      $src = @imagecreatefromstring($binary);
      if ($src === false) {
        return $fallback;
      }

      $origW = imagesx($src);
      $origH = imagesy($src);
      if ($origW <= 0 || $origH <= 0) {
        imagedestroy($src);

        return $fallback;
      }

      $maxWidth = 1400;
      $target = $src;

      if ($origW > $maxWidth) {
        $newW = $maxWidth;
        $newH = max(1, (int) round(($origH / $origW) * $newW));
        $resized = imagecreatetruecolor($newW, $newH);
        if ($resized !== false) {
          $white = imagecolorallocate($resized, 255, 255, 255);
          imagefilledrectangle($resized, 0, 0, $newW, $newH, $white);
          imagecopyresampled($resized, $src, 0, 0, 0, 0, $newW, $newH, $origW, $origH);
          imagedestroy($src);
          $target = $resized;
        }
      }

      $outBinary = null;
      $outMime = $mimeType;

      if (function_exists('imagewebp')) {
        ob_start();
        $ok = @imagewebp($target, null, 72);
        $captured = ob_get_clean();
        if ($ok && is_string($captured) && $captured !== '') {
          $outBinary = $captured;
          $outMime = 'image/webp';
        }
      }

      if ($outBinary === null && function_exists('imagejpeg')) {
        ob_start();
        $ok = @imagejpeg($target, null, 75);
        $captured = ob_get_clean();
        if ($ok && is_string($captured) && $captured !== '') {
          $outBinary = $captured;
          $outMime = 'image/jpeg';
        }
      }

      imagedestroy($target);

      if ($outBinary !== null && strlen($outBinary) < strlen($binary)) {
        return ['binary' => $outBinary, 'mime' => $outMime];
      }

      return $fallback;
    } catch (Throwable) {
      return $fallback;
    }
  }

  /**
   * @return array{name: string, uri: string}|null
   */
  private function uploadToGeminiFilesApi(
    string $apiOrigin,
    string $apiKey,
    string $binary,
    string $mimeType,
    string $originalName
  ): ?array {
    try {
      $byteLength = strlen($binary);
      $displayName = mb_substr(trim($originalName), 0, 120);

      $initResponse = Http::withOptions([
        'force_ip_resolve' => 'v4',
        'version' => '1.1',
      ])
        ->withHeaders([
          'X-goog-api-key' => $apiKey,
          'X-Goog-Upload-Protocol' => 'resumable',
          'X-Goog-Upload-Command' => 'start',
          'X-Goog-Upload-Header-Content-Length' => (string) $byteLength,
          'X-Goog-Upload-Header-Content-Type' => $mimeType,
          'Content-Type' => 'application/json',
          'Expect' => '',
        ])
        ->connectTimeout(6)
        ->timeout(15)
        ->post("{$apiOrigin}/upload/v1beta/files", [
          'file' => [
            'display_name' => $displayName !== '' ? $displayName : 'dokumen-silapma',
          ],
        ]);

      if (!$initResponse->successful()) {
        return null;
      }

      $uploadUrl = (string) ($initResponse->header('X-Goog-Upload-URL') ?: $initResponse->header('x-goog-upload-url'));
      if ($uploadUrl === '') {
        return null;
      }

      $uploadResponse = Http::withOptions([
        'force_ip_resolve' => 'v4',
        'version' => '1.1',
      ])
        ->withHeaders([
          'X-Goog-Upload-Offset' => '0',
          'X-Goog-Upload-Command' => 'upload, finalize',
          'Expect' => '',
        ])
        ->connectTimeout(8)
        ->timeout(35)
        ->withBody($binary, $mimeType)
        ->post($uploadUrl);

      if (!$uploadResponse->successful()) {
        return null;
      }

      $fileData = $uploadResponse->json('file');
      if (!is_array($fileData)) {
        return null;
      }

      $fileName = (string) ($fileData['name'] ?? '');
      $fileUri = (string) ($fileData['uri'] ?? '');
      $state = strtoupper((string) ($fileData['state'] ?? 'ACTIVE'));

      if ($fileName === '' || $fileUri === '') {
        return null;
      }

      $polls = 0;
      while ($state === 'PROCESSING' && $polls < 8) {
        usleep(450000);
        $polls++;
        $statusRes = Http::withOptions(['force_ip_resolve' => 'v4', 'version' => '1.1'])
          ->withHeaders(['X-goog-api-key' => $apiKey])
          ->connectTimeout(6)
          ->timeout(12)
          ->get("{$apiOrigin}/v1beta/" . ltrim($fileName, '/'));

        if (!$statusRes->successful()) {
          break;
        }

        $state = strtoupper((string) $statusRes->json('state', 'ACTIVE'));
        if ($state === 'FAILED') {
          $this->deleteGeminiFileQuietly($apiOrigin, $apiKey, $fileName);

          return null;
        }
      }

      if ($state !== 'ACTIVE') {
        $this->deleteGeminiFileQuietly($apiOrigin, $apiKey, $fileName);

        return null;
      }

      return ['name' => $fileName, 'uri' => $fileUri];
    } catch (Throwable) {
      return null;
    }
  }

  private function deleteGeminiFileQuietly(string $apiOrigin, string $apiKey, string $fileName): void
  {
    try {
      Http::withOptions(['force_ip_resolve' => 'v4', 'version' => '1.1'])
        ->withHeaders(['X-goog-api-key' => $apiKey])
        ->connectTimeout(5)
        ->timeout(8)
        ->delete("{$apiOrigin}/v1beta/" . ltrim($fileName, '/'));
    } catch (Throwable) {
    }
  }

  private function resolveApiOrigin(string $baseUrl): string
  {
    $parsed = parse_url($baseUrl);
    $scheme = is_array($parsed) ? (string) ($parsed['scheme'] ?? 'https') : 'https';
    $host = is_array($parsed) ? (string) ($parsed['host'] ?? 'generativelanguage.googleapis.com') : 'generativelanguage.googleapis.com';
    $origin = "{$scheme}://{$host}";

    if (is_array($parsed) && isset($parsed['port'])) {
      $origin .= ':' . $parsed['port'];
    }

    return $origin;
  }

  private function extractPdfTextLocally(string $absolutePath): ?string
  {
    try {
      $config = new PdfParserConfig();
      $config->setRetainImageContent(false);

      $parser = new PdfParser([], $config);
      $pdf = $parser->parseFile($absolutePath);
      $pages = $pdf->getPages();
      $pageCount = max(1, count($pages));

      $chunks = [];
      $totalAlnumChars = 0;

      foreach ($pages as $index => $page) {
        $rawPageText = trim((string) $page->getText());
        if ($rawPageText === '') {
          continue;
        }

        $cleanedPage = $this->cleanExtractedPdfPageText($rawPageText);
        if ($cleanedPage === '') {
          continue;
        }

        $alnumOnly = preg_replace('/[^\p{L}\p{N}]/u', '', $cleanedPage) ?? '';
        $totalAlnumChars += mb_strlen($alnumOnly);
        $pageNumber = $index + 1;
        $chunks[] = "[Halaman {$pageNumber}]\n{$cleanedPage}";
      }

      if ($chunks === []) {
        return null;
      }

      $avgPerPage = $totalAlnumChars / $pageCount;
      if ($totalAlnumChars < 60) {
        return null;
      }
      if ($avgPerPage < 25 && $totalAlnumChars < 200) {
        return null;
      }

      $combined = trim(implode("\n\n", $chunks));
      if (mb_strlen($combined) > self::MAX_TEXT_CHARS) {
        $combined = mb_substr($combined, 0, self::MAX_TEXT_CHARS)
          . "\n\n[Catatan: sebagian teks lanjutan dipotong otomatis karena dokumen sangat panjang.]";
      }

      return $combined;
    } catch (Throwable $exception) {
      Log::info('Parser PDF lokal dilewati, beralih ke jalur Multimodal/OCR.', [
        'exception' => $exception->getMessage(),
      ]);

      return null;
    }
  }

  private function cleanExtractedPdfPageText(string $text): string
  {
    if (!mb_check_encoding($text, 'UTF-8')) {
      $converted = @iconv('UTF-8', 'UTF-8//IGNORE', $text);
      if (is_string($converted)) {
        $text = $converted;
      }
    }

    $normalized = str_replace(["\r\n", "\r"], "\n", $text);
    $lines = explode("\n", $normalized);
    $cleanLines = [];

    foreach ($lines as $line) {
      $trimmed = preg_replace('/[ \t]+/u', ' ', trim($line)) ?? '';
      if ($trimmed === '') {
        continue;
      }
      $cleanLines[] = $trimmed;
    }

    return implode("\n", $cleanLines);
  }

  /**
   * @param  array<int, array{mime: string, data: string}>  $inlineMediaParts
   */
  private function sendGeminiRequest(
    string $endpoint,
    string $apiKey,
    int $timeout,
    string $systemInstruction,
    string $userPrompt,
    ?string $uploadedFileUri,
    ?string $uploadedFileMime,
    array $inlineMediaParts,
    bool $disableThinking
  ) {
    $generationConfig = [
      'temperature' => 0.15,
      'topP' => 0.85,
      'maxOutputTokens' => 3072,
      'responseMimeType' => 'application/json',
      'responseSchema' => $this->responseSchema(),
    ];

    if ($disableThinking) {
      $generationConfig['thinkingConfig'] = [
        'thinkingBudget' => 0,
      ];
    }

    $parts = [];
    if ($uploadedFileUri !== null && $uploadedFileMime !== null) {
      $parts[] = [
        'file_data' => [
          'mime_type' => $uploadedFileMime,
          'file_uri' => $uploadedFileUri,
        ],
      ];
    } else {
      foreach ($inlineMediaParts as $media) {
        $parts[] = [
          'inline_data' => [
            'mime_type' => $media['mime'],
            'data' => $media['data'],
          ],
        ];
      }
    }

    $parts[] = ['text' => $userPrompt];

    return Http::withOptions([
      'force_ip_resolve' => 'v4',
      'version' => '1.1',
      'decode_content' => true,
    ])
      ->withHeaders([
        'Content-Type' => 'application/json',
        'Accept-Encoding' => 'gzip',
        'X-goog-api-key' => $apiKey,
        'Expect' => '',
      ])
      ->acceptJson()
      ->connectTimeout(5)
      ->timeout($timeout)
      ->post($endpoint, [
        'system_instruction' => [
          'parts' => [
            ['text' => $systemInstruction],
          ],
        ],
        'contents' => [
          [
            'role' => 'user',
            'parts' => $parts,
          ],
        ],
        'generationConfig' => $generationConfig,
      ]);
  }

  private function buildSystemInstruction(string $categoryName): string
  {
    return <<<PROMPT
Anda adalah Analis Dokumen Akademik SILAPMA Prodi Sistem Informasi, FST UINSU.

TUGAS:
Baca isi dokumen untuk bidang "{$categoryName}" dengan teliti, lalu susun menjadi draf Basis Pengetahuan yang padat, akurat, lengkap, dan siap dipakai oleh Asisten AI Mahasiswa.

ATURAN PENGELOMPOKAN & KUALITAS:
1. Jika dokumen singkat (1 topik/surat edaran), hasilkan tepat 1 butir utuh.
2. Jika dokumen panjang (panduan/banyak poin/banyak tabel), kelompokkan poin yang serumpun menjadi 3 sampai 8 butir tematik yang jelas dan terstruktur.
3. Pertahankan seluruh data penting secara akurat: kode mata kuliah, SKS, kuota kelas, syarat, jalur peminatan, tanggal, dan ketentuan. JANGAN mengarang fakta di luar dokumen.
4. Untuk daftar panjang, format rapi sebagai daftar poin "- " tanpa mengulang kop surat.
5. Gunakan Bahasa Indonesia lugas tanpa LaTeX, tanpa heading markdown (#, ##), dan tanpa code fence (```).
6. Field "detected_source": tulis nama dokumen/surat resmi singkat tanpa ekstensi file (maks. 100 karakter).
PROMPT;
  }

  private function buildUserPrompt(
    string $originalName,
    string $categoryName,
    ?string $sourceHint,
    ?string $focusNote,
    ?string $extractedText
  ): string {
    $lines = [
      "Ekstrak dokumen ini menjadi draf basis pengetahuan bidang {$categoryName}.",
      "Nama file: {$originalName}.",
    ];

    if (filled($sourceHint)) {
      $lines[] = 'Sumber pedoman: ' . trim((string) $sourceHint) . '.';
    }
    if (filled($focusNote)) {
      $lines[] = 'Fokus ekstraksi: ' . trim((string) $focusNote) . '.';
    }
    if ($extractedText !== null) {
      $lines[] = '';
      $lines[] = 'ISI TEKS DOKUMEN:';
      $lines[] = $extractedText;
      $lines[] = '';
    }

    $lines[] = 'Kembalikan HANYA JSON valid sesuai skema.';

    return implode("\n", $lines);
  }

  private function responseSchema(): array
  {
    return [
      'type' => 'OBJECT',
      'properties' => [
        'document_summary' => ['type' => 'STRING'],
        'detected_source' => ['type' => 'STRING'],
        'items' => [
          'type' => 'ARRAY',
          'items' => [
            'type' => 'OBJECT',
            'properties' => [
              'judul' => ['type' => 'STRING'],
              'konten' => ['type' => 'STRING'],
            ],
            'required' => ['judul', 'konten'],
          ],
        ],
      ],
      'required' => ['document_summary', 'detected_source', 'items'],
    ];
  }

  private function parseExtractionPayload(
    string $rawText,
    string $modelUsed,
    string $extractionMode,
    float $durationSec,
    string $originalName,
    ?string $sourceHint,
    ?int $categoryId,
    string $categoryName
  ): array {
    $decoded = $this->decodeJsonSafely($rawText);
    if (!is_array($decoded) || !is_array($decoded['items'] ?? null)) {
      return [
        'success' => false,
        'error' => 'Format hasil ekstraksi AI tidak valid.',
        'model_used' => $modelUsed,
        'extraction_mode' => $extractionMode,
        'duration_sec' => $durationSec,
        'document_summary' => '',
        'detected_source' => '',
        'items' => [],
      ];
    }

    $fallbackSource = filled($sourceHint)
      ? trim((string) $sourceHint)
      : trim((string) pathinfo($originalName, PATHINFO_FILENAME));
    $fallbackSource = $this->cleanSourceTitle($fallbackSource);

    $rawDetectedSource = trim((string) ($decoded['detected_source'] ?? ''));
    $detectedSource = $rawDetectedSource !== ''
      ? $this->cleanSourceTitle($rawDetectedSource)
      : $fallbackSource;

    $finalSource = filled($sourceHint) ? $fallbackSource : $detectedSource;
    $summary = mb_substr($this->formatter->sanitize((string) ($decoded['document_summary'] ?? '')), 0, 350);

    $codePlan = $this->resolveNextCodePattern($categoryId, $categoryName);
    $allExistingCodes = $codePlan['existing_codes'];
    $prefix = $codePlan['prefix'];
    $separator = $codePlan['separator'];
    $padLength = $codePlan['pad_length'];
    $nextNumber = $codePlan['next_number'];

    $usedInBatch = [];
    $normalizedItems = [];

    foreach (array_slice($decoded['items'], 0, 12) as $rawItem) {
      if (!is_array($rawItem)) {
        continue;
      }

      $judul = trim($this->formatter->sanitize((string) ($rawItem['judul'] ?? '')));
      $konten = trim($this->formatter->sanitize((string) ($rawItem['konten'] ?? '')));

      if (mb_strlen($judul) < 4 || mb_strlen($konten) < 10) {
        continue;
      }

      $assignedCode = $this->allocateNextUniqueCode(
        $prefix,
        $separator,
        $padLength,
        $nextNumber,
        $allExistingCodes,
        $usedInBatch
      );

      $normalizedItems[] = [
        'kode_butir' => $assignedCode,
        'judul' => mb_substr($judul, 0, 150),
        'konten' => mb_substr($konten, 0, 5000),
        'sumber_pedoman' => $finalSource,
        'is_active' => true,
        'selected' => true,
      ];
    }

    return [
      'success' => $normalizedItems !== [],
      'error' => $normalizedItems !== [] ? null : 'Tidak ada butir informasi yang berhasil diekstrak.',
      'model_used' => $modelUsed,
      'extraction_mode' => $extractionMode,
      'duration_sec' => $durationSec,
      'document_summary' => $summary,
      'detected_source' => $detectedSource,
      'items' => $normalizedItems,
    ];
  }

  private function cleanSourceTitle(string $value): string
  {
    $sanitized = trim($this->formatter->sanitize($value));
    $withoutExt = preg_replace('/\.(pdf|jpe?g|png)$/i', '', $sanitized) ?? $sanitized;

    return mb_substr(trim($withoutExt), 0, 120);
  }

  /**
   * @return array{
   *     prefix: string,
   *     separator: string,
   *     pad_length: int,
   *     next_number: int,
   *     existing_codes: array<string, true>
   * }
   */
  private function resolveNextCodePattern(?int $categoryId, string $categoryName): array
  {
    $allRows = AiKnowledgeBase::query()
      ->whereNotNull('kode_butir')
      ->get(['id_kategori', 'kode_butir']);

    $existingCodes = [];
    $usedPrefixes = [];
    $categoryCodes = [];
    $globalCodes = [];

    foreach ($allRows as $row) {
      $code = strtoupper(trim((string) $row->kode_butir));
      if ($code === '') {
        continue;
      }

      $existingCodes[$code] = true;

      if (preg_match('/^([A-Z]+)([-_.]?)(\d+)$/', $code, $m)) {
        $usedPrefixes[$m[1]] = true;
      }

      if ($categoryId !== null && $row->id_kategori !== null && (int) $row->id_kategori === $categoryId) {
        $categoryCodes[] = $code;
      } elseif ($row->id_kategori === null) {
        $globalCodes[] = $code;
      }
    }

    $matched = $this->analyzeCodeSeries($categoryCodes);

    if ($matched === null && $globalCodes !== []) {
      $categoryInitial = $this->extractFirstLetter($categoryName);
      $matchingGlobal = array_values(array_filter(
        $globalCodes,
        fn(string $code): bool => str_starts_with($code, $categoryInitial)
      ));
      $matched = $this->analyzeCodeSeries($matchingGlobal);
    }

    if ($matched !== null) {
      $globalMaxForPrefix = $this->highestNumberForPrefix(array_keys($existingCodes), $matched['prefix']);
      $nextNumber = max($matched['max_number'], $globalMaxForPrefix) + 1;

      return [
        'prefix' => $matched['prefix'],
        'separator' => $matched['separator'],
        'pad_length' => $matched['pad_length'],
        'next_number' => $nextNumber,
        'existing_codes' => $existingCodes,
      ];
    }

    $prefix = $this->deriveFreshPrefix($categoryName, $usedPrefixes);
    $globalMaxForPrefix = $this->highestNumberForPrefix(array_keys($existingCodes), $prefix);

    return [
      'prefix' => $prefix,
      'separator' => '',
      'pad_length' => 0,
      'next_number' => $globalMaxForPrefix + 1,
      'existing_codes' => $existingCodes,
    ];
  }

  /**
   * @param  array<int, string>  $codes
   * @return array{prefix: string, separator: string, pad_length: int, max_number: int}|null
   */
  private function analyzeCodeSeries(array $codes): ?array
  {
    $groups = [];

    foreach ($codes as $code) {
      if (!preg_match('/^([A-Z]+)([-_.]?)(\d+)$/', $code, $m)) {
        continue;
      }

      $prefix = $m[1];
      $separator = $m[2];
      $numStr = $m[3];
      $num = (int) $numStr;
      $padLen = (strlen($numStr) > 1 && str_starts_with($numStr, '0')) ? strlen($numStr) : 0;

      $key = $prefix . '-' . $separator;
      if (!isset($groups[$key])) {
        $groups[$key] = [
          'prefix' => $prefix,
          'separator' => $separator,
          'pad_length' => $padLen,
          'max_number' => $num,
          'count' => 1,
        ];
      } else {
        $groups[$key]['count']++;
        if ($num > $groups[$key]['max_number']) {
          $groups[$key]['max_number'] = $num;
        }
        if ($padLen > $groups[$key]['pad_length']) {
          $groups[$key]['pad_length'] = $padLen;
        }
      }
    }

    if ($groups === []) {
      return null;
    }

    usort($groups, static function (array $a, array $b): int {
      if ($b['count'] !== $a['count']) {
        return $b['count'] <=> $a['count'];
      }

      return $b['max_number'] <=> $a['max_number'];
    });

    $winner = $groups[0];

    return [
      'prefix' => $winner['prefix'],
      'separator' => $winner['separator'],
      'pad_length' => $winner['pad_length'],
      'max_number' => $winner['max_number'],
    ];
  }

  /**
   * @param  array<int, string>  $allCodes
   */
  private function highestNumberForPrefix(array $allCodes, string $prefix): int
  {
    $max = 0;
    $pattern = '/^' . preg_quote($prefix, '/') . '[-_.]?(\d+)$/';

    foreach ($allCodes as $code) {
      if (preg_match($pattern, $code, $m)) {
        $num = (int) $m[1];
        if ($num > $max) {
          $max = $num;
        }
      }
    }

    return $max;
  }

  private function extractFirstLetter(string $text): string
  {
    $letters = preg_replace('/[^A-Za-z]/', '', $text) ?? '';
    $first = strtoupper(substr($letters, 0, 1));

    return $first !== '' ? $first : 'P';
  }

  /**
   * @param  array<string, true>  $usedPrefixes
   */
  private function deriveFreshPrefix(string $categoryName, array $usedPrefixes): string
  {
    $words = preg_split('/\s+/', strtoupper(trim(preg_replace('/[^A-Za-z\s]/', ' ', $categoryName) ?? ''))) ?: [];
    $words = array_values(array_filter($words));

    $firstWord = $words[0] ?? 'PEDOMAN';
    $candidates = [substr($firstWord, 0, 1)];

    if (count($words) >= 2) {
      $candidates[] = substr($words[0], 0, 1) . substr($words[1], 0, 1);
    }
    if (strlen($firstWord) >= 2) {
      $candidates[] = substr($firstWord, 0, 2);
    }
    if (strlen($firstWord) >= 3) {
      $candidates[] = substr($firstWord, 0, 3);
    }

    foreach (array_unique($candidates) as $candidate) {
      if ($candidate !== '' && !isset($usedPrefixes[$candidate])) {
        return $candidate;
      }
    }

    return substr($firstWord, 0, 3) ?: 'KB';
  }

  /**
   * @param  array<string, true>  $existingCodes
   * @param  array<string, true>  $usedInBatch
   */
  private function allocateNextUniqueCode(
    string $prefix,
    string $separator,
    int $padLength,
    int &$nextNumber,
    array $existingCodes,
    array &$usedInBatch
  ): string {
    while (true) {
      $numText = $padLength > 0
        ? str_pad((string) $nextNumber, $padLength, '0', STR_PAD_LEFT)
        : (string) $nextNumber;

      $candidate = mb_substr($prefix . $separator . $numText, 0, 20);
      $nextNumber++;

      if (isset($existingCodes[$candidate]) || isset($usedInBatch[$candidate])) {
        continue;
      }

      $usedInBatch[$candidate] = true;

      return $candidate;
    }
  }

  private function extractCandidateText(mixed $payload): string
  {
    if (!is_array($payload)) {
      return '';
    }

    $parts = data_get($payload, 'candidates.0.content.parts', []);
    if (!is_array($parts)) {
      return '';
    }

    $texts = [];
    foreach ($parts as $part) {
      if (is_array($part) && isset($part['text']) && is_string($part['text'])) {
        $texts[] = $part['text'];
      }
    }

    return trim(implode("\n", $texts));
  }

  private function decodeJsonSafely(string $rawText): ?array
  {
    $trimmed = trim($rawText);

    if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/su', $trimmed, $m)) {
      $trimmed = trim($m[1]);
    }

    $decoded = json_decode($trimmed, true);
    if (is_array($decoded)) {
      return $decoded;
    }

    if (preg_match('/\{.*\}/su', $trimmed, $m)) {
      $decoded = json_decode($m[0], true);
      if (is_array($decoded)) {
        return $decoded;
      }
    }

    return null;
  }

  private function applySmartCooldown(string $model, int $status, string $errorMessage): void
  {
    $low = strtolower($errorMessage);

    if ($status === 429) {
      if (str_contains($low, 'per day') || str_contains($low, 'free_tier_requests')) {
        $this->markModelCooldown($model, 3600);
        try {
          Cache::put($this->dailyQuotaKey($model), true, now()->addMinutes(60));
        } catch (Throwable) {
        }

        return;
      }
      $this->markModelCooldown($model, 180);

      return;
    }

    if ($status === 404) {
      $this->markModelCooldown($model, 21600);

      return;
    }

    $this->markModelCooldown($model, 45);
  }

  private function isInCooldown(string $model): bool
  {
    try {
      return Cache::has($this->cooldownKey($model));
    } catch (Throwable) {
      return false;
    }
  }

  private function isDailyQuotaExhausted(string $model): bool
  {
    try {
      return Cache::has($this->dailyQuotaKey($model));
    } catch (Throwable) {
      return false;
    }
  }

  private function isNoThinkingConfig(string $model): bool
  {
    try {
      return Cache::has($this->noThinkingConfigKey($model));
    } catch (Throwable) {
      return false;
    }
  }

  private function cooldownKey(string $model): string
  {
    return 'gemini_model_cooldown:' . md5($model);
  }

  private function dailyQuotaKey(string $model): string
  {
    return 'gemini_model_daily_429:' . md5($model);
  }

  private function noThinkingConfigKey(string $model): string
  {
    return 'gemini_no_thinking_cfg:' . md5($model);
  }

  private function markModelCooldown(string $model, int $seconds): void
  {
    try {
      Cache::put($this->cooldownKey($model), true, now()->addSeconds($seconds));
    } catch (Throwable) {
    }
  }

  private function rememberNoThinkingConfig(string $model): void
  {
    try {
      Cache::put($this->noThinkingConfigKey($model), true, now()->addDay());
    } catch (Throwable) {
    }
  }

  private function fail(string $message, bool $needsClientOcr = false): array
  {
    return [
      'success' => false,
      'error' => $message,
      'needs_client_ocr' => $needsClientOcr,
      'model_used' => null,
      'extraction_mode' => null,
      'duration_sec' => 0.0,
      'document_summary' => '',
      'detected_source' => '',
      'items' => [],
    ];
  }
}
