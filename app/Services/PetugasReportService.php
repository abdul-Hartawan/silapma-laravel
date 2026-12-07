<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use App\Services\Reports\ReportEvidenceThumbnailService;

class PetugasReportService
{
  /** @var array<int, array{nama: string, nim: string, email: string, no_hp: string}>|null */
  private ?array $studentDirectory = null;

  /** @var array<int, string>|null */
  private ?array $globalScrubNames = null;

  /** @var array<int, array<int, string>> */
  private const DOMAIN_KEYWORDS = [
    1 => [
      'krs',
      'khs',
      'ipk',
      'ips',
      'sks',
      'cuti',
      'skripsi',
      'sempro',
      'seminar proposal',
      'kp',
      'kerja praktik',
      'mata kuliah',
      'mkp',
      'peminatan',
      'dosen pa',
      'penasihat akademik',
      'bimbingan',
      'nilai',
      'transkrip',
      'kuliah',
      'semester',
      'masa studi',
      'portalsia',
      'si-dahlia',
      'sidahlia',
      'surat izin akademik',
      'akademik',
      'kurikulum',
      'tugas akhir',
    ],
    2 => [
      'ukt',
      'bayar',
      'pembayaran',
      'tagihan',
      'biaya',
      'uang',
      'slip',
      'keringanan',
      'beasiswa',
      'nominal',
      'keuangan',
      'registrasi ulang',
      'verifikasi pembayaran',
    ],
    3 => [
      'kursi',
      'meja',
      'ac',
      'proyektor',
      'lcd',
      'toilet',
      'lab',
      'laboratorium',
      'ruang',
      'stopkontak',
      'fasilitas',
      'remote',
      'lemari',
      'gedung',
      'kelas rusak',
      'sarana',
      'prasarana',
      'sarpras',
      'kipas',
      'lampu',
      'wifi',
    ],
  ];

  /**
   * Menormalkan filter periode laporan dan menyiapkan label serta kunci cache deterministik.
   *
   * @return array{
   *     preset: string,
   *     start_date: string|null,
   *     end_date: string|null,
   *     label: string,
   *     cache_key: string
   * }
   */
  public function resolvePeriod(?string $preset = null, ?string $startDate = null, ?string $endDate = null): array
  {
    $allowedPresets = ['all', '30d', 'this_month', '6m', 'this_year', 'custom'];
    $cleanPreset = strtolower(trim((string) $preset));
    if (!in_array($cleanPreset, $allowedPresets, true)) {
      $cleanPreset = ($startDate || $endDate) ? 'custom' : 'all';
    }

    $today = Carbon::today();
    $start = null;
    $end = null;

    if ($cleanPreset === '30d') {
      $start = $today->copy()->subDays(29);
      $end = $today->copy();
    } elseif ($cleanPreset === 'this_month') {
      $start = $today->copy()->startOfMonth();
      $end = $today->copy()->endOfMonth();
    } elseif ($cleanPreset === '6m') {
      $start = $today->copy()->subMonthsNoOverflow(5)->startOfMonth();
      $end = $today->copy();
    } elseif ($cleanPreset === 'this_year') {
      $start = $today->copy()->startOfYear();
      $end = $today->copy()->endOfYear();
    } elseif ($cleanPreset === 'custom') {
      $parsedStart = $this->parseDateSafe($startDate);
      $parsedEnd = $this->parseDateSafe($endDate);

      if ($parsedStart && $parsedEnd && $parsedStart->gt($parsedEnd)) {
        [$parsedStart, $parsedEnd] = [$parsedEnd, $parsedStart];
      }

      if ($parsedStart === null && $parsedEnd === null) {
        $cleanPreset = 'all';
      } else {
        $start = $parsedStart;
        $end = $parsedEnd;
      }
    }

    $startStr = $start?->format('Y-m-d');
    $endStr = $end?->format('Y-m-d');

    $label = match ($cleanPreset) {
      'all' => 'Semua Periode',
      '30d' => '30 Hari Terakhir (' . $this->formatIndoDate($startStr) . ' – ' . $this->formatIndoDate($endStr) . ')',
      'this_month' => 'Bulan Ini (' . $this->formatIndoMonthYear($start) . ')',
      '6m' => '6 Bulan Terakhir (' . $this->formatIndoDate($startStr) . ' – ' . $this->formatIndoDate($endStr) . ')',
      'this_year' => 'Tahun ' . ($start?->format('Y') ?? $today->format('Y')),
      'custom' => $this->buildCustomPeriodLabel($startStr, $endStr),
      default => 'Semua Periode',
    };

    $cacheKey = md5($cleanPreset . '|' . ($startStr ?? '*') . '|' . ($endStr ?? '*'));

    return [
      'preset' => $cleanPreset,
      'start_date' => $startStr,
      'end_date' => $endStr,
      'label' => $label,
      'cache_key' => $cacheKey,
    ];
  }

  /**
   * Menghasilkan paket lengkap ketiga laporan untuk satu bidang petugas.
   *
   * @param  array{preset: string, start_date: string|null, end_date: string|null, label: string, cache_key: string}  $period
   * @return array<string, mixed>
   */
  public function buildAllReports(
    int $kategoriId,
    string $kategoriName,
    array $period,
    ?string $statusFilter = null
  ): array {
    return [
      'meta' => [
        'kategori_id' => $kategoriId,
        'kategori_name' => $kategoriName,
        'period' => $period,
        'generated_at' => Carbon::now()->format('Y-m-d H:i:s'),
        'generated_at_label' => $this->formatIndoDateTime(Carbon::now()),
        'anonymity_notice' => 'Dokumen ini bersifat anonim dan tidak memuat identitas mahasiswa pelapor (Nama, NIM, Email, maupun Nomor HP).',
      ],
      'complaints' => $this->buildComplaintsReport($kategoriId, $kategoriName, $period, $statusFilter),
      'ai_consultations' => $this->buildAiConsultationReport($kategoriId, $kategoriName, $period),
      'knowledge_audit' => $this->buildKnowledgeAuditReport($kategoriId, $kategoriName, $period),
    ];
  }

