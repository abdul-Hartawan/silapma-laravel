<?php

namespace App\Services;

use App\Models\SuperAdmin;
use Carbon\Carbon;
use DOMDocument;
use DOMXPath;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;
use ZipArchive;

class SuperAdminKnowledgeBaseService
{
  private const STORAGE_DIR = 'ai-knowledge-sources';
  private const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
  private const MAX_OCR_IMAGES = 6;
  private const MAX_IMPORT_ITEMS = 12;
  private const REQUEST_TIMEOUT_SEC = 38;
  private const EXTRACT_CACHE_MINUTES = 10;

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
   * Memprioritaskan model tercepat (Flash-Lite -> Flash -> lainnya).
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
    // 1. PAYLOAD UTAMA HALAMAN BASIS PENGETAHUAN AI (GLOBAL & LINTAS BIDANG)
    // =========================================================================

  /**
   * @return array<string, mixed>
   */
  public function buildPayload(): array
  {
    $categories = $this->getCategories();
    $categoryMap = [];
    foreach ($categories as $cat) {
      $categoryMap[$cat['id']] = $cat['nama'];
    }

    $saMap = [];
    if (Schema::hasTable('super_admins')) {
      foreach (DB::table('super_admins')->select(['id_super_admin', 'nama_super_admin', 'unit_level'])->get() as $sa) {
        $saMap[(int) $sa->id_super_admin] = [
          'nama' => (string) $sa->nama_super_admin,
          'role' => $sa->unit_level === 'rektorat' ? 'Rektorat' : 'Prodi',
        ];
      }
    }

    $petugasMap = [];
    if (Schema::hasTable('petugas')) {
      foreach (DB::table('petugas')->select(['id_petugas', 'nama_petugas'])->get() as $p) {
        $petugasMap[(int) $p->id_petugas] = (string) $p->nama_petugas;
      }
    }

    $records = DB::table('ai_knowledge_bases')
      ->orderByDesc('is_locked')
      ->orderByRaw('CASE WHEN id_kategori IS NULL THEN 0 ELSE 1 END ASC')
      ->orderByDesc('updated_at')
      ->orderByDesc('id')
      ->get();

    $total = 0;
    $aktif = 0;
    $nonaktif = 0;
    $globalCount = 0;
    $bidangCount = 0;
    $lockedCount = 0;
    $withSourceCount = 0;

    $rows = [];

    foreach ($records as $rec) {
      $total++;
      $id = (int) $rec->id;
      $catId = $rec->id_kategori !== null ? (int) $rec->id_kategori : null;
      $isGlobal = $catId === null;
      $isActive = (bool) ($rec->is_active ?? true);
      $isLocked = (bool) ($rec->is_locked ?? false);

      if ($isActive) {
        $aktif++;
      } else {
        $nonaktif++;
      }

      if ($isGlobal) {
        $globalCount++;
      } else {
        $bidangCount++;
      }

      if ($isLocked) {
        $lockedCount++;
      }

      $sourceMeta = $this->resolveSourceFileMeta($rec, $id);
      if ($sourceMeta['has_source']) {
        $withSourceCount++;
      }

      $creatorType = (string) ($rec->created_by_type ?? '');
      $creatorId = (int) ($rec->created_by_id ?? 0);
      if ($creatorType === 'super_admin') {
        $sa = $saMap[$creatorId] ?? null;
        $creatorLabel = $sa ? ($sa['nama'] . ' (' . $sa['role'] . ')') : 'Super Admin';
        $creatorRole = 'super_admin';
      } elseif ($creatorType === 'petugas') {
        $creatorLabel = $petugasMap[$creatorId] ?? 'Petugas Bidang';
        $creatorRole = 'petugas';
      } else {
        $creatorLabel = 'Sistem SILAPMA';
        $creatorRole = 'system';
      }

      $updatedLabel = $this->formatDateTimeIndo($rec->updated_at ?? $rec->created_at ?? null);
      $createdLabel = $this->formatDateTimeIndo($rec->created_at ?? null);
      $konten = (string) ($rec->konten ?? '');

      $rows[] = [
        'id' => $id,
        'kode_butir' => (string) ($rec->kode_butir ?? ('KB-' . $id)),
        'id_kategori' => $catId,
        'is_global' => $isGlobal,
        'scope_label' => $isGlobal ? 'Global · Semua Bidang' : ($categoryMap[$catId] ?? ('Bidang #' . $catId)),
        'judul' => (string) ($rec->judul ?? ''),
        'konten' => $konten,
        'konten_ringkas' => $this->truncateClean($konten, 185),
        'sumber_pedoman' => (string) ($rec->sumber_pedoman ?? ''),
        'is_active' => $isActive,
        'is_locked' => $isLocked,
        'created_by_role' => $creatorRole,
        'created_by_label' => $creatorLabel,
        'created_at_label' => $createdLabel,
        'updated_at_label' => $updatedLabel,
        ...$sourceMeta,
      ];
    }

    return [
      'categories' => $categories,
      'ai_configured' => $this->isGeminiConfigured(),
      'kpis' => [
        'total' => $total,
        'aktif' => $aktif,
        'nonaktif' => $nonaktif,
        'global' => $globalCount,
        'bidang' => $bidangCount,
        'locked' => $lockedCount,
        'with_source' => $withSourceCount,
        'with_source_pct' => $total > 0 ? round(($withSourceCount / $total) * 100, 1) : 0.0,
      ],
      'rows' => $rows,
    ];
  }

    // =========================================================================
    // 2. CRUD PEDOMAN + KUNCI / BUKA KUNCI ATURAN BAKU
    // =========================================================================

