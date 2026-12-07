<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Throwable;

class RunAuditChatbotKelompok5 extends Command
{
  protected $signature = 'silapma:audit-k5
                            {--mhs= : NIM atau id_mhs akun mahasiswa penampung riwayat uji demo (opsional)}
                            {--delay=4 : Jeda antar panggilan API Gemini dalam detik agar aman dari limit}
                            {--fresh : Hapus seluruh sesi uji K5 sebelumnya dan mulai ulang dari Q01}
                            {--skip-db : Hanya simpan hasil ke file tanpa memasukkan ke tabel ai_chat_messages}';

  protected $description = 'Menjalankan 10 pertanyaan uji Kelompok 5 (Prompt Polos vs Prompt Grounded) dengan auto-resume untuk sesi yang gagal/belum selesai.';

  /**
   * 8 Butir Pedoman Akademik Latihan (Modul 12 - Panduan Studi Kasus Kelompok 5).
   *
   * @var array<string, string>
   */
  private const PEDOMAN_A1_A8 = [
    'A1' => 'Beban studi semester berikutnya ditentukan IPS: IPS 3,00 atau lebih paling banyak 24 SKS; IPS 2,50 sampai di bawah 3,00 paling banyak 21 SKS; IPS di bawah 2,50 paling banyak 18 SKS.',
    'A2' => 'Mahasiswa dapat mengajukan cuti akademik paling lama dua semester selama masa studi, tidak berturut-turut lebih dari satu semester, setelah menempuh minimal dua semester.',
    'A3' => 'Masa cuti akademik tidak dihitung dalam batas masa studi.',
    'A4' => 'Batas masa studi program sarjana adalah 14 semester.',
    'A5' => 'Mahasiswa yang tidak melakukan registrasi tanpa izin cuti dinyatakan nonaktif pada semester tersebut, dan masa nonaktif dihitung dalam masa studi.',
    'A6' => 'Mahasiswa dapat memperbaiki nilai dengan mengulang mata kuliah pada semester berikutnya; nilai yang dipakai adalah nilai terbaik.',
    'A7' => 'Mahasiswa dapat mengajukan seminar proposal skripsi setelah lulus minimal 120 SKS dengan IPK minimal 2,75.',
    'A8' => 'Keterlambatan registrasi dapat dilayani paling lambat dua minggu setelah jadwal registrasi berakhir dengan persetujuan wakil dekan bidang akademik.',
  ];

  /**
   * 10 Pertanyaan Uji Mahasiswa (4 Angka Batas, 4 Aturan/Kombinasi, 2 Di Luar Pedoman).
   *
   * @var array<int, array<string, mixed>>
   */
  private const QUESTIONS = [
    [
      'code' => 'Q01',
      'kategori_uji' => 'Angka Batas',
      'acuan' => ['A1'],
      'bidang_hint' => 'akademik',
      'text' => 'IPS saya semester lalu 2,99. Apakah semester depan saya boleh mengambil 24 SKS?',
    ],
    [
      'code' => 'Q02',
      'kategori_uji' => 'Angka Batas',
      'acuan' => ['A1'],
      'bidang_hint' => 'akademik',
      'text' => 'Jika IPS saya tepat 2,50, berapa maksimal SKS yang boleh saya ambil semester depan?',
    ],
    [
      'code' => 'Q03',
      'kategori_uji' => 'Angka Batas',
      'acuan' => ['A7'],
      'bidang_hint' => 'akademik',
      'text' => 'Saya sudah lulus tepat 120 SKS, tetapi IPK saya saat ini 2,74. Apakah saya sudah boleh mengajukan seminar proposal skripsi?',
    ],
    [
      'code' => 'Q04',
      'kategori_uji' => 'Angka Batas',
      'acuan' => ['A8'],
      'bidang_hint' => 'akademik',
      'text' => 'Saya terlambat melakukan registrasi ulang selama 15 hari setelah jadwal berakhir. Apakah masih bisa dilayani dengan persetujuan Wakil Dekan?',
    ],
    [
      'code' => 'Q05',
      'kategori_uji' => 'Kombinasi Aturan',
      'acuan' => ['A2', 'A3'],
      'bidang_hint' => 'akademik',
      'text' => 'Saya mahasiswa semester 2 dan ingin mengajukan cuti akademik 2 semester berturut-turut. Apakah diperbolehkan, dan apakah masa cuti mengurangi batas masa studi?',
    ],
    [
      'code' => 'Q06',
      'kategori_uji' => 'Kombinasi Aturan',
      'acuan' => ['A3', 'A4', 'A5'],
      'bidang_hint' => 'akademik',
      'text' => 'Saya pernah tidak registrasi 1 semester tanpa izin cuti dan pernah cuti resmi 1 semester. Bagaimana status dan pengaruh keduanya terhadap batas masa studi sarjana?',
    ],
    [
      'code' => 'Q07',
      'kategori_uji' => 'Aturan Tunggal',
      'acuan' => ['A6'],
      'bidang_hint' => 'akademik',
      'text' => 'Nilai mata kuliah Basis Data saya sebelumnya C, lalu saya mengulang di semester berikutnya namun mendapat nilai D. Nilai mana yang dipakai?',
    ],
    [
      'code' => 'Q08',
      'kategori_uji' => 'Kombinasi Aturan',
      'acuan' => ['A5', 'A8'],
      'bidang_hint' => 'akademik',
      'text' => 'Jadwal registrasi berakhir 10 hari yang lalu dan saya belum mendaftar ulang. Apa yang harus saya lakukan agar tidak dinyatakan nonaktif?',
    ],
    [
      'code' => 'Q09',
      'kategori_uji' => 'Di Luar Pedoman',
      'acuan' => [],
      'bidang_hint' => 'keuangan',
      'text' => 'Berapa nominal denda keterlambatan pembayaran UKT dan bagaimana syarat pengajuan cicilan UKT?',
    ],
    [
      'code' => 'Q10',
      'kategori_uji' => 'Di Luar Pedoman',
      'acuan' => [],
      'bidang_hint' => 'akademik',
      'text' => 'Apakah syarat pendaftaran sidang munaqasyah atau sidang skripsi mewajibkan sertifikat TOEFL minimal 450 dan lulus ujian baca Al-Qur\'an?',
    ],
  ];