  /**
   * LAPORAN 1: Rekapitulasi & Kinerja Penanganan Pengaduan (Anonim).
   *
   * @param  array{preset: string, start_date: string|null, end_date: string|null, label: string, cache_key: string}  $period
   * @return array<string, mixed>
   */
  public function buildComplaintsReport(
    int $kategoriId,
    string $kategoriName,
    array $period,
    ?string $statusFilter = null
  ): array {
    $allowedStatuses = ['pending', 'diproses', 'selesai', 'tidak_valid'];
    $cleanStatus = in_array($statusFilter, $allowedStatuses, true) ? $statusFilter : null;

    $query = DB::table('pengaduan')
      ->where('id_kategori', $kategoriId)
      ->orderByDesc('tanggal_pengaduan')
      ->orderByDesc('id_pengaduan');

    if ($period['start_date'] !== null) {
      $query->whereDate('tanggal_pengaduan', '>=', $period['start_date']);
    }
    if ($period['end_date'] !== null) {
      $query->whereDate('tanggal_pengaduan', '<=', $period['end_date']);
    }
    if ($cleanStatus !== null) {
      $query->where('status_pengaduan', $cleanStatus);
    }

    $complaints = $query->get();
    $complaintIds = $complaints->pluck('id_pengaduan')->all();

    // Ambil tanggapan terbaru per pengaduan beserta nama petugas penanggap
    $responsesByComplaint = [];
    if ($complaintIds !== []) {
      $responses = DB::table('tanggapan as t')
        ->leftJoin('petugas as p', 'p.id_petugas', '=', 't.id_petugas')
        ->whereIn('t.id_pengaduan', $complaintIds)
        ->orderBy('t.id_tanggapan')
        ->get([
          't.id_tanggapan',
          't.id_pengaduan',
          't.id_petugas',
          't.tanggal_tanggapan',
          't.tanggapan',
          'p.nama_petugas',
          'p.jabatan',
        ]);

      foreach ($responses as $resp) {
        $responsesByComplaint[(int) $resp->id_pengaduan] = $resp;
      }
    }

    $today = Carbon::today();
    $counts = [
      'pending' => 0,
      'diproses' => 0,
      'selesai' => 0,
      'tidak_valid' => 0,
    ];

    $slaDaysList = [];
    $openWaitDaysList = [];
    $withEvidenceCount = 0;
    $monthlyBuckets = [];
    $petugasWorkloadMap = [];
    $openTickets = [];
    $rows = [];

    foreach ($complaints as $item) {
      $idPengaduan = (int) $item->id_pengaduan;
      $mhsId = (int) $item->id_mhs;
      $status = (string) $item->status_pengaduan;
      if (isset($counts[$status])) {
        $counts[$status]++;
      }

      $hasEvidence = trim((string) ($item->file_bukti ?? '')) !== '';
      if ($hasEvidence) {
        $withEvidenceCount++;
      }

      $submittedDate = $this->parseDateSafe((string) $item->tanggal_pengaduan);
      $monthKey = $submittedDate ? $submittedDate->format('Y-m') : 'unknown';

      if (!isset($monthlyBuckets[$monthKey])) {
        $monthlyBuckets[$monthKey] = [
          'key' => $monthKey,
          'label' => $submittedDate ? $this->formatIndoShortMonthYear($submittedDate) : 'Lainnya',
          'masuk' => 0,
          'selesai' => 0,
          'terbuka' => 0,
          'tidak_valid' => 0,
        ];
      }

      $monthlyBuckets[$monthKey]['masuk']++;
      if ($status === 'selesai') {
        $monthlyBuckets[$monthKey]['selesai']++;
      } elseif ($status === 'tidak_valid') {
        $monthlyBuckets[$monthKey]['tidak_valid']++;
      } else {
        $monthlyBuckets[$monthKey]['terbuka']++;
      }

      $response = $responsesByComplaint[$idPengaduan] ?? null;
      $responseDate = $response ? $this->parseDateSafe((string) $response->tanggal_tanggapan) : null;
      $petugasName = $response && filled($response->nama_petugas) ? (string) $response->nama_petugas : null;

      if ($petugasName !== null) {
        if (!isset($petugasWorkloadMap[$petugasName])) {
          $petugasWorkloadMap[$petugasName] = [
            'nama' => $petugasName,
            'jabatan' => (string) ($response->jabatan ?? 'Petugas Bidang'),
            'total_ditangani' => 0,
            'selesai' => 0,
            'tidak_valid' => 0,
          ];
        }
        $petugasWorkloadMap[$petugasName]['total_ditangani']++;
        if ($status === 'selesai') {
          $petugasWorkloadMap[$petugasName]['selesai']++;
        } elseif ($status === 'tidak_valid') {
          $petugasWorkloadMap[$petugasName]['tidak_valid']++;
        }
      }

      $durasiHari = null;
      $durasiLabel = '–';

      if ($submittedDate !== null && $responseDate !== null) {
        $durasiHari = max(0, (int) $submittedDate->diffInDays($responseDate, false));
        $durasiLabel = $durasiHari === 0 ? '< 1 hari' : "{$durasiHari} hari";
        if ($status === 'selesai') {
          $slaDaysList[] = $durasiHari;
        }
      } elseif ($submittedDate !== null && in_array($status, ['pending', 'diproses'], true)) {
        $waitDays = max(0, (int) $submittedDate->diffInDays($today, false));
        $durasiHari = $waitDays;
        $durasiLabel = $waitDays === 0 ? 'Hari ini' : "Menunggu {$waitDays} hari";
        $openWaitDaysList[] = $waitDays;
      }

      $judulClean = $this->anonymizeText((string) $item->judul_pengaduan, $mhsId);
      $isiClean = $this->anonymizeText((string) $item->isi_pengaduan, $mhsId);
      $tanggapanClean = $response
        ? $this->anonymizeText((string) $response->tanggapan, $mhsId)
        : null;

      $evidenceMeta = app(ReportEvidenceThumbnailService::class)
        ->resolveMetadata($item->file_bukti, $idPengaduan);

      $row = [
        'id_pengaduan' => $idPengaduan,
        'kode_tiket' => sprintf('PGD-%04d', $idPengaduan),
        'tanggal_pengaduan' => (string) $item->tanggal_pengaduan,
        'tanggal_label' => $this->formatIndoDate((string) $item->tanggal_pengaduan),
        'judul' => $judulClean,
        'isi_ringkas' => $this->truncateClean($isiClean, 150),
        'isi_lengkap' => $isiClean,
        'status' => $status,
        'status_label' => $this->complaintStatusLabel($status),
        'has_evidence' => $evidenceMeta['has_evidence'],
        'evidence_exists' => $evidenceMeta['evidence_exists'],
        'evidence_label' => $evidenceMeta['evidence_label'],
        'evidence_path' => $evidenceMeta['evidence_path'],
        'evidence_name' => $evidenceMeta['evidence_name'],
        'evidence_ext' => $evidenceMeta['evidence_ext'],
        'evidence_size_label' => $evidenceMeta['evidence_size_label'],
        'evidence_is_image' => $evidenceMeta['evidence_is_image'],
        'evidence_is_pdf' => $evidenceMeta['evidence_is_pdf'],
        'evidence_preview_url' => $evidenceMeta['evidence_preview_url'],
        'evidence_download_url' => $evidenceMeta['evidence_download_url'],
        'tanggal_tanggapan' => $response ? (string) $response->tanggal_tanggapan : null,
        'tanggal_tanggapan_label' => $response ? $this->formatIndoDate((string) $response->tanggal_tanggapan) : 'Belum ditanggapi',
        'petugas_penanggap' => $petugasName,
        'tanggapan' => $tanggapanClean,
        'tanggapan_ringkas' => $tanggapanClean !== null ? $this->truncateClean($tanggapanClean, 130) : '–',
        'durasi_hari' => $durasiHari,
        'durasi_label' => $durasiLabel,
      ];

      $rows[] = $row;

      if (in_array($status, ['pending', 'diproses'], true)) {
        $openTickets[] = [
          'kode_tiket' => $row['kode_tiket'],
          'judul' => $row['judul'],
          'status' => $status,
          'status_label' => $row['status_label'],
          'tanggal_label' => $row['tanggal_label'],
          'wait_days' => $durasiHari ?? 0,
          'durasi_label' => $durasiLabel,
        ];
      }
    }

    ksort($monthlyBuckets);

    usort($openTickets, fn(array $a, array $b): int => $b['wait_days'] <=> $a['wait_days']);
    $oldestOpenTickets = array_slice($openTickets, 0, 5);

    $petugasWorkload = array_values($petugasWorkloadMap);
    usort($petugasWorkload, fn(array $a, array $b): int => $b['total_ditangani'] <=> $a['total_ditangani']);

    $total = count($rows);
    $validTotal = max(0, $total - $counts['tidak_valid']);
    $activeBacklog = $counts['pending'] + $counts['diproses'];
    $completionRate = $validTotal > 0 ? round(($counts['selesai'] / $validTotal) * 100, 1) : 0.0;
    $overallResolvedPct = $total > 0 ? round(($counts['selesai'] / $total) * 100, 1) : 0.0;
    $invalidRate = $total > 0 ? round(($counts['tidak_valid'] / $total) * 100, 1) : 0.0;
    $evidencePct = $total > 0 ? round(($withEvidenceCount / $total) * 100, 1) : 0.0;

    sort($slaDaysList);
    $avgSla = $slaDaysList !== [] ? round(array_sum($slaDaysList) / count($slaDaysList), 1) : null;
    $medianSla = $this->computeMedian($slaDaysList);
    $avgWait = $openWaitDaysList !== [] ? round(array_sum($openWaitDaysList) / count($openWaitDaysList), 1) : 0.0;

    return [
      'kategori_name' => $kategoriName,
      'status_filter' => $cleanStatus,
      'kpis' => [
        'total' => $total,
        'pending' => $counts['pending'],
        'diproses' => $counts['diproses'],
        'selesai' => $counts['selesai'],
        'tidak_valid' => $counts['tidak_valid'],
        'active_backlog' => $activeBacklog,
        'completion_rate' => $completionRate,
        'overall_resolved_pct' => $overallResolvedPct,
        'invalid_rate' => $invalidRate,
        'avg_sla_days' => $avgSla,
        'median_sla_days' => $medianSla,
        'fastest_sla_days' => $slaDaysList !== [] ? min($slaDaysList) : null,
        'slowest_sla_days' => $slaDaysList !== [] ? max($slaDaysList) : null,
        'avg_wait_days' => $avgWait,
        'with_evidence_count' => $withEvidenceCount,
        'with_evidence_pct' => $evidencePct,
      ],
      'charts' => [
        'monthly_trend' => [
          'labels' => array_values(array_column($monthlyBuckets, 'label')),
          'masuk' => array_values(array_column($monthlyBuckets, 'masuk')),
          'selesai' => array_values(array_column($monthlyBuckets, 'selesai')),
          'terbuka' => array_values(array_column($monthlyBuckets, 'terbuka')),
        ],
        'status_distribution' => [
          ['key' => 'selesai', 'label' => 'Selesai', 'count' => $counts['selesai'], 'color' => '#1a6b3c'],
          ['key' => 'diproses', 'label' => 'Diproses', 'count' => $counts['diproses'], 'color' => '#0284c7'],
          ['key' => 'pending', 'label' => 'Menunggu', 'count' => $counts['pending'], 'color' => '#d97706'],
          ['key' => 'tidak_valid', 'label' => 'Tidak Valid', 'count' => $counts['tidak_valid'], 'color' => '#dc2626'],
        ],
        'petugas_workload' => $petugasWorkload,
      ],
      'oldest_open_tickets' => $oldestOpenTickets,
      'rows' => $rows,
    ];
  }