  /**
   * @param  array{
   *     kode_butir?: string|null,
   *     id_kategori?: int|null,
   *     judul: string,
   *     konten: string,
   *     sumber_pedoman?: string|null,
   *     is_active?: bool,
   *     is_locked?: bool
   * }  $data
   */
  public function createItem(array $data, ?UploadedFile $sourceFile, SuperAdmin $actor): int
  {
    $catId = !empty($data['id_kategori']) ? (int) $data['id_kategori'] : null;
    if ($catId !== null) {
      $this->assertCategoryExists($catId);
    }

    $kode = trim((string) ($data['kode_butir'] ?? ''));
    if ($kode === '') {
      $kode = $this->generateUniqueCode($catId);
    } else {
      $kode = mb_strtoupper($kode);
      $this->assertCodeUnique($kode, null);
    }

    $fileMeta = $sourceFile ? $this->storeSourceFile($sourceFile) : null;

    $payload = [
      'kode_butir' => $kode,
      'id_kategori' => $catId,
      'judul' => trim($data['judul']),
      'konten' => trim($data['konten']),
      'sumber_pedoman' => trim((string) ($data['sumber_pedoman'] ?? '')),
      'source_file_path' => $fileMeta['path'] ?? null,
      'source_file_name' => $fileMeta['name'] ?? null,
      'source_file_mime' => $fileMeta['mime'] ?? null,
      'source_file_size' => $fileMeta['size'] ?? null,
      'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
      'is_locked' => array_key_exists('is_locked', $data) ? (bool) $data['is_locked'] : ($catId === null),
      'created_by_type' => 'super_admin',
      'created_by_id' => (int) $actor->id_super_admin,
      'created_at' => now(),
      'updated_at' => now(),
    ];

    $id = (int) DB::table('ai_knowledge_bases')->insertGetId($payload);

    $scopeText = $catId === null ? 'Global (Semua Bidang)' : ('Bidang #' . $catId);
    $this->audit->record($actor, 'knowledge.create', 'ai_knowledge_bases', $id, [
      'kode_butir' => $kode,
      'note' => "Menambahkan pedoman AI [{$kode}] \"{$payload['judul']}\" ({$scopeText})",
    ]);

    return $id;
  }

  /**
   * @param  array{
   *     kode_butir?: string|null,
   *     id_kategori?: int|null,
   *     judul: string,
   *     konten: string,
   *     sumber_pedoman?: string|null,
   *     is_active?: bool,
   *     is_locked?: bool,
   *     remove_source?: bool
   * }  $data
   */
  public function updateItem(int $id, array $data, ?UploadedFile $sourceFile, SuperAdmin $actor): void
  {
    $existing = DB::table('ai_knowledge_bases')->where('id', $id)->first();
    if (!$existing) {
      throw new RuntimeException('Butir pengetahuan AI tidak ditemukan.');
    }

    $catId = !empty($data['id_kategori']) ? (int) $data['id_kategori'] : null;
    if ($catId !== null) {
      $this->assertCategoryExists($catId);
    }

    $kode = trim((string) ($data['kode_butir'] ?? ''));
    if ($kode === '') {
      $kode = (string) ($existing->kode_butir ?: $this->generateUniqueCode($catId));
    } else {
      $kode = mb_strtoupper($kode);
      $this->assertCodeUnique($kode, $id);
    }

    $payload = [
      'kode_butir' => $kode,
      'id_kategori' => $catId,
      'judul' => trim($data['judul']),
      'konten' => trim($data['konten']),
      'sumber_pedoman' => trim((string) ($data['sumber_pedoman'] ?? '')),
      'updated_at' => now(),
    ];

    if (array_key_exists('is_active', $data)) {
      $payload['is_active'] = (bool) $data['is_active'];
    }
    if (array_key_exists('is_locked', $data)) {
      $payload['is_locked'] = (bool) $data['is_locked'];
    }

    $oldPath = trim((string) ($existing->source_file_path ?? ''));
    $removeSource = !empty($data['remove_source']);

    if ($sourceFile !== null) {
      $stored = $this->storeSourceFile($sourceFile);
      $payload['source_file_path'] = $stored['path'];
      $payload['source_file_name'] = $stored['name'];
      $payload['source_file_mime'] = $stored['mime'];
      $payload['source_file_size'] = $stored['size'];

      if ($oldPath !== '' && $oldPath !== $stored['path']) {
        $this->deleteSourceFileIfUnused($oldPath, $id);
      }
    } elseif ($removeSource && $oldPath !== '') {
      $payload['source_file_path'] = null;
      $payload['source_file_name'] = null;
      $payload['source_file_mime'] = null;
      $payload['source_file_size'] = null;
      $this->deleteSourceFileIfUnused($oldPath, $id);
    }

    DB::table('ai_knowledge_bases')->where('id', $id)->update($payload);

    $this->audit->record($actor, 'knowledge.update', 'ai_knowledge_bases', $id, [
      'kode_butir' => $kode,
      'note' => "Memperbarui pedoman AI [{$kode}] \"{$payload['judul']}\"",
    ]);
  }

  public function toggleActive(int $id, SuperAdmin $actor): bool
  {
    $existing = DB::table('ai_knowledge_bases')->where('id', $id)->first();
    if (!$existing) {
      throw new RuntimeException('Butir pengetahuan AI tidak ditemukan.');
    }

    $next = !((bool) ($existing->is_active ?? true));
    DB::table('ai_knowledge_bases')->where('id', $id)->update([
      'is_active' => $next,
      'updated_at' => now(),
    ]);

    $this->audit->record($actor, 'knowledge.toggle', 'ai_knowledge_bases', $id, [
      'kode_butir' => $existing->kode_butir,
      'note' => ($next ? 'Mengaktifkan' : 'Menonaktifkan') . " pedoman [{$existing->kode_butir}] \"{$existing->judul}\"",
    ]);

    return $next;
  }

