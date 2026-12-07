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
use Illuminate\Support\Facades\Schema;
use Throwable;

class GeminiAcademicService
{
  private const STATIC_CONTEXT_CACHE_KEY = 'silapma_ai_static_context_v4';
  private const KB_VERSION_CACHE_KEY = 'silapma_ai_kb_version';
  private const REPLY_CACHE_PREFIX = 'silapma_ai_reply_v4_clean';
  private const REPLY_CACHE_MINUTES = 120;
  private const MAX_HISTORY_TURNS = 4; // Maksimal 2 pasang tanya-jawab terakhir agar token ramping & cepat

  public function __construct(
    private readonly AiResponseFormatter $formatter
  ) {}

  public static function clearKnowledgeCache(): void
  {
    try {
      Cache::forget(self::STATIC_CONTEXT_CACHE_KEY);
      $nextVersion = ((int) Cache::get(self::KB_VERSION_CACHE_KEY, 1)) + 1;
      Cache::forever(self::KB_VERSION_CACHE_KEY, $nextVersion);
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
   * Mengurutkan model tercepat (flash-lite -> flash-latest -> lainnya) di urutan paling atas.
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
   * Menghasilkan balasan AI yang cepat, lengkap dengan contoh kasus, bersih dari kode "[Butir A1]"
   * di dalam teks paragraf, menjaga privasi (tanpa kirim Nama/NIM ke API), serta fail-safe.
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
    $isFirstTurn = $sessionHistory->isEmpty();

    try {
      $staticContext = $this->getStaticContext();
    } catch (Throwable $e) {
      Log::warning('Gagal memuat konteks statis AI, memakai fallback minimal.', ['error' => $e->getMessage()]);
      $staticContext = [
        'categories' => [],
        'category_lines' => '',
        'kb_items' => [],
        'faq_items' => [],
      ];
    }

    try {
      $needsPersonalContext = $this->isPersonalComplaintQuery($userMessage);

      // Lapis 1: Cek Cache Jawaban Cepat (< 5 ms) untuk pertanyaan umum di giliran pertama
      if ($isFirstTurn && !$needsPersonalContext) {
        $cached = $this->getCachedGeneralReply($userMessage);
        if ($cached !== null) {
          return $this->finalizeGreeting($cached, $student, true);
        }
      }

      // Pertanyaan status/kuota pengaduan pribadi langsung dijawab deterministik dari DB (< 15 ms, 0 kuota API)
      if ($needsPersonalContext) {
        return $this->finalizeGreeting(
          $this->buildLocalComplaintStatusReply($student),
          $student,
          $isFirstTurn
        );
      }

      if (!$this->isConfigured()) {
        return $this->generateLocalFallbackReply($student, $staticContext, $userMessage, $isFirstTurn);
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
          return $this->generateLocalFallbackReply($student, $staticContext, $userMessage, $isFirstTurn);
        }

        $modelsToTry = array_slice($nonDailyExhausted, 0, 1);
      } else {
        // Maksimal 2 model sehat per permintaan agar total waktu tunggu selalu rendah
        $modelsToTry = array_slice($healthyModels, 0, 2);
      }

      $systemInstruction = $this->buildSystemInstruction($staticContext, $userMessage);
      $contents = $this->buildConversationContents($sessionHistory, $userMessage);

      $baseUrl = rtrim((string) config('services.gemini.base_url'), '/');
      $apiKey = (string) config('services.gemini.api_key');
      $timeout = min(7, max(5, (int) config('services.gemini.timeout', 7)));
      $lastFailureReason = 'Tidak ada model yang merespons.';

      foreach ($modelsToTry as $model) {
        $endpoint = "{$baseUrl}/{$model}:generateContent";
        $disableThinking = !$this->isNoThinkingConfig($model);

        try {
          $response = $this->sendRequest(
            $endpoint,
            $apiKey,
            $timeout,
            $systemInstruction,
            $contents,
            $disableThinking
          );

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
            $lastFailureReason = "Model {$model} HTTP {$status}: {$errorMessage}";

            Log::warning('Gemini model gagal merespons, beralih ke cadangan.', [
              'model' => $model,
              'http_status' => $status,
              'message' => mb_substr($errorMessage, 0, 180),
            ]);

            if ($status === 400 && str_contains(strtoupper($errorMessage), 'API_KEY_INVALID')) {
              break;
            }

            $this->applySmartCooldown($model, $status, $errorMessage);
            continue;
          }

          $rawText = $this->extractCandidateText($response->json());
          if ($rawText === '') {
            $lastFailureReason = "Model {$model} mengembalikan kandidat teks kosong.";
            $this->markModelCooldown($model, 45);
            continue;
          }

          $parsed = $this->parseAndNormalizeReply(
            $rawText,
            $model,
            $staticContext['categories'],
            $student
          );

          if ($isFirstTurn && !$parsed['is_fallback']) {
            $this->putCachedGeneralReply($userMessage, $parsed);
          }

          return $this->finalizeGreeting($parsed, $student, $isFirstTurn);
        } catch (Throwable $exception) {
          $lastFailureReason = "Model {$model} exception: {$exception->getMessage()}";
          Log::warning('Koneksi model Gemini timeout/bermasalah, beralih ke cadangan.', [
            'model' => $model,
            'exception' => $exception->getMessage(),
          ]);
          $this->markModelCooldown($model, 45);
          continue;
        }
      }

      Log::info('Mengalihkan respons ke Hybrid Local KB & FAQ Fallback.', [
        'models_tried' => $modelsToTry,
        'last_failure' => mb_substr($lastFailureReason, 0, 200),
        'id_mhs' => $student->id_mhs,
      ]);

      return $this->generateLocalFallbackReply($student, $staticContext, $userMessage, $isFirstTurn);
    } catch (Throwable $fatal) {
      Log::error('Fallback darurat Asisten AI dipicu.', ['error' => $fatal->getMessage()]);

      return $this->generateLocalFallbackReply($student, $staticContext, $userMessage, $isFirstTurn);
    }
  }

    // =========================================================================
    // HYBRID LOCAL KNOWLEDGE BASE & FAQ ENGINE (CEPAT, LENGKAP, BEBAS [Butir])
    // =========================================================================

  /**
   * @param  array<string, mixed>  $staticContext
   */
  private function generateLocalFallbackReply(
    Mahasiswa $student,
    array $staticContext,
    string $userMessage,
    bool $isFirstTurn
  ): array {
    $categories = $staticContext['categories'] ?? [];
    $kbItems = $staticContext['kb_items'] ?? [];
    $faqItems = $staticContext['faq_items'] ?? [];

    $ruleReply = $this->evaluateCoreAcademicRules($userMessage, $categories);
    if ($ruleReply !== null) {
      return $this->finalizeGreeting($ruleReply, $student, $isFirstTurn);
    }

    $bestMatch = $this->searchLocalKnowledgeAndFaq($userMessage, $kbItems, $faqItems);
    if ($bestMatch !== null) {
      return $this->finalizeGreeting($bestMatch, $student, $isFirstTurn);
    }

    $guessedCat = $this->guessCategoryByKeywords($userMessage, $categories);
    $catName = $guessedCat['name'] ?? 'terkait';

    $reply = "**Belum terdapat ketentuan khusus di pedoman SILAPMA.** Pertanyaan yang Anda sampaikan saat ini belum tercantum dalam pedoman akademik maupun FAQ resmi yang tersedia di sistem.\n\n"
      . "Agar Anda mendapatkan jawaban yang sah dan akurat:\n"
      . "- Gunakan tombol **Ajukan Pengaduan** di bawah ini untuk meneruskan pertanyaan ke petugas bidang **{$catName}**.\n"
      . "- Sertakan kronologi singkat atau dokumen pendukung agar petugas dapat segera menindaklanjuti.\n\n"
      . "Apakah ada aturan akademik lain (seperti batas SKS, cuti akademik, atau syarat seminar proposal) yang ingin Anda pastikan terlebih dahulu?";

    return $this->finalizeGreeting(
      $this->makeLocalResult(
        $reply,
        [],
        $guessedCat !== null,
        $guessedCat,
        $guessedCat !== null ? mb_substr('Konsultasi: ' . trim($userMessage), 0, 80) : null
      ),
      $student,
      $isFirstTurn
    );
  }

  private function buildLocalComplaintStatusReply(Mahasiswa $student): array
  {
    $complaints = $student->pengaduan()
      ->with(['kategori', 'tanggapan'])
      ->latest('id_pengaduan')
      ->limit(5)
      ->get();

    $activeCount = $student->pengaduan()
      ->whereIn('status_pengaduan', ['pending', 'diproses'])
      ->count();
    $remaining = max(0, 3 - $activeCount);

    $lines = [
      sprintf(
        'Saat ini Anda memiliki **%d dari 3 pengaduan aktif**, sehingga masih tersedia **%d slot** untuk mengajukan pengaduan baru.',
        $activeCount,
        $remaining
      ),
    ];
    $citations = [];

    if ($complaints->isEmpty()) {
      $lines[] = 'Akun Anda belum memiliki riwayat pengaduan. Jika mengalami kendala layanan akademik, keuangan, atau sarana prasarana, Anda dapat langsung menekan tombol **Buat Pengaduan** pada menu samping.';
    } else {
      $list = ['Berikut ringkasan pengaduan terbaru pada akun Anda:'];
      foreach ($complaints->take(3) as $item) {
        $citations[] = 'Tiket #' . $item->id_pengaduan;
        $cat = $item->kategori?->nama_kategori ?? 'Umum';
        $status = strtoupper((string) $item->status_pengaduan);
        $list[] = sprintf('- **Tiket #%d** (%s) — *%s*: Status **%s**', $item->id_pengaduan, $cat, trim((string) $item->judul_pengaduan), $status);
      }
      $lines[] = implode("\n", $list);
      $lines[] = 'Pengaduan berstatus **Pending** masih dapat Anda ubah atau hapus, sedangkan status **Diproses** menandakan laporan sedang ditindaklanjuti petugas bidang. Apakah ada tiket tertentu yang ingin Anda tanyakan lebih lanjut?';
    }

    return $this->makeLocalResult(implode("\n\n", $lines), $citations);
  }

  /**
   * Evaluator deterministik untuk 8 pedoman inti (A1–A8) & topik luar pedoman
   * dengan bahasa sederhana, tegas, contoh kasus nyata, dan tanpa tag "[Butir A1]" di dalam paragraf.
   *
   * @param  array<int, array{id: int, name: string, description: string}>  $categories
   */
  private function evaluateCoreAcademicRules(string $userMessage, array $categories): ?array
  {
    $low = mb_strtolower($userMessage, 'UTF-8');

    // A. Di Luar Pedoman: Denda / Cicilan UKT
    if (str_contains($low, 'ukt') && (str_contains($low, 'denda') || str_contains($low, 'cicil') || str_contains($low, 'keringanan'))) {
      $cat = $this->findCategoryByKeyword($categories, 'keuangan') ?? ($categories[0] ?? null);
      $text = "**Tidak diatur dalam pedoman akademik SILAPMA.** Ketentuan mengenai nominal **denda keterlambatan pembayaran UKT** maupun **syarat pengajuan cicilan/keringanan UKT** belum tercantum pada pedoman yang tersedia saat ini, sehingga saya tidak dapat menyebutkan angka atau syarat pastinya.\n\n"
        . "Langkah resmi yang perlu Anda lakukan:\n"
        . "- Hubungi petugas **Bagian Keuangan** atau klik tombol **Ajukan Pengaduan** di bawah ini.\n"
        . "- Sampaikan kendala pembayaran UKT yang Anda hadapi agar petugas memberikan prosedur dan kebijakan terbaru yang berlaku.\n\n"
        . "**Contoh kasus:** Jika seorang mahasiswa mengalami kendala biaya menjelang batas pembayaran UKT, langkah paling aman adalah segera melapor ke bidang Keuangan sebelum masa registrasi ditutup agar status kuliahnya tidak berubah menjadi nonaktif.\n\n"
        . "Apakah Anda ingin langsung meneruskan pertanyaan ini ke bidang Keuangan melalui tombol pengaduan di bawah?";

      return $this->makeLocalResult($text, [], true, $cat, 'Konsultasi Denda dan Syarat Pengajuan Cicilan UKT');
    }

    // B. Di Luar Pedoman: Syarat Sidang Munaqasyah / TOEFL / BTQ
    if (str_contains($low, 'munaqasyah') || str_contains($low, 'toefl') || str_contains($low, 'baca al-qur') || str_contains($low, 'btq')) {
      $cat = $this->findCategoryByKeyword($categories, 'akademik') ?? ($categories[0] ?? null);
      $text = "**Tidak diatur dalam pedoman yang tersedia.** Pedoman akademik SILAPMA tidak mencantumkan persyaratan pendaftaran **sidang munaqasyah atau sidang skripsi**, termasuk apakah diwajibkan memiliki sertifikat TOEFL minimal 450 atau lulus ujian baca Al-Qur'an.\n\n"
        . "Sebagai informasi pembeda yang tercantum di pedoman:\n"
        . "- Aturan yang tersedia saat ini baru mencakup syarat **seminar proposal skripsi**, yaitu lulus minimal **120 SKS** dengan **IPK minimal 2,75**.\n"
        . "- Untuk kepastian daftar berkas wajib sidang munaqasyah, silakan konfirmasi ke petugas **Bagian Akademik** atau klik tombol **Ajukan Pengaduan** di bawah ini.\n\n"
        . "**Contoh kasus:** Mahasiswa yang sudah menyelesaikan revisi skripsi dan bersiap mendaftar sidang munaqasyah tetap perlu meminta daftar persyaratan resmi terbaru ke Prodi atau Fakultas karena ketentuannya berbeda dari syarat seminar proposal.\n\n"
        . "Apakah Anda ingin saya arahkan untuk membuat pengaduan konfirmasi ke bidang Akademik?";

      return $this->makeLocalResult($text, ['Butir A7'], true, $cat, 'Konfirmasi Syarat Pendaftaran Sidang Munaqasyah');
    }

    // C. Butir A1: IPS & Batas Beban Studi SKS
    if (str_contains($low, 'ips') && str_contains($low, 'sks')) {
      $ips = $this->extractDecimalNumber($low, '/\b([0-4][,\.]\d{1,2})\b/');
      if ($ips !== null) {
        $maxSks = $ips >= 3.00 ? 24 : ($ips >= 2.50 ? 21 : 18);
        $ipsFmt = number_format($ips, 2, ',', '.');
        $ask24 = str_contains($low, '24');

        $opening = ($ask24 && $maxSks < 24)
          ? "**Tidak boleh.** Dengan *IPS* (Indeks Prestasi Semester) **{$ipsFmt}**, Anda belum diperbolehkan mengambil 24 SKS. Batas maksimal beban studi yang dapat Anda ambil semester depan adalah **{$maxSks} SKS**."
          : "**Maksimal {$maxSks} SKS.** Dengan *IPS* (Indeks Prestasi Semester) **{$ipsFmt}**, jumlah beban studi paling banyak yang boleh Anda ambil pada semester berikutnya adalah **{$maxSks} SKS**.";

        $example = match (true) {
          $ips >= 2.50 && $ips < 3.00 && $ask24 => "**Contoh kasus:** Walaupun IPS **2,99** hanya terpaut **0,01** dari angka 3,00, aturan tetap memasukkannya ke rentang 2,50 sampai di bawah 3,00 sehingga jatah pengisian KRS maksimal Anda adalah **21 SKS**, bukan 24 SKS.",
          abs($ips - 2.50) < 0.005 => "**Contoh kasus:** Mahasiswa dengan IPS tepat **2,50** sudah masuk batas bawah kelompok 2,50–2,99 sehingga berhak mengambil hingga **21 SKS**; barulah jika IPS turun menjadi 2,49 ke bawah batas maksimalnya menjadi 18 SKS.",
          default => "**Contoh kasus:** Jika pada semester lalu Anda meraih IPS **{$ipsFmt}**, maka saat mengisi KRS semester depan total SKS dari seluruh mata kuliah yang diambil tidak boleh melebihi **{$maxSks} SKS**.",
        };

        $text = $opening . "\n\n"
          . "Berikut rincian batas pengambilan SKS berdasarkan perolehan IPS semester sebelumnya:\n"
          . "- **IPS 3,00 atau lebih** → maksimal **24 SKS**\n"
          . "- **IPS 2,50 sampai di bawah 3,00** → maksimal **21 SKS**\n"
          . "- **IPS di bawah 2,50** → maksimal **18 SKS**\n\n"
          . $example . "\n\n"
          . "Apakah Anda juga ingin mengetahui ketentuan mengulang mata kuliah agar IPS semester berikutnya bisa menembus 3,00?";

        return $this->makeLocalResult($text, ['Butir A1']);
      }
    }

    // D. Butir A7 (+ A6): Syarat Seminar Proposal Skripsi
    if (str_contains($low, 'seminar proposal') || str_contains($low, 'sempro')) {
      $sks = $this->extractIntNear($low, 'sks');
      $ipk = $this->extractDecimalNumber($low, '/\b([0-4][,\.]\d{1,2})\b/');

      if ($sks !== null || $ipk !== null) {
        $sksOk = $sks === null || $sks >= 120;
        $ipkOk = $ipk === null || $ipk >= 2.75;

        if ($sksOk && $ipkOk) {
          $text = "**Boleh.** Anda telah memenuhi kedua syarat utama pengajuan seminar proposal skripsi, yaitu lulus minimal **120 SKS** dan memiliki **IPK minimal 2,75**.\n\n"
            . "**Contoh kasus:** Mahasiswa yang telah lulus 120 SKS dengan IPK 2,75 atau lebih sudah memenuhi persyaratan akademik dasar untuk mendaftar seminar proposal tanpa perlu menunggu tambahan SKS lagi.\n\n"
            . "Apakah masih ada aturan akademik lain yang ingin Anda pastikan sebelum mengajukan seminar proposal?";

          return $this->makeLocalResult($text, ['Butir A7']);
        }

        $ipkStr = $ipk !== null ? number_format($ipk, 2, ',', '.') : '-';
        $sksStr = $sks !== null ? (string) $sks : '120';
        $text = "**Belum boleh.** Anda belum dapat mengajukan seminar proposal skripsi karena kedua syarat akademik wajib dipenuhi secara bersamaan:\n"
          . "- **Jumlah SKS lulus:** minimal **120 SKS** (kondisi Anda: {$sksStr} SKS — " . ($sksOk ? '**terpenuhi**' : '**belum terpenuhi**') . ").\n"
          . "- **IPK** (*Indeks Prestasi Kumulatif*): minimal **2,75** (kondisi Anda: **{$ipkStr}** — " . ($ipkOk ? '**terpenuhi**' : '**belum terpenuhi**') . ").\n\n"
          . "Solusi yang bisa Anda lakukan adalah **mengulang mata kuliah** bernilai rendah pada semester berikutnya untuk menaikkan IPK, karena sistem selalu memakai **nilai terbaik**.\n\n"
          . "**Contoh kasus:** Meskipun mahasiswa sudah lulus tepat 120 SKS tetapi IPK-nya masih **2,74** (kurang 0,01), ia perlu mengulang satu mata kuliah bernilai C atau D pada semester berikutnya hingga IPK mencapai minimal **2,75** barulah boleh mendaftar seminar proposal.\n\n"
          . "Apakah Anda ingin mengetahui detail aturan perbaikan nilai jika mengulang mata kuliah?";

        return $this->makeLocalResult($text, ['Butir A7', 'Butir A6']);
      }

      $text = "Untuk mengajukan **seminar proposal skripsi**, mahasiswa wajib memenuhi dua syarat secara bersamaan:\n"
        . "- Telah lulus minimal **120 SKS**.\n"
        . "- Memiliki **IPK minimal 2,75**.\n\n"
        . "**Contoh kasus:** Jika seorang mahasiswa sudah lulus 122 SKS dengan IPK 2,80, ia sudah memenuhi syarat mengajukan seminar proposal; namun jika IPK masih 2,74, ia harus memperbaikinya terlebih dahulu.\n\n"
        . "Berapa jumlah SKS lulus dan IPK Anda saat ini agar saya bantu cek kelayakannya?";

      return $this->makeLocalResult($text, ['Butir A7']);
    }

    // E. Butir A8 (+ A5): Keterlambatan Registrasi Ulang
    if ((str_contains($low, 'registrasi') || str_contains($low, 'daftar ulang')) && (str_contains($low, 'terlambat') || str_contains($low, 'telat') || str_contains($low, 'hari') || str_contains($low, 'minggu') || str_contains($low, 'berakhir'))) {
      $days = $this->extractIntNear($low, 'hari');
      $cat = $this->findCategoryByKeyword($categories, 'akademik');

      if ($days !== null && $days > 14) {
        $text = "**Tidak dapat dilayani menurut pedoman yang tersedia.** Layanan keterlambatan registrasi hanya dapat diproses paling lambat **dua minggu (14 hari)** setelah jadwal registrasi berakhir dengan persetujuan **Wakil Dekan Bidang Akademik**.\n\n"
          . "Poin penting terkait kondisi Anda:\n"
          . "- Keterlambatan Anda sudah mencapai **{$days} hari**, sehingga melewati batas maksimal 14 hari.\n"
          . "- Kebijakan pengecualian atau dispensasi di luar batas 14 hari tidak diatur dalam pedoman, sehingga perlu dikonsultasikan langsung ke petugas melalui tombol **Ajukan Pengaduan** di bawah ini.\n"
          . "- Perlu diketahui pula, mahasiswa yang tidak melakukan registrasi tanpa izin cuti akan berstatus **nonaktif** dan semester nonaktif tersebut tetap dihitung dalam batas masa studi.\n\n"
          . "**Contoh kasus:** Apabila jadwal registrasi ditutup tanggal 10 dan mahasiswa baru melapor pada hari ke-15 (tanggal 25), layanan reguler keterlambatan sudah berakhir sehingga mahasiswa wajib melapor ke Bagian Akademik untuk arahan status studinya.\n\n"
          . "Apakah Anda ingin langsung mengajukan pengaduan resmi ke bidang Akademik agar kasus keterlambatan Anda segera diperiksa?";

        return $this->makeLocalResult($text, ['Butir A8', 'Butir A5'], true, $cat, 'Konsultasi Keterlambatan Registrasi Melebihi 14 Hari');
      }

      $dayText = $days !== null ? "**{$days} hari**" : "belum melewati **14 hari**";
      $text = "**Masih bisa dilayani.** Karena keterlambatan Anda baru {$dayText}, Anda masih berada di dalam batas maksimal **dua minggu (14 hari)** setelah jadwal registrasi berakhir.\n\n"
        . "Langkah yang wajib segera Anda lakukan agar tidak dinyatakan nonaktif:\n"
        . "- Segera ajukan permohonan keterlambatan registrasi untuk memperoleh **persetujuan Wakil Dekan Bidang Akademik** sebelum melewati hari ke-14.\n"
        . "- Jangan menunda hingga melewati tenggat tanpa izin cuti resmi, karena mahasiswa yang tidak melakukan registrasi tanpa izin cuti akan dinyatakan **nonaktif** dan masa nonaktif tetap dihitung dalam masa studi.\n\n"
        . "**Contoh kasus:** Jika jadwal registrasi berakhir 10 hari yang lalu, Anda masih memiliki sisa waktu 4 hari untuk mengurus persetujuan Wakil Dekan Bidang Akademik agar status Anda tetap tercatat aktif pada semester berjalan.\n\n"
        . "Apakah Anda menemui kendala teknis pada portal saat mencoba melakukan registrasi ulang?";

      return $this->makeLocalResult($text, ['Butir A8', 'Butir A5']);
    }

    // F. Butir A2, A3, A4, A5: Cuti Akademik, Nonaktif, & Batas Masa Studi
    if (str_contains($low, 'cuti') || str_contains($low, 'nonaktif') || str_contains($low, 'masa studi')) {
      if (str_contains($low, 'cuti') && str_contains($low, 'berturut')) {
        $text = "**Tidak diperbolehkan.** Anda tidak dapat mengajukan cuti akademik selama 2 semester berturut-turut, dan pengajuan cuti juga baru bisa dilakukan setelah menempuh minimal **2 semester** perkuliahan.\n\n"
          . "Berikut rincian ketentuan cuti akademik dan pengaruhnya terhadap masa studi:\n"
          . "- **Batas total cuti:** paling lama **2 semester** selama seluruh masa studi.\n"
          . "- **Larangan berturut-turut:** cuti tidak boleh diambil berturut-turut lebih dari **1 semester**.\n"
          . "- **Syarat semester awal:** mahasiswa baru boleh mengajukan cuti setelah menyelesaikan minimal **2 semester**.\n"
          . "- **Pengaruh ke masa studi:** masa cuti akademik resmi **tidak dihitung** dalam batas masa studi program sarjana (**14 semester**).\n\n"
          . "**Contoh kasus:** Setelah menyelesaikan semester 2, Anda boleh mengambil cuti 1 semester (semester 3), lalu wajib aktif kembali pada semester 4 sebelum mengambil sisa jatah cuti 1 semester lagi di semester 5; kedua semester cuti resmi tersebut tidak memotong jatah 14 semester masa studi Anda.\n\n"
          . "Apakah Anda berencana mengajukan cuti untuk satu semester saja setelah menyelesaikan semester 2 ini?";

        return $this->makeLocalResult($text, ['Butir A2', 'Butir A3', 'Butir A4']);
      }

      if (str_contains($low, 'nonaktif') || str_contains($low, 'tanpa izin')) {
        $cat = $this->findCategoryByKeyword($categories, 'akademik');
        $text = "Status kedua semester tersebut **berbeda**, sehingga pengaruhnya terhadap batas masa studi program sarjana (**14 semester**) juga berbeda:\n\n"
          . "- **1 semester tidak registrasi tanpa izin cuti:** dinyatakan berstatus **nonaktif**, dan masa nonaktif ini **tetap dihitung** (mengurangi jatah) dalam batas masa studi 14 semester.\n"
          . "- **1 semester cuti akademik resmi:** diakui sebagai cuti sah, sehingga **tidak dihitung** dalam batas masa studi.\n\n"
          . "**Contoh kasus:** Misalkan Anda sudah melewati 6 semester kalender—terdiri atas 4 semester aktif, 1 semester nonaktif tanpa izin, dan 1 semester cuti resmi—maka yang dihitung terpakai dari jatah 14 semester adalah **5 semester** (4 aktif + 1 nonaktif), sedangkan 1 semester cuti resmi tidak dihitung.\n\n"
          . "Sebagai catatan, prosedur pengaktifan kembali setelah berstatus nonaktif tidak diatur pada pedoman yang tersedia. Silakan klik **Ajukan Pengaduan** di bawah ini untuk berkonsultasi dengan petugas bidang Akademik.";

        return $this->makeLocalResult(
          $text,
          ['Butir A5', 'Butir A3', 'Butir A4'],
          true,
          $cat,
          'Konsultasi Status Nonaktif dan Pengaktifan Kembali'
        );
      }

      $text = "Berikut ketentuan resmi mengenai **cuti akademik** dan **batas masa studi**:\n\n"
        . "- **Jatah & syarat cuti:** paling lama **2 semester** selama masa studi, tidak boleh berturut-turut lebih dari **1 semester**, dan baru dapat diajukan setelah menempuh minimal **2 semester**.\n"
        . "- **Pengaruh ke masa studi:** masa cuti resmi **tidak dihitung** dalam batas masa studi program sarjana (**14 semester**).\n\n"
        . "**Contoh kasus:** Apabila mahasiswa mengambil cuti resmi di semester 4, maka jatah 14 semester masa studinya tidak berkurang selama cuti tersebut terdaftar secara resmi.\n\n"
        . "Saat ini Anda berada di semester berapa dan berencana mengambil cuti untuk semester yang mana?";

      return $this->makeLocalResult($text, ['Butir A2', 'Butir A3', 'Butir A4']);
    }

    // G. Butir A6: Mengulang Mata Kuliah & Nilai Terbaik
    if (str_contains($low, 'mengulang') || str_contains($low, 'perbaiki nilai') || str_contains($low, 'perbaikan nilai') || (str_contains($low, 'nilai') && str_contains($low, 'dipakai'))) {
      if (preg_match('/\b([a-e])\b.*\b([a-e])\b/i', $userMessage, $m)) {
        $grades = ['A' => 4, 'B' => 3, 'C' => 2, 'D' => 1, 'E' => 0];
        $g1 = strtoupper($m[1]);
        $g2 = strtoupper($m[2]);
        if (isset($grades[$g1], $grades[$g2]) && $g1 !== $g2) {
          $best = $grades[$g1] >= $grades[$g2] ? $g1 : $g2;
          $worse = $best === $g1 ? $g2 : $g1;

          $text = "**Nilai yang dipakai adalah {$best}.** Berdasarkan pedoman perbaikan nilai, mahasiswa dapat mengulang mata kuliah pada semester berikutnya dan nilai yang digunakan adalah **nilai terbaik**, bukan nilai terakhir.\n\n"
            . "Artinya pada kasus Anda:\n"
            . "- Karena nilai **{$best}** lebih tinggi dibandingkan **{$worse}**, maka sistem tetap mencatat nilai **{$best}** pada transkrip dan perhitungan IPK Anda.\n"
            . "- Anda tidak dirugikan meskipun hasil pengulangan kali ini sempat lebih rendah.\n\n"
            . "**Contoh kasus:** Jika pada semester sebelumnya nilai Basis Data Anda **{$g1}** lalu saat mengulang mendapat **{$g2}**, nilai yang tetap dipakai adalah **{$best}**; bila suatu saat Anda mengulang lagi dan meraih **A**, barulah nilai terbaiknya diperbarui menjadi **A**.\n\n"
            . "Apakah ada mata kuliah lain yang sedang Anda pertimbangkan untuk diperbaiki pada semester depan?";

          return $this->makeLocalResult($text, ['Butir A6']);
        }
      }

      $text = "**Nilai terbaik yang dipakai.** Mahasiswa dapat memperbaiki nilai dengan mengulang mata kuliah pada semester berikutnya, dan nilai yang digunakan adalah **nilai terbaik** dari seluruh percobaan yang telah ditempuh.\n\n"
        . "**Contoh kasus:** Jika nilai awal Anda C lalu saat mengulang memperoleh B, maka nilai yang dipakai adalah **B**; sebaliknya jika hasil pengulangan turun menjadi D, nilai **C** tetap dipertahankan.\n\n"
        . "Apakah ada mata kuliah tertentu yang ingin Anda rencanakan untuk diulang semester berikutnya?";

      return $this->makeLocalResult($text, ['Butir A6']);
    }

    return null;
  }

  /**
   * @param  array<int, array<string, mixed>>  $kbItems
   * @param  array<int, array<string, mixed>>  $faqItems
   */
  private function searchLocalKnowledgeAndFaq(string $query, array $kbItems, array $faqItems): ?array
  {
    $tokens = $this->tokenize($query);
    if ($tokens === []) {
      return null;
    }

    $bestKb = null;
    $bestKbScore = 0.0;
    foreach ($kbItems as $item) {
      $haystack = mb_strtolower($item['kode_butir'] . ' ' . $item['judul'] . ' ' . $item['konten'], 'UTF-8');
      $score = $this->keywordScore($tokens, $haystack, mb_strtolower($item['judul'], 'UTF-8'));
      if ($score > $bestKbScore) {
        $bestKbScore = $score;
        $bestKb = $item;
      }
    }

    $bestFaq = null;
    $bestFaqScore = 0.0;
    foreach ($faqItems as $faq) {
      $haystack = mb_strtolower($faq['question'] . ' ' . $faq['answer'], 'UTF-8');
      $score = $this->keywordScore($tokens, $haystack, mb_strtolower($faq['question'], 'UTF-8'));
      if ($score > $bestFaqScore) {
        $bestFaqScore = $score;
        $bestFaq = $faq;
      }
    }

    if ($bestKb !== null && $bestKbScore >= 2.2 && $bestKbScore >= $bestFaqScore) {
      $cite = $bestKb['kode_butir'] !== '' ? ('Butir ' . $bestKb['kode_butir']) : $bestKb['judul'];
      $text = "Berdasarkan pedoman mengenai **{$bestKb['judul']}**:\n\n"
        . "{$bestKb['konten']}\n\n"
        . "Jika masih ada situasi khusus yang belum tercakup pada penjelasan di atas, silakan ceritakan kondisinya atau ajukan laporan langsung melalui SILAPMA.";

      return $this->makeLocalResult($text, [$cite]);
    }

    if ($bestFaq !== null && $bestFaqScore >= 2.2) {
      $cite = 'FAQ #' . $bestFaq['id'];
      $text = "Berikut jawaban resmi terkait **{$bestFaq['question']}**:\n\n"
        . "{$bestFaq['answer']}\n\n"
        . "Apakah penjelasan ini sudah cukup membantu, atau ada hal lain yang ingin Anda pastikan?";

      return $this->makeLocalResult($text, [$cite]);
    }

    return null;
  }

  /**
   * @param  array<int, string>  $citations
   * @param  array{id: int, name: string, description: string}|null  $category
   */
  private function makeLocalResult(
    string $text,
    array $citations = [],
    bool $suggestComplaint = false,
    ?array $category = null,
    ?string $suggestedTitle = null
  ): array {
    $clean = $this->formatter->sanitize($this->stripInlineCitations($text));

    return [
      'reply' => $clean,
      'reply_html' => $this->formatter->toSafeHtml($clean),
      'citations' => $citations,
      'suggest_complaint' => $suggestComplaint && $category !== null,
      'suggested_category_id' => ($suggestComplaint && $category !== null) ? (int) $category['id'] : null,
      'suggested_category_name' => ($suggestComplaint && $category !== null) ? (string) $category['name'] : null,
      'suggested_title' => ($suggestComplaint && $category !== null) ? $suggestedTitle : null,
      'model_used' => 'local-kb-fallback',
      'is_fallback' => false,
    ];
  }

  // =========================================================================
  // PEMANGGILAN GEMINI API (CEPAT, GZIP, BEBAS [Butir] DI PROSA, TANPA PII)
  // =========================================================================

  private function sendRequest(
    string $endpoint,
    string $apiKey,
    int $timeout,
    string $systemInstruction,
    array $contents,
    bool $disableThinking
  ) {
    $generationConfig = [
      'temperature' => 0.25,
      'topP' => 0.9,
      'maxOutputTokens' => 950,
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
      ->connectTimeout(3)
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

  // =========================================================================
  // CACHE RESPONS UMUM (< 5 MS) & SAPAAN LOKAL (TANPA KIRIM DATA PRIBADI)
  // =========================================================================

  private function replyCacheKey(string $userMessage): string
  {
    $ver = 1;
    try {
      $ver = (int) Cache::get(self::KB_VERSION_CACHE_KEY, 1);
    } catch (Throwable) {
    }

    // Abaikan tanda baca ringan & spasi ganda agar pertanyaan serupa tetap mengenai cache
    $norm = preg_replace('/[^\p{L}\p{N},.\s]+/u', '', mb_strtolower(trim($userMessage), 'UTF-8')) ?? '';
    $norm = preg_replace('/\s+/u', ' ', trim($norm)) ?? '';

    return self::REPLY_CACHE_PREFIX . ":v{$ver}:" . sha1($norm);
  }

  private function getCachedGeneralReply(string $userMessage): ?array
  {
    try {
      $cached = Cache::get($this->replyCacheKey($userMessage));

      return is_array($cached) && filled($cached['reply'] ?? null) ? $cached : null;
    } catch (Throwable) {
      return null;
    }
  }

  private function putCachedGeneralReply(string $userMessage, array $payload): void
  {
    try {
      Cache::put($this->replyCacheKey($userMessage), $payload, now()->addMinutes(self::REPLY_CACHE_MINUTES));
    } catch (Throwable) {
    }
  }

  private function finalizeGreeting(array $result, Mahasiswa $student, bool $isFirstTurn): array
  {
    $reply = trim((string) ($result['reply'] ?? ''));
    if ($reply === '') {
      return $result;
    }

    if ($isFirstTurn) {
      $shortName = collect(preg_split('/\s+/', trim((string) $student->nama_mhs)))
        ->filter()
        ->take(2)
        ->implode(' ') ?: 'Mahasiswa';

      if (!preg_match('/^\s*(?:Halo|Hai|Hi|Selamat\s+(?:pagi|siang|sore|malam))/iu', $reply)) {
        $reply = "Halo **{$shortName}**,\n\n" . $reply;
      }
    } else {
      $reply = $this->stripRepeatedGreeting($reply, $student);
    }

    $clean = $this->formatter->sanitize($this->stripInlineCitations($reply));
    $result['reply'] = $clean;
    $result['reply_html'] = $this->formatter->toSafeHtml($clean);

    return $result;
  }

    // =========================================================================
    // KONTEKS STATIS & SYSTEM INSTRUCTION (TEGAS, SEDERHANA, + CONTOH KASUS)
    // =========================================================================

  /**
   * @return array{
   *     categories: array<int, array{id: int, name: string, description: string}>,
   *     category_lines: string,
   *     kb_items: array<int, array{kode_butir: string, category: string, judul: string, konten: string, sumber: string, is_locked: bool}>,
   *     faq_items: array<int, array{id: int, category: string, question: string, answer: string}>
   * }
   */
  private function getStaticContext(): array
  {
    return Cache::remember(self::STATIC_CONTEXT_CACHE_KEY, now()->addMinutes(15), function (): array {
      $categories = KategoriPengaduan::query()
        ->orderBy('id_kategori')
        ->get()
        ->map(fn(KategoriPengaduan $cat): array => [
          'id' => (int) $cat->id_kategori,
          'name' => trim((string) $cat->nama_kategori),
          'description' => trim((string) $cat->deskripsi_kategori),
        ])
        ->values()
        ->all();

      $categoryLines = collect($categories)
        ->map(fn(array $cat): string => sprintf('- ID %d | %s: %s', $cat['id'], $cat['name'], $cat['description']))
        ->implode("\n");

      $kbItems = AiKnowledgeBase::query()
        ->active()
        ->with('kategori')
        ->orderByRaw('kode_butir IS NULL')
        ->orderBy('kode_butir')
        ->orderBy('id')
        ->get()
        ->map(fn(AiKnowledgeBase $item): array => [
          'kode_butir' => trim((string) ($item->kode_butir ?? '')),
          'category' => trim((string) ($item->kategori?->nama_kategori ?? 'Umum')),
          'judul' => trim((string) $item->judul),
          'konten' => trim((string) $item->konten),
          'sumber' => trim((string) ($item->sumber_pedoman ?? '')),
          'is_locked' => (bool) ($item->is_locked ?? false),
        ])
        ->values()
        ->all();

      $faqQuery = Faq::query()->with('kategori');
      if (Schema::hasColumn('faq', 'is_active')) {
        $faqQuery->where('is_active', true);
      }
      if (Schema::hasColumn('faq', 'urutan')) {
        $faqQuery->orderBy('urutan');
      }
      $faqItems = $faqQuery->orderBy('id_faq')
        ->get()
        ->map(fn(Faq $faq): array => [
          'id' => (int) $faq->id_faq,
          'category' => trim((string) ($faq->kategori?->nama_kategori ?? 'Umum')),
          'question' => trim((string) $faq->pertanyaan),
          'answer' => trim((string) $faq->jawaban),
        ])
        ->values()
        ->all();

      return [
        'categories' => $categories,
        'category_lines' => $categoryLines,
        'kb_items' => $kbItems,
        'faq_items' => $faqItems,
      ];
    });
  }

  /**
   * @param  array<string, mixed>  $staticContext
   */
  private function buildSystemInstruction(array $staticContext, string $userMessage): string
  {
    $tokens = $this->tokenize($userMessage);

    $lockedKb = [];
    $otherKb = [];
    foreach ($staticContext['kb_items'] as $item) {
      if ($item['is_locked'] || preg_match('/^A[1-8]$/i', $item['kode_butir'])) {
        $lockedKb[] = $item;
      } else {
        $hay = mb_strtolower($item['judul'] . ' ' . $item['konten'], 'UTF-8');
        $otherKb[] = ['item' => $item, 'score' => $this->keywordScore($tokens, $hay, mb_strtolower($item['judul'], 'UTF-8'))];
      }
    }
    usort($otherKb, static fn(array $a, array $b): int => $b['score'] <=> $a['score']);
    $selectedKb = array_merge($lockedKb, array_map(static fn(array $x): array => $x['item'], array_slice($otherKb, 0, 3)));

    $knowledgeLines = $selectedKb !== []
      ? collect($selectedKb)->map(function (array $item): string {
        $code = $item['kode_butir'] !== '' ? "[Butir {$item['kode_butir']}] " : '';
        return "- {$code}[{$item['category']}] {$item['judul']}: {$item['konten']}";
      })->implode("\n")
      : '- Belum ada pedoman.';

    $scoredFaq = [];
    foreach ($staticContext['faq_items'] as $faq) {
      $hay = mb_strtolower($faq['question'] . ' ' . $faq['answer'], 'UTF-8');
      $scoredFaq[] = ['item' => $faq, 'score' => $this->keywordScore($tokens, $hay, mb_strtolower($faq['question'], 'UTF-8'))];
    }
    usort($scoredFaq, static fn(array $a, array $b): int => $b['score'] <=> $a['score']);
    $selectedFaq = array_map(static fn(array $x): array => $x['item'], array_slice($scoredFaq, 0, 4));

    $faqLines = $selectedFaq !== []
      ? collect($selectedFaq)->map(fn(array $faq): string => sprintf(
        '- [FAQ #%d | %s] T: %s | J: %s',
        $faq['id'],
        $faq['category'],
        $faq['question'],
        mb_substr($faq['answer'], 0, 220)
      ))->implode("\n")
      : '- Tidak ada FAQ relevan.';

    $categoryLines = $staticContext['category_lines'];

    return <<<PROMPT
Anda adalah **Asisten Layanan Akademik SILAPMA** Prodi Sistem Informasi FST UINSU.

GAYA BAHASA & STRUKTUR JAWABAN (WAJIB):
1. **Keputusan Tegas di Kalimat Pertama:** Langsung berikan kepastian (**Boleh**, **Tidak boleh**, **Belum boleh**, **Masih bisa dilayani**, atau **Tidak diatur dalam pedoman**) tanpa awalan "Halo/Hai" (sapaan ditambahkan aplikasi secara terpisah).
2. **Lengkap, Sederhana, & Mudah Dipahami:** Jelaskan seluruh syarat relevan memakai Bahasa Indonesia yang mengalir, santun, profesional, tidak berbelit-belit, dan sorot angka/syarat kunci dengan **cetak tebal** serta daftar poin ("- ").
3. **Wajib Sertakan Contoh Kasus:** Setiap menjelaskan aturan akademik, sertakan 1 paragraf ringkas berlabel **Contoh kasus:** (2 kalimat konkret yang mempermudah pemahaman mahasiswa tanpa mengarang angka/aturan baru).
4. **Penempatan Rujukan (PENTING):**
   - **DILARANG menuliskan kode kurung siku seperti [Butir A1], [Butir A7], atau [FAQ #2] di dalam teks paragraf `reply`**. Tulis kalimat mengalir bersih tanpa tag kode di akhir kalimat.
   - Sebagai gantinya, masukkan seluruh kode sumber yang dipakai ke dalam array JSON `citations` (misalnya `["Butir A1"]`).
5. **Kejujuran Batas Pedoman:** DILARANG mengarang angka, denda, jadwal, atau syarat di luar data di bawah. Jika pertanyaan tidak diatur, nyatakan tegas tidak diatur, setel `suggest_complaint=true` ke ID bidang yang tepat, dan isi `suggested_title`.
6. **Penutup Interaktif:** Tutup jawaban dengan 1 pertanyaan lanjutan singkat yang relevan. Bebas LaTeX, heading #, kode ```, dan garis ---.

KATEGORI BIDANG:
{$categoryLines}

BASIS PENGETAHUAN & PEDOMAN:
{$knowledgeLines}

FAQ RELEVAN:
{$faqLines}
PROMPT;
  }

  /**
   * @param  Collection<int, AiChatMessage>  $sessionHistory
   * @return array<int, array{role: string, parts: array<int, array{text: string}>}>
   */
  private function buildConversationContents(Collection $sessionHistory, string $userMessage): array
  {
    $recent = $sessionHistory->slice(-self::MAX_HISTORY_TURNS);
    $contents = [];

    foreach ($recent as $msg) {
      $geminiRole = $msg->role === 'assistant' ? 'model' : 'user';
      $text = trim((string) $msg->content);
      if ($text === '') {
        continue;
      }
      if ($contents === [] && $geminiRole === 'model') {
        continue;
      }
      if (mb_strlen($text) > 650) {
        $text = mb_substr($text, 0, 650) . '…';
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
          'description' => 'Jawaban Bahasa Indonesia lengkap, sederhana, tegas, profesional, memuat rincian poin "- ", blok **Contoh kasus:**, dan 1 pertanyaan penutup. DILARANG menulis tag [Butir A1] atau [FAQ #1] di dalam teks ini.',
        ],
        'citations' => [
          'type' => 'ARRAY',
          'items' => ['type' => 'STRING'],
          'description' => 'Daftar kode rujukan yang digunakan, mis. ["Butir A1", "Butir A7"].',
        ],
        'suggest_complaint' => ['type' => 'BOOLEAN'],
        'suggested_category_id' => ['type' => 'INTEGER'],
        'suggested_title' => ['type' => 'STRING'],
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
    Mahasiswa $student
  ): array {
    $decoded = $this->decodeJsonSafely($rawText);
    $hasValidReply = is_array($decoded) && isset($decoded['reply']);

    if (!$hasValidReply) {
      $extractedCites = $this->extractCitationsFromText($rawText);
      $cleanReply = $this->stripRepeatedGreeting(
        $this->formatter->sanitize($this->stripInlineCitations($rawText)),
        $student
      );

      return [
        'reply' => $cleanReply,
        'reply_html' => $this->formatter->toSafeHtml($cleanReply),
        'citations' => $extractedCites,
        'suggest_complaint' => false,
        'suggested_category_id' => null,
        'suggested_category_name' => null,
        'suggested_title' => null,
        'model_used' => $modelUsed,
        'is_fallback' => false,
      ];
    }

    $rawReplyText = (string) $decoded['reply'];
    $extractedCites = $this->extractCitationsFromText($rawReplyText);

    $cleanReply = $this->stripRepeatedGreeting(
      $this->formatter->sanitize($this->stripInlineCitations($rawReplyText)),
      $student
    );

    $citations = collect(is_array($decoded['citations'] ?? null) ? $decoded['citations'] : [])
      ->filter(fn($item) => is_string($item) && trim($item) !== '')
      ->map(fn(string $item) => mb_substr(trim(strip_tags($item)), 0, 50))
      ->merge($extractedCites)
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

    // =========================================================================
    // HELPER PEMBERSIHAN SITASI INLINE, ANALISIS TEKS, & PENCOCOKAN LOKAL
    // =========================================================================

  /**
   * Menghapus seluruh tag sitasi inline seperti [Butir A1], [Butir A2, Butir A3], [FAQ #2],
   * atau (Butir A1) dari tubuh teks agar paragraf terbaca bersih dan alami.
   */
  private function stripInlineCitations(string $text): string
  {
    $patterns = [
      '/\s*\[\s*(?:Butir\s+)?A[1-8](?:\s*(?:,|&|dan|-|–)\s*(?:Butir\s+)?A[1-8])*\s*\]/iu',
      '/\s*\(\s*Butir\s+A[1-8](?:\s*(?:,|&|dan|-|–)\s*(?:Butir\s+)?A[1-8])*\s*\)/iu',
      '/\s*\[\s*FAQ\s*#?\d+(?:\s*,\s*FAQ\s*#?\d+)*\s*\]/iu',
      '/\s*\(\s*FAQ\s*#?\d+\s*\)/iu',
    ];

    $clean = preg_replace($patterns, '', $text) ?? $text;
    // Rapikan spasi berlebih sebelum tanda baca akibat penghapusan tag
    $clean = preg_replace('/[ \t]+([.,;:!?])/u', '$1', $clean) ?? $clean;
    $clean = preg_replace('/[ \t]{2,}/u', ' ', $clean) ?? $clean;

    return trim($clean);
  }

  private function isPersonalComplaintQuery(string $text): bool
  {
    $low = mb_strtolower($text, 'UTF-8');
    $signals = [
      'pengaduan saya',
      'laporan saya',
      'status pengaduan',
      'riwayat pengaduan',
      'kuota aktif',
      'kuota pengaduan',
      'sisa kuota',
      'slot pengaduan',
      'tiket #',
      'pending saya',
      'pengaduan terakhir',
    ];

    foreach ($signals as $s) {
      if (str_contains($low, $s)) {
        return true;
      }
    }

    return false;
  }

  /**
   * @return array<int, string>
   */
  private function extractCitationsFromText(string $text): array
  {
    $out = [];
    if (preg_match_all('/\bButir\s+(A[1-8])\b/i', $text, $m)) {
      foreach ($m[1] as $code) {
        $out[] = 'Butir ' . strtoupper($code);
      }
    }
    if (preg_match_all('/\bFAQ\s*#(\d+)\b/i', $text, $mf)) {
      foreach ($mf[1] as $num) {
        $out[] = 'FAQ #' . $num;
      }
    }

    return array_values(array_unique($out));
  }

  private function extractDecimalNumber(string $text, string $pattern): ?float
  {
    if (preg_match($pattern, $text, $m)) {
      return (float) str_replace(',', '.', $m[1]);
    }

    return null;
  }

  private function extractIntNear(string $text, string $unit): ?int
  {
    if (preg_match('/\b(\d{1,3})\s*' . preg_quote($unit, '/') . '\b/iu', $text, $m)) {
      return (int) $m[1];
    }

    return null;
  }

  /**
   * @return array<int, string>
   */
  private function tokenize(string $text): array
  {
    $clean = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', mb_strtolower($text, 'UTF-8')) ?? '';
    $stop = [
      'yang',
      'dan',
      'di',
      'ke',
      'dari',
      'ini',
      'itu',
      'saya',
      'aku',
      'kamu',
      'anda',
      'apakah',
      'bagaimana',
      'berapa',
      'jika',
      'kalau',
      'atau',
      'untuk',
      'pada',
      'dengan',
      'dalam',
      'bisa',
      'boleh',
      'sudah',
      'belum',
      'akan',
      'agar',
      'karena',
      'tetapi',
      'tapi',
      'namun',
      'masih',
      'apa',
      'saja',
      'mana',
      'harus',
      'lalu',
      'saat',
      'semester',
      'mata',
      'kuliah',
      'mahasiswa',
    ];
    $stopMap = array_flip($stop);

    $parts = preg_split('/\s+/u', trim($clean)) ?: [];
    $tokens = [];
    foreach ($parts as $p) {
      if (mb_strlen($p) >= 3 && !isset($stopMap[$p])) {
        $tokens[$p] = true;
      }
    }

    return array_keys($tokens);
  }

  /**
   * @param  array<int, string>  $tokens
   */
  private function keywordScore(array $tokens, string $haystack, string $title): float
  {
    if ($tokens === []) {
      return 0.0;
    }
    $score = 0.0;
    foreach ($tokens as $tok) {
      if (str_contains($title, $tok)) {
        $score += 1.6;
      } elseif (str_contains($haystack, $tok)) {
        $score += 1.0;
      }
    }

    return $score;
  }

  /**
   * @param  array<int, array{id: int, name: string, description: string}>  $categories
   */
  private function findCategoryByKeyword(array $categories, string $keyword): ?array
  {
    foreach ($categories as $cat) {
      if (str_contains(mb_strtolower($cat['name'], 'UTF-8'), $keyword)) {
        return $cat;
      }
    }

    return null;
  }

  /**
   * @param  array<int, array{id: int, name: string, description: string}>  $categories
   */
  private function guessCategoryByKeywords(string $text, array $categories): ?array
  {
    $low = mb_strtolower($text, 'UTF-8');
    $map = [
      'keuangan' => ['ukt', 'spp', 'bayar', 'pembayaran', 'denda', 'cicil', 'beasiswa', 'tagihan', 'biaya'],
      'sarana' => ['ruang', 'kelas', 'ac ', 'wifi', 'proyektor', 'lab', 'toilet', 'parkir', 'fasilitas', 'rusak'],
      'akademik' => ['krs', 'sks', 'ips', 'ipk', 'cuti', 'nilai', 'skripsi', 'munaqasyah', 'toefl', 'wisuda', 'dosen', 'registrasi'],
    ];

    foreach ($map as $catKey => $words) {
      foreach ($words as $w) {
        if (str_contains($low, $w)) {
          $found = $this->findCategoryByKeyword($categories, $catKey);
          if ($found !== null) {
            return $found;
          }
        }
      }
    }

    return $categories[0] ?? null;
  }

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
}