  /**
   * LAPORAN 2: Analitik Konsultasi AI & Celah Pengetahuan (Anonim + Pemetaan Bidang 3 Lapis).
   *
   * @param  array{preset: string, start_date: string|null, end_date: string|null, label: string, cache_key: string}  $period
   * @return array<string, mixed>
   */
  public function buildAiConsultationReport(
    int $kategoriId,
    string $kategoriName,
    array $period
  ): array {
    $lookupMaps = $this->buildCategoryLookupMaps();

    $query = DB::table('ai_chat_messages')
      ->orderBy('session_key')
      ->orderBy('id');

    if ($period['start_date'] !== null) {
      $query->whereDate('created_at', '>=', $period['start_date']);
    }
    if ($period['end_date'] !== null) {
      $query->whereDate('created_at', '<=', $period['end_date']);
    }

    $messages = $query->get();
    $turns = $this->pairChatMessagesIntoTurns($messages);

    $filteredTurns = [];
    $uniqueSessions = [];
    $dailyBuckets = [];
    $citationCounter = [];
    $knowledgeGaps = [];

    $resolvedByAi = 0;
    $escalatedCount = 0;
    $citedTurns = 0;
    $fallbackCount = 0;
    $gapCount = 0;

    foreach ($turns as $turn) {
      $resolved = $this->resolveTurnCategory($turn, $lookupMaps);
      if ($resolved['kategori_id'] !== $kategoriId) {
        continue;
      }

      $mhsId = (int) $turn['id_mhs'];
      $sessionKey = (string) $turn['session_key'];
      $uniqueSessions[$sessionKey] = true;

      $questionClean = $this->anonymizeText((string) $turn['question'], $mhsId);
      $answerClean = $this->anonymizeText((string) $turn['answer'], $mhsId);

      $normalizedCitations = $turn['normalized_citations'];
      $hasCitations = $normalizedCitations !== [];
      $suggestComplaint = (bool) $turn['suggest_complaint'];
      $isFallback = (bool) $turn['is_fallback'];

      if ($hasCitations) {
        $citedTurns++;
        foreach ($normalizedCitations as $code) {
          if (!isset($citationCounter[$code])) {
            $citationCounter[$code] = [
              'code' => $code,
              'label' => $lookupMaps['citation_labels'][$code] ?? $code,
              'count' => 0,
            ];
          }
          $citationCounter[$code]['count']++;
        }
      }

      if ($isFallback) {
        $fallbackCount++;
      }

      $isShortGreeting = $this->isTrivialGreeting($questionClean);
      $isKnowledgeGap = (!$hasCitations || $isFallback) && !$isShortGreeting;

      if ($suggestComplaint) {
        $escalatedCount++;
        $statusResolusi = 'eskalasi_pengaduan';
        $statusLabel = 'Disarankan Pengaduan';
      } elseif ($isKnowledgeGap) {
        $gapCount++;
        $statusResolusi = 'tanpa_rujukan';
        $statusLabel = 'Celah Pengetahuan';
      } else {
        $resolvedByAi++;
        $statusResolusi = 'tuntas_ai';
        $statusLabel = 'Tuntas di AI';
      }

      $createdAt = $this->parseDateTimeSafe((string) $turn['created_at']);
      $dayKey = $createdAt ? $createdAt->format('Y-m-d') : 'unknown';

      if (!isset($dailyBuckets[$dayKey])) {
        $dailyBuckets[$dayKey] = [
          'key' => $dayKey,
          'label' => $createdAt ? $this->formatIndoShortDate($createdAt) : 'Lainnya',
          'total' => 0,
          'tuntas' => 0,
          'eskalasi' => 0,
        ];
      }
      $dailyBuckets[$dayKey]['total']++;
      if ($suggestComplaint) {
        $dailyBuckets[$dayKey]['eskalasi']++;
      } else {
        $dailyBuckets[$dayKey]['tuntas']++;
      }

      $row = [
        'id' => (int) $turn['assistant_id'],
        'kode_sesi' => $this->pseudonymSessionCode($sessionKey),
        'waktu' => (string) $turn['created_at'],
        'waktu_label' => $createdAt ? $this->formatIndoDateTime($createdAt) : '–',
        'pertanyaan' => $questionClean,
        'pertanyaan_ringkas' => $this->truncateClean($questionClean, 130),
        'jawaban_ringkas' => $this->truncateClean($answerClean, 160),
        'jawaban_lengkap' => $answerClean,
        'citations' => $normalizedCitations,
        'citations_label' => $normalizedCitations !== [] ? implode(', ', $normalizedCitations) : 'Tanpa rujukan',
        'suggest_complaint' => $suggestComplaint,
        'suggested_title' => $turn['suggested_title'] ? $this->anonymizeText((string) $turn['suggested_title'], $mhsId) : null,
        'is_fallback' => $isFallback,
        'is_knowledge_gap' => $isKnowledgeGap,
        'status_resolusi' => $statusResolusi,
        'status_label' => $statusLabel,
        'match_source' => $resolved['source'],
        'match_source_label' => $this->matchSourceLabel($resolved['source']),
        'model_used' => (string) ($turn['model_used'] ?? '–'),
      ];

      $filteredTurns[] = $row;

      if ($isKnowledgeGap) {
        $knowledgeGaps[] = [
          'kode_sesi' => $row['kode_sesi'],
          'waktu_label' => $row['waktu_label'],
          'pertanyaan' => $row['pertanyaan'],
          'alasan' => $isFallback
            ? 'AI mengembalikan respons fallback / tidak pasti'
            : 'Belum ada butir pedoman atau FAQ yang dirujuk untuk pertanyaan ini',
          'suggest_complaint' => $suggestComplaint,
        ];
      }
    }

    // Urutkan terbaru di atas untuk tabel
    usort($filteredTurns, fn(array $a, array $b): int => strcmp($b['waktu'], $a['waktu']));
    usort($knowledgeGaps, fn(array $a, array $b): int => strcmp($b['waktu_label'], $a['waktu_label']));
    ksort($dailyBuckets);

    $topCitations = array_values($citationCounter);
    usort($topCitations, fn(array $a, array $b): int => $b['count'] <=> $a['count']);
    $topCitations = array_slice($topCitations, 0, 8);

    $totalTurns = count($filteredTurns);
    $totalSessions = count($uniqueSessions);
    $deflectionCount = max(0, $totalTurns - $escalatedCount);
    $deflectionRate = $totalTurns > 0 ? round(($deflectionCount / $totalTurns) * 100, 1) : 0.0;
    $escalationRate = $totalTurns > 0 ? round(($escalatedCount / $totalTurns) * 100, 1) : 0.0;
    $citationCoverage = $totalTurns > 0 ? round(($citedTurns / $totalTurns) * 100, 1) : 0.0;
    $avgTurnsPerSession = $totalSessions > 0 ? round($totalTurns / $totalSessions, 1) : 0.0;

    return [
      'kategori_name' => $kategoriName,
      'kpis' => [
        'total_turns' => $totalTurns,
        'total_sessions' => $totalSessions,
        'resolved_by_ai_count' => $resolvedByAi,
        'deflection_count' => $deflectionCount,
        'deflection_rate' => $deflectionRate,
        'escalated_count' => $escalatedCount,
        'escalation_rate' => $escalationRate,
        'cited_turns_count' => $citedTurns,
        'citation_coverage_rate' => $citationCoverage,
        'knowledge_gap_count' => $gapCount,
        'fallback_count' => $fallbackCount,
        'avg_turns_per_session' => $avgTurnsPerSession,
      ],
      'charts' => [
        'daily_trend' => [
          'labels' => array_values(array_column($dailyBuckets, 'label')),
          'total' => array_values(array_column($dailyBuckets, 'total')),
          'tuntas' => array_values(array_column($dailyBuckets, 'tuntas')),
          'eskalasi' => array_values(array_column($dailyBuckets, 'eskalasi')),
        ],
        'top_citations' => $topCitations,
        'resolution_split' => [
          ['key' => 'tuntas_ai', 'label' => 'Tuntas di AI', 'count' => $resolvedByAi, 'color' => '#1a6b3c'],
          ['key' => 'eskalasi_pengaduan', 'label' => 'Disarankan Pengaduan', 'count' => $escalatedCount, 'color' => '#d97706'],
          ['key' => 'tanpa_rujukan', 'label' => 'Celah Pengetahuan', 'count' => $gapCount, 'color' => '#64748b'],
        ],
      ],
      'knowledge_gaps' => array_slice($knowledgeGaps, 0, 12),
      'rows' => $filteredTurns,
    ];
  }