  public function toggleLock(int $id, SuperAdmin $actor): bool
  {
    $existing = DB::table('ai_knowledge_bases')->where('id', $id)->first();
    if (!$existing) {
      throw new RuntimeException('Butir pengetahuan AI tidak ditemukan.');
    }

    $nextLocked = !((bool) ($existing->is_locked ?? false));
    DB::table('ai_knowledge_bases')->where('id', $id)->update([
      'is_locked' => $nextLocked,
      'updated_at' => now(),
    ]);

    $this->audit->record($actor, $nextLocked ? 'knowledge.lock' : 'knowledge.unlock', 'ai_knowledge_bases', $id, [
      'kode_butir' => $existing->kode_butir,
      'note' => ($nextLocked ? 'Mengunci aturan baku' : 'Membuka kunci pedoman') . " [{$existing->kode_butir}] \"{$existing->judul}\"",
    ]);

    return $nextLocked;
  }

  public function deleteItem(int $id, SuperAdmin $actor): string
  {
    $existing = DB::table('ai_knowledge_bases')->where('id', $id)->first();
    if (!$existing) {
      throw new RuntimeException('Butir pengetahuan AI tidak ditemukan.');
    }

    $title = (string) $existing->judul;
    $kode = (string) $existing->kode_butir;
    $oldPath = trim((string) ($existing->source_file_path ?? ''));

    DB::table('ai_knowledge_bases')->where('id', $id)->delete();

    if ($oldPath !== '') {
      $this->deleteSourceFileIfUnused($oldPath, $id);
    }

    $this->audit->record($actor, 'knowledge.delete', 'ai_knowledge_bases', $id, [
      'kode_butir' => $kode,
      'note' => "Menghapus pedoman AI [{$kode}] \"{$title}\"",
    ]);

    return $title;
  }

  /**
   * @return array{absolute_path: string, filename: string, mime: string}
   */
  public function resolveSourceFileForResponse(int $id): array
  {
    $rec = DB::table('ai_knowledge_bases')
      ->where('id', $id)
      ->select(['source_file_path', 'source_file_name', 'source_file_mime'])
      ->first();

    $path = trim((string) ($rec->source_file_path ?? ''));
    if ($path === '') {
      abort(404);
    }

    foreach (['local', 'public'] as $diskName) {
      $disk = Storage::disk($diskName);
      if ($disk->exists($path)) {
        $abs = $disk->path($path);
        $filename = trim((string) ($rec->source_file_name ?? '')) ?: basename($path);
        $mime = trim((string) ($rec->source_file_mime ?? ''))
          ?: ($disk->mimeType($path) ?: 'application/octet-stream');

        return [
          'absolute_path' => $abs,
          'filename' => $filename,
          'mime' => $mime,
        ];
      }
    }

    abort(404);
  }

    // =========================================================================
    // 3. IMPOR DOKUMEN PEDOMAN TEROPTIMASI (NON-OCR CEPAT, OCR RINGAN, & CACHE)
    // =========================================================================

