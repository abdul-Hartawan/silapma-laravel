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
  private const MAX_SAMPLE_ROWS = 40;
  private const REQUEST_TIMEOUT_SEC = 35;
  private const MAX_SUMMARY_CHARS = 1950;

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
   * atau Laporan 2 (Konsultasi Chatbot AI Bidang).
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

    if (!$this->isConfigured()) {
      return $this->fail('Layanan Gemini AI belum aktif. Periksa konfigurasi GEMINI_API_KEY di file .env.');
    }

    $startedAt = microtime(true);
    $systemInstruction = $type === 'complaints'
      ? $this->buildComplaintsSystemInstruction($kategoriName)
      : $this->buildChatbotSystemInstruction($kategoriName);

    $userPrompt = $type === 'complaints'
      ? $this->buildComplaintsUserPrompt($kategoriName, $period['label'], $statusFilter, $reportData)
      : $this->buildChatbotUserPrompt($kategoriName, $period['label'], $reportData);

    $baseUrl = rtrim((string) config('services.gemini.base_url'), '/');
    $apiKey = (string) config('services.gemini.api_key');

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
            'message' => mb_substr($errorMessage, 0, 260),
          ]);

          if ($status === 400 && str_contains(strtoupper($errorMessage), 'API_KEY_INVALID')) {
            break;
          }

          if ($status === 429 || $status === 404) {
            if ($status === 429) {
              $quotaHitCount++;
            }
            $this->markModelCooldown($model, 600);
          } else {
            $this->markModelCooldown($model, 90);
          }

          continue;
        }

        $rawText = $this->extractCandidateText($response->json());
        if ($rawText === '') {
          $lastFailureReason = "Model {$model} mengembalikan respons kosong.";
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
          'sample_count' => min(count($rows), self::MAX_SAMPLE_ROWS),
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
        $this->markModelCooldown($model, 90);
        continue;
      }
    }

    Log::error('Seluruh model Gemini gagal membuat ringkasan laporan.', [
      'type' => $type,
      'kategori_id' => $kategoriId,
      'models_tried' => $modelsToTry,
      'last_failure' => $lastFailureReason,
    ]);

    if ($quotaHitCount > 0 && $quotaHitCount === count($modelsToTry)) {
      return $this->fail(
        'Kuota Gemini API sedang mencapai batas sementara (HTTP 429). Silakan tunggu beberapa menit lalu coba buat ringkasan kembali.'
      );
    }

    return $this->fail(
      'Gagal menyusun ringkasan AI saat ini. Pastikan koneksi internet stabil lalu coba klik ulang.'
    );
  }

  private function buildComplaintsSystemInstruction(string $kategoriName): string
  {
    return <<<PROMPT
Anda adalah Analis Layanan Publik & Penjaminan Mutu SILAPMA Program Studi Sistem Informasi, Fakultas Sains dan Teknologi UINSU.

TUGAS:
Susun Ringkasan Eksekutif atas data pengaduan mahasiswa pada Bidang "{$kategoriName}" yang objektif, tajam, mudah dipahami oleh pegawai administrasi, serta menjadi panduan operasional harian bagi Admin Petugas Bidang "{$kategoriName}".

ATURAN KETAT:
1. ANONIMITAS MUTLAK: JANGAN pernah menyebutkan nama mahasiswa, NIM, nomor HP, atau email. Rujuk hanya kode tiket (misal PGD-0014) atau pola masalahnya.
2. BERBASIS DATA NYATA: Setiap angka dan temuan wajib bersumber dari data statistik & daftar tiket yang diberikan. Jangan mengarang angka.
3. FORMAT RINGKASAN UMUM 2 PARAGRAF:
   - Field "ringkasan_umum" (Paragraf 1): Gambaran umum kondisi layanan dan capaian metrik utama (volume tiket, rasio selesai, backlog, dan SLA) dalam 3–4 kalimat ringkas dan jernih.
   - Field "kesimpulan_detail" (Paragraf 2): Kesimpulan menyeluruh atas seluruh pengaduan secara detail dalam 4–5 kalimat—jelaskan sintesis akar masalah utama mahasiswa, tingkat kesiapan/efektivitas penanganan petugas saat ini, kendala paling krusial yang perlu segera diatasi, dan arah prioritas perbaikan bidang.
4. PENANGANAN DATA PERCOBAAN/TIDAK VALID: Fokuskan analisis utama pada kendala substantif mahasiswa. Jika ditemukan tiket percobaan/tidak valid atau tanggapan petugas yang kurang formal, soroti secara profesional sebagai evaluasi tata kelola layanan dan standar komunikasi petugas.
5. BAGIAN "rekomendasi_tindak_lanjut": Wajib berupa SARAN & SOLUSI OPERASIONAL KONKRET yang bisa langsung dikerjakan oleh Admin Petugas Bidang "{$kategoriName}".
6. GAYA BAHASA: Bahasa Indonesia formal-modern yang jernih, mengalir, mudah dibaca pegawai, tanpa LaTeX ($, $$, \ge), tanpa markdown heading (#), dan tanpa simbol asterisk (**).
PROMPT;
  }

  private function buildChatbotSystemInstruction(string $kategoriName): string
  {
    return <<<PROMPT
Anda adalah Analis Pengetahuan & Layanan Digital SILAPMA Program Studi Sistem Informasi, Fakultas Sains dan Teknologi UINSU.

TUGAS:
Susun Ringkasan Eksekutif atas data konsultasi Chatbot AI Mahasiswa yang berkaitan dengan Bidang "{$kategoriName}" agar Admin Petugas mudah memahami tren kebutuhan informasi mahasiswa, efektivitas defleksi AI, dan celah pedoman yang perlu segera dilengkapi.

ATURAN KETAT:
1. ANONIMITAS MUTLAK: JANGAN pernah menyebutkan nama mahasiswa, NIM, nomor HP, atau email. Rujuk hanya kode sesi (misal SESI-6E0BE1), kode butir pedoman (misal A2, A12), atau topik pertanyaannya.
2. BERBASIS DATA NYATA: Gunakan statistik sesi, tingkat penyelesaian AI (defleksi), rujukan teratas, serta daftar pertanyaan tanpa rujukan (celah pengetahuan) yang tersedia pada input.
3. FORMAT RINGKASAN UMUM 2 PARAGRAF:
   - Field "ringkasan_umum" (Paragraf 1): Gambaran umum aktivitas konsultasi chatbot dan capaian angka utama (jumlah pertanyaan/sesi, persentase defleksi AI, cakupan rujukan, dan eskalasi) dalam 3–4 kalimat jernih.
   - Field "kesimpulan_detail" (Paragraf 2): Kesimpulan mendalam atas seluruh konsultasi AI secara detail dalam 4–5 kalimat—uraikan benang merah topik yang paling dibutuhkan mahasiswa, seberapa efektif Basis Pengetahuan saat ini menjawab kebutuhan tersebut, dampak celah pengetahuan atau eskalasi yang muncul, serta kesimpulan prioritas penguatan layanan informasi bidang.
4. BAGIAN "rekomendasi_tindak_lanjut": Wajib berupa SARAN & SOLUSI KONKRET untuk Admin Petugas Bidang "{$kategoriName}" (misalnya pembaruan butir Basis Pengetahuan, penambahan FAQ, atau antisipasi eskalasi).
5. GAYA BAHASA: Bahasa Indonesia formal-modern yang jernih, lugas, mudah dipahami pegawai, tanpa LaTeX ($, $$, \ge), tanpa markdown heading (#), dan tanpa simbol asterisk (**).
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
      "BIDANG: {$kategoriName}",
      "PERIODE LAPORAN: {$periodLabel}",
      'FILTER STATUS: ' . ($statusFilter ? strtoupper($statusFilter) : 'Semua Status'),
      '',
      'RINGKASAN KPI PENGADUAN:',
      '- Total Pengaduan: ' . ($kpis['total'] ?? 0),
      '- Selesai: ' . ($kpis['selesai'] ?? 0) . ' (' . ($kpis['completion_rate'] ?? 0) . '% dari tiket valid)',
      '- Diproses: ' . ($kpis['diproses'] ?? 0),
      '- Menunggu (Pending): ' . ($kpis['pending'] ?? 0),
      '- Tidak Valid: ' . ($kpis['tidak_valid'] ?? 0) . ' (' . ($kpis['invalid_rate'] ?? 0) . '%)',
      '- Backlog Aktif (Pending + Diproses): ' . ($kpis['active_backlog'] ?? 0),
      '- Rata-rata SLA Selesai: ' . ($kpis['avg_sla_days'] !== null ? $kpis['avg_sla_days'] . ' hari' : 'Belum ada') . ' | Median SLA: ' . ($kpis['median_sla_days'] !== null ? $kpis['median_sla_days'] . ' hari' : 'Belum ada'),
      '- Kelengkapan Bukti Lampiran: ' . ($kpis['with_evidence_pct'] ?? 0) . '%',
    ];

    if ($openTickets !== []) {
      $lines[] = '';
      $lines[] = 'TIKET AKTIF PALING LAMA TERTAHAN:';
      foreach ($openTickets as $open) {
        $lines[] = sprintf(
          '- [%s | %s | %s] %s (%s)',
          $open['kode_tiket'],
          $open['status_label'],
          $open['tanggal_label'],
          $open['judul'],
          $open['durasi_label']
        );
      }
    }

    $lines[] = '';
    $lines[] = 'DAFTAR PENGADUAN ANONIM (MAKS. ' . self::MAX_SAMPLE_ROWS . ' TERBARU):';
    foreach ($rows as $row) {
      $isiShort = mb_substr((string) ($row['isi_ringkas'] ?? ''), 0, 140);
      $respShort = mb_substr((string) ($row['tanggapan_ringkas'] ?? '–'), 0, 110);
      $lines[] = sprintf(
        '- [%s | %s | %s | Durasi: %s] Judul: %s | Ringkas: %s | Tanggapan: %s',
        $row['kode_tiket'],
        $row['tanggal_label'],
        $row['status_label'],
        $row['durasi_label'],
        $row['judul'],
        $isiShort,
        $respShort
      );
    }

    $lines[] = '';
    $lines[] = 'Susun: (1) ringkasan_umum sebagai Paragraf 1 (3-4 kalimat gambaran umum & metrik), (2) kesimpulan_detail sebagai Paragraf 2 (4-5 kalimat kesimpulan pengaduan secara detail, akar kendala, efektivitas penanganan, dan fokus prioritas), (3) 3-4 pola_dominan, dan (4) 3-4 rekomendasi_tindak_lanjut konkret untuk Admin Petugas. Kembalikan HANYA JSON sesuai skema.';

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
    $gaps = $reportData['knowledge_gaps'] ?? [];
    $rows = array_slice($reportData['rows'] ?? [], 0, self::MAX_SAMPLE_ROWS);

    $lines = [
      "BIDANG: {$kategoriName}",
      "PERIODE LAPORAN: {$periodLabel}",
      '',
      'RINGKASAN KPI KONSULTASI CHATBOT AI:',
      '- Total Pertanyaan (Turns): ' . ($kpis['total_turns'] ?? 0) . ' dalam ' . ($kpis['total_sessions'] ?? 0) . ' sesi konsultasi',
      '- Tuntas di AI (Defleksi): ' . ($kpis['deflection_count'] ?? 0) . ' (' . ($kpis['deflection_rate'] ?? 0) . '%)',
      '- Disarankan Eskalasi ke Pengaduan Resmi: ' . ($kpis['escalated_count'] ?? 0) . ' (' . ($kpis['escalation_rate'] ?? 0) . '%)',
      '- Cakupan Jawaban Berdasar Rujukan Pedoman/FAQ: ' . ($kpis['citation_coverage_rate'] ?? 0) . '%',
      '- Pertanyaan Celah Pengetahuan (Tanpa Rujukan / Fallback): ' . ($kpis['knowledge_gap_count'] ?? 0),
    ];

    if ($topCitations !== []) {
      $lines[] = '';
      $lines[] = 'BUTIR PEDOMAN / FAQ PALING SERING DIRUJUK AI:';
      foreach ($topCitations as $cite) {
        $lines[] = sprintf('- %s (%d kali dirujuk)', $cite['label'], (int) $cite['count']);
      }
    }

    if ($gaps !== []) {
      $lines[] = '';
      $lines[] = 'PERTANYAAN CELAH PENGETAHUAN (BELUM ADA RUJUKAN PEDOMAN):';
      foreach ($gaps as $gap) {
        $lines[] = sprintf('- [%s] "%s" (%s)', $gap['kode_sesi'], mb_substr((string) $gap['pertanyaan'], 0, 140), $gap['alasan']);
      }
    }

    $lines[] = '';
    $lines[] = 'LOG KONSULTASI ANONIM (MAKS. ' . self::MAX_SAMPLE_ROWS . ' TERBARU):';
    foreach ($rows as $row) {
      $lines[] = sprintf(
        '- [%s | %s | Rujukan: %s] Tanya: "%s" | Ringkas Jawab: "%s"',
        $row['kode_sesi'],
        $row['status_label'],
        $row['citations_label'],
        mb_substr((string) $row['pertanyaan_ringkas'], 0, 120),
        mb_substr((string) $row['jawaban_ringkas'], 0, 110)
      );
    }

    $lines[] = '';
    $lines[] = 'Susun: (1) ringkasan_umum sebagai Paragraf 1 (3-4 kalimat gambaran umum aktivitas & metrik defleksi), (2) kesimpulan_detail sebagai Paragraf 2 (4-5 kalimat kesimpulan konsultasi AI secara detail, benang merah kebutuhan mahasiswa, efektivitas pedoman, celah/eskalasi, dan prioritas penguatan bidang), (3) 3-4 pola_dominan, dan (4) 3-4 rekomendasi_tindak_lanjut konkret untuk Admin Petugas. Kembalikan HANYA JSON sesuai skema.';

    return implode("\n", $lines);
  }

  private function responseSchema(): array
  {
    return [
      'type' => 'OBJECT',
      'properties' => [
        'ringkasan_umum' => [
          'type' => 'STRING',
          'description' => 'Paragraf 1 (3 sampai 4 kalimat): Gambaran umum kondisi layanan dan capaian angka utama (KPI) periode laporan berdasarkan data nyata.',
        ],
        'kesimpulan_detail' => [
          'type' => 'STRING',
          'description' => 'Paragraf 2 (4 sampai 5 kalimat): Kesimpulan menyeluruh atas seluruh pengaduan atau konsultasi AI secara detail, meliputi sintesis akar masalah/kebutuhan utama mahasiswa, efektivitas penanganan atau defleksi saat ini, celah krusial, dan arah prioritas tindak lanjut bidang.',
        ],
        'pola_dominan' => [
          'type' => 'ARRAY',
          'description' => '3 sampai 4 pola masalah atau tema pertanyaan dominan.',
          'items' => [
            'type' => 'OBJECT',
            'properties' => [
              'judul' => [
                'type' => 'STRING',
                'description' => 'Judul singkat pola temuan (maks. 90 karakter).',
              ],
              'uraian' => [
                'type' => 'STRING',
                'description' => 'Penjelasan konkret 1-2 kalimat beserta konteks angka/kode rujukan.',
              ],
            ],
            'required' => ['judul', 'uraian'],
          ],
        ],
        'rekomendasi_tindak_lanjut' => [
          'type' => 'ARRAY',
          'description' => '3 sampai 4 saran dan solusi operasional konkret untuk admin petugas bidang.',
          'items' => [
            'type' => 'OBJECT',
            'properties' => [
              'aksi' => [
                'type' => 'STRING',
                'description' => 'Nama langkah tindak lanjut strategis (maks. 90 karakter).',
              ],
              'solusi' => [
                'type' => 'STRING',
                'description' => 'Uraian solusi praktis yang dapat langsung dilaksanakan oleh admin petugas (1-2 kalimat).',
              ],
              'prioritas' => [
                'type' => 'STRING',
                'enum' => ['Tinggi', 'Sedang', 'Normal'],
                'description' => 'Tingkat urgensi tindak lanjut.',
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
      'maxOutputTokens' => 2560,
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
    ])
      ->withHeaders([
        'Content-Type' => 'application/json',
        'X-goog-api-key' => $apiKey,
        'Expect' => '',
      ])
      ->acceptJson()
      ->connectTimeout(10)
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

  /**
   * Menjaga pemisah antar-paragraf (\n\n) tetap utuh saat sanitasi teks.
   */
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