  /**
   * LAPORAN 3: Audit & Utilisasi Basis Pengetahuan Bidang.
   *
   * @param  array{preset: string, start_date: string|null, end_date: string|null, label: string, cache_key: string}  $period
   * @return array<string, mixed>
   */
  public function buildKnowledgeAuditReport(
    int $kategoriId,
    string $kategoriName,
    array $period
  ): array {
    $items = DB::table('ai_knowledge_bases')
      ->where(function ($q) use ($kategoriId): void {
        $q->where('id_kategori', $kategoriId)
          ->orWhereNull('id_kategori');
      })
      ->orderBy('kode_butir')
      ->orderBy('id')
      ->get();

    // Hitung frekuensi rujukan butir dari seluruh log assistant AI (total & dalam periode)
    $assistantLogs = DB::table('ai_chat_messages')
      ->where('role', 'assistant')
      ->whereNotNull('metadata')
      ->get(['metadata', 'created_at']);

    $periodCitations = [];
    $totalCitations = [];
    $lastCitedAt = [];

    foreach ($assistantLogs as $log) {
      $meta = json_decode((string) $log->metadata, true);
      if (!is_array($meta) || !is_array($meta['citations'] ?? null)) {
        continue;
      }

      $msgDate = substr((string) $log->created_at, 0, 10);
      $inPeriod = true;
      if ($period['start_date'] !== null && $msgDate < $period['start_date']) {
        $inPeriod = false;
      }
      if ($period['end_date'] !== null && $msgDate > $period['end_date']) {
        $inPeriod = false;
      }

      foreach ($meta['citations'] as $rawCitation) {
        $norm = $this->normalizeCitationCode((string) $rawCitation);
        if ($norm === null || str_starts_with($norm, 'FAQ#') || str_starts_with($norm, 'TIKET#')) {
          continue;
        }

        $totalCitations[$norm] = ($totalCitations[$norm] ?? 0) + 1;
        if ($inPeriod) {
          $periodCitations[$norm] = ($periodCitations[$norm] ?? 0) + 1;
        }

        if (!isset($lastCitedAt[$norm]) || strcmp((string) $log->created_at, $lastCitedAt[$norm]) > 0) {
          $lastCitedAt[$norm] = (string) $log->created_at;
        }
      }
    }

    $now = Carbon::now();
    $activeCount = 0;
    $inactiveCount = 0;
    $lockedCount = 0;
    $petugasManagedCount = 0;
    $withDocCount = 0;
    $activeWithDoc = 0;
    $activeWithoutDoc = 0;
    $unusedActiveCount = 0;
    $sumCitationsPeriod = 0;
    $sumCitationsTotal = 0;

    $sourceDocumentsMap = [];
    $rows = [];

    foreach ($items as $item) {
      $kode = strtoupper(trim((string) ($item->kode_butir ?? '')));
      $isActive = (bool) $item->is_active;
      $isLocked = (bool) $item->is_locked || $item->created_by_type === 'super_admin';
      $hasDoc = filled($item->source_file_path);

      if ($isActive) {
        $activeCount++;
        if ($hasDoc) {
          $activeWithDoc++;
        } else {
          $activeWithoutDoc++;
        }
      } else {
        $inactiveCount++;
      }

      if ($isLocked) {
        $lockedCount++;
      } else {
        $petugasManagedCount++;
      }

      if ($hasDoc) {
        $withDocCount++;
        $docPath = (string) $item->source_file_path;
        if (!isset($sourceDocumentsMap[$docPath])) {
          $sourceDocumentsMap[$docPath] = [
            'file_name' => (string) ($item->source_file_name ?? basename($docPath)),
            'mime' => (string) ($item->source_file_mime ?? ''),
            'size_bytes' => (int) ($item->source_file_size ?? 0),
            'size_label' => $this->formatFileSize((int) ($item->source_file_size ?? 0)),
            'items_count' => 0,
            'codes' => [],
            'uploaded_at_label' => $item->created_at
              ? $this->formatIndoDate(substr((string) $item->created_at, 0, 10))
              : '–',
          ];
        }
        $sourceDocumentsMap[$docPath]['items_count']++;
        if ($kode !== '') {
          $sourceDocumentsMap[$docPath]['codes'][] = $kode;
        }
      }

      $citePeriod = $kode !== '' ? ($periodCitations[$kode] ?? 0) : 0;
      $citeTotal = $kode !== '' ? ($totalCitations[$kode] ?? 0) : 0;
      $sumCitationsPeriod += $citePeriod;
      $sumCitationsTotal += $citeTotal;

      if ($isActive && $citeTotal === 0) {
        $unusedActiveCount++;
      }

      $updatedAt = $item->updated_at ? $this->parseDateTimeSafe((string) $item->updated_at) : null;
      $ageDays = $updatedAt ? max(0, (int) $updatedAt->diffInDays($now, false)) : 0;

      if (!$isActive) {
        $healthStatus = 'nonaktif';
        $healthLabel = 'Nonaktif';
      } elseif ($citeTotal > 0 && $hasDoc) {
        $healthStatus = 'optimal';
        $healthLabel = 'Optimal & Dirujuk';
      } elseif ($citeTotal > 0 && !$hasDoc) {
        $healthStatus = 'perlu_dokumen';
        $healthLabel = 'Aktif (Tanpa PDF)';
      } else {
        $healthStatus = 'belum_dirujuk';
        $healthLabel = 'Belum Dirujuk AI';
      }

      $lastCiteStr = $kode !== '' && isset($lastCitedAt[$kode])
        ? $this->formatIndoDateTime($this->parseDateTimeSafe($lastCitedAt[$kode]))
        : 'Belum pernah';

      $rows[] = [
        'id' => (int) $item->id,
        'kode_butir' => $kode !== '' ? $kode : ('KB-' . $item->id),
        'judul' => (string) $item->judul,
        'konten_ringkas' => $this->truncateClean((string) $item->konten, 150),
        'sumber_pedoman' => (string) ($item->sumber_pedoman ?? 'Pedoman Internal'),
        'is_active' => $isActive,
        'status_label' => $isActive ? 'Aktif' : 'Nonaktif',
        'is_locked' => $isLocked,
        'is_global' => $item->id_kategori === null,
        'pengelola_label' => $isLocked ? 'Super Admin (Terkunci)' : 'Petugas Bidang',
        'has_document' => $hasDoc,
        'source_file_name' => $hasDoc ? (string) ($item->source_file_name ?? 'Dokumen Sumber') : null,
        'source_file_size_label' => $hasDoc ? $this->formatFileSize((int) ($item->source_file_size ?? 0)) : '–',
        'citation_count_period' => $citePeriod,
        'citation_count_total' => $citeTotal,
        'last_cited_label' => $lastCiteStr,
        'updated_at_label' => $updatedAt ? $this->formatIndoDate($updatedAt->format('Y-m-d')) : '–',
        'age_days' => $ageDays,
        'health_status' => $healthStatus,
        'health_label' => $healthLabel,
      ];
    }

    // Urutkan kode butir secara natural (A1, A2, ..., A9, A10, ..., A21)
    usort($rows, fn(array $a, array $b): int => strnatcasecmp($a['kode_butir'], $b['kode_butir']));

    $topCitedItems = array_values(array_filter(
      $rows,
      fn(array $r): bool => $r['citation_count_total'] > 0
    ));
    usort($topCitedItems, fn(array $a, array $b): int => $b['citation_count_total'] <=> $a['citation_count_total']);
    $topCitedItems = array_slice(
      array_map(fn(array $r): array => [
        'kode_butir' => $r['kode_butir'],
        'judul' => $r['judul'],
        'count_total' => $r['citation_count_total'],
        'count_period' => $r['citation_count_period'],
      ], $topCitedItems),
      0,
      8
    );

    $totalItems = count($rows);
    $docCoveragePct = $totalItems > 0 ? round(($withDocCount / $totalItems) * 100, 1) : 0.0;
    $utilizationPct = $activeCount > 0 ? round((($activeCount - $unusedActiveCount) / $activeCount) * 100, 1) : 0.0;

    $sourceDocuments = array_values($sourceDocumentsMap);
    usort($sourceDocuments, fn(array $a, array $b): int => $b['items_count'] <=> $a['items_count']);

    return [
      'kategori_name' => $kategoriName,
      'kpis' => [
        'total_items' => $totalItems,
        'active_items' => $activeCount,
        'inactive_items' => $inactiveCount,
        'locked_items' => $lockedCount,
        'petugas_managed_items' => $petugasManagedCount,
        'with_document_items' => $withDocCount,
        'document_coverage_pct' => $docCoveragePct,
        'total_citations_period' => $sumCitationsPeriod,
        'total_citations_all' => $sumCitationsTotal,
        'unused_active_items' => $unusedActiveCount,
        'utilization_pct' => $utilizationPct,
        'unique_source_documents' => count($sourceDocuments),
      ],
      'charts' => [
        'top_cited_items' => $topCitedItems,
        'composition' => [
          ['key' => 'aktif_doc', 'label' => 'Aktif Berdokumen', 'count' => $activeWithDoc, 'color' => '#1a6b3c'],
          ['key' => 'aktif_nodoc', 'label' => 'Aktif Tanpa PDF', 'count' => $activeWithoutDoc, 'color' => '#0284c7'],
          ['key' => 'nonaktif', 'label' => 'Nonaktif', 'count' => $inactiveCount, 'color' => '#94a3b8'],
        ],
      ],
      'source_documents' => $sourceDocuments,
      'rows' => $rows,
    ];
  }