  /**
   * @param  array<int, string>  $clientOcrImages
   * @return array<string, mixed>
   */
  public function extractDocumentForPreview(
    ?UploadedFile $file,
    ?string $clientPdfText = null,
    array $clientOcrImages = [],
    ?int $defaultKategoriId = null
  ): array {
    @set_time_limit(120);

    if (!$this->isGeminiConfigured()) {
      throw new RuntimeException('Layanan Gemini AI belum dikonfigurasi. Periksa GEMINI_API_KEY di .env.');
    }

    $startedAt = microtime(true);
    $fileName = $file ? $file->getClientOriginalName() : 'pedoman-institusi.pdf';
    $ext = $file ? strtolower($file->getClientOriginalExtension()) : 'pdf';
    $cleanPdfText = $this->compactDocumentText((string) $clientPdfText, 16000);
    $categories = $this->getCategories();

    $extractionMode = '';
    $extractionNote = '';
    $items = [];
    $fromCache = false;

    if ($clientOcrImages !== [] && $cleanPdfText !== '') {
      $inlineParts = $this->normalizeClientImages($clientOcrImages);
      if ($inlineParts === []) {
        throw new RuntimeException('Gambar halaman PDF untuk OCR tidak valid.');
      }
      $cacheKey = 'sa_kb_ext:v2:' . sha1($cleanPdfText . '|' . count($inlineParts) . '|' . substr($inlineParts[0]['data'], 0, 128));
      $extractionMode = 'PDF Hibrida (Teks + OCR)';
      $extractionNote = 'Menggabungkan lapisan teks digital dan ' . count($inlineParts) . ' halaman scan dalam satu analisis cepat.';
      [$items, $fromCache] = $this->rememberExtraction(
        $cacheKey,
        fn(): array => $this->callGeminiKnowledgeExtract($cleanPdfText, $inlineParts, $fileName, $categories)
      );
    } elseif ($clientOcrImages !== []) {
      $inlineParts = $this->normalizeClientImages($clientOcrImages);
      if ($inlineParts === []) {
        throw new RuntimeException('Gambar halaman PDF untuk OCR tidak valid.');
      }
      $fp = implode('|', array_map(static fn(array $p): string => sha1(substr($p['data'], 0, 256) . strlen($p['data'])), $inlineParts));
      $cacheKey = 'sa_kb_ext:v2:' . sha1($fp);
      $extractionMode = 'PDF Scan (OCR Cepat)';
      $extractionNote = 'Diekstrak dari ' . count($inlineParts) . ' halaman scan menggunakan Gemini Vision OCR.';
      [$items, $fromCache] = $this->rememberExtraction(
        $cacheKey,
        fn(): array => $this->callGeminiKnowledgeExtract('', $inlineParts, $fileName, $categories)
      );
    } elseif ($cleanPdfText !== '') {
      $cacheKey = 'sa_kb_ext:v2:' . sha1($cleanPdfText);
      $extractionMode = 'PDF Digital (Non-OCR Cepat)';
      $extractionNote = 'Teks dipadatkan dari lapisan digital PDF lalu disusun menjadi butir pedoman AI.';
      [$items, $fromCache] = $this->rememberExtraction(
        $cacheKey,
        fn(): array => $this->callGeminiKnowledgeExtract($cleanPdfText, [], $fileName, $categories)
      );
    } elseif ($file !== null) {
      if ($ext === 'doc') {
        throw new RuntimeException('Format .doc lawas belum didukung. Simpan ulang sebagai .docx atau PDF lalu unggah kembali.');
      }
      if (!in_array($ext, ['docx', 'txt', 'jpg', 'jpeg', 'png', 'webp'], true)) {
        throw new RuntimeException("Format berkas .{$ext} belum didukung. Gunakan PDF, Word (.docx), Teks (.txt), atau Gambar (.jpg/.png).");
      }

      $localPath = $this->materializeUploadedFile($file, $ext);

      try {
        $fileHash = @hash_file('sha256', $localPath) ?: sha1($fileName . (@filesize($localPath) ?: 0));
        $cacheKey = 'sa_kb_ext:v2:' . $fileHash;

        if ($ext === 'docx') {
          [$plainText, $inlineParts, $isScan] = $this->extractWordContent($localPath);
          if ($isScan && $inlineParts !== []) {
            $extractionMode = 'Word Scan (OCR Cepat)';
            $extractionNote = 'Terdeteksi ' . count($inlineParts) . ' gambar scan di dalam dokumen Word — dibaca via Gemini Vision OCR.';
            [$items, $fromCache] = $this->rememberExtraction(
              $cacheKey,
              fn(): array => $this->callGeminiKnowledgeExtract($plainText, $inlineParts, $fileName, $categories)
            );
          } else {
            $compacted = $this->compactDocumentText($plainText, 16000);
            if (mb_strlen(preg_replace('/\s+/u', '', $compacted) ?? '') < 20) {
              throw new RuntimeException('Dokumen Word tidak memiliki teks atau gambar yang terbaca.');
            }
            $extractionMode = 'Dokumen Word (Non-OCR Cepat)';
            $extractionNote = 'Isi dokumen Word dibaca langsung dan disusun otomatis menjadi butir pedoman AI.';
            [$items, $fromCache] = $this->rememberExtraction(
              $cacheKey,
              fn(): array => $this->callGeminiKnowledgeExtract($compacted, [], $fileName, $categories)
            );
          }
        } elseif ($ext === 'txt') {
          $txt = $this->compactDocumentText((string) @file_get_contents($localPath), 16000);
          if (mb_strlen($txt) < 20) {
            throw new RuntimeException('Berkas teks terlalu pendek untuk diekstrak.');
          }
          $extractionMode = 'Berkas Teks (Non-OCR Cepat)';
          $extractionNote = 'Teks pedoman dipecah otomatis menjadi butir pengetahuan terstruktur.';
          [$items, $fromCache] = $this->rememberExtraction(
            $cacheKey,
            fn(): array => $this->callGeminiKnowledgeExtract($txt, [], $fileName, $categories)
          );
        } else {
          $part = $this->fileToCompressedInlineImage($localPath);
          if ($part === null) {
            throw new RuntimeException('Berkas gambar tidak dapat dibaca untuk OCR.');
          }
          $extractionMode = 'Gambar / Poster (OCR Cepat)';
          $extractionNote = 'Informasi pada gambar/infografis diekstrak otomatis via Gemini Vision OCR.';
          [$items, $fromCache] = $this->rememberExtraction(
            $cacheKey,
            fn(): array => $this->callGeminiKnowledgeExtract('', [$part], $fileName, $categories)
          );
        }
      } finally {
        $tmpPrefix = storage_path('framework/cache/mass-import-tmp');
        if (str_starts_with($localPath, $tmpPrefix) && is_file($localPath)) {
          @unlink($localPath);
        }
      }
    } else {
      throw new RuntimeException('Pilih berkas pedoman terlebih dahulu.');
    }

    if ($items === []) {
      throw new RuntimeException('Tidak ada butir pengetahuan yang dapat disusun dari dokumen ini. Pastikan isi dokumen terbaca jelas.');
    }

    if ($fromCache) {
      $extractionNote .= ' (Dimuat instan dari cache ekstraksi.)';
    }

    $fallbackSource = pathinfo($fileName, PATHINFO_FILENAME);
    $formatted = [];

    foreach (array_slice($items, 0, self::MAX_IMPORT_ITEMS) as $idx => $item) {
      $judul = trim((string) ($item['judul'] ?? ''));
      $konten = trim((string) ($item['konten'] ?? ''));
      $sumber = trim((string) ($item['sumber_pedoman'] ?? '')) ?: $fallbackSource;

      if ($judul === '' && $konten === '') {
        continue;
      }

      $suggestedCatId = $defaultKategoriId;
      if ($suggestedCatId === null) {
        $bidangHint = trim((string) ($item['bidang'] ?? ''));
        if ($bidangHint !== '' && mb_strtolower($bidangHint) !== 'global') {
          $suggestedCatId = $this->matchCategoryId($bidangHint, $categories);
        }
      }

      $formatted[] = [
        '_uid' => 'kb-' . ($idx + 1) . '-' . substr(md5($judul . $idx), 0, 6),
        'selected' => true,
        'id_kategori' => $suggestedCatId !== null ? (string) $suggestedCatId : '',
        'judul' => mb_substr($judul ?: ('Butir Pedoman #' . ($idx + 1)), 0, 180),
        'konten' => $konten,
        'sumber_pedoman' => mb_substr($sumber, 0, 160),
        'is_locked' => $suggestedCatId === null,
      ];
    }

    return [
      'file_name' => $fileName,
      'extraction_mode' => $extractionMode,
      'extraction_note' => $extractionNote,
      'duration_sec' => round(microtime(true) - $startedAt, 2),
      'categories' => $categories,
      'items' => $formatted,
    ];
  }

