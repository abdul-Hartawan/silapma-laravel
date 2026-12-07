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
   * @return array<int, string>
   */
  public function configuredModels(): array
  {
    $models = config('services.gemini.models', []);
    if (!is_array($models)) {
      return [];
    }

    return array_values(array_unique(array_filter(array_map('trim', $models))));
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
    array $preRenderedPages = []
  ): array {
    $sourcePath = $file->getPathname();
    if ($sourcePath === '') {
      $realPath = $file->getRealPath();
      $sourcePath = is_string($realPath) ? $realPath : '';
    }

    if ($sourcePath === '') {
      return $this->fail('Berkas tidak dapat dibaca oleh server. Silakan unggah ulang.');
    }

    if (!is_readable($sourcePath)) {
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
      $preRenderedPages
    );
  }

  /**
   * Hybrid Fast-Path Multi-Jalur:
   * 1) PDF scan dengan halaman WebP/JPEG ringkas dari browser -> kirim inline langsung (~10-14 dtk).
   * 2) PDF teks digital -> parse lokal smalot/pdfparser -> kirim teks murni (~4-6 dtk).
   * 3) Gambar tunggal (JPG/PNG) -> kompres salinan di memori via PHP GD -> kirim inline ringkas.
   * 4) Fallback PDF scan tanpa pre-render -> unggah via Gemini Files API.
   *
   * @param  array<int, array{mime: string, data: string}>  $preRenderedPages
   * @return array{
   *     success: bool,
   *     error: string|null,
   *     model_used: string|null,
   *     extraction_mode: string|null,
   *     duration_sec: float,
   *     document_summary: string,
   *     detected_source: string,
   *     items: array<int, array{
   *         kode_butir: string,
   *         judul: string,
   *         konten: string,
   *         sumber_pedoman: string,
   *         is_active: bool,
   *         selected: bool
   *     }>
   * }
   */
  public function extractFromPath(
    string $absolutePath,
    string $mimeType,
    string $originalName,
    string $categoryName,
    ?string $sourceHint = null,
    ?string $focusNote = null,
    ?int $categoryId = null,
    array $preRenderedPages = []
  ): array {
    $startedAt = microtime(true);

    if (!$this->isConfigured()) {
      return $this->fail('Layanan Gemini AI belum aktif. Periksa konfigurasi GEMINI_API_KEY di file .env.');
    }

    if (!is_file($absolutePath)) {
      return $this->fail('Berkas dokumen tidak ditemukan di penyimpanan sementara.');
    }

    if (!is_readable($absolutePath)) {
      return $this->fail('Berkas dokumen tidak dapat dibaca dari penyimpanan sementara.');
    }

    $fileSize = (int) filesize($absolutePath);
    if ($fileSize <= 0) {
      return $this->fail('Berkas yang diunggah kosong.');
    }

    if ($fileSize > self::MAX_BYTES) {
      return $this->fail('Ukuran berkas melebihi batas maksimal 8 MB.');
    }

    $baseUrl = rtrim((string) config('services.gemini.base_url'), '/');
    $apiOrigin = $this->resolveApiOrigin($baseUrl);
    $apiKey = (string) config('services.gemini.api_key');

    $localPdfText = null;
    $inlineMediaParts = [];
    $uploadedFileUri = null;
    $uploadedFileName = null;
    $uploadedFileMime = null;
    $extractionMode = 'pdf_text_fast';
    $timeout = 25;

    if ($preRenderedPages !== []) {
      // Jalur 1: Halaman PDF scan sudah dirender ringkas (WebP/JPEG) dari browser
      if (function_exists('set_time_limit')) {
        @set_time_limit(90);
      }
      $inlineMediaParts = $preRenderedPages;
      $extractionMode = 'multimodal_pages_fast';
      $timeout = 60;
    } elseif ($mimeType === 'application/pdf') {
      // Jalur 2A: Coba baca teks lokal untuk PDF digital
      $localPdfText = $this->extractPdfTextLocally($absolutePath);

      if ($localPdfText !== null) {
        $extractionMode = 'pdf_text_fast';
        $timeout = 25;
      } else {
        // Jalur 2B: Fallback PDF scan penuh via Gemini Files API
        if (function_exists('set_time_limit')) {
          @set_time_limit(120);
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
        $timeout = 90;
      }
    } else {
      // Jalur 3: Foto/Screenshot surat edaran (JPG/PNG) -> kompres salinan di memori via GD
      if (function_exists('set_time_limit')) {
        @set_time_limit(90);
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
        $timeout = 45;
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
        $timeout = 75;
      }
    }

    // Jadwalkan pembersihan file Gemini setelah respons dikirim agar tidak menambah durasi tunggu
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
      $localPdfText
    );

    $models = $this->configuredModels();
    $healthyModels = array_values(array_filter(
      $models,
      fn(string $model): bool => !Cache::has($this->cooldownKey($model))
    ));
    $modelsToTry = $healthyModels !== [] ? $healthyModels : $models;

    $lastFailureReason = 'Tidak ada model Gemini yang merespons.';
    $quotaHitCount = 0;

    foreach ($modelsToTry as $model) {
      $endpoint = "{$baseUrl}/{$model}:generateContent";
      $disableThinking = !Cache::has($this->noThinkingConfigKey($model));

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
          && $response->status() === 400 && $disableThinking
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
            'message' => mb_substr($errorMessage, 0, 300),
          ]);

          if ($status === 400 && str_contains(strtoupper($errorMessage), 'API_KEY_INVALID')) {
            break;
          }

          if ($status === 429) {
            $quotaHitCount++;
            $this->markModelCooldown($model, 600);
          } elseif ($status === 404) {
            $this->markModelCooldown($model, 600);
          } else {
            $this->markModelCooldown($model, 90);
          }

          continue;
        }

        $rawText = $this->extractCandidateText($response->json());
        if ($rawText === '') {
          $lastFailureReason = "Model {$model} mengembalikan hasil kosong.";
          Log::warning($lastFailureReason, ['model' => $model, 'mode' => $extractionMode]);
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

        $inlinePayloadKb = round(
          array_reduce(
            $inlineMediaParts,
            fn(int $carry, array $part): int => $carry + strlen($part['data']),
            0
          ) / 1024,
          1
        );

        Log::info('Ekstraksi dokumen basis pengetahuan berhasil.', [
          'model' => $model,
          'mode' => $extractionMode,
          'payload_kb' => $inlinePayloadKb,
          'duration_sec' => $durationSec,
          'items_count' => count($parsed['items']),
          'file_name' => $originalName,
        ]);

        return $parsed;
      } catch (Throwable $exception) {
        $lastFailureReason = "Model {$model} exception: {$exception->getMessage()}";
        Log::warning('Koneksi ekstraksi dokumen Gemini bermasalah, beralih ke model cadangan.', [
          'model' => $model,
          'mode' => $extractionMode,
          'exception' => $exception->getMessage(),
        ]);
        $this->markModelCooldown($model, 90);
        continue;
      }
    }

    Log::error('Seluruh model Gemini gagal mengekstrak dokumen basis pengetahuan.', [
      'models_tried' => $modelsToTry,
      'mode' => $extractionMode,
      'file_name' => $originalName,
      'last_failure' => $lastFailureReason,
    ]);

    if ($quotaHitCount > 0 && $quotaHitCount === count($modelsToTry)) {
      return $this->fail(
        'Kuota permintaan Gemini API sedang mencapai batas sementara (HTTP 429). Silakan tunggu beberapa menit lalu coba ekstrak kembali.'
      );
    }

    return $this->fail(
      'AI gagal membaca atau mengekstrak dokumen tersebut. Pastikan teks pada PDF/gambar terbaca jelas, koneksi internet stabil, lalu coba kembali.'
    );
  }

  public function resolveAllowedMime(?string $detectedMime, ?string $extension = null): ?string
  {
    $mime = strtolower(trim((string)$detectedMime));
    $ext = strtolower(trim((string)$extension));

    if ($mime === 'application/pdf') {
      return 'application/pdf';
    }
    if ($ext === 'pdf') {
      return 'application/pdf';
    }

    if (in_array($mime, ['image/jpeg', 'image/jpg', 'image/pjpeg'], true)) {
      return 'image/jpeg';
    }
    if (in_array($ext, ['jpg', 'jpeg'], true)) {
      return 'image/jpeg';
    }

    if ($mime === 'image/png') {
      return 'image/png';
    }
    if ($ext === 'png') {
      return 'image/png';
    }

    return null;
  }

  /**
   * Memperkecil resolusi dan mengompres salinan gambar (JPG/PNG) di memori
   * dengan PHP GD agar unggahan ke Gemini jauh lebih cepat tanpa mengubah file asli.
   *
   * @return array{binary: string, mime: string}
   */
  private function optimizeImageForAi(string $binary, string $mimeType): array
  {
    $fallback = ['binary' => $binary, 'mime' => $mimeType];

    if (strlen($binary) <= 220000) {
      return $fallback;
    }

    if (!extension_loaded('gd')) {
      return $fallback;
    }

    if (!function_exists('imagecreatefromstring')) {
      return $fallback;
    }

    try {
      $src = @imagecreatefromstring($binary);
      if ($src === false) {
        return $fallback;
      }

      $origW = imagesx($src);
      $origH = imagesy($src);
      if ($origW <= 0) {
        imagedestroy($src);

        return $fallback;
      }
      if ($origH <= 0) {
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
        ->connectTimeout(10)
        ->timeout(20)
        ->post("{$apiOrigin}/upload/v1beta/files", [
          'file' => [
            'display_name' => $displayName !== '' ? $displayName : 'dokumen-silapma',
          ],
        ]);

      if (!$initResponse->successful()) {
        Log::warning('Inisialisasi upload Gemini Files API gagal, beralih ke inline Base64.', [
          'http_status' => $initResponse->status(),
          'body' => mb_substr($initResponse->body(), 0, 250),
        ]);

        return null;
      }

      $uploadUrl = (string) $initResponse->header('X-Goog-Upload-URL');
      if ($uploadUrl === '') {
        $uploadUrl = (string) $initResponse->header('x-goog-upload-url');
      }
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
        ->connectTimeout(10)
        ->timeout(60)
        ->withBody($binary, $mimeType)
        ->post($uploadUrl);

      if (!$uploadResponse->successful()) {
        Log::warning('Upload biner Gemini Files API gagal, beralih ke inline Base64.', [
          'http_status' => $uploadResponse->status(),
          'body' => mb_substr($uploadResponse->body(), 0, 250),
        ]);

        return null;
      }

      $fileData = $uploadResponse->json('file');
      if (!is_array($fileData)) {
        return null;
      }

      $fileName = (string) ($fileData['name'] ?? '');
      $fileUri = (string) ($fileData['uri'] ?? '');
      $state = strtoupper((string) ($fileData['state'] ?? 'ACTIVE'));

      if ($fileName === '') {
        return null;
      }
      if ($fileUri === '') {
        return null;
      }

      $polls = 0;
      while ($state === 'PROCESSING' && $polls < 10) {
        usleep(500000);
        $polls++;
        $statusRes = Http::withOptions([
          'force_ip_resolve' => 'v4',
          'version' => '1.1',
        ])
          ->withHeaders(['X-goog-api-key' => $apiKey])
          ->connectTimeout(8)
          ->timeout(15)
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

      return [
        'name' => $fileName,
        'uri' => $fileUri,
      ];
    } catch (Throwable $exception) {
      Log::warning('Exception saat upload ke Gemini Files API, beralih ke inline Base64.', [
        'exception' => $exception->getMessage(),
      ]);

      return null;
    }
  }

  private function deleteGeminiFileQuietly(string $apiOrigin, string $apiKey, string $fileName): void
  {
    try {
      Http::withOptions([
        'force_ip_resolve' => 'v4',
        'version' => '1.1',
      ])
        ->withHeaders(['X-goog-api-key' => $apiKey])
        ->connectTimeout(5)
        ->timeout(10)
        ->delete("{$apiOrigin}/v1beta/" . ltrim($fileName, '/'));
    } catch (Throwable) {
      // Abaikan: file otomatis kedaluwarsa di server Google dalam 48 jam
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
      if ($totalAlnumChars < 150) {
        return null;
      }
      if ($avgPerPage < 40 && $totalAlnumChars < 500) {
        return null;
      }

      $combined = trim(implode("\n\n", $chunks));
      if (mb_strlen($combined) > self::MAX_TEXT_CHARS) {
        $combined = mb_substr($combined, 0, self::MAX_TEXT_CHARS)
          . "\n\n[Catatan: sebagian teks lanjutan dipotong otomatis karena dokumen sangat panjang.]";
      }

      return $combined;
    } catch (Throwable $exception) {
      Log::info('Parser PDF lokal dilewati, beralih ke jalur Multimodal Gemini.', [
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
      'maxOutputTokens' => 4096,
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

    $parts[] = [
      'text' => $userPrompt,
    ];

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
      ->connectTimeout(10)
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
2. Jika dokumen panjang (panduan/banyak poin/banyak tabel), kelompokkan poin yang serumpun menjadi 3 sampai 8 butir tematik yang jelas dan terstruktur (jangan memecah kalimat kecil menjadi butir terpisah).
3. Pertahankan seluruh data penting secara akurat: kode mata kuliah, SKS, kuota kelas, syarat bimbingan/survei, jalur peminatan (Sem. 5 → Sem. 6 → Sem. 7), kelas pengulangan, tanggal, dan sanksi. JANGAN mengarang fakta di luar dokumen.
4. Untuk daftar mata kuliah/tabel panjang, format rapi sebagai daftar poin "- " (contoh: "- 01070217 Pemrograman Berbasis Web Dasar (3 SKS)") tanpa mengulang kop surat atau header tabel.
5. Gunakan Bahasa Indonesia lugas tanpa LaTeX ($, $$, \ge, \rightarrow), tanpa heading markdown (#, ##), dan tanpa code fence (```). Boleh gunakan simbol Unicode bersih (→, ≥, ≤, –).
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
      $lines[] = 'ISI TEKS DOKUMEN PDF:';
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
        'document_summary' => [
          'type' => 'STRING',
          'description' => 'Ringkasan singkat 1 kalimat isi dokumen.',
        ],
        'detected_source' => [
          'type' => 'STRING',
          'description' => 'Nama dokumen/surat resmi tanpa ekstensi .pdf/.jpg/.png (maks. 100 karakter).',
        ],
        'items' => [
          'type' => 'ARRAY',
          'items' => [
            'type' => 'OBJECT',
            'properties' => [
              'judul' => [
                'type' => 'STRING',
                'description' => 'Judul topik/aturan spesifik (maks. 140 karakter).',
              ],
              'konten' => [
                'type' => 'STRING',
                'description' => 'Isi padat, lengkap, dan akurat tanpa LaTeX. Boleh memakai daftar "- ".',
              ],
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
    $hasItems = is_array($decoded) && is_array($decoded['items'] ?? null);
    if (!$hasItems) {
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

      if (mb_strlen($judul) < 4) {
        continue;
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

      $key = $prefix . '|' . $separator;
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

    usort($groups, function (array $a, array $b): int {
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
    $candidates = [];
    $candidates[] = substr($firstWord, 0, 1);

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

      if (isset($existingCodes[$candidate])) {
        continue;
      }
      if (isset($usedInBatch[$candidate])) {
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

  private function cooldownKey(string $model): string
  {
    return 'gemini_model_cooldown:' . md5($model);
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
      // Abaikan bila driver cache sementara bermasalah
    }
  }

  private function rememberNoThinkingConfig(string $model): void
  {
    try {
      Cache::put($this->noThinkingConfigKey($model), true, now()->addDay());
    } catch (Throwable) {
      // Abaikan bila driver cache sementara bermasalah
    }
  }

  private function fail(string $message): array
  {
    return [
      'success' => false,
      'error' => $message,
      'model_used' => null,
      'extraction_mode' => null,
      'duration_sec' => 0.0,
      'document_summary' => '',
      'detected_source' => '',
      'items' => [],
    ];
  }
}