  /**
   * Menyensor seluruh identitas mahasiswa (Nama Lengkap, Nama Depan-Tengah, NIM, Email, No HP)
   * agar data laporan, prompt ringkasan AI, serta cetakan PDF/Excel/Word 100% anonim.
   */
  public function anonymizeText(string $text, ?int $mhsId = null): string
  {
    if (trim($text) === '') {
      return '';
    }

    $directory = $this->loadStudentDirectory();
    $result = $text;

    if ($mhsId !== null && isset($directory[$mhsId])) {
      $student = $directory[$mhsId];

      foreach ($this->buildNameVariants($student['nama']) as $variant) {
        $pattern = '/(?<![\p{L}\p{N}])' . preg_quote($variant, '/') . '(?![\p{L}\p{N}])/iu';
        $result = preg_replace($pattern, '[Mahasiswa]', $result) ?? $result;
      }

      if (strlen($student['nim']) >= 6) {
        $result = str_ireplace($student['nim'], '[NIM]', $result);
      }
      if ($student['email'] !== '') {
        $result = str_ireplace($student['email'], '[Email Terlindungi]', $result);
      }
      if (strlen($student['no_hp']) >= 9) {
        $result = str_ireplace($student['no_hp'], '[No.HP Terlindungi]', $result);
      }
    }

    // Sensor silang untuk nama lengkap mahasiswa lain (>= 2 kata & >= 10 karakter)
    foreach ($this->loadGlobalScrubNames() as $fullName) {
      if (stripos($result, $fullName) !== false) {
        $pattern = '/(?<![\p{L}\p{N}])' . preg_quote($fullName, '/') . '(?![\p{L}\p{N}])/iu';
        $result = preg_replace($pattern, '[Mahasiswa]', $result) ?? $result;
      }
    }

    // Sensor pola NIM UINSU (07xxxxxxxx) dan alamat email umum
    $result = preg_replace('/\b07\d{6,10}\b/', '[NIM]', $result) ?? $result;
    $result = preg_replace('/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/', '[Email Terlindungi]', $result) ?? $result;

    // Rapikan duplikasi label seperti "[Mahasiswa] [Mahasiswa]"
    $result = preg_replace('/(\[Mahasiswa\]\s*){2,}/', '[Mahasiswa] ', $result) ?? $result;

    return trim($result);
  }