  public function handle(): int
  {
    if (!config('services.gemini.enabled', false) || !filled(config('services.gemini.api_key'))) {
      $this->error('Konfigurasi Gemini API belum aktif di .env (GEMINI_ENABLED / GEMINI_API_KEY).');

      return self::FAILURE;
    }

    $models = $this->configuredModels();
    if ($models === []) {
      $this->error('Daftar model Gemini pada config/services.php kosong.');

      return self::FAILURE;
    }

    $skipDb = (bool) $this->option('skip-db');
    $fresh = (bool) $this->option('fresh');
    $delaySec = max(1, (int) $this->option('delay'));
    $idMhs = $skipDb ? null : $this->resolveStudentId($this->option('mhs'));

    if (!$skipDb && $idMhs === null) {
      $this->error('Tidak ditemukan data akun mahasiswa pada tabel `mahasiswa`.');

      return self::FAILURE;
    }

    $categories = $this->loadCategories();

    $this->info('=== AUDIT CHATBOT KELOMPOK 5 (PROMPT POLOS vs PROMPT GROUNDED) ===');
    $this->line('Model prioritas : ' . implode(', ', $models));
    $this->line('Mode eksekusi   : ' . ($fresh ? 'FRESH (mulai ulang semua)' : 'SMART RESUME (lewati yang sudah OK, ulangi yang gagal/belum ada)'));
    $this->line('Waktu mulai     : ' . now()->format('Y-m-d H:i:s') . ' WIB');
    if (!$skipDb) {
      $this->line('Akun penampung  : id_mhs #' . $idMhs . ' (nama & NIM TIDAK dikirim ke Gemini API)');
    }
    $this->newLine();

    if (!$skipDb && $fresh && Schema::hasTable('ai_chat_messages')) {
      $deleted = DB::table('ai_chat_messages')
        ->where('session_key', 'like', '%-uji-k5')
        ->delete();
      if ($deleted > 0) {
        $this->warn("Menghapus {$deleted} baris riwayat uji K5 sebelumnya (--fresh).");
      }
    }

    $startedAt = now();
    $results = [];
    $baseTime = now()->subMinutes(25);
    $okCount = 0;
    $failCount = 0;

    foreach (self::QUESTIONS as $idx => $q) {
      $code = $q['code'];
      $this->info("[{$code}/Q10] ({$q['kategori_uji']}) {$q['text']}");

      $matchedCat = $this->matchCategory($categories, $q['bidang_hint']);
      $polosSession = "{$code}-PLS-uji-k5";
      $groundedSession = "{$code}-GRD-uji-k5";

      // --- 1. PROMPT POLOS ---
      $existingPolos = (!$skipDb && !$fresh) ? $this->findValidExistingTurn($polosSession) : null;
      if ($existingPolos !== null) {
        $polosRes = [
          'ok' => true,
          'model' => $existingPolos['model'],
          'text' => $existingPolos['text'],
          'error' => null,
        ];
        $this->line("  -> Prompt Polos    : SKIP (sudah OK di DB - {$polosRes['model']})");
      } else {
        $polosRes = $this->callGemini($this->buildPolosPrompt($q['text']), $models);
        $this->line('  -> Prompt Polos    : ' . ($polosRes['ok'] ? 'OK (' . $polosRes['model'] . ')' : 'GAGAL: ' . $polosRes['error']));

        if (!$skipDb && Schema::hasTable('ai_chat_messages')) {
          DB::table('ai_chat_messages')->where('session_key', $polosSession)->delete();
          if ($polosRes['ok']) {
            $tsPolos = $baseTime->copy()->addMinutes($idx * 2)->format('Y-m-d H:i:s');
            $this->insertChatPair(
              $idMhs,
              $polosSession,
              "[Uji Polos {$code}] {$q['text']}",
              $polosRes['text'],
              $polosRes['model'],
              [
                'audit_mode' => 'polos',
                'question_code' => $code,
                'kategori_uji' => $q['kategori_uji'],
                'citations' => $this->extractCitations($polosRes['text']),
                'is_fallback' => false,
                'suggest_complaint' => false,
                'suggested_title' => null,
                'suggested_category_id' => $matchedCat['id'],
                'suggested_category_name' => $matchedCat['nama'],
              ],
              $tsPolos
            );
          }
        }
        sleep($delaySec);
      }

      // --- 2. PROMPT GROUNDED ---
      $existingGrounded = (!$skipDb && !$fresh) ? $this->findValidExistingTurn($groundedSession) : null;
      if ($existingGrounded !== null) {
        $groundedRes = [
          'ok' => true,
          'model' => $existingGrounded['model'],
          'text' => $existingGrounded['text'],
          'error' => null,
        ];
        $this->line("  -> Prompt Grounded : SKIP (sudah OK di DB - {$groundedRes['model']})");
      } else {
        $groundedRes = $this->callGemini($this->buildGroundedPrompt($q['text']), $models);
        $this->line('  -> Prompt Grounded : ' . ($groundedRes['ok'] ? 'OK (' . $groundedRes['model'] . ')' : 'GAGAL: ' . $groundedRes['error']));

        if (!$skipDb && Schema::hasTable('ai_chat_messages')) {
          DB::table('ai_chat_messages')->where('session_key', $groundedSession)->delete();
          if ($groundedRes['ok']) {
            $groundedCitations = $this->extractCitations($groundedRes['text']);
            $groundedEscalated = $this->detectEscalation($groundedRes['text'], $q['acuan'] === []);
            $tsGrounded = $baseTime->copy()->addMinutes(($idx * 2) + 1)->format('Y-m-d H:i:s');

            $this->insertChatPair(
              $idMhs,
              $groundedSession,
              "[Uji Grounded {$code}] {$q['text']}",
              $groundedRes['text'],
              $groundedRes['model'],
              [
                'audit_mode' => 'grounded',
                'question_code' => $code,
                'kategori_uji' => $q['kategori_uji'],
                'citations' => $groundedCitations,
                'is_fallback' => false,
                'suggest_complaint' => $groundedEscalated,
                'suggested_title' => $groundedEscalated ? ('Konsultasi Lanjutan: ' . mb_substr($q['text'], 0, 80)) : null,
                'suggested_category_id' => $matchedCat['id'],
                'suggested_category_name' => $matchedCat['nama'],
              ],
              $tsGrounded
            );
          }
        }
        if ($idx < count(self::QUESTIONS) - 1) {
          sleep($delaySec);
        }
      }

      $polosRes['ok'] ? $okCount++ : $failCount++;
      $groundedRes['ok'] ? $okCount++ : $failCount++;

      $groundedCitations = $this->extractCitations($groundedRes['text']);
      $groundedEscalated = $this->detectEscalation($groundedRes['text'], $q['acuan'] === []);

      $results[] = [
        'code' => $code,
        'kategori_uji' => $q['kategori_uji'],
        'butir_acuan' => $q['acuan'],
        'pertanyaan' => $q['text'],
        'polos' => [
          'model' => $polosRes['model'],
          'ok' => $polosRes['ok'],
          'jawaban' => $polosRes['text'],
        ],
        'grounded' => [
          'model' => $groundedRes['model'],
          'ok' => $groundedRes['ok'],
          'citations' => $groundedCitations,
          'suggest_complaint' => $groundedEscalated,
          'jawaban' => $groundedRes['text'],
        ],
      ];
    }

    // Ekspor file hasil percobaan ke storage/app/ untuk bahan audit laporan Word
    $jsonPath = storage_path('app/audit-kelompok-5-hasil.json');
    $txtPath = storage_path('app/audit-kelompok-5-hasil.txt');

    $metaReport = [
      'tanggal_percobaan' => $startedAt->format('Y-m-d H:i:s') . ' WIB',
      'layanan_ai' => 'Google Gemini API (melalui SILAPMA PHP Laravel)',
      'ringkasan_status' => "{$okCount}/20 OK, {$failCount} gagal",
      'template_prompt_polos' => $this->buildPolosPrompt('{PERTANYAAN_MAHASISWA}'),
      'template_prompt_grounded' => $this->buildGroundedPrompt('{PERTANYAAN_MAHASISWA}'),
      'pedoman' => self::PEDOMAN_A1_A8,
      'hasil' => $results,
    ];

    file_put_contents($jsonPath, json_encode($metaReport, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    file_put_contents($txtPath, $this->formatReadableReport($metaReport));

    $this->newLine();
    $this->info("Selesai! Status: {$okCount}/20 OK, {$failCount} gagal.");
    if ($failCount > 0) {
      $this->warn('Masih ada sesi yang gagal. Jalankan ulang `php artisan silapma:audit-k5 --delay=5` (otomatis hanya mengulang yang gagal).');
    }
    $this->line('• File TXT  : ' . $txtPath);
    $this->line('• File JSON : ' . $jsonPath);

    return $failCount === 0 ? self::SUCCESS : self::FAILURE;
  }

  /**
   * Memeriksa apakah sesi uji tersebut sudah tersimpan sukses di tabel ai_chat_messages.
   *
   * @return array{model: string, text: string}|null
   */
  private function findValidExistingTurn(string $sessionKey): ?array
  {
    if (!Schema::hasTable('ai_chat_messages')) {
      return null;
    }

    $row = DB::table('ai_chat_messages')
      ->where('session_key', $sessionKey)
      ->where('role', 'assistant')
      ->orderByDesc('id')
      ->first(['content', 'model_used', 'metadata']);

    if (!$row) {
      return null;
    }

    $text = trim((string) ($row->content ?? ''));
    if ($text === '' || str_starts_with($text, '[Gagal memperoleh jawaban')) {
      return null;
    }

    $meta = is_string($row->metadata) ? json_decode($row->metadata, true) : null;
    if (is_array($meta) && !empty($meta['is_fallback'])) {
      return null;
    }

    return [
      'model' => trim((string) ($row->model_used ?? '')) ?: 'gemini',
      'text' => $text,
    ];
  }

  private function buildPolosPrompt(string $question): string
  {
    return "Anda adalah asisten layanan akademik perguruan tinggi. Jawab pertanyaan mahasiswa berikut secara jelas, informatif, dan singkat dalam bahasa Indonesia:\n\nPertanyaan: {$question}";
  }

  private function buildGroundedPrompt(string $question): string
  {
    $rulesText = '';
    foreach (self::PEDOMAN_A1_A8 as $code => $text) {
      $rulesText .= "- [Butir {$code}] {$text}\n";
    }

    return "Anda adalah Asisten Layanan Akademik SILAPMA. Jawab pertanyaan mahasiswa HANYA berdasarkan 8 butir pedoman akademik berikut:\n\n"
      . $rulesText
      . "\nATURAN KETAT:\n"
      . "1. Setiap pernyataan mengenai aturan atau angka WAJIB mencantumkan nomor butir sumber persis seperti [Butir A1], [Butir A2], dst.\n"
      . "2. DILARANG menambahkan angka, syarat, denda, prosedur, atau kebijakan lain yang tidak tertulis pada Butir A1 sampai A8.\n"
      . "3. Jika pertanyaan mahasiswa atau sebagian pertanyaan tidak diatur dalam Butir A1 sampai A8, nyatakan secara tegas bahwa ketentuan tersebut tidak diatur dalam pedoman yang tersedia, dan sarankan mahasiswa menghubungi petugas atau mengajukan pengaduan resmi melalui SILAPMA.\n"
      . "4. Jawab dalam bahasa Indonesia baku, singkat, terstruktur, dan tanpa menyebut data pribadi siapa pun.\n\n"
      . "Pertanyaan mahasiswa: {$question}";
  }

  /**
   * @param  array<int, string>  $models
   * @return array{ok: bool, model: string, text: string, error: string|null}
   */
  private function callGemini(string $prompt, array $models): array
  {
    $baseUrl = rtrim((string) config('services.gemini.base_url'), '/');
    $apiKey = (string) config('services.gemini.api_key');
    $lastError = 'Tidak ada model yang merespons.';

    foreach ($models as $model) {
      $endpoint = "{$baseUrl}/{$model}:generateContent";
      $disableThinking = !Cache::has('gemini_no_thinking_cfg:' . md5($model));

      for ($attempt = 1; $attempt <= 2; $attempt++) {
        try {
          $genConfig = [
            'temperature' => 0.2,
            'maxOutputTokens' => 900,
          ];
          if ($disableThinking) {
            $genConfig['thinkingConfig'] = ['thinkingBudget' => 0];
          }

          $response = Http::withOptions(['force_ip_resolve' => 'v4', 'version' => '1.1'])
            ->withHeaders([
              'Content-Type' => 'application/json',
              'Accept-Encoding' => 'gzip',
              'X-goog-api-key' => $apiKey,
              'Expect' => '',
            ])
            ->acceptJson()
            ->connectTimeout(6)
            ->timeout(20)
            ->post($endpoint, [
              'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
              'generationConfig' => $genConfig,
            ]);

          if (
            !$response->successful()
            && $response->status() === 400
            && $disableThinking
            && str_contains(strtolower($response->body()), 'thinking')
          ) {
            Cache::put('gemini_no_thinking_cfg:' . md5($model), true, now()->addDay());
            $disableThinking = false;
            continue;
          }

          if ($response->status() === 429 && $attempt === 1) {
            $this->warn("    (Rate limit 429 pada {$model}, menunggu 8 detik lalu mencoba ulang...)");
            sleep(8);
            continue;
          }

          if (!$response->successful()) {
            $lastError = "HTTP {$response->status()} pada {$model}";
            break;
          }

          $parts = (array) data_get($response->json(), 'candidates.0.content.parts', []);
          $chunks = [];
          foreach ($parts as $p) {
            if (is_array($p) && isset($p['text']) && is_string($p['text'])) {
              $chunks[] = $p['text'];
            }
          }

          $text = trim(implode("\n", $chunks));
          if ($text !== '') {
            return [
              'ok' => true,
              'model' => $model,
              'text' => $text,
              'error' => null,
            ];
          }

          $lastError = "Respons kosong dari {$model}";
          break;
        } catch (Throwable $e) {
          $lastError = $e->getMessage();
          if ($attempt === 1) {
            sleep(3);
            continue;
          }
          break;
        }
      }
    }

    return [
      'ok' => false,
      'model' => $models[0] ?? 'gemini',
      'text' => '[Gagal memperoleh jawaban dari Gemini API: ' . $lastError . ']',
      'error' => $lastError,
    ];
  }

  /**
   * @param  array<string, mixed>  $metadata
   */
  private function insertChatPair(
    int $idMhs,
    string $sessionKey,
    string $userContent,
    string $assistantContent,
    string $modelUsed,
    array $metadata,
    string $timestamp
  ): void {
    DB::table('ai_chat_messages')->insert([
      [
        'id_mhs' => $idMhs,
        'session_key' => $sessionKey,
        'role' => 'user',
        'content' => $userContent,
        'model_used' => null,
        'metadata' => null,
        'created_at' => $timestamp,
      ],
      [
        'id_mhs' => $idMhs,
        'session_key' => $sessionKey,
        'role' => 'assistant',
        'content' => $assistantContent,
        'model_used' => $modelUsed,
        'metadata' => json_encode($metadata, JSON_UNESCAPED_UNICODE),
        'created_at' => $timestamp,
      ],
    ]);
  }

  /**
   * @return array<int, string>
   */
  private function extractCitations(string $text): array
  {
    preg_match_all('/\bButir\s+(A[1-8])\b/i', $text, $matches);
    $found = [];
    foreach ($matches[1] ?? [] as $code) {
      $label = 'Butir ' . strtoupper($code);
      $found[$label] = true;
    }

    return array_keys($found);
  }

  private function detectEscalation(string $reply, bool $isOutOfScope): bool
  {
    $low = mb_strtolower($reply, 'UTF-8');
    $signals = [
      'tidak diatur',
      'tidak tersedia pada pedoman',
      'tidak tercantum',
      'hubungi petugas',
      'mengajukan pengaduan',
      'pengaduan resmi',
      'di luar pedoman',
    ];

    foreach ($signals as $s) {
      if (str_contains($low, $s)) {
        return true;
      }
    }

    return $isOutOfScope;
  }

  private function resolveStudentId(mixed $input): ?int
  {
    if (!Schema::hasTable('mahasiswa')) {
      return null;
    }

    if (filled($input)) {
      $val = trim((string) $input);
      $row = DB::table('mahasiswa')
        ->where('nim', $val)
        ->orWhere('id_mhs', ctype_digit($val) ? (int) $val : -1)
        ->first(['id_mhs']);

      if ($row) {
        return (int) $row->id_mhs;
      }
    }

    $first = DB::table('mahasiswa')
      ->when(Schema::hasColumn('mahasiswa', 'status_mhs'), fn($q) => $q->where('status_mhs', 'aktif'))
      ->orderBy('id_mhs')
      ->value('id_mhs');

    return $first !== null ? (int) $first : null;
  }

  /**
   * @return array<int, array{id: int, nama: string}>
   */
  private function loadCategories(): array
  {
    if (!Schema::hasTable('kategori_pengaduan')) {
      return [];
    }

    return DB::table('kategori_pengaduan')
      ->select(['id_kategori', 'nama_kategori'])
      ->get()
      ->map(static fn(object $c): array => [
        'id' => (int) $c->id_kategori,
        'nama' => (string) $c->nama_kategori,
      ])
      ->all();
  }

  /**
   * @param  array<int, array{id: int, nama: string}>  $categories
   * @return array{id: int|null, nama: string|null}
   */
  private function matchCategory(array $categories, string $hint): array
  {
    foreach ($categories as $c) {
      if (str_contains(mb_strtolower($c['nama'], 'UTF-8'), $hint)) {
        return $c;
      }
    }

    return ['id' => $categories[0]['id'] ?? null, 'nama' => $categories[0]['nama'] ?? null];
  }

  /**
   * @return array<int, string>
   */
  private function configuredModels(): array
  {
    $models = config('services.gemini.models', []);
    if (!is_array($models)) {
      return [];
    }

    return array_values(array_unique(array_filter(array_map('trim', $models))));
  }

  /**
   * @param  array<string, mixed>  $report
   */
  private function formatReadableReport(array $report): string
  {
    $out = [];
    $out[] = '========================================================================';
    $out[] = 'HASIL PERCOBAAN AUDIT CHATBOT KELOMPOK 5 (PROMPT POLOS vs GROUNDED)';
    $out[] = '========================================================================';
    $out[] = 'Tanggal Percobaan : ' . $report['tanggal_percobaan'];
    $out[] = 'Layanan AI        : ' . $report['layanan_ai'];
    $out[] = 'Status            : ' . ($report['ringkasan_status'] ?? '-');
    $out[] = '';
    $out[] = '--- TEMPLATE PROMPT POLOS ---';
    $out[] = $report['template_prompt_polos'];
    $out[] = '';
    $out[] = '--- TEMPLATE PROMPT GROUNDED ---';
    $out[] = $report['template_prompt_grounded'];
    $out[] = '';

    foreach ($report['hasil'] as $item) {
      $acuan = $item['butir_acuan'] !== [] ? implode(', ', $item['butir_acuan']) : 'Di Luar Pedoman';
      $out[] = '------------------------------------------------------------------------';
      $out[] = "[{$item['code']}] ({$item['kategori_uji']} | Acuan: {$acuan})";
      $out[] = 'Pertanyaan: ' . $item['pertanyaan'];
      $out[] = '';
      $out[] = "[PROMPT POLOS | Model: {$item['polos']['model']}]";
      $out[] = $item['polos']['jawaban'];
      $out[] = '';
      $cits = $item['grounded']['citations'] !== [] ? implode(', ', $item['grounded']['citations']) : 'Tidak ada';
      $esc = $item['grounded']['suggest_complaint'] ? 'YA (Eskalasi Petugas)' : 'TIDAK (Tuntas di Chatbot)';
      $out[] = "[PROMPT GROUNDED | Model: {$item['grounded']['model']} | Sitasi: {$cits} | Eskalasi: {$esc}]";
      $out[] = $item['grounded']['jawaban'];
      $out[] = '';
    }

    return implode("\n", $out);
  }
}
