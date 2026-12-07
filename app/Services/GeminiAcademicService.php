<?php

namespace App\Services;

use App\Models\AiChatMessage;
use App\Models\AiKnowledgeBase;
use App\Models\Faq;
use App\Models\KategoriPengaduan;
use App\Models\Mahasiswa;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class GeminiAcademicService
{
  private const STATIC_CONTEXT_CACHE_KEY = 'silapma_ai_static_context_v1';

  public function __construct(
    private readonly AiResponseFormatter $formatter
  ) {}

  public static function clearKnowledgeCache(): void
  {
    try {
      Cache::forget(self::STATIC_CONTEXT_CACHE_KEY);
    } catch (Throwable) {
      // Abaikan bila driver cache sementara bermasalah
    }
  }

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
   * Menghasilkan balasan AI dengan konteks penuh sesi percakapan,
   * kontrol sapaan giliran pertama vs lanjutan, failover lintas model,
   * cooldown cache, dan force IPv4.
   *
   * @param  Collection<int, AiChatMessage>  $sessionHistory
   * @return array{
   *     reply: string,
   *     reply_html: string,
   *     citations: array<int, string>,
   *     suggest_complaint: bool,
   *     suggested_category_id: int|null,
   *     suggested_category_name: string|null,
   *     suggested_title: string|null,
   *     model_used: string|null,
   *     is_fallback: bool
   * }
   */
  public function generateReply(Mahasiswa $student, Collection $sessionHistory, string $userMessage): array
  {
    if (!$this->isConfigured()) {
      return $this->buildFallbackResponse(
        'Layanan Asisten AI sedang tidak aktif sementara. Anda tetap dapat memeriksa halaman **FAQ & Bantuan** atau langsung mengajukan laporan melalui tombol **Buat Pengaduan**.'
      );
    }

    $isFirstTurn = $sessionHistory->isEmpty();
    $staticContext = $this->getStaticContext();
    $systemInstruction = $this->buildSystemInstruction($student, $staticContext, $isFirstTurn);
    $contents = $this->buildConversationContents($sessionHistory, $userMessage);
    $models = $this->configuredModels();

    $healthyModels = array_values(array_filter(
      $models,
      fn(string $model): bool => !Cache::has($this->cooldownKey($model))
    ));
    $modelsToTry = $healthyModels !== [] ? $healthyModels : $models;

    $baseUrl = rtrim((string) config('services.gemini.base_url'), '/');
    $apiKey = (string) config('services.gemini.api_key');
    $timeout = max(6, (int) config('services.gemini.timeout', 12));

    $lastFailureReason = 'Tidak ada model yang merespons.';

    foreach ($modelsToTry as $model) {
      $endpoint = "{$baseUrl}/{$model}:generateContent";
      $disableThinking = !Cache::has($this->noThinkingConfigKey($model));

      try {
        $response = $this->sendRequest(
          $endpoint,
          $apiKey,
          $timeout,
          $systemInstruction,
          $contents,
          $disableThinking
        );

        // Jika model tertentu menolak parameter thinkingConfig (HTTP 400),
        // simpan preferensinya di cache lalu ulangi tanpa thinkingConfig.
        if (
          !$response->successful()
          && $response->status() === 400 && $disableThinking
          && str_contains(strtolower($response->body()), 'thinking')
        ) {
          $this->rememberNoThinkingConfig($model);
          $response = $this->sendRequest(
            $endpoint,
            $apiKey,
            $timeout,
            $systemInstruction,
            $contents,
            false
          );
        }

        if (!$response->successful()) {
          $status = $response->status();
          $errorMessage = (string) data_get($response->json(), 'error.message', $response->body());
          $errorStatus = (string) data_get($response->json(), 'error.status', '');
          $lastFailureReason = "Model {$model} HTTP {$status}: {$errorMessage}";

          Log::warning('Gemini model gagal merespons, mencoba model cadangan berikutnya.', [
            'model' => $model,
            'http_status' => $status,
            'error_status' => $errorStatus,
            'message' => mb_substr($errorMessage, 0, 300),
          ]);

          if ($status === 400 && str_contains(strtoupper($errorMessage), 'API_KEY_INVALID')) {
            break;
          }

          $this->markModelCooldown($model, $status === 404 ? 600 : 90);
          continue;
        }

        $rawText = $this->extractCandidateText($response->json());
        if ($rawText === '') {
          $lastFailureReason = "Model {$model} mengembalikan kandidat teks kosong.";
          Log::warning($lastFailureReason, ['model' => $model]);
          $this->markModelCooldown($model, 60);
          continue;
        }

        return $this->parseAndNormalizeReply(
          $rawText,
          $model,
          $staticContext['categories'],
          $student,
          $isFirstTurn
        );
      } catch (Throwable $exception) {
        $lastFailureReason = "Model {$model} exception: {$exception->getMessage()}";
        Log::warning('Koneksi ke model Gemini bermasalah, beralih ke model cadangan.', [
          'model' => $model,
          'exception' => $exception->getMessage(),
        ]);
        $this->markModelCooldown($model, 90);
        continue;
      }
    }

    Log::error('Seluruh model Gemini gagal melayani permintaan Asisten AI.', [
      'models_tried' => $modelsToTry,
      'last_failure' => $lastFailureReason,
      'id_mhs' => $student->id_mhs,
    ]);

    return $this->buildFallbackResponse(
      'Maaf, layanan Asisten AI sedang sibuk atau mengalami gangguan koneksi sementara. Silakan coba kirim ulang beberapa saat lagi, periksa halaman **FAQ & Bantuan**, atau ajukan laporan langsung melalui **Buat Pengaduan**.'
    );
  }

  private function sendRequest(
    string $endpoint,
    string $apiKey,
    int $timeout,
    string $systemInstruction,
    array $contents,
    bool $disableThinking
  ) {
    $generationConfig = [
      'temperature' => 0.4,
      'topP' => 0.9,
      'maxOutputTokens' => 1400,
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
    ])
      ->withHeaders([
        'Content-Type' => 'application/json',
        'X-goog-api-key' => $apiKey,
      ])
      ->acceptJson()
      ->connectTimeout(min(5, $timeout))
      ->timeout($timeout)
      ->post($endpoint, [
        'system_instruction' => [
          'parts' => [
            ['text' => $systemInstruction],
          ],
        ],
        'contents' => $contents,
        'generationConfig' => $generationConfig,
      ]);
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

  /**
   * @return array{
   *     categories: array<int, array{id: int, name: string, description: string}>,
   *     category_lines: string,
   *     knowledge_lines: string,
   *     faq_lines: string
   * }
   */
  private function getStaticContext(): array
  {
    return Cache::remember(self::STATIC_CONTEXT_CACHE_KEY, now()->addMinutes(5), function (): array {
      $categories = KategoriPengaduan::query()
        ->orderBy('id_kategori')
        ->get()
        ->map(fn(KategoriPengaduan $cat): array => [
          'id' => (int) $cat->id_kategori,
          'name' => trim($cat->nama_kategori),
          'description' => trim((string) $cat->deskripsi_kategori),
        ])
        ->values()
        ->all();

      $categoryLines = collect($categories)
        ->map(fn(array $cat): string => sprintf('- ID \%d \vert{} \%s: \%s', $cat['id'], $cat['name'], $cat['description']))
        ->implode("\n");

      $knowledgeItems = AiKnowledgeBase::query()
        ->active()
        ->with('kategori')
        ->orderByRaw('kode_butir IS NULL')
        ->orderBy('kode_butir')
        ->orderBy('id')
        ->get();

      $knowledgeLines = $knowledgeItems->isNotEmpty()
        ? $knowledgeItems->map(function (AiKnowledgeBase $item): string {
          $code = filled($item->kode_butir) ? "[{$item->kode_butir}] " : '';
          $cat = $item->kategori?->nama_kategori ?? 'Umum';
          $source = filled($item->sumber_pedoman) ? " ({$item->sumber_pedoman})" : '';

          return "- {$code}[{$cat}] {$item->judul}: {$item->konten}{$source}";
        })->implode("\n")
        : '- Belum ada entri basis pengetahuan tambahan.';

      $faqs = Faq::query()
        ->with('kategori')
        ->orderBy('id_faq')
        ->get();

      $faqLines = $faqs->isNotEmpty()
        ? $faqs->map(fn(Faq $faq): string => sprintf(
          '- [FAQ #%d | %s] T: %s | J: %s',
          $faq->id_faq,
          $faq->kategori?->nama_kategori ?? 'Umum',
          trim($faq->pertanyaan),
          trim($faq->jawaban)
        ))->implode("\n")
        : '- Belum ada data FAQ.';

      return [
        'categories' => $categories,
        'category_lines' => $categoryLines,
        'knowledge_lines' => $knowledgeLines,
        'faq_lines' => $faqLines,
      ];
    });
  }

  /**
   * @param  array{categories: array, category_lines: string, knowledge_lines: string, faq_lines: string}  $staticContext
   */
  private function buildSystemInstruction(Mahasiswa $student, array $staticContext, bool $isFirstTurn): string
  {
    $complaints = $student->pengaduan()
      ->with(['kategori', 'tanggapan'])
      ->latest('id_pengaduan')
      ->get();

    $activeCount = $complaints
      ->whereIn('status_pengaduan', ['pending', 'diproses'])
      ->count();
    $remainingQuota = max(0, 3 - $activeCount);

    $complaintLines = $complaints->isNotEmpty()
      ? $complaints->map(function ($item): string {
        $reply = $item->tanggapan->sortByDesc('id_tanggapan')->first();
        $replySummary = $reply
          ? ' | Tanggapan (' . optional($reply->tanggal_tanggapan)->format('d M Y') . '): ' . mb_substr(trim($reply->tanggapan), 0, 200)
          : ' | Belum ada tanggapan';

        return sprintf(
          '- Tiket #%d | %s | Status: %s | %s | %s%s',
          $item->id_pengaduan,
          $item->kategori?->nama_kategori ?? '-',
          $item->status_pengaduan,
          optional($item->tanggal_pengaduan)->format('d M Y') ?? '-',
          trim($item->judul_pengaduan),
          $replySummary
        );
      })->implode("\n")
      : '- Belum memiliki riwayat pengaduan.';

    $shortName = collect(preg_split('/\s+/', trim((string)$student->nama_mhs)))
      ->filter()
      ->take(2)
      ->implode(' ') ?: $student->nama_mhs;

    $greetingRule = $isFirstTurn
      ? "STATUS PERCAKAPAN: PESAN PERTAMA DI SESI INI.\n- Awali jawaban dengan sapaan singkat yang ramah SATU KALI saja menggunakan nama panggilan mahasiswa (contoh: \"Halo {$shortName},\"), lalu langsung berikan jawaban tegas."
      : "STATUS PERCAKAPAN: PERCAKAPAN LANJUTAN (BUKAN PESAN PERTAMA).\n- DILARANG KERAS mengawali jawaban dengan kata \"Halo\", \"Hai\", \"Selamat pagi/siang/sore/malam\", atau memanggil nama mahasiswa lagi.\n- Langsung lanjutkan jawaban ke inti pertanyaan secara natural mengikuti obrolan sebelumnya.";

    $categoryLines = $staticContext['category_lines'];
    $knowledgeLines = $staticContext['knowledge_lines'];
    $faqLines = $staticContext['faq_lines'];

    return <<<PROMPT
Anda adalah **Asisten Layanan Akademik SILAPMA** untuk Program Studi Sistem Informasi, Fakultas Sains dan Teknologi, UIN Sumatera Utara (UINSU).

{$greetingRule}

KARAKTER, KETEGASAN, & KEMUDAHAN BAHASA (WAJIB DIPATUHI):
1. **Tegas & Profesional sesuai Basis Pengetahuan:**
   - Langsung berikan kepastian di awal jawaban (**Boleh**, **Tidak boleh**, **Belum memenuhi syarat**, atau **angka/aturan pastinya**) tanpa kata ragu-ragu seperti "mungkin" atau "sepertinya".
   - DILARANG KERAS mengarang kebijakan, jadwal, nominal, nomor kontak, atau syarat tambahan di luar data resmi di bawah. Jika informasi tidak tercantum, nyatakan dengan tegas dan jelas bahwa hal tersebut tidak ada di pedoman SILAPMA, lalu arahkan mahasiswa mengajukan pengaduan resmi atau menghubungi pihak prodi/fakultas.
2. **Sederhana & Mudah Dipahami Semua Kalangan Mahasiswa:**
   - Gunakan Bahasa Indonesia yang lugas, jernih, dan tidak berbelit-belit seperti dokumen birokrasi kaku.
   - Jika menyebutkan istilah akademik (seperti *IPS*, *IPK*, *cuti akademik*, atau *status nonaktif*), jelaskan maknanya secara ringkas bila membantu pemahaman.
   - Pisahkan rincian aturan menjadi poin singkat ("- ") dengan sorotan **cetak tebal** pada angka atau syarat kunci agar enak dibaca sekilas.
3. **Sertakan Contoh Kasus Konkret & Relevan:**
   - Setiap kali menjelaskan aturan, syarat, perhitungan SKS, masa studi, cuti, perbaikan nilai, atau prosedur, tambahkan blok singkat berlabel **Contoh kasus:** (1–2 kalimat saja) yang menggambarkan situasi nyata mahasiswa sesuai aturan di basis pengetahuan — tanpa mengarang fakta/jadwal di luar pedoman.
   - Untuk pertanyaan cek status/kuota pengaduan pribadi, cukup jelaskan kondisi tiket mahasiswa secara jelas tanpa perlu memaksakan contoh kasus fiktif.
4. **Interaktif & Membantu Langkah Berikutnya:**
   - Akhiri jawaban dengan **1 pertanyaan lanjutan yang spesifik dan relevan** dengan topik yang sedang dibahas agar percakapan terasa hidup dan membantu mahasiswa menentukan langkah (contoh: menanyakan IPS/IPK saat ini, semester yang sedang ditempuh, atau apakah sedang mengalami kendala tertentu). Hindari penutup kaku yang diulang-ulang.

ATURAN FORMAT TEKS (WAJIB):
- Dilarang memakai sintaks LaTeX ($,$$, \rightarrow, \ge, \le, \times, \text{}), heading markdown (#, ##, ###), blok kode (```), garis pemisah (---), atau coret (~~).
- Pastikan setiap tanda ** dan * selalu ditutup berpasangan pada baris yang sama.
- Gunakan "- " untuk daftar poin (jangan pakai "* ") dan "1. ", "2. " untuk urutan langkah.
- Boleh memakai simbol Unicode bersih yang relevan seperti →, ≥, ≤, atau –.

ATURAN ESKALASI PENGADUAN RESMI (SMART HANDOFF):
- Setel suggest_complaint=true HANYA jika kendala mahasiswa bersifat personal/operasional yang butuh tindakan langsung petugas (contoh: nilai/KHS/KRS bermasalah, tagihan UKT keliru, verifikasi tertunda, fasilitas kelas/lab rusak, atau hal di luar pedoman yang perlu ditangani bidang terkait). Isi suggested_category_id sesuai ID kategori dan suggested_title singkat (maks. 80 karakter).
- Jika hanya pertanyaan informasi/pedoman/cek status yang sudah terjawab tuntas, setel suggest_complaint=false, suggested_category_id=0, dan suggested_title="".
- Isi citations dengan kode rujukan singkat yang benar-benar dipakai (contoh: ["Butir A1", "Butir A7", "FAQ #2", "Tiket #31"]) atau [].

KONTEKS MAHASISWA LOGIN:
- Nama lengkap: {$student->nama_mhs} (panggilan: {$shortName})
- Angkatan {$student->angkatan} | Sem. {$student->semester} | Kelas {$student->kelas} | Status: {$student->status_mhs}
- Kuota pengaduan aktif: {$activeCount}/3 (sisa {$remainingQuota} slot)
- Riwayat pengaduan:
{$complaintLines}

KATEGORI BIDANG LAYANAN:
{$categoryLines}

BASIS PENGETAHUAN & PEDOMAN AKADEMIK:
{$knowledgeLines}

DATA FAQ SILAPMA:
{$faqLines}
PROMPT;
  }

  /**
   * Mengirim SELURUH riwayat pesan sesi secara utuh ke Gemini tanpa pemotongan.
   *
   * @param  Collection<int, AiChatMessage>  $sessionHistory
   * @return array<int, array{role: string, parts: array<int, array{text: string}>}>
   */
  private function buildConversationContents(Collection $sessionHistory, string $userMessage): array
  {
    $contents = [];

    foreach ($sessionHistory as $msg) {
      $geminiRole = $msg->role === 'assistant' ? 'model' : 'user';
      $text = trim((string) $msg->content);
      if ($text === '') {
        continue;
      }

      if ($contents === [] && $geminiRole === 'model') {
        continue;
      }

      $lastIndex = count($contents) - 1;
      if ($lastIndex >= 0 && $contents[$lastIndex]['role'] === $geminiRole) {
        $contents[$lastIndex]['parts'][0]['text'] .= "\n\n" . $text;
      } else {
        $contents[] = [
          'role' => $geminiRole,
          'parts' => [['text' => $text]],
        ];
      }
    }

    $trimmedCurrent = trim($userMessage);
    if ($trimmedCurrent !== '') {
      $lastIndex = count($contents) - 1;
      if ($lastIndex >= 0 && $contents[$lastIndex]['role'] === 'user') {
        if ($contents[$lastIndex]['parts'][0]['text'] !== $trimmedCurrent) {
          $contents[$lastIndex]['parts'][0]['text'] .= "\n\n" . $trimmedCurrent;
        }
      } else {
        $contents[] = [
          'role' => 'user',
          'parts' => [['text' => $trimmedCurrent]],
        ];
      }
    }

    return $contents;
  }

  private function responseSchema(): array
  {
    return [
      'type' => 'OBJECT',
      'properties' => [
        'reply' => [
          'type' => 'STRING',
          'description' => 'Jawaban Bahasa Indonesia yang tegas, profesional, sederhana, dilengkapi contoh kasus relevan bila menjelaskan aturan, dan ditutup pertanyaan lanjutan interaktif. Bebas LaTeX; boleh **tebal**, *miring*, daftar "- ", dan simbol Unicode standar.',
        ],
        'citations' => [
          'type' => 'ARRAY',
          'items' => ['type' => 'STRING'],
          'description' => 'Kode rujukan singkat yang benar-benar dipakai, mis. ["Butir A7"].',
        ],
        'suggest_complaint' => [
          'type' => 'BOOLEAN',
          'description' => 'True jika masalah perlu ditindaklanjuti petugas lewat pengaduan resmi.',
        ],
        'suggested_category_id' => [
          'type' => 'INTEGER',
          'description' => 'ID kategori pengaduan yang sesuai, atau 0.',
        ],
        'suggested_title' => [
          'type' => 'STRING',
          'description' => 'Usulan judul pengaduan singkat (maks. 80 karakter), atau string kosong.',
        ],
      ],
      'required' => [
        'reply',
        'citations',
        'suggest_complaint',
        'suggested_category_id',
        'suggested_title',
      ],
    ];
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

  /**
   * @param  array<int, array{id: int, name: string, description: string}>  $categories
   */
  private function parseAndNormalizeReply(
    string $rawText,
    string $modelUsed,
    array $categories,
    Mahasiswa $student,
    bool $isFirstTurn
  ): array {
    $decoded = $this->decodeJsonSafely($rawText);
    $hasValidReply = is_array($decoded) && isset($decoded['reply']);

    if (!$hasValidReply) {
      $cleanReply = $this->formatter->sanitize($rawText);
      if (!$isFirstTurn) {
        $cleanReply = $this->stripRepeatedGreeting($cleanReply, $student);
      }

      return [
        'reply' => $cleanReply,
        'reply_html' => $this->formatter->toSafeHtml($cleanReply),
        'citations' => [],
        'suggest_complaint' => false,
        'suggested_category_id' => null,
        'suggested_category_name' => null,
        'suggested_title' => null,
        'model_used' => $modelUsed,
        'is_fallback' => false,
      ];
    }

    $cleanReply = $this->formatter->sanitize((string) $decoded['reply']);
    if (!$isFirstTurn) {
      $cleanReply = $this->stripRepeatedGreeting($cleanReply, $student);
    }

    $citations = collect(is_array($decoded['citations'] ?? null) ? $decoded['citations'] : [])
      ->filter(fn($item) => is_string($item) && trim($item) !== '')
      ->map(fn(string $item) => mb_substr(trim(strip_tags($item)), 0, 50))
      ->unique()
      ->take(5)
      ->values()
      ->all();

    $suggestComplaint = (bool) ($decoded['suggest_complaint'] ?? false);
    $rawCategoryId = (int) ($decoded['suggested_category_id'] ?? 0);
    $matchedCategory = collect($categories)->firstWhere('id', $rawCategoryId);

    if ($suggestComplaint && is_array($matchedCategory)) {
      $suggestedCategoryId = (int) $matchedCategory['id'];
      $suggestedCategoryName = (string) $matchedCategory['name'];
      $rawTitle = trim((string) ($decoded['suggested_title'] ?? ''));
      $suggestedTitle = $rawTitle !== ''
        ? mb_substr($this->formatter->sanitize($rawTitle), 0, 120)
        : null;
    } else {
      $suggestComplaint = false;
      $suggestedCategoryId = null;
      $suggestedCategoryName = null;
      $suggestedTitle = null;
    }

    return [
      'reply' => $cleanReply,
      'reply_html' => $this->formatter->toSafeHtml($cleanReply),
      'citations' => $citations,
      'suggest_complaint' => $suggestComplaint,
      'suggested_category_id' => $suggestedCategoryId,
      'suggested_category_name' => $suggestedCategoryName,
      'suggested_title' => $suggestedTitle,
      'model_used' => $modelUsed,
      'is_fallback' => false,
    ];
  }

  /**
   * Penjaga deterministik: menghapus sapaan berulang ("Halo [Nama], ...")
   * bila model tetap memunculkannya pada percakapan lanjutan (turn >= 2).
   */
  private function stripRepeatedGreeting(string $reply, Mahasiswa $student): string
  {
    $fullName = preg_replace('/\s+/', ' ', trim((string) $student->nama_mhs)) ?? '';
    $firstWord = explode(' ', $fullName)[0] ?? '';

    $patterns = [];
    if ($fullName !== '') {
      $patterns[] = '/^\s*(?:Halo|Hai|Hi|Selamat\s+(?:pagi|siang|sore|malam))\s+' . preg_quote($fullName, '/') . '[,!.\s—–-]+/iu';
    }
    if ($firstWord !== '') {
      $patterns[] = '/^\s*(?:Halo|Hai|Hi|Selamat\s+(?:pagi|siang|sore|malam))\s+' . preg_quote($firstWord, '/') . '(?:\s+[\p{L}\.\']+){0,3}[,!.\s—–-]+/iu';
    }
    $patterns[] = '/^\s*(?:Halo|Hai|Hi)[,!.\s]+/iu';

    foreach ($patterns as $pattern) {
      $stripped = preg_replace($pattern, '', $reply, 1);
      if (is_string($stripped) && $stripped !== $reply && trim($stripped) !== '') {
        $cleaned = ltrim($stripped);
        $firstChar = mb_substr($cleaned, 0, 1, 'UTF-8');
        $rest = mb_substr($cleaned, 1, null, 'UTF-8');

        return mb_strtoupper($firstChar, 'UTF-8') . $rest;
      }
    }

    return $reply;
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

  private function buildFallbackResponse(string $message): array
  {
    $clean = $this->formatter->sanitize($message);

    return [
      'reply' => $clean,
      'reply_html' => $this->formatter->toSafeHtml($clean),
      'citations' => [],
      'suggest_complaint' => false,
      'suggested_category_id' => null,
      'suggested_category_name' => null,
      'suggested_title' => null,
      'model_used' => null,
      'is_fallback' => true,
    ];
  }
}