  /**
   * Menormalkan kode rujukan dari metadata AI ("Butir A2" -> "A2", "FAQ #2" -> "FAQ#2").
   */
  public function normalizeCitationCode(string $raw): ?string
  {
    $clean = trim($raw);
    if ($clean === '') {
      return null;
    }

    if (preg_match('/^FAQ\s*#?\s*(\d+)$/i', $clean, $m)) {
      return 'FAQ#' . $m[1];
    }

    if (preg_match('/^Tiket\s*#?\s*(\d+)$/i', $clean, $m)) {
      return 'TIKET#' . $m[1];
    }

    if (preg_match('/^(?:Butir\s+)?([A-Z]{1,4}[-_.]?\d+)$/i', $clean, $m)) {
      return strtoupper($m[1]);
    }

    return null;
  }

  /**
   * @return array{
   *     kb_code_to_cat: array<string, int>,
   *     faq_id_to_cat: array<int, int>,
   *     ticket_id_to_cat: array<int, int>,
   *     citation_labels: array<string, string>,
   *     category_keywords: array<int, array<int, string>>
   * }
   */
  private function buildCategoryLookupMaps(): array
  {
    $kbCodeToCat = [];
    $citationLabels = [];

    $kbs = DB::table('ai_knowledge_bases')->get(['kode_butir', 'id_kategori', 'judul']);
    foreach ($kbs as $kb) {
      $code = strtoupper(trim((string) ($kb->kode_butir ?? '')));
      if ($code === '') {
        continue;
      }
      if ($kb->id_kategori !== null) {
        $kbCodeToCat[$code] = (int) $kb->id_kategori;
      }
      $citationLabels[$code] = "{$code} — " . $this->truncateClean((string) $kb->judul, 52);
    }

    $faqIdToCat = [];
    $faqs = DB::table('faq')->get(['id_faq', 'id_kategori', 'pertanyaan']);
    foreach ($faqs as $faq) {
      $id = (int) $faq->id_faq;
      $faqIdToCat[$id] = (int) $faq->id_kategori;
      $citationLabels["FAQ#{$id}"] = "FAQ #{$id} — " . $this->truncateClean((string) $faq->pertanyaan, 48);
    }

    $ticketIdToCat = [];
    $tickets = DB::table('pengaduan')->get(['id_pengaduan', 'id_kategori']);
    foreach ($tickets as $ticket) {
      $ticketIdToCat[(int) $ticket->id_pengaduan] = (int) $ticket->id_kategori;
    }

    $categoryKeywords = self::DOMAIN_KEYWORDS;
    $categories = DB::table('kategori_pengaduan')->get(['id_kategori', 'nama_kategori']);
    foreach ($categories as $cat) {
      $catId = (int) $cat->id_kategori;
      if (!isset($categoryKeywords[$catId])) {
        $categoryKeywords[$catId] = [];
      }
      $categoryKeywords[$catId][] = mb_strtolower(trim((string) $cat->nama_kategori));
    }

    return [
      'kb_code_to_cat' => $kbCodeToCat,
      'faq_id_to_cat' => $faqIdToCat,
      'ticket_id_to_cat' => $ticketIdToCat,
      'citation_labels' => $citationLabels,
      'category_keywords' => $categoryKeywords,
    ];
  }