  /**
   * @param  array<int, array<string, mixed>>  $items
   * @return array{inserted: int, skipped: int}
   */
  public function commitImportedItems(
    array $items,
    ?UploadedFile $sourceFile,
    bool $attachSource,
    SuperAdmin $actor
  ): array {
    if ($items === []) {
      throw new RuntimeException('Pilih minimal 1 butir pengetahuan untuk disimpan.');
    }

    $storedSource = ($attachSource && $sourceFile !== null && $sourceFile->getSize() > 0)
      ? $this->storeSourceFile($sourceFile)
      : null;

    $validCatIds = DB::table('kategori_pengaduan')
      ->when(Schema::hasColumn('kategori_pengaduan', 'deleted_at'), fn($q) => $q->whereNull('deleted_at'))
      ->pluck('id_kategori')
      ->map(static fn($id): int => (int) $id)
      ->flip()
      ->all();

    $inserted = 0;
    $skipped = 0;

    DB::transaction(function () use ($items, $storedSource, $validCatIds, $actor, &$inserted, &$skipped): void {
      foreach ($items as $item) {
        $judul = trim((string) ($item['judul'] ?? ''));
        $konten = trim((string) ($item['konten'] ?? ''));
        $sumber = trim((string) ($item['sumber_pedoman'] ?? ''));

        if (mb_strlen($judul) < 3 || mb_strlen($konten) < 10) {
          $skipped++;
          continue;
        }

        $rawCat = $item['id_kategori'] ?? null;
        $catId = ($rawCat !== null && $rawCat !== '' && isset($validCatIds[(int) $rawCat]))
          ? (int) $rawCat
          : null;

        $kode = $this->generateUniqueCode($catId);
        $isLocked = array_key_exists('is_locked', $item) ? (bool) $item['is_locked'] : ($catId === null);

        DB::table('ai_knowledge_bases')->insert([
          'kode_butir' => $kode,
          'id_kategori' => $catId,
          'judul' => mb_substr($judul, 0, 180),
          'konten' => $konten,
          'sumber_pedoman' => mb_substr($sumber, 0, 180),
          'source_file_path' => $storedSource['path'] ?? null,
          'source_file_name' => $storedSource['name'] ?? null,
          'source_file_mime' => $storedSource['mime'] ?? null,
          'source_file_size' => $storedSource['size'] ?? null,
          'is_active' => true,
          'is_locked' => $isLocked,
          'created_by_type' => 'super_admin',
          'created_by_id' => (int) $actor->id_super_admin,
          'created_at' => now(),
          'updated_at' => now(),
        ]);

        $inserted++;
      }
    });

    if ($inserted === 0 && $storedSource !== null) {
      $this->deleteSourceFileIfUnused($storedSource['path'], 0);
    }

    if ($inserted > 0) {
      $sourceLabel = $storedSource['name'] ?? 'dokumen impor';
      $this->audit->record($actor, 'knowledge.import', 'ai_knowledge_bases', null, [
        'inserted' => $inserted,
        'skipped' => $skipped,
        'note' => "Impor {$inserted} butir pedoman AI dari {$sourceLabel}",
      ]);
    }

    return [
      'inserted' => $inserted,
      'skipped' => $skipped,
    ];
  }

    // =========================================================================
    // HELPER GEMINI EXTRACTION (PROMPT PADAT & OUTPUT EFISIEN)
    // =========================================================================

  /**
   * @param  array<int, array{mime_type: string, data: string}>  $inlineImages
   * @param  array<int, array{id: int, nama: string}>  $categories
   * @return array<int, array<string, mixed>>
   */
  private function callGeminiKnowledgeExtract(
    string $text,
    array $inlineImages,
    string $fileName,
    array $categories
  ): array {
    $catList = implode(', ', array_column($categories, 'nama'));
    $prompt = "Pecah dokumen \"{$fileName}\" menjadi 3 sampai 10 butir Basis Pengetahuan AI yang PADAT, akurat, dan siap dijadikan rujukan chatbot kampus.\n"
      . "Aturan:\n"
      . "- Gabungkan poin-poin serumpun agar ringkas (maksimal 10 butir, hindari duplikasi).\n"
      . "- `judul`: spesifik dan singkat (maks 100 karakter).\n"
      . "- `konten`: ringkas namun lengkap (2–5 kalimat/poin padat mencakup syarat, alur, batas waktu, atau angka penting sesuai dokumen).\n"
      . "- `sumber_pedoman`: nama/nomor SK bila ada, atau nama berkas.\n"
      . "- `bidang`: \"Global\" bila lintas bidang, atau pilih dari [{$catList}].";

    $parts = [['text' => $prompt]];
    if (trim($text) !== '') {
      $parts[] = ['text' => "TEKS:\n" . $text];
    }
    foreach ($inlineImages as $img) {
      $parts[] = [
        'inline_data' => [
          'mime_type' => $img['mime_type'],
          'data' => $img['data'],
        ],
      ];
    }

    $schema = [
      'type' => 'OBJECT',
      'properties' => [
        'items' => [
          'type' => 'ARRAY',
          'items' => [
            'type' => 'OBJECT',
            'properties' => [
              'judul' => ['type' => 'STRING'],
              'konten' => ['type' => 'STRING'],
              'sumber_pedoman' => ['type' => 'STRING'],
              'bidang' => ['type' => 'STRING'],
            ],
            'required' => ['judul', 'konten'],
          ],
        ],
      ],
      'required' => ['items'],
    ];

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
        $genConfig = [
          'temperature' => 0.1,
          'maxOutputTokens' => 3584,
          'responseMimeType' => 'application/json',
          'responseSchema' => $schema,
        ];
        if ($disableThinking) {
          $genConfig['thinkingConfig'] = ['thinkingBudget' => 0];
        }

        $response = $this->postGemini($endpoint, $apiKey, $parts, $genConfig);

        if (
          !$response->successful()
          && $response->status() === 400
          && $disableThinking
          && str_contains(strtolower($response->body()), 'thinking')
        ) {
          Cache::put('gemini_no_thinking_cfg:' . md5($model), true, now()->addDay());
          unset($genConfig['thinkingConfig']);
          $response = $this->postGemini($endpoint, $apiKey, $parts, $genConfig);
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
        if (is_array($decoded) && is_array($decoded['items'] ?? null)) {
          return array_values(array_filter($decoded['items'], 'is_array'));
        }

        $lastErr = "Model {$model} mengembalikan struktur JSON tidak sesuai.";
      } catch (Throwable $e) {
        $lastErr = $e->getMessage();
        Log::warning('Ekstraksi pedoman AI gagal pada model ' . $model, ['error' => $e->getMessage()]);
      }
    }

