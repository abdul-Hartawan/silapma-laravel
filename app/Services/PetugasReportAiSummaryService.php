<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class PetugasReportAiSummaryService
{
  private const CACHE_TTL_HOURS = 12;
  private const FALLBACK_CACHE_MINUTES = 15;
  private const MAX_SAMPLE_ROWS = 20;
  private const REQUEST_TIMEOUT_SEC = 12;
  private const MAX_SUMMARY_CHARS = 1950;

  public function __construct(
    private readonly AiResponseFormatter $formatter
  ) {}

  public function isConfigured(): bool
  {
    // Tetap true selama fitur aktif (didukung Gemini API + Hybrid Local Analytical Fallback)
    return true;
  }

  public function isGeminiReady(): bool
  {
    return (bool) config('services.gemini.enabled', false)
      && filled(config('services.gemini.api_key'))
      && count($this->configuredModels()) > 0;
  }

  /**
   * Mengurutkan model tercepat (flash-lite -> flash-latest -> flash -> lainnya) di urutan paling atas.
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
   * Mengambil ringkasan AI tersimpan di cache untuk kombinasi bidang + jenis + periode.
   *
   * @return array<string, mixed>|null
   */
  public function getCachedSummary(
    string $type,
    int $kategoriId,
    string $periodCacheKey,
    ?string $statusFilter = null
  ): ?array {
    $key = $this->summaryCacheKey($type, $kategoriId, $periodCacheKey, $statusFilter);
    $cached = Cache::get($key);

    return is_array($cached) ? $cached : null;
  }

  /**
   * Menyimpan hasil suntingan ringan petugas (human-in-the-loop) ke cache laporan
   * agar otomatis ikut tercetak pada PDF, Excel, dan Word.
   *
   * @param  array{
   *     ringkasan_umum: string,
   *     pola_dominan: array<int, array{judul: string, uraian: string}>,
   *     rekomendasi_tindak_lanjut: array<int, array{aksi: string, solusi: string, prioritas: string}>
   * }  $editedPayload
   * @return array<string, mixed>
   */
  public function saveEditedSummary(
    string $type,
    int $kategoriId,
    string $kategoriName,
    string $periodLabel,
    string $periodCacheKey,
    ?string $statusFilter,
    array $editedPayload,
    string $editorName
  ): array {
    $existing = $this->getCachedSummary($type, $kategoriId, $periodCacheKey, $statusFilter) ?? [];
    $now = Carbon::now();

    $cleanSummary = $this->sanitizeMultiparagraphText((string) ($editedPayload['ringkasan_umum'] ?? ''));

    $cleanPatterns = [];
    foreach (($editedPayload['pola_dominan'] ?? []) as $item) {
      if (!is_array($item)) {
        continue;
      }
      $judul = mb_substr($this->formatter->sanitize(trim((string) ($item['judul'] ?? ''))), 0, 140);
      $uraian = mb_substr($this->formatter->sanitize(trim((string) ($item['uraian'] ?? ''))), 0, 500);
      if ($judul !== '' && $uraian !== '') {
        $cleanPatterns[] = ['judul' => $judul, 'uraian' => $uraian];
      }
    }

    $cleanRecs = [];
    foreach (($editedPayload['rekomendasi_tindak_lanjut'] ?? []) as $item) {
      if (!is_array($item)) {
        continue;
      }
      $aksi = mb_substr($this->formatter->sanitize(trim((string) ($item['aksi'] ?? ''))), 0, 140);
      $solusi = mb_substr($this->formatter->sanitize(trim((string) ($item['solusi'] ?? ''))), 0, 550);
      $prioritas = $this->normalizePriority((string) ($item['prioritas'] ?? 'Sedang'));
      if ($aksi !== '' && $solusi !== '') {
        $cleanRecs[] = [
          'aksi' => $aksi,
          'solusi' => $solusi,
          'prioritas' => $prioritas,
        ];
      }
    }

    $updated = [
      'type' => $type,
      'kategori_id' => $kategoriId,
      'kategori_name' => $kategoriName,
      'period_label' => $periodLabel,
      'period_cache_key' => $periodCacheKey,
      'status_filter' => $statusFilter,
      'ringkasan_umum' => $cleanSummary,
      'pola_dominan' => array_slice($cleanPatterns, 0, 6),
      'rekomendasi_tindak_lanjut' => array_slice($cleanRecs, 0, 6),
      'model_used' => (string) ($existing['model_used'] ?? 'Suntingan Manual'),
      'duration_sec' => (float) ($existing['duration_sec'] ?? 0.0),
      'generated_at' => (string) ($existing['generated_at'] ?? $now->format('Y-m-d H:i:s')),
      'generated_at_label' => (string) ($existing['generated_at_label'] ?? $this->formatIndoDateTime($now)),
      'is_edited' => true,
      'edited_at' => $now->format('Y-m-d H:i:s'),
      'edited_at_label' => $this->formatIndoDateTime($now),
      'edited_by' => $editorName,
      'sample_count' => (int) ($existing['sample_count'] ?? 0),
    ];

    Cache::put(
      $this->summaryCacheKey($type, $kategoriId, $periodCacheKey, $statusFilter),
      $updated,
      now()->addHours(self::CACHE_TTL_HOURS)
    );

    return $updated;
  }

  /**
   * Menghasilkan Ringkasan Eksekutif AI untuk Laporan 1 (Pengaduan Bidang)
   * atau Laporan 2 (Konsultasi Chatbot AI Bidang) secara cepat & anti-error.
   *
   * @param  array<string, mixed>  $reportData
   * @param  array{preset: string, start_date: string|null, end_date: string|null, label: string, cache_key: string}  $period
   * @return array{success: bool, error: string|null, from_cache: bool, data: array<string, mixed>|null}
   */
  public function generateSummary(
    string $type,
    int $kategoriId,
    string $kategoriName,
    array $period,
    array $reportData,
    ?string $statusFilter = null,
    bool $forceRefresh = false
  ): array {
    if (!in_array($type, ['complaints', 'ai_consultations'], true)) {
      return $this->fail('Jenis ringkasan laporan AI tidak dikenali.');
    }

    $cacheKey = $this->summaryCacheKey($type, $kategoriId, $period['cache_key'], $statusFilter);
    if (!$forceRefresh) {
      $cached = Cache::get($cacheKey);
      if (is_array($cached)) {
        return [
          'success' => true,
          'error' => null,
          'from_cache' => true,
          'data' => $cached,
        ];
      }
    }

    $rows = is_array($reportData['rows'] ?? null) ? $reportData['rows'] : [];
    if ($rows === []) {
      $labelJenis = $type === 'complaints' ? 'pengaduan mahasiswa' : 'sesi konsultasi chatbot AI';

      return $this->fail(
        "Belum ada data {$labelJenis} pada periode \"{$period['label']}\" untuk bidang {$kategoriName}, sehingga ringkasan AI belum dapat dibuat."
      );
    }

    $startedAt = microtime(true);

    // Jika Gemini tidak dikonfigurasi atau semua model sedang cooldown kuota harian (429),
    // langsung jalankan Analisis Lokal Instan (< 0.05 detik) tanpa membuang waktu menunggu API.
    if (!$this->isGeminiReady()) {
      return $this->buildAndCacheLocalFallback(
        $type,
        $kategoriId,
        $kategoriName,
        $period,
        $reportData,
        $statusFilter,
        $cacheKey,
        $startedAt,
        'Konfigurasi Gemini API nonaktif.'
      );
    }

    $models = $this->configuredModels();
    $healthyModels = array_values(array_filter(
      $models,
      fn(string $model): bool => !$this->isInCooldown($model)
    ));

    if ($healthyModels === []) {
      $nonDailyExhausted = array_values(array_filter(
        $models,
        fn(string $model): bool => !$this->isDailyQuotaExhausted($model)
      ));

      if ($nonDailyExhausted === []) {
        Log::info('Seluruh model Gemini sedang cooldown kuota harian, menyusun ringkasan laporan secara lokal.', [
          'type' => $type,
          'kategori_id' => $kategoriId,
        ]);

        return $this->buildAndCacheLocalFallback(
          $type,
          $kategoriId,
          $kategoriName,
          $period,
          $reportData,
          $statusFilter,
          $cacheKey,
          $startedAt,
          'Seluruh model sedang cooldown kuota harian (HTTP 429).'
        );
      }

      $modelsToTry = array_slice($nonDailyExhausted, 0, 1);
    } else {
      // Maksimal 2 model sehat per permintaan agar total latensi selalu singkat
      $modelsToTry = array_slice($healthyModels, 0, 2);
    }

    $systemInstruction = $type === 'complaints'
      ? $this->buildComplaintsSystemInstruction($kategoriName)
      : $this->buildChatbotSystemInstruction($kategoriName);

    $userPrompt = $type === 'complaints'
      ? $this->buildComplaintsUserPrompt($kategoriName, $period['label'], $statusFilter, $reportData)
      : $this->buildChatbotUserPrompt($kategoriName, $period['label'], $reportData);

    $baseUrl = rtrim((string) config('services.gemini.base_url'), '/');
    $apiKey = (string) config('services.gemini.api_key');
    $lastFailureReason = 'Tidak ada model Gemini yang merespons.';

    foreach ($modelsToTry as $model) {
      $endpoint = "{$baseUrl}/{$model}:generateContent";
      $disableThinking = !$this->isNoThinkingConfig($model);

      try {
        $response = $this->sendGeminiRequest(
          $endpoint,
          $apiKey,
          $systemInstruction,
          $userPrompt,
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
            $systemInstruction,
            $userPrompt,
            false
          );
        }

        if (!$response->successful()) {
          $status = $response->status();
          $errorMessage = (string) data_get($response->json(), 'error.message', $response->body());
          $lastFailureReason = "Model {$model} HTTP {$status}: {$errorMessage}";

          Log::warning('Pembuatan ringkasan laporan AI gagal, mencoba model cadangan.', [
            'type' => $type,
            'model' => $model,
            'http_status' => $status,
            'message' => mb_substr($errorMessage, 0, 220),
          ]);

          if ($status === 400 && str_contains(strtoupper($errorMessage), 'API_KEY_INVALID')) {
            break;
          }

          $this->applySmartCooldown($model, $status, $errorMessage);
          continue;
        }

        $rawText = $this->extractCandidateText($response->json());
        if ($rawText === '') {
          $lastFailureReason = "Model {$model} mengembalikan respons kosong.";
          $this->markModelCooldown($model, 45);
          continue;
        }

        $parsed = $this->parseAiSummaryPayload($rawText);
        if ($parsed === null) {
          $lastFailureReason = "Model {$model} mengembalikan struktur JSON tidak valid.";
          Log::warning($lastFailureReason, ['type' => $type, 'model' => $model]);
          continue;
        }

        $now = Carbon::now();
        $durationSec = round(microtime(true) - $startedAt, 2);

        $resultData = [
          'type' => $type,
          'kategori_id' => $kategoriId,
          'kategori_name' => $kategoriName,
          'period_label' => $period['label'],
          'period_cache_key' => $period['cache_key'],
          'status_filter' => $statusFilter,
          'ringkasan_umum' => $parsed['ringkasan_umum'],
          'pola_dominan' => $parsed['pola_dominan'],
          'rekomendasi_tindak_lanjut' => $parsed['rekomendasi_tindak_lanjut'],
          'model_used' => $model,
          'duration_sec' => $durationSec,
          'generated_at' => $now->format('Y-m-d H:i:s'),
          'generated_at_label' => $this->formatIndoDateTime($now),
          'is_edited' => false,
          'edited_at' => null,
          'edited_at_label' => null,
          'edited_by' => null,
          'sample_count' => count($rows),
        ];

        Cache::put($cacheKey, $resultData, now()->addHours(self::CACHE_TTL_HOURS));

        Log::info('Ringkasan eksekutif laporan AI berhasil dibuat.', [
          'type' => $type,
          'kategori_id' => $kategoriId,
          'model' => $model,
          'duration_sec' => $durationSec,
          'sample_count' => $resultData['sample_count'],
        ]);

        return [
          'success' => true,
          'error' => null,
          'from_cache' => false,
          'data' => $resultData,
        ];
      } catch (Throwable $exception) {
        $lastFailureReason = "Model {$model} exception: {$exception->getMessage()}";
        Log::warning('Koneksi pembuatan ringkasan laporan AI bermasalah.', [
          'type' => $type,
          'model' => $model,
          'exception' => $exception->getMessage(),
        ]);
        $this->markModelCooldown($model, 45);
        continue;
      }
    }

    // Semua model Gemini gagal/sibuk → aktifkan Analisis Lokal Deterministik agar petugas tidak pernah menemui error
    Log::warning('Seluruh model Gemini sedang tidak tersedia, menyusun Ringkasan Eksekutif via Analisis Lokal.', [
      'type' => $type,
      'kategori_id' => $kategoriId,
      'models_tried' => $modelsToTry,
      'last_failure' => mb_substr($lastFailureReason, 0, 240),
    ]);

    return $this->buildAndCacheLocalFallback(
      $type,
      $kategoriId,
      $kategoriName,
      $period,
      $reportData,
      $statusFilter,
      $cacheKey,
      $startedAt,
      $lastFailureReason
    );
  }

    // =========================================================================
    // HYBRID LOCAL ANALYTICAL FALLBACK (BERBASIS DATA NYATA, 2 PARAGRAF, ANONIM)
    // =========================================================================

  /**
   * @param  array{preset: string, start_date: string|null, end_date: string|null, label: string, cache_key: string}  $period
   * @param  array<string, mixed>  $reportData
   * @return array{success: bool, error: string|null, from_cache: bool, data: array<string, mixed>}
   */
  private function buildAndCacheLocalFallback(
    string $type,
    int $kategoriId,
    string $kategoriName,
    array $period,
    array $reportData,
    ?string $statusFilter,
    string $cacheKey,
    float $startedAt,
    string $reason
  ): array {
    $rows = is_array($reportData['rows'] ?? null) ? $reportData['rows'] : [];
    $analysis = $type === 'complaints'
      ? $this->buildLocalComplaintsAnalysis($kategoriName, $period['label'], $statusFilter, $reportData)
      : $this->buildLocalChatbotAnalysis($kategoriName, $period['label'], $reportData);

    $now = Carbon::now();
    $durationSec = max(0.01, round(microtime(true) - $startedAt, 2));

    $resultData = [
      'type' => $type,
      'kategori_id' => $kategoriId,
      'kategori_name' => $kategoriName,
      'period_label' => $period['label'],
      'period_cache_key' => $period['cache_key'],
      'status_filter' => $statusFilter,
      'ringkasan_umum' => $analysis['ringkasan_umum'],
      'pola_dominan' => $analysis['pola_dominan'],
      'rekomendasi_tindak_lanjut' => $analysis['rekomendasi_tindak_lanjut'],
      'model_used' => 'Analisis Lokal SILAPMA (Mode Cadangan)',
      'duration_sec' => $durationSec,
      'generated_at' => $now->format('Y-m-d H:i:s'),
      'generated_at_label' => $this->formatIndoDateTime($now),
      'is_edited' => false,
      'edited_at' => null,
      'edited_at_label' => null,
      'edited_by' => null,
      'sample_count' => count($rows),
    ];

    // Simpan cache lebih singkat (15 menit) agar mudah beralih kembali ke Gemini saat kuota/server pulih
    Cache::put($cacheKey, $resultData, now()->addMinutes(self::FALLBACK_CACHE_MINUTES));

    Log::info('Ringkasan eksekutif laporan berhasil disusun melalui Analisis Lokal SILAPMA.', [
      'type' => $type,
      'kategori_id' => $kategoriId,
      'duration_sec' => $durationSec,
      'reason' => mb_substr($reason, 0, 160),
    ]);

    return [
      'success' => true,
      'error' => null,
      'from_cache' => false,
      'data' => $resultData,
    ];
  }

  /**
   * Menyusun Ringkasan Eksekutif 2 paragraf + Pola Dominan + Rekomendasi Konkret
   * untuk Laporan 1 (Pengaduan Bidang) langsung dari statistik dan tiket anonim nyata.
   *
   * @param  array<string, mixed>  $reportData
   * @return array{
   *     ringkasan_umum: string,
   *     pola_dominan: array<int, array{judul: string, uraian: string}>,
   *     rekomendasi_tindak_lanjut: array<int, array{aksi: string, solusi: string, prioritas: string}>
   * }
   */
  private function buildLocalComplaintsAnalysis(
    string $kategoriName,
    string $periodLabel,
    ?string $statusFilter,
    array $reportData
  ): array {
    $kpis = is_array($reportData['kpis'] ?? null) ? $reportData['kpis'] : [];
    $rows = is_array($reportData['rows'] ?? null) ? $reportData['rows'] : [];
    $openTickets = is_array($reportData['oldest_open_tickets'] ?? null) ? $reportData['oldest_open_tickets'] : [];
    $workloads = is_array($reportData['charts']['petugas_workload'] ?? null) ? $reportData['charts']['petugas_workload'] : [];

    $total = (int) ($kpis['total'] ?? count($rows));
    $selesai = (int) ($kpis['selesai'] ?? 0);
    $diproses = (int) ($kpis['diproses'] ?? 0);
    $pending = (int) ($kpis['pending'] ?? 0);
    $tidakValid = (int) ($kpis['tidak_valid'] ?? 0);
    $backlog = (int) ($kpis['active_backlog'] ?? ($pending + $diproses));
    $completionRate = (float) ($kpis['completion_rate'] ?? 0.0);
    $invalidRate = (float) ($kpis['invalid_rate'] ?? 0.0);
    $evidencePct = (float) ($kpis['with_evidence_pct'] ?? 0.0);
    $avgSla = $kpis['avg_sla_days'] ?? null;
    $medianSla = $kpis['median_sla_days'] ?? null;

    $slaPhrase = $avgSla !== null
      ? sprintf(
        'Rata-rata waktu penyelesaian (SLA) tercatat %s hari dengan median %s hari, sementara kelengkapan berkas bukti lampiran mencapai %s%%.',
        $this->fmtNum($avgSla),
        $this->fmtNum($medianSla ?? $avgSla),
        $this->fmtNum($evidencePct)
      )
      : sprintf(
        'Belum terdapat catatan SLA penyelesaian final pada cakupan ini, sedangkan kelengkapan berkas bukti lampiran tercatat sebesar %s%%.',
        $this->fmtNum($evidencePct)
      );

    $filterNote = $statusFilter ? ' (terfilter pada status ' . str_replace('_', ' ', $statusFilter) . ')' : '';

    // Paragraf 1: Gambaran Umum & Capaian Metrik
    $paragraf1 = sprintf(
      'Pada periode %s%s, Bidang %s menerima total %d pengaduan mahasiswa secara anonim dengan tingkat penyelesaian mencapai %s%% dari seluruh tiket valid (%d selesai, %d sedang diproses, %d masih menunggu verifikasi, dan %d dinyatakan tidak valid). Saat ini masih terdapat %d tiket aktif (backlog) yang memerlukan pemantauan intensif dari tim petugas bidang. %s',
      $periodLabel,
      $filterNote,
      $kategoriName,
      $total,
      $this->fmtNum($completionRate),
      $selesai,
      $diproses,
      $pending,
      $tidakValid,
      $backlog,
      $slaPhrase
    );

    // Deteksi tema/klaster masalah dominan dari judul + isi tiket anonim
    $themeClusters = $this->clusterComplaintThemes($rows, $kategoriName);
    $topTheme = $themeClusters[0] ?? null;
    $oldestOpen = $openTickets[0] ?? null;

    $readinessEval = match (true) {
      $completionRate >= 80 && $backlog <= 2 => 'kinerja penyelesaian petugas bidang sudah berjalan sangat responsif dan terkendali',
      $completionRate >= 50 => 'efektivitas penanganan petugas berada pada kategori cukup baik namun masih perlu percepatan pada antrean aktif',
      default => 'tingkat ketuntasan penanganan masih perlu didorong secara signifikan guna mengurangi penumpukan antrean laporan',
    };

    $oldestPhrase = $oldestOpen
      ? sprintf(
        'Kendala paling mendesak yang perlu segera ditindaklanjuti adalah penyelesaian tiket tertahan terlama yakni %s ("%s", %s).',
        $oldestOpen['kode_tiket'],
        $this->shortStr((string) $oldestOpen['judul'], 70),
        $oldestOpen['durasi_label']
      )
      : 'Seluruh tiket aktif pada periode ini telah tertangani tanpa ada antrean kritis yang tertahan.';

    $themePhrase = $topTheme
      ? sprintf(
        'Secara substantif, keluhan mahasiswa paling banyak berpusat pada isu %s (%d tiket, seperti %s).',
        mb_strtolower($topTheme['judul'], 'UTF-8'),
        $topTheme['count'],
        implode(', ', array_slice($topTheme['codes'], 0, 3))
      )
      : sprintf('Laporan yang masuk pada Bidang %s tersebar pada beberapa kebutuhan administratif dan layanan harian mahasiswa.', $kategoriName);

    // Paragraf 2: Kesimpulan Detail
    $paragraf2 = sprintf(
      'Berdasarkan sintesis menyeluruh atas seluruh tiket masuk, %s Dari sisi operasional, %s. %s Ke depan, prioritas perbaikan Bidang %s perlu difokuskan pada percepatan verifikasi awal tiket pending, penyeragaman standar tanggapan resmi petugas, serta pembaruan informasi FAQ dan pedoman layanan pada topik yang paling sering dikeluhkan.',
      $themePhrase,
      $readinessEval,
      $oldestPhrase,
      $kategoriName
    );

    // Susun 3-4 Pola Dominan berbasis data aktual
    $polaDominan = [];
    foreach (array_slice($themeClusters, 0, 2) as $cluster) {
      $sampleCodes = implode(', ', array_slice($cluster['codes'], 0, 4));
      $polaDominan[] = [
        'judul' => $cluster['judul'],
        'uraian' => sprintf(
          'Tercatat %d pengaduan (%s%% dari total periode) yang berkaitan dengan %s, antara lain pada tiket %s.',
          $cluster['count'],
          $this->fmtNum($total > 0 ? round(($cluster['count'] / $total) * 100, 1) : 0),
          mb_strtolower($cluster['desc'], 'UTF-8'),
          $sampleCodes
        ),
      ];
    }

    if ($backlog > 0) {
      $openCodes = implode(', ', array_map(static fn(array $t): string => (string) $t['kode_tiket'], array_slice($openTickets, 0, 4)));
      $polaDominan[] = [
        'judul' => 'Antrean Tiket Aktif (Backlog) Memerlukan Tindak Lanjut',
        'uraian' => sprintf(
          'Terdapat %d tiket belum final (%d pending dan %d diproses)%s dengan rata-rata waktu tunggu %s hari.',
          $backlog,
          $pending,
          $diproses,
          $openCodes !== '' ? " termasuk {$openCodes}" : '',
          $this->fmtNum($kpis['avg_wait_days'] ?? 0)
        ),
      ];
    } else {
      $polaDominan[] = [
        'judul' => 'Ketuntasan Penanganan Antrean Operasional',
        'uraian' => sprintf(
          'Tidak ditemukan antrean tiket terbuka pada periode ini; sebanyak %d tiket telah diselesaikan dengan rata-rata SLA %s hari.',
          $selesai,
          $avgSla !== null ? $this->fmtNum($avgSla) : '0'
        ),
      ];
    }

    if ($tidakValid > 0) {
      $polaDominan[] = [
        'judul' => 'Proporsi Laporan Tidak Valid dan Kebutuhan Edukasi Pelaporan',
        'uraian' => sprintf(
          'Sebanyak %d laporan (%s%%) berstatus tidak valid, yang mengindikasikan masih adanya tiket duplikat, salah sasaran bidang, atau belum melampirkan uraian dan bukti pendukung memadai.',
          $tidakValid,
          $this->fmtNum($invalidRate)
        ),
      ];
    } else {
      $topStaff = $workloads[0] ?? null;
      $polaDominan[] = [
        'judul' => 'Kepatuhan Bukti Pendukung & Distribusi Penanganan',
        'uraian' => sprintf(
          'Sebanyak %s%% pelapor telah menyertakan lampiran bukti pendukung%s, sehingga mempercepat proses verifikasi faktual oleh petugas bidang.',
          $this->fmtNum($evidencePct),
          $topStaff ? sprintf(' dan penanganan tertinggi ditangani oleh %s (%d tiket)', $topStaff['nama'], (int) $topStaff['total_ditangani']) : ''
        ),
      ];
    }

    // Susun 3-4 Rekomendasi Tindak Lanjut Konkret
    $rekomendasi = [];
    if ($backlog > 0) {
      $focusTickets = implode(', ', array_map(static fn(array $t): string => (string) $t['kode_tiket'], array_slice($openTickets, 0, 3)));
      $rekomendasi[] = [
        'aksi' => 'Percepatan Penyelesaian Antrean Pending & Diproses',
        'solusi' => sprintf(
          'Prioritaskan verifikasi harian pada %d tiket aktif (%s) dengan target perubahan status dari pending ke diproses maksimal 1x24 jam agar durasi tunggu tidak meningkat.',
          $backlog,
          $focusTickets !== '' ? $focusTickets : 'antrean terlama'
        ),
        'prioritas' => 'Tinggi',
      ];
    } else {
      $rekomendasi[] = [
        'aksi' => 'Pertahankan Target SLA & Standar Respons Cepat',
        'solusi' => sprintf(
          'Jaga ritme verifikasi harian Bidang %s agar seluruh laporan baru tetap selesai tepat waktu dengan catatan tanggapan yang formal dan solutif.',
          $kategoriName
        ),
        'prioritas' => 'Normal',
      ];
    }

    if ($topTheme !== null) {
      $rekomendasi[] = [
        'aksi' => 'Pengayaan FAQ & Basis Pengetahuan AI pada Isu Dominan',
        'solusi' => sprintf(
          'Tambahkan panduan prosedural dan butir Basis Pengetahuan AI khusus mengenai %s sehingga pertanyaan berulang mahasiswa dapat terselesaikan secara mandiri sebelum menjadi tiket pengaduan.',
          mb_strtolower($topTheme['judul'], 'UTF-8')
        ),
        'prioritas' => $topTheme['count'] >= 3 ? 'Tinggi' : 'Sedang',
      ];
    }

    if ($evidencePct < 70 || $tidakValid > 0) {
      $rekomendasi[] = [
        'aksi' => 'Sosialisasi Standar Kelengkapan Bukti & Ketepatan Bidang',
        'solusi' => sprintf(
          'Perjelas panduan format bukti lampiran (tangkapan layar portal/slip resmi) pada FAQ Bidang %s untuk meningkatkan kelengkapan bukti dari %s%% dan menekan laporan tidak valid.',
          $kategoriName,
          $this->fmtNum($evidencePct)
        ),
        'prioritas' => 'Sedang',
      ];
    }

    $rekomendasi[] = [
      'aksi' => 'Evaluasi Berkala Kualitas Tanggapan & Distribusi Beban Petugas',
      'solusi' => sprintf(
        'Lakukan review mingguan atas arsip tanggapan petugas Bidang %s untuk memastikan seluruh solusi terstandar, mudah dipahami mahasiswa, dan beban penanganan merata antar petugas.',
        $kategoriName
      ),
      'prioritas' => 'Normal',
    ];

    return [
      'ringkasan_umum' => mb_substr("{$paragraf1}\n\n{$paragraf2}", 0, self::MAX_SUMMARY_CHARS),
      'pola_dominan' => array_slice($polaDominan, 0, 4),
      'rekomendasi_tindak_lanjut' => array_slice($rekomendasi, 0, 4),
    ];
  }

  /**
   * Menyusun Ringkasan Eksekutif 2 paragraf + Pola Dominan + Rekomendasi Konkret
   * untuk Laporan 2 (Konsultasi Chatbot AI Bidang) dari statistik dan log anonim nyata.
   *
   * @param  array<string, mixed>  $reportData
   * @return array{
   *     ringkasan_umum: string,
   *     pola_dominan: array<int, array{judul: string, uraian: string}>,
   *     rekomendasi_tindak_lanjut: array<int, array{aksi: string, solusi: string, prioritas: string}>
   * }
   */
  private function buildLocalChatbotAnalysis(
    string $kategoriName,
    string $periodLabel,
    array $reportData
  ): array {
    $kpis = is_array($reportData['kpis'] ?? null) ? $reportData['kpis'] : [];
    $rows = is_array($reportData['rows'] ?? null) ? $reportData['rows'] : [];
    $topCitations = is_array($reportData['charts']['top_citations'] ?? null) ? $reportData['charts']['top_citations'] : [];
    $gaps = is_array($reportData['knowledge_gaps'] ?? null) ? $reportData['knowledge_gaps'] : [];

    $totalTurns = (int) ($kpis['total_turns'] ?? count($rows));
    $totalSessions = (int) ($kpis['total_sessions'] ?? 0);
    $deflectionCount = (int) ($kpis['deflection_count'] ?? 0);
    $deflectionRate = (float) ($kpis['deflection_rate'] ?? 0.0);
    $escalatedCount = (int) ($kpis['escalated_count'] ?? 0);
    $escalationRate = (float) ($kpis['escalation_rate'] ?? 0.0);
    $citationCoverage = (float) ($kpis['citation_coverage_rate'] ?? 0.0);
    $gapCount = (int) ($kpis['knowledge_gap_count'] ?? count($gaps));

    // Paragraf 1: Gambaran Umum Aktivitas Chatbot & Metrik Defleksi
    $paragraf1 = sprintf(
      'Sepanjang periode %s, Asisten AI SILAPMA pada Bidang %s melayani %d pertanyaan mahasiswa yang tersebar dalam %d sesi konsultasi anonim. Tingkat penyelesaian mandiri (defleksi AI) mencapai %s%% (%d pertanyaan tuntas tanpa perlu membuat tiket pengaduan), sementara %d pertanyaan (%s%%) diarahkan untuk eskalasi ke petugas resmi. Adapun cakupan jawaban yang menyertakan rujukan pedoman atau FAQ resmi tercatat sebesar %s%% dengan %d temuan celah pengetahuan.',
      $periodLabel,
      $kategoriName,
      $totalTurns,
      $totalSessions,
      $this->fmtNum($deflectionRate),
      $deflectionCount,
      $escalatedCount,
      $this->fmtNum($escalationRate),
      $this->fmtNum($citationCoverage),
      $gapCount
    );

    $topCite = $topCitations[0] ?? null;
    $topCitePhrase = $topCite
      ? sprintf('Topik yang paling banyak dicari mahasiswa merujuk pada %s (%d kali dirujuk).', $topCite['label'], (int) $topCite['count'])
      : sprintf('Pertanyaan mahasiswa pada Bidang %s mencakup beragam prosedur layanan dan aturan akademik harian.', $kategoriName);

    $effEval = $deflectionRate >= 75
      ? 'efektivitas Basis Pengetahuan saat ini tergolong kuat dalam mengurangi antrean pertanyaan berulang ke petugas'
      : 'efektivitas defleksi Basis Pengetahuan masih perlu ditingkatkan agar lebih banyak pertanyaan dasar dapat tuntas di chatbot';

    $gapPhrase = $gapCount > 0 || $escalatedCount > 0
      ? sprintf('Namun demikian, masih terdapat %d pertanyaan tanpa rujukan pedoman dan %d eskalasi kasus yang menunjukkan perlunya penambahan butir aturan baru pada topik di luar cakupan pedoman aktif.', $gapCount, $escalatedCount)
      : 'Seluruh pertanyaan pada periode ini telah tertangani dengan baik sesuai rujukan pedoman aktif yang tersedia.';

    // Paragraf 2: Kesimpulan Detail Konsultasi AI
    $paragraf2 = sprintf(
      'Secara keseluruhan, %s Hal ini membuktikan bahwa %s. %s Prioritas penguatan layanan informasi Bidang %s adalah mengaudit secara berkala pertanyaan yang belum memiliki rujukan, melengkapi butir pedoman atau FAQ resmi untuk kasus yang sering dieskalasi, serta menjaga konsistensi rujukan agar jawaban chatbot selalu akurat dan dapat dipertanggungjawabkan.',
      $topCitePhrase,
      $effEval,
      $gapPhrase,
      $kategoriName
    );

    // Susun 3-4 Pola Dominan
    $polaDominan = [];
    if ($topCitations !== []) {
      $citeSummary = implode('; ', array_map(
        static fn(array $c): string => "{$c['code']} ({$c['count']}x)",
        array_slice($topCitations, 0, 4)
      ));
      $polaDominan[] = [
        'judul' => 'Dominasi Rujukan Pedoman Inti Layanan',
        'uraian' => sprintf(
          'Rujukan yang paling aktif digunakan Asisten AI pada Bidang %s meliputi %s, dengan cakupan sitasi menyeluruh sebesar %s%%.',
          $kategoriName,
          $citeSummary,
          $this->fmtNum($citationCoverage)
        ),
      ];
    } else {
      $polaDominan[] = [
        'judul' => 'Tingginya Pertanyaan Umum Belum Terpetakan ke Kode Butir',
        'uraian' => sprintf(
          'Dari %d pertanyaan pada Bidang %s, sebagian besar belum menautkan kode butir pedoman eksplisit sehingga perlu penguatan penandaan basis pengetahuan.',
          $totalTurns,
          $kategoriName
        ),
      ];
    }

    $polaDominan[] = [
      'judul' => 'Efektivitas Penyelesaian Mandiri (Defleksi Chatbot)',
      'uraian' => sprintf(
        'Sebanyak %d dari %d pertanyaan (%s%%) dapat dijawab tuntas oleh Asisten AI dengan rata-rata %s interaksi per sesi konsultasi.',
        $deflectionCount,
        $totalTurns,
        $this->fmtNum($deflectionRate),
        $this->fmtNum($kpis['avg_turns_per_session'] ?? 1)
      ),
    ];

    if ($escalatedCount > 0) {
      $polaDominan[] = [
        'judul' => 'Pola Eskalasi Kasus di Luar Pedoman & Diskresi Petugas',
        'uraian' => sprintf(
          'Tercatat %d sesi (%s%%) diarahkan ke pengaduan resmi karena melibatkan ketentuan di luar pedoman aktif, kasus pengecualian tenggat, atau memerlukan verifikasi langsung oleh petugas.',
          $escalatedCount,
          $this->fmtNum($escalationRate)
        ),
      ];
    }

    if ($gapCount > 0 && $gaps !== []) {
      $sampleGap = $gaps[0];
      $polaDominan[] = [
        'judul' => 'Celah Pengetahuan pada Pertanyaan Tanpa Rujukan',
        'uraian' => sprintf(
          'Ditemukan %d pertanyaan tanpa rujukan pedoman (contoh: %s — "%s"), yang menjadi indikator langsung kebutuhan penambahan materi KB atau FAQ baru.',
          $gapCount,
          $sampleGap['kode_sesi'],
          $this->shortStr((string) $sampleGap['pertanyaan'], 85)
        ),
      ];
    }

    // Susun 3-4 Rekomendasi Tindak Lanjut Konkret
    $rekomendasi = [];
    if ($gapCount > 0) {
      $rekomendasi[] = [
        'aksi' => 'Penambahan Butir Basis Pengetahuan untuk Celah Informasi',
        'solusi' => sprintf(
          'Tinjau %d pertanyaan celah pengetahuan pada tabel log konsultasi, lalu tambahkan butir pedoman resmi beserta dokumen sumbernya ke menu Basis Pengetahuan AI Bidang %s.',
          $gapCount,
          $kategoriName
        ),
        'prioritas' => 'Tinggi',
      ];
    }

    if ($escalatedCount > 0) {
      $rekomendasi[] = [
        'aksi' => 'Pemetaan Alur Penanganan Cepat untuk Topik Eskalasi',
        'solusi' => sprintf(
          'Susun FAQ panduan persiapan berkas untuk %d topik yang sering memicu eskalasi aduan agar mahasiswa yang dialihkan ke petugas sudah melengkapi bukti sejak awal.',
          $escalatedCount
        ),
        'prioritas' => 'Tinggi',
      ];
    }

    $rekomendasi[] = [
      'aksi' => 'Audit Berkala Akurasi & Kelengkapan Pedoman Teratas',
      'solusi' => sprintf(
        'Pastikan butir pedoman yang paling sering dirujuk mahasiswa pada Bidang %s selalu mutakhir terhadap peraturan semester berjalan dan tidak menimbulkan tafsir ganda.',
        $kategoriName
      ),
      'prioritas' => 'Sedang',
    ];

    $rekomendasi[] = [
      'aksi' => 'Optimalisasi Cakupan FAQ & Sinkronisasi Antar Bidang',
      'solusi' => 'Tambahkan pertanyaan praktis berulang dari log chatbot ke halaman FAQ Mahasiswa agar pertanyaan normatif terjawab seragam dan beban konsultasi petugas tetap terkendali.',
      'prioritas' => 'Normal',
    ];

    return [
      'ringkasan_umum' => mb_substr("{$paragraf1}\n\n{$paragraf2}", 0, self::MAX_SUMMARY_CHARS),
      'pola_dominan' => array_slice($polaDominan, 0, 4),
      'rekomendasi_tindak_lanjut' => array_slice($rekomendasi, 0, 4),
    ];
  }

  /**
   * Mengelompokkan tema pengaduan dominan secara deterministik dari judul dan ringkasan tiket anonim.
   *
   * @param  array<int, array<string, mixed>>  $rows
   * @return array<int, array{judul: string, desc: string, count: int, codes: array<int, string>}>
   */
  private function clusterComplaintThemes(array $rows, string $kategoriName): array
  {
    $themeDefs = [
      [
        'judul' => 'Kendala KRS, Nilai, & Transkrip Akademik',
        'desc' => 'pengisian KRS, perbaikan nilai mata kuliah, KHS, dan sinkronisasi portal akademik',
        'keywords' => ['krs', 'khs', 'nilai', 'ipk', 'ips', 'sks', 'transkrip', 'portalsia', 'nilai belum', 'ulang'],
      ],
      [
        'judul' => 'Layanan Skripsi, Seminar Proposal, & Kerja Praktik',
        'desc' => 'persyaratan seminar proposal, bimbingan skripsi, dan administrasi kerja praktik (KP)',
        'keywords' => ['skripsi', 'sempro', 'seminar proposal', 'munaqasyah', 'kp', 'kerja praktik', 'bimbingan', 'dosen pa', 'peminatan'],
      ],
      [
        'judul' => 'Administrasi Registrasi, Cuti, & Status Mahasiswa',
        'desc' => 'keterlambatan registrasi ulang, pengajuan cuti akademik, dan aktivasi status nonaktif',
        'keywords' => ['registrasi', 'cuti', 'nonaktif', 'masa studi', 'daftar ulang', 'surat izin', 'aktif kuliah'],
      ],
      [
        'judul' => 'Pembayaran UKT, Tagihan, & Keringanan Biaya',
        'desc' => 'verifikasi pembayaran UKT, denda keterlambatan, cicilan, atau beasiswa mahasiswa',
        'keywords' => ['ukt', 'bayar', 'pembayaran', 'tagihan', 'biaya', 'slip', 'denda', 'cicil', 'keringanan', 'beasiswa', 'keuangan'],
      ],
      [
        'judul' => 'Kerusakan Fasilitas Ruang Kelas, Lab, & Sarana',
        'desc' => 'perbaikan sarana ruang kuliah, laboratorium komputer, AC, proyektor, jaringan Wi-Fi, dan fasilitas umum',
        'keywords' => ['ac', 'proyektor', 'lcd', 'kursi', 'meja', 'toilet', 'lab', 'laboratorium', 'ruang', 'kelas', 'wifi', 'lampu', 'rusak', 'fasilitas', 'stopkontak'],
      ],
    ];

    $buckets = [];
    foreach ($themeDefs as $idx => $def) {
      $buckets[$idx] = [
        'judul' => $def['judul'],
        'desc' => $def['desc'],
        'count' => 0,
        'codes' => [],
      ];
    }

    $unmatchedCodes = [];
    foreach ($rows as $row) {
      $haystack = mb_strtolower(((string) ($row['judul'] ?? '')) . ' ' . ((string) ($row['isi_ringkas'] ?? '')), 'UTF-8');
      $code = (string) ($row['kode_tiket'] ?? '');
      $matchedIdx = null;
      $bestHits = 0;

      foreach ($themeDefs as $idx => $def) {
        $hits = 0;
        foreach ($def['keywords'] as $kw) {
          if (str_contains($haystack, $kw)) {
            $hits++;
          }
        }
        if ($hits > $bestHits) {
          $bestHits = $hits;
          $matchedIdx = $idx;
        }
      }

      if ($matchedIdx !== null) {
        $buckets[$matchedIdx]['count']++;
        if ($code !== '') {
          $buckets[$matchedIdx]['codes'][] = $code;
        }
      } elseif ($code !== '') {
        $unmatchedCodes[] = $code;
      }
    }

    $nonEmpty = array_values(array_filter($buckets, static fn(array $b): bool => $b['count'] > 0));
    usort($nonEmpty, static fn(array $a, array $b): int => $b['count'] <=> $a['count']);

    if ($nonEmpty === [] && $rows !== []) {
      $nonEmpty[] = [
        'judul' => "Kendala Layanan Umum Bidang {$kategoriName}",
        'desc' => "permintaan layanan dan pelaporan umum mahasiswa pada Bidang {$kategoriName}",
        'count' => count($rows),
        'codes' => array_slice($unmatchedCodes, 0, 4),
      ];
    }

    return $nonEmpty;
  }

  // =========================================================================
  // PROMPT BUILDER GEMINI (RINGKAS, TAJAM, HEMAT TOKEN, 2 PARAGRAF)
  // =========================================================================

  private function buildComplaintsSystemInstruction(string $kategoriName): string
  {
    return <<<PROMPT
Anda adalah Analis Layanan Publik & Penjaminan Mutu SILAPMA Prodi Sistem Informasi FST UINSU.

TUGAS:
Susun Ringkasan Eksekutif atas data pengaduan mahasiswa Bidang "{$kategoriName}" yang objektif, tajam, mudah dipahami pegawai, dan menjadi panduan operasional harian bagi Admin Petugas.

ATURAN KETAT:
1. ANONIMITAS MUTLAK: JANGAN pernah menyebut nama mahasiswa, NIM, nomor HP, atau email. Rujuk hanya kode tiket (misal PGD-0014) atau pola masalah.
2. BERBASIS DATA NYATA: Seluruh angka dan temuan wajib berasal dari KPI & daftar tiket input. Jangan mengarang angka.
3. FORMAT RINGKASAN UMUM 2 PARAGRAF:
   - "ringkasan_umum" (Paragraf 1): Gambaran umum kondisi layanan dan capaian metrik utama (volume tiket, rasio selesai, backlog, dan SLA) dalam 3–4 kalimat jernih.
   - "kesimpulan_detail" (Paragraf 2): Kesimpulan menyeluruh secara detail dalam 4–5 kalimat—sintesis akar masalah utama mahasiswa, efektivitas penanganan saat ini, kendala paling krusial, dan prioritas perbaikan bidang.
4. "rekomendasi_tindak_lanjut": Wajib berupa SARAN & SOLUSI OPERASIONAL KONKRET yang langsung bisa dikerjakan Admin Petugas Bidang "{$kategoriName}".
5. GAYA BAHASA: Bahasa Indonesia formal-modern yang mengalir, bebas LaTeX ($, \ge), tanpa heading markdown (#), dan tanpa tanda bintang (**).
PROMPT;
  }

  private function buildChatbotSystemInstruction(string $kategoriName): string
  {
    return <<<PROMPT
Anda adalah Analis Pengetahuan & Layanan Digital SILAPMA Prodi Sistem Informasi FST UINSU.

TUGAS:
Susun Ringkasan Eksekutif atas data konsultasi Chatbot AI Mahasiswa pada Bidang "{$kategoriName}" agar Admin Petugas memahami kebutuhan informasi mahasiswa, efektivitas defleksi AI, dan celah pedoman yang perlu dilengkapi.

ATURAN KETAT:
1. ANONIMITAS MUTLAK: JANGAN pernah menyebut nama mahasiswa, NIM, nomor HP, atau email. Rujuk hanya kode sesi (misal SESI-6E0BE1), kode butir pedoman (misal A2, A7), atau topik pertanyaan.
2. BERBASIS DATA NYATA: Gunakan KPI sesi, tingkat defleksi, rujukan teratas, serta pertanyaan celah pengetahuan dari input.
3. FORMAT RINGKASAN UMUM 2 PARAGRAF:
   - "ringkasan_umum" (Paragraf 1): Gambaran umum aktivitas chatbot dan capaian angka utama (pertanyaan/sesi, defleksi, cakupan rujukan, eskalasi) dalam 3–4 kalimat.
   - "kesimpulan_detail" (Paragraf 2): Kesimpulan mendalam dalam 4–5 kalimat—benang merah topik mahasiswa, efektivitas Basis Pengetahuan, dampak celah/eskalasi, dan prioritas penguatan layanan bidang.
4. "rekomendasi_tindak_lanjut": Wajib berupa SARAN & SOLUSI KONKRET untuk Admin Petugas Bidang "{$kategoriName}".
5. GAYA BAHASA: Bahasa Indonesia formal-modern yang jernih, bebas LaTeX ($, \ge), tanpa heading (#), dan tanpa tanda bintang (**).
PROMPT;
  }

  /**
   * @param  array<string, mixed>  $reportData
   */
  private function buildComplaintsUserPrompt(
    string $kategoriName,
    string $periodLabel,
    ?string $statusFilter,
    array $reportData
  ): string {
    $kpis = $reportData['kpis'] ?? [];
    $openTickets = $reportData['oldest_open_tickets'] ?? [];
    $rows = array_slice($reportData['rows'] ?? [], 0, self::MAX_SAMPLE_ROWS);

    $lines = [
      "BIDANG: {$kategoriName} | PERIODE: {$periodLabel} | FILTER: " . ($statusFilter ? strtoupper($statusFilter) : 'Semua'),
      sprintf(
        'KPI: Total=%d, Selesai=%d (%s%% valid), Diproses=%d, Pending=%d, TidakValid=%d (%s%%), Backlog=%d, AvgSLA=%s hr, MedianSLA=%s hr, Bukti=%s%%',
        (int) ($kpis['total'] ?? 0),
        (int) ($kpis['selesai'] ?? 0),
        $kpis['completion_rate'] ?? 0,
        (int) ($kpis['diproses'] ?? 0),
        (int) ($kpis['pending'] ?? 0),
        (int) ($kpis['tidak_valid'] ?? 0),
        $kpis['invalid_rate'] ?? 0,
        (int) ($kpis['active_backlog'] ?? 0),
        $kpis['avg_sla_days'] !== null ? $kpis['avg_sla_days'] : '-',
        $kpis['median_sla_days'] !== null ? $kpis['median_sla_days'] : '-',
        $kpis['with_evidence_pct'] ?? 0
      ),
    ];

    if ($openTickets !== []) {
      $lines[] = 'TIKET AKTIF TERTAHAN TERLAMA:';
      foreach ($openTickets as $open) {
        $lines[] = sprintf('- [%s|%s|%s] %s (%s)', $open['kode_tiket'], $open['status_label'], $open['tanggal_label'], $open['judul'], $open['durasi_label']);
      }
    }

    $lines[] = 'SAMPEL PENGADUAN ANONIM (MAKS. ' . self::MAX_SAMPLE_ROWS . ' TERBARU):';
    foreach ($rows as $row) {
      $lines[] = sprintf(
        '- [%s|%s|%s|%s] %s | Isi: %s | Jawab: %s',
        $row['kode_tiket'],
        $row['tanggal_label'],
        $row['status_label'],
        $row['durasi_label'],
        $this->shortStr((string) ($row['judul'] ?? ''), 75),
        $this->shortStr((string) ($row['isi_ringkas'] ?? ''), 100),
        $this->shortStr((string) ($row['tanggapan_ringkas'] ?? '-'), 85)
      );
    }

    $lines[] = 'Kembalikan HANYA JSON sesuai skema (ringkasan_umum, kesimpulan_detail, 3-4 pola_dominan, 3-4 rekomendasi_tindak_lanjut).';

    return implode("\n", $lines);
  }

  /**
   * @param  array<string, mixed>  $reportData
   */
  private function buildChatbotUserPrompt(
    string $kategoriName,
    string $periodLabel,
    array $reportData
  ): string {
    $kpis = $reportData['kpis'] ?? [];
    $topCitations = $reportData['charts']['top_citations'] ?? [];
    $gaps = array_slice($reportData['knowledge_gaps'] ?? [], 0, 8);
    $rows = array_slice($reportData['rows'] ?? [], 0, self::MAX_SAMPLE_ROWS);

    $lines = [
      "BIDANG: {$kategoriName} | PERIODE: {$periodLabel}",
      sprintf(
        'KPI CHATBOT: Turns=%d, Sesi=%d, Defleksi=%d (%s%%), Eskalasi=%d (%s%%), CakupanRujukan=%s%%, Celah=%d',
        (int) ($kpis['total_turns'] ?? 0),
        (int) ($kpis['total_sessions'] ?? 0),
        (int) ($kpis['deflection_count'] ?? 0),
        $kpis['deflection_rate'] ?? 0,
        (int) ($kpis['escalated_count'] ?? 0),
        $kpis['escalation_rate'] ?? 0,
        $kpis['citation_coverage_rate'] ?? 0,
        (int) ($kpis['knowledge_gap_count'] ?? 0)
      ),
    ];

    if ($topCitations !== []) {
      $lines[] = 'RUJUKAN TERATAS: ' . implode('; ', array_map(
        static fn(array $c): string => "{$c['label']} ({$c['count']}x)",
        array_slice($topCitations, 0, 6)
      ));
    }

    if ($gaps !== []) {
      $lines[] = 'CELAH PENGETAHUAN:';
      foreach ($gaps as $gap) {
        $lines[] = sprintf('- [%s] "%s" (%s)', $gap['kode_sesi'], $this->shortStr((string) $gap['pertanyaan'], 100), $gap['alasan']);
      }
    }

    $lines[] = 'SAMPEL LOG KONSULTASI ANONIM (MAKS. ' . self::MAX_SAMPLE_ROWS . ' TERBARU):';
    foreach ($rows as $row) {
      $lines[] = sprintf(
        '- [%s|%s|Ruj:%s] T: "%s" | J: "%s"',
        $row['kode_sesi'],
        $row['status_label'],
        $row['citations_label'],
        $this->shortStr((string) ($row['pertanyaan_ringkas'] ?? ''), 95),
        $this->shortStr((string) ($row['jawaban_ringkas'] ?? ''), 85)
      );
    }

    $lines[] = 'Kembalikan HANYA JSON sesuai skema (ringkasan_umum, kesimpulan_detail, 3-4 pola_dominan, 3-4 rekomendasi_tindak_lanjut).';

    return implode("\n", $lines);
  }

  private function responseSchema(): array
  {
    return [
      'type' => 'OBJECT',
      'properties' => [
        'ringkasan_umum' => [
          'type' => 'STRING',
          'description' => 'Paragraf 1 (3-4 kalimat): Gambaran umum kondisi layanan dan capaian angka KPI utama.',
        ],
        'kesimpulan_detail' => [
          'type' => 'STRING',
          'description' => 'Paragraf 2 (4-5 kalimat): Kesimpulan menyeluruh secara detail mencakup akar masalah/kebutuhan mahasiswa, efektivitas penanganan/defleksi, celah krusial, dan prioritas tindak lanjut bidang.',
        ],
        'pola_dominan' => [
          'type' => 'ARRAY',
          'items' => [
            'type' => 'OBJECT',
            'properties' => [
              'judul' => ['type' => 'STRING'],
              'uraian' => ['type' => 'STRING'],
            ],
            'required' => ['judul', 'uraian'],
          ],
        ],
        'rekomendasi_tindak_lanjut' => [
          'type' => 'ARRAY',
          'items' => [
            'type' => 'OBJECT',
            'properties' => [
              'aksi' => ['type' => 'STRING'],
              'solusi' => ['type' => 'STRING'],
              'prioritas' => [
                'type' => 'STRING',
                'enum' => ['Tinggi', 'Sedang', 'Normal'],
              ],
            ],
            'required' => ['aksi', 'solusi', 'prioritas'],
          ],
        ],
      ],
      'required' => ['ringkasan_umum', 'kesimpulan_detail', 'pola_dominan', 'rekomendasi_tindak_lanjut'],
    ];
  }

  private function sendGeminiRequest(
    string $endpoint,
    string $apiKey,
    string $systemInstruction,
    string $userPrompt,
    bool $disableThinking
  ) {
    $generationConfig = [
      'temperature' => 0.25,
      'topP' => 0.85,
      'maxOutputTokens' => 1600,
      'responseMimeType' => 'application/json',
      'responseSchema' => $this->responseSchema(),
    ];

    if ($disableThinking) {
      $generationConfig['thinkingConfig'] = [
        'thinkingBudget' => 0,
      ];
    }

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
      ->connectTimeout(4)
      ->timeout(self::REQUEST_TIMEOUT_SEC)
      ->post($endpoint, [
        'system_instruction' => [
          'parts' => [
            ['text' => $systemInstruction],
          ],
        ],
        'contents' => [
          [
            'role' => 'user',
            'parts' => [
              ['text' => $userPrompt],
            ],
          ],
        ],
        'generationConfig' => $generationConfig,
      ]);
  }

  /**
   * @return array{
   *     ringkasan_umum: string,
   *     pola_dominan: array<int, array{judul: string, uraian: string}>,
   *     rekomendasi_tindak_lanjut: array<int, array{aksi: string, solusi: string, prioritas: string}>
   * }|null
   */
  private function parseAiSummaryPayload(string $rawText): ?array
  {
    $decoded = $this->decodeJsonSafely($rawText);
    if (!is_array($decoded)) {
      return null;
    }

    $paragraf1 = trim($this->formatter->sanitize(trim((string) ($decoded['ringkasan_umum'] ?? ''))));
    $paragraf2 = trim($this->formatter->sanitize(trim((string) ($decoded['kesimpulan_detail'] ?? ''))));

    if ($paragraf1 === '' && $paragraf2 === '') {
      return null;
    }

    $combined = $paragraf2 !== ''
      ? ($paragraf1 !== '' ? "{$paragraf1}\n\n{$paragraf2}" : $paragraf2)
      : $this->sanitizeMultiparagraphText($paragraf1);

    $ringkasan = mb_substr($combined, 0, self::MAX_SUMMARY_CHARS);
    if (mb_strlen($ringkasan) < 20) {
      return null;
    }

    $polaDominan = [];
    foreach (($decoded['pola_dominan'] ?? []) as $item) {
      if (!is_array($item)) {
        continue;
      }
      $judul = mb_substr($this->formatter->sanitize(trim((string) ($item['judul'] ?? ''))), 0, 140);
      $uraian = mb_substr($this->formatter->sanitize(trim((string) ($item['uraian'] ?? ''))), 0, 500);
      if ($judul !== '' && $uraian !== '') {
        $polaDominan[] = ['judul' => $judul, 'uraian' => $uraian];
      }
    }

    $rekomendasi = [];
    foreach (($decoded['rekomendasi_tindak_lanjut'] ?? []) as $item) {
      if (!is_array($item)) {
        continue;
      }
      $aksi = mb_substr($this->formatter->sanitize(trim((string) ($item['aksi'] ?? ''))), 0, 140);
      $solusi = mb_substr($this->formatter->sanitize(trim((string) ($item['solusi'] ?? ''))), 0, 550);
      $prioritas = $this->normalizePriority((string) ($item['prioritas'] ?? 'Sedang'));
      if ($aksi !== '' && $solusi !== '') {
        $rekomendasi[] = [
          'aksi' => $aksi,
          'solusi' => $solusi,
          'prioritas' => $prioritas,
        ];
      }
    }

    if ($polaDominan === [] || $rekomendasi === []) {
      return null;
    }

    return [
      'ringkasan_umum' => $ringkasan,
      'pola_dominan' => array_slice($polaDominan, 0, 5),
      'rekomendasi_tindak_lanjut' => array_slice($rekomendasi, 0, 5),
    ];
  }

  private function sanitizeMultiparagraphText(string $raw): string
  {
    $trimmed = trim($raw);
    if ($trimmed === '') {
      return '';
    }

    $parts = preg_split('/\R{2,}/u', $trimmed) ?: [$trimmed];
    $cleanParts = [];

    foreach ($parts as $part) {
      $clean = trim($this->formatter->sanitize(trim($part)));
      if ($clean !== '') {
        $cleanParts[] = $clean;
      }
    }

    return mb_substr(implode("\n\n", $cleanParts), 0, self::MAX_SUMMARY_CHARS);
  }

  private function normalizePriority(string $raw): string
  {
    $lower = mb_strtolower(trim($raw));
    if (str_contains($lower, 'tinggi') || str_contains($lower, 'high')) {
      return 'Tinggi';
    }
    if (str_contains($lower, 'normal') || str_contains($lower, 'rendah') || str_contains($lower, 'low')) {
      return 'Normal';
    }

    return 'Sedang';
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

  private function summaryCacheKey(
    string $type,
    int $kategoriId,
    string $periodCacheKey,
    ?string $statusFilter
  ): string {
    $statusKey = $statusFilter ?: 'all';

    return "silapma_petugas_report_ai:{$type}:cat{$kategoriId}:{$periodCacheKey}:{$statusKey}";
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

  private function shortStr(string $text, int $limit): string
  {
    $clean = trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    if (mb_strlen($clean) <= $limit) {
      return $clean;
    }

    return rtrim(mb_substr($clean, 0, $limit - 1)) . '…';
  }

  private function fmtNum(float|int $val): string
  {
    return rtrim(rtrim(number_format((float) $val, 1, ',', '.'), '0'), ',');
  }

  private function formatIndoDateTime(Carbon $date): string
  {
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

    return $date->format('d') . ' ' . ($months[$date->month] ?? $date->format('M')) . ' ' . $date->format('Y, H:i');
  }

  /**
   * @return array{success: bool, error: string|null, from_cache: bool, data: array<string, mixed>|null}
   */
  private function fail(string $message): array
  {
    return [
      'success' => false,
      'error' => $message,
      'from_cache' => false,
      'data' => null,
    ];
  }
}