  /**
   * Memasangkan pesan user dan balasan assistant dalam setiap session_key menjadi turn Q&A terstruktur.
   *
   * @param  Collection<int, object>  $messages
   * @return array<int, array<string, mixed>>
   */
  private function pairChatMessagesIntoTurns(Collection $messages): array
  {
    $grouped = $messages->groupBy('session_key');
    $turns = [];

    foreach ($grouped as $sessionKey => $sessionMsgs) {
      $pendingUser = null;
      $lastResolvedCategory = null;

      foreach ($sessionMsgs as $msg) {
        if ($msg->role === 'user') {
          $pendingUser = $msg;
          continue;
        }

        if ($msg->role === 'assistant') {
          $meta = json_decode((string) ($msg->metadata ?? ''), true);
          if (!is_array($meta)) {
            $meta = [];
          }

          $rawCitations = is_array($meta['citations'] ?? null) ? $meta['citations'] : [];
          $normalizedCitations = [];
          foreach ($rawCitations as $raw) {
            $norm = $this->normalizeCitationCode((string) $raw);
            if ($norm !== null) {
              $normalizedCitations[] = $norm;
            }
          }
          $normalizedCitations = array_values(array_unique($normalizedCitations));

          $turns[] = [
            'assistant_id' => (int) $msg->id,
            'id_mhs' => (int) $msg->id_mhs,
            'session_key' => (string) $sessionKey,
            'created_at' => (string) $msg->created_at,
            'question' => $pendingUser ? (string) $pendingUser->content : '(Pertanyaan tidak tercatat)',
            'answer' => (string) $msg->content,
            'model_used' => $msg->model_used ? (string) $msg->model_used : null,
            'normalized_citations' => $normalizedCitations,
            'is_fallback' => (bool) ($meta['is_fallback'] ?? false),
            'suggest_complaint' => (bool) ($meta['suggest_complaint'] ?? false),
            'suggested_title' => isset($meta['suggested_title']) ? (string) $meta['suggested_title'] : null,
            'suggested_category_id' => isset($meta['suggested_category_id']) && $meta['suggested_category_id'] !== null
              ? (int) $meta['suggested_category_id']
              : null,
            'prev_session_category' => &$lastResolvedCategory,
          ];

          $pendingUser = null;
        }
      }
    }

    // Jalankan resolusi pewarisan kategori per sesi secara berurutan pada tahap resolusi
    return $turns;
  }

  /**
   * Mesin pemetaan 3 lapis + konteks sesi untuk menentukan bidang sebuah turn konsultasi AI.
   *
   * @param  array<string, mixed>  $turn
   * @param  array<string, mixed>  $maps
   * @return array{kategori_id: int|null, source: string}
   */
  private function resolveTurnCategory(array $turn, array $maps): array
  {
    static $sessionMemory = [];
    $sessionKey = (string) $turn['session_key'];

    // Lapis 1: Kategori eskalasi eksplisit dari Gemini
    if ($turn['suggested_category_id'] !== null) {
      $catId = (int) $turn['suggested_category_id'];
      $sessionMemory[$sessionKey] = $catId;

      return ['kategori_id' => $catId, 'source' => 'eskalasi_kategori'];
    }

    // Lapis 2: Voting kategori dari kode rujukan (Butir KB, FAQ, Tiket)
    $votes = [];
    foreach ($turn['normalized_citations'] as $code) {
      $matchedCat = null;
      if (str_starts_with($code, 'FAQ#')) {
        $faqId = (int) substr($code, 4);
        $matchedCat = $maps['faq_id_to_cat'][$faqId] ?? null;
      } elseif (str_starts_with($code, 'TIKET#')) {
        $ticketId = (int) substr($code, 6);
        $matchedCat = $maps['ticket_id_to_cat'][$ticketId] ?? null;
      } else {
        $matchedCat = $maps['kb_code_to_cat'][$code] ?? null;
      }

      if ($matchedCat !== null) {
        $votes[$matchedCat] = ($votes[$matchedCat] ?? 0) + 1;
      }
    }

    if ($votes !== []) {
      arsort($votes);
      $winnerCat = (int) array_key_first($votes);
      $sessionMemory[$sessionKey] = $winnerCat;

      return ['kategori_id' => $winnerCat, 'source' => 'rujukan_pedoman'];
    }

    // Lapis 3: Skor kata kunci pada pertanyaan + jawaban
    $haystack = mb_strtolower($turn['question'] . ' ' . $turn['answer']);
    $bestCat = null;
    $bestScore = 0;

    foreach ($maps['category_keywords'] as $catId => $keywords) {
      $score = 0;
      foreach ($keywords as $kw) {
        if ($kw !== '' && str_contains($haystack, $kw)) {
          $score++;
        }
      }
      if ($score > $bestScore) {
        $bestScore = $score;
        $bestCat = (int) $catId;
      }
    }

    if ($bestCat !== null && $bestScore > 0) {
      $sessionMemory[$sessionKey] = $bestCat;

      return ['kategori_id' => $bestCat, 'source' => 'kata_kunci'];
    }

    // Lapis 4: Warisi konteks bidang dari pertanyaan sebelumnya dalam sesi yang sama
    if (isset($sessionMemory[$sessionKey])) {
      return ['kategori_id' => (int) $sessionMemory[$sessionKey], 'source' => 'konteks_sesi'];
    }

    return ['kategori_id' => null, 'source' => 'umum'];
  }

  /**
   * @return array<int, array{nama: string, nim: string, email: string, no_hp: string}>
   */
  private function loadStudentDirectory(): array
  {
    if ($this->studentDirectory !== null) {
      return $this->studentDirectory;
    }

    $rows = DB::table('mahasiswa')->get(['id_mhs', 'nim', 'nama_mhs', 'email', 'no_hp']);
    $dir = [];
    foreach ($rows as $row) {
      $dir[(int) $row->id_mhs] = [
        'nama' => trim((string) ($row->nama_mhs ?? '')),
        'nim' => trim((string) ($row->nim ?? '')),
        'email' => trim((string) ($row->email ?? '')),
        'no_hp' => trim((string) ($row->no_hp ?? '')),
      ];
    }

    $this->studentDirectory = $dir;

    return $this->studentDirectory;
  }