    throw new RuntimeException('Gagal mengekstrak dokumen pedoman via AI (' . $lastErr . '). Silakan coba ulang.');
  }

  /**
   * @param  array<int, array<string, mixed>>  $parts
   * @param  array<string, mixed>  $genConfig
   */
  private function postGemini(string $endpoint, string $apiKey, array $parts, array $genConfig)
  {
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
      ->connectTimeout(6)
      ->timeout(self::REQUEST_TIMEOUT_SEC)
      ->post($endpoint, [
        'contents' => [['role' => 'user', 'parts' => $parts]],
        'generationConfig' => $genConfig,
      ]);
  }

    // =========================================================================
    // HELPER CACHE, PEMADATAN TEKS, PENYIMPANAN BERKAS, & METADATA
    // =========================================================================

  /**
   * @param  callable(): array<int, array<string, mixed>>  $callback
   * @return array{0: array<int, array<string, mixed>>, 1: bool}
   */
  private function rememberExtraction(string $cacheKey, callable $callback): array
  {
    $cached = Cache::get($cacheKey);
    if (is_array($cached) && $cached !== []) {
      return [$cached, true];
    }

    $result = $callback();
    if ($result !== []) {
      Cache::put($cacheKey, $result, now()->addMinutes(self::EXTRACT_CACHE_MINUTES));
    }

    return [$result, false];
  }

  /**
   * Membuang spasi berlebih, nomor halaman, dan header/footer berulang antar halaman PDF
   * agar token masukan lebih ramping dan respons AI jauh lebih cepat.
   */
  private function compactDocumentText(string $text, int $maxChars): string
  {
    $rawLines = preg_split('/\R/u', trim($text)) ?: [];
    $lineFreq = [];
    $cleaned = [];

    foreach ($rawLines as $line) {
      $c = trim(preg_replace('/[ \t]+/u', ' ', $line) ?? $line);
      if ($c === '') {
        continue;
      }
      // Buang baris nomor halaman murni ("1", "Halaman 2 dari 8", "- 3 -")
      if (preg_match('/^(?:halaman\s+\d+(?:\s*(?:dari|\/)\s*\d+)?|-?\s*\d+\s*-?)$/i', $c)) {
        continue;
      }
      $cleaned[] = $c;
      if (mb_strlen($c) <= 90 && !str_starts_with($c, '--- HALAMAN')) {
        $key = mb_strtolower($c);
        $lineFreq[$key] = ($lineFreq[$key] ?? 0) + 1;
      }
    }

    // Hapus baris kop/footer yang terulang >= 3 kali (pertahankan kemunculan pertama saja)
    $seenRepeated = [];
    $finalLines = [];
    foreach ($cleaned as $line) {
      $key = mb_strtolower($line);
      if (($lineFreq[$key] ?? 0) >= 3) {
        if (isset($seenRepeated[$key])) {
          continue;
        }
        $seenRepeated[$key] = true;
      }
      $finalLines[] = $line;
    }

    return mb_substr(implode("\n", $finalLines), 0, $maxChars);
  }

  /**
   * @return array{path: string, name: string, mime: string, size: int}
   */
  private function storeSourceFile(UploadedFile $file): array
  {
    if (!$file->isValid()) {
      throw new RuntimeException('Unggahan berkas sumber gagal: ' . $file->getErrorMessage());
    }

    $origName = $file->getClientOriginalName();
    $ext = strtolower($file->getClientOriginalExtension()) ?: 'bin';
    $mime = (string) ($file->getClientMimeType() ?: 'application/octet-stream');
    $size = (int) ($file->getSize() ?: 0);

    $safeBase = Str::slug(pathinfo($origName, PATHINFO_FILENAME)) ?: 'dokumen-pedoman';
    $storedName = date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '_' . Str::limit($safeBase, 40, '') . '.' . $ext;
    $relativePath = self::STORAGE_DIR . '/' . $storedName;

    $disk = Storage::disk('local');
    $targetDir = $disk->path(self::STORAGE_DIR);
    if (!is_dir($targetDir) && !@mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
      throw new RuntimeException('Folder penyimpanan dokumen pedoman tidak dapat dibuat.');
    }

    try {
      $moved = $file->move($targetDir, $storedName);
      $movedSize = @filesize((string) $moved->getPathname());
      if ($movedSize !== false) {
        $size = (int) $movedSize;
      }
    } catch (Throwable) {
      $disk->put($relativePath, $file->getContent());
    }

    return [
      'path' => $relativePath,
      'name' => mb_substr($origName, 0, 200),
      'mime' => mb_substr($mime, 0, 120),
      'size' => $size,
    ];
  }

  private function deleteSourceFileIfUnused(string $relativePath, int $ignoreId): void
  {
    $stillUsed = DB::table('ai_knowledge_bases')
      ->where('source_file_path', $relativePath)
      ->when($ignoreId > 0, fn($q) => $q->where('id', '!=', $ignoreId))
      ->exists();

    if ($stillUsed) {
      return;
    }

    foreach (['local', 'public'] as $diskName) {
      $disk = Storage::disk($diskName);
      if ($disk->exists($relativePath)) {
        $disk->delete($relativePath);
      }
    }
  }

  private function materializeUploadedFile(UploadedFile $file, string $ext): string
  {
    if (!$file->isValid()) {
      throw new RuntimeException('Unggahan berkas gagal: ' . $file->getErrorMessage());
    }

    $tmpDir = storage_path('framework/cache/mass-import-tmp');
    if (!is_dir($tmpDir) && !@mkdir($tmpDir, 0755, true) && !is_dir($tmpDir)) {
      throw new RuntimeException('Direktori sementara storage tidak dapat dibuat.');
    }

    $safeExt = preg_replace('/[^a-z0-9]/', '', strtolower($ext)) ?: 'bin';
    $tmpName = 'kb_' . date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $safeExt;
    $targetPath = $tmpDir . DIRECTORY_SEPARATOR . $tmpName;

    try {
      $moved = $file->move($tmpDir, $tmpName);
      $movedPath = (string) $moved->getPathname();
      if ($movedPath !== '' && is_file($movedPath) && is_readable($movedPath)) {
        return $movedPath;
      }
    } catch (Throwable) {
      // fallback
    }

    $rawPath = (string) $file->getPathname();
    if ($rawPath !== '' && is_file($rawPath) && is_readable($rawPath)) {
      if (@copy($rawPath, $targetPath) && is_file($targetPath)) {
        return $targetPath;
      }

      return $rawPath;
    }

    $content = $file->getContent();
    if ($content !== '' && @file_put_contents($targetPath, $content) !== false && is_file($targetPath)) {
      return $targetPath;
    }

    throw new RuntimeException('Berkas unggahan tidak dapat dibaca oleh server.');
  }

  /**
   * @return array{0: string, 1: array<int, array{mime_type: string, data: string}>, 2: bool}
   */
  private function extractWordContent(string $localPath): array
  {
    if (!class_exists(ZipArchive::class)) {
      throw new RuntimeException('Ekstensi PHP ZipArchive diperlukan untuk membaca dokumen Word (.docx).');
    }

    $zip = new ZipArchive();
    if ($zip->open($localPath) !== true) {
      throw new RuntimeException('Berkas Word (.docx) tidak dapat dibuka.');
    }

    $xml = $zip->getFromName('word/document.xml') ?: '';
    $embeddedImages = [];
    for ($i = 0; $i < $zip->numFiles; $i++) {
      $entry = (string) $zip->getNameIndex($i);
      if (str_starts_with($entry, 'word/media/')) {
        $imgExt = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
        if (in_array($imgExt, ['jpg', 'jpeg', 'png', 'webp'], true)) {
          $bin = $zip->getFromIndex($i);
          if (is_string($bin) && strlen($bin) > 3072) {
            $embeddedImages[] = $bin;
          }
        }
      }
    }
    $zip->close();

    $plainText = '';
    if (trim($xml) !== '') {
      $dom = new DOMDocument();
      $prev = libxml_use_internal_errors(true);
      $ok = @$dom->loadXML($xml);
      libxml_clear_errors();
      libxml_use_internal_errors($prev);

      if ($ok) {
        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
        $lines = [];
        $pNodes = $xpath->query('//w:p');
        if ($pNodes !== false) {
          foreach ($pNodes as $pNode) {
            $tNodes = $xpath->query('.//w:t', $pNode);
            $parts = [];
            if ($tNodes !== false) {
              foreach ($tNodes as $t) {
                $parts[] = $t->textContent;
              }
            }
            $line = trim(preg_replace('/\s+/u', ' ', implode(' ', $parts)) ?? '');
            if ($line !== '') {
              $lines[] = $line;
            }
          }
        }
        $plainText = implode("\n", $lines);
      }
    }

    $textLen = mb_strlen(preg_replace('/\s+/u', '', $plainText) ?? '');
    $isScan = $embeddedImages !== [] && $textLen < 120;
    $inlineParts = [];

    if ($isScan) {
      foreach (array_slice($embeddedImages, 0, self::MAX_OCR_IMAGES) as $bin) {
        $part = $this->binaryToCompressedInlineImage($bin);
        if ($part !== null) {
          $inlineParts[] = $part;
        }
      }
    }

    return [$plainText, $inlineParts, $isScan];
  }

  /**
   * @return array<int, array{id: int, nama: string, is_active: bool}>
   */
  public function getCategories(): array
  {
    $q = DB::table('kategori_pengaduan')->orderBy('nama_kategori');
    if (Schema::hasColumn('kategori_pengaduan', 'deleted_at')) {
      $q->whereNull('deleted_at');
    }

    return $q->get()->map(static fn(object $c): array => [
      'id' => (int) $c->id_kategori,
      'nama' => (string) $c->nama_kategori,
      'is_active' => !property_exists($c, 'is_active') || (bool) $c->is_active,
    ])->values()->all();
  }

  private function assertCategoryExists(int $catId): void
  {
    $exists = DB::table('kategori_pengaduan')
      ->where('id_kategori', $catId)
      ->when(Schema::hasColumn('kategori_pengaduan', 'deleted_at'), fn($q) => $q->whereNull('deleted_at'))
      ->exists();

    if (!$exists) {
      throw new RuntimeException('Bidang layanan yang dipilih tidak ditemukan.');
    }
  }

  private function assertCodeUnique(string $kode, ?int $ignoreId): void
  {
    $exists = DB::table('ai_knowledge_bases')
      ->where('kode_butir', $kode)
      ->when($ignoreId !== null, fn($q) => $q->where('id', '!=', $ignoreId))
      ->exists();

    if ($exists) {
      throw new RuntimeException("Kode butir \"{$kode}\" sudah digunakan. Gunakan kode lain atau kosongkan agar dibuat otomatis.");
    }
  }

  private function generateUniqueCode(?int $catId): string
  {
    $prefix = 'KB-GLB';
    if ($catId !== null) {
      $catName = (string) (DB::table('kategori_pengaduan')->where('id_kategori', $catId)->value('nama_kategori') ?? '');
      $letters = preg_replace('/[^A-Z]/', '', strtoupper($catName)) ?? '';
      $tag = strlen($letters) >= 3 ? substr($letters, 0, 3) : sprintf('B%02d', $catId);
      $prefix = 'KB-' . $tag;
    }

    $existingCodes = DB::table('ai_knowledge_bases')
      ->where('kode_butir', 'LIKE', $prefix . '-%')
      ->pluck('kode_butir')
      ->all();

    $maxNum = 0;
    foreach ($existingCodes as $code) {
      if (preg_match('/-(\d+)$/', (string) $code, $m)) {
        $maxNum = max($maxNum, (int) $m[1]);
      }
    }

    $next = $maxNum + 1;
    do {
      $candidate = sprintf('%s-%03d', $prefix, $next);
      $exists = DB::table('ai_knowledge_bases')->where('kode_butir', $candidate)->exists();
      $next++;
    } while ($exists);

    return $candidate;
  }

  /**
   * @param  array<int, array{id: int, nama: string}>  $categories
   */
  private function matchCategoryId(string $rawName, array $categories): ?int
  {
    $clean = mb_strtolower(trim($rawName), 'UTF-8');
    $clean = preg_replace('/\s*(?:&amp;|&|\/|\+)\s*/u', ' dan ', $clean) ?? $clean;
    $clean = trim(preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $clean) ?? $clean);
    if ($clean === '') {
      return null;
    }

    foreach ($categories as $cat) {
      $hay = mb_strtolower($cat['nama'], 'UTF-8');
      $hay = preg_replace('/\s*(?:&amp;|&|\/|\+)\s*/u', ' dan ', $hay) ?? $hay;
      if ($hay === $clean || str_contains($hay, $clean) || str_contains($clean, $hay)) {
        return $cat['id'];
      }
    }

    return null;
  }

  /**
   * @return array<string, mixed>
   */
  private function resolveSourceFileMeta(object $rec, int $id): array
  {
    $path = trim((string) ($rec->source_file_path ?? ''));
    if ($path === '') {
      return [
        'has_source' => false,
        'source_exists' => false,
        'source_name' => null,
        'source_ext' => null,
        'source_size_label' => null,
        'source_is_image' => false,
        'source_is_pdf' => false,
        'source_preview_url' => null,
        'source_download_url' => null,
      ];
    }

    $name = trim((string) ($rec->source_file_name ?? '')) ?: basename($path);
    $extLower = strtolower(pathinfo($name, PATHINFO_EXTENSION) ?: pathinfo($path, PATHINFO_EXTENSION));
    $mime = strtolower((string) ($rec->source_file_mime ?? ''));
    $isImage = in_array($extLower, self::IMAGE_EXTENSIONS, true) || str_starts_with($mime, 'image/');
    $isPdf = $extLower === 'pdf' || $mime === 'application/pdf';

    $exists = false;
    $bytes = (int) ($rec->source_file_size ?? 0);
    foreach (['local', 'public'] as $diskName) {
      $disk = Storage::disk($diskName);
      if ($disk->exists($path)) {
        $exists = true;
        if ($bytes <= 0) {
          $fs = @filesize($disk->path($path));
          if ($fs !== false) {
            $bytes = (int) $fs;
          }
        }
        break;
      }
    }

    return [
      'has_source' => true,
      'source_exists' => $exists,
      'source_name' => $name,
      'source_ext' => $extLower !== '' ? strtoupper($extLower) : 'FILE',
      'source_size_label' => $bytes > 0 ? $this->formatBytes($bytes) : null,
      'source_is_image' => $isImage,
      'source_is_pdf' => $isPdf,
      'source_preview_url' => $exists ? route('super_admin.knowledge.source.preview', ['id' => $id]) : null,
      'source_download_url' => $exists ? route('super_admin.knowledge.source.download', ['id' => $id]) : null,
    ];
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
    $bin = @file_get_contents($path);
    if (!is_string($bin) || $bin === '') {
      return null;
    }

    return $this->binaryToCompressedInlineImage($bin);
  }

  /**
   * Kompresi gambar ke maks 1024px JPEG q68 agar unggahan OCR ringan & cepat namun teks tetap terbaca jelas.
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
        $maxSide = 1024;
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
            imagejpeg($dst, null, 68);
            $jpegBin = (string) ob_get_clean();
            unset($src, $dst);
            if ($jpegBin !== '') {
              return ['mime_type' => 'image/jpeg', 'data' => base64_encode($jpegBin)];
            }
          } else {
            unset($src);
          }
        } else {
          unset($src);
        }
      }
    }

    return ['mime_type' => 'image/jpeg', 'data' => base64_encode($binary)];
  }

  private function truncateClean(string $text, int $limit): string
  {
    $single = preg_replace('/\s+/u', ' ', trim($text)) ?? trim($text);
    if (mb_strlen($single) <= $limit) {
      return $single;
    }

    return rtrim(mb_substr($single, 0, $limit)) . '…';
  }

  private function formatDateTimeIndo(?string $raw): string
  {
    if (empty($raw)) {
      return '–';
    }
    try {
      $dt = Carbon::parse($raw);
      $months = [
        1 => 'Jan',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Apr',
        5 => 'Mei',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Agu',
        9 => 'Sep',
        10 => 'Okt',
        11 => 'Nov',
        12 => 'Des',
      ];

      return $dt->format('d') . ' ' . ($months[$dt->month] ?? $dt->format('M')) . ' ' . $dt->format('Y') . ', ' . $dt->format('H:i');
    } catch (Throwable) {
      return (string) $raw;
    }
  }

  private function formatBytes(int $bytes): string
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