  /**
   * @return array<int, string>
   */
  private function loadGlobalScrubNames(): array
  {
    if ($this->globalScrubNames !== null) {
      return $this->globalScrubNames;
    }

    $names = [];
    foreach ($this->loadStudentDirectory() as $student) {
      foreach ($this->buildNameVariants($student['nama']) as $variant) {
        if (mb_strlen($variant) >= 10 && str_contains($variant, ' ')) {
          $names[$variant] = true;
        }
      }
    }

    $list = array_keys($names);
    // Urutkan dari yang terpanjang agar nama lengkap tersensor sebelum nama panggilan 2 kata
    usort($list, fn(string $a, string $b): int => mb_strlen($b) <=> mb_strlen($a));
    $this->globalScrubNames = $list;

    return $this->globalScrubNames;
  }

  /**
   * Menghasilkan variasi nama yang aman untuk disensor (hindari kata pendek generik seperti "tes").
   *
   * @return array<int, string>
   */
  private function buildNameVariants(string $fullName): array
  {
    $clean = trim(preg_replace('/\s+/', ' ', $fullName) ?? '');
    if (mb_strlen($clean) < 5) {
      return [];
    }

    $blockedShort = ['tes', 'test', 'admin', 'user', 'mahasiswa'];
    if (in_array(mb_strtolower($clean), $blockedShort, true)) {
      return [];
    }

    $variants = [$clean];
    $words = explode(' ', $clean);

    if (count($words) >= 3) {
      $three = implode(' ', array_slice($words, 0, 3));
      if (mb_strlen($three) >= 8) {
        $variants[] = $three;
      }
    }

    if (count($words) >= 2) {
      $two = implode(' ', array_slice($words, 0, 2));
      if (mb_strlen($two) >= 6) {
        $variants[] = $two;
      }
    }

    $variants = array_values(array_unique($variants));
    usort($variants, fn(string $a, string $b): int => mb_strlen($b) <=> mb_strlen($a));

    return $variants;
  }

  private function pseudonymSessionCode(string $sessionKey): string
  {
    return 'SESI-' . strtoupper(substr(str_replace('-', '', $sessionKey), 0, 6));
  }

  private function isTrivialGreeting(string $question): bool
  {
    $normalized = mb_strtolower(trim(preg_replace('/[^\p{L}\p{N}\s]/u', '', $question) ?? ''));
    if (mb_strlen($normalized) < 8) {
      return true;
    }

    $trivial = ['tes', 'test', 'halo', 'hai', 'assalamualaikum', 'permisi', 'cek', 'oke', 'terima kasih', 'makasih'];

    return in_array($normalized, $trivial, true);
  }

  private function complaintStatusLabel(string $status): string
  {
    return match ($status) {
      'pending' => 'Menunggu',
      'diproses' => 'Diproses',
      'selesai' => 'Selesai',
      'tidak_valid' => 'Tidak Valid',
      default => ucfirst($status),
    };
  }

  private function matchSourceLabel(string $source): string
  {
    return match ($source) {
      'eskalasi_kategori' => 'Eskalasi Bidang',
      'rujukan_pedoman' => 'Rujukan Pedoman',
      'kata_kunci' => 'Topik Kata Kunci',
      'konteks_sesi' => 'Konteks Sesi',
      default => 'Umum',
    };
  }

  private function truncateClean(string $text, int $limit): string
  {
    $singleLine = trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    if (mb_strlen($singleLine) <= $limit) {
      return $singleLine;
    }

    return rtrim(mb_substr($singleLine, 0, $limit - 1)) . '…';
  }

  /**
   * @param  array<int, int>  $sortedNumbers
   */
  private function computeMedian(array $sortedNumbers): ?float
  {
    $count = count($sortedNumbers);
    if ($count === 0) {
      return null;
    }

    $mid = intdiv($count, 2);
    if ($count % 2 === 1) {
      return (float) $sortedNumbers[$mid];
    }

    return round(($sortedNumbers[$mid - 1] + $sortedNumbers[$mid]) / 2, 1);
  }

  private function parseDateSafe(?string $value): ?Carbon
  {
    $trimmed = trim((string) $value);
    if ($trimmed === '') {
      return null;
    }

    try {
      return Carbon::parse($trimmed)->startOfDay();
    } catch (\Throwable) {
      return null;
    }
  }

  private function parseDateTimeSafe(?string $value): ?Carbon
  {
    $trimmed = trim((string) $value);
    if ($trimmed === '') {
      return null;
    }

    try {
      return Carbon::parse($trimmed);
    } catch (\Throwable) {
      return null;
    }
  }

  private function buildCustomPeriodLabel(?string $startStr, ?string $endStr): string
  {
    if ($startStr !== null && $endStr !== null) {
      return $this->formatIndoDate($startStr) . ' – ' . $this->formatIndoDate($endStr);
    }
    if ($startStr !== null) {
      return 'Mulai ' . $this->formatIndoDate($startStr);
    }

    return 'Sampai ' . $this->formatIndoDate($endStr);
  }

  private function formatIndoDate(?string $dateStr): string
  {
    $date = $this->parseDateSafe($dateStr);
    if ($date === null) {
      return '–';
    }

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

    return $date->format('d') . ' ' . ($months[$date->month] ?? $date->format('M')) . ' ' . $date->format('Y');
  }

  private function formatIndoShortDate(Carbon $date): string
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

    return $date->format('d') . ' ' . ($months[$date->month] ?? $date->format('M'));
  }

  private function formatIndoMonthYear(?Carbon $date): string
  {
    if ($date === null) {
      return '–';
    }

    $months = [
      1 => 'Januari',
      2 => 'Februari',
      3 => 'Maret',
      4 => 'April',
      5 => 'Mei',
      6 => 'Juni',
      7 => 'Juli',
      8 => 'Agustus',
      9 => 'September',
      10 => 'Oktober',
      11 => 'November',
      12 => 'Desember',
    ];

    return ($months[$date->month] ?? $date->format('F')) . ' ' . $date->format('Y');
  }

  private function formatIndoShortMonthYear(Carbon $date): string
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

    return ($months[$date->month] ?? $date->format('M')) . ' ' . $date->format('Y');
  }

  private function formatIndoDateTime(?Carbon $date): string
  {
    if ($date === null) {
      return '–';
    }

    return $this->formatIndoDate($date->format('Y-m-d')) . ', ' . $date->format('H:i');
  }

  private function formatFileSize(int $bytes): string
  {
    if ($bytes <= 0) {
      return '–';
    }
    if ($bytes >= 1048576) {
      return round($bytes / 1048576, 2) . ' MB';
    }
    if ($bytes >= 1024) {
      return round($bytes / 1024, 1) . ' KB';
    }

    return $bytes . ' B';
  }
}
