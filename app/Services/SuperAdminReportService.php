<?php

namespace App\Services;

use App\Models\SuperAdmin;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SuperAdminReportService
{
  private const AI_SUMMARY_CACHE_MINUTES = 30;
  private const AI_TIMEOUT_SEC = 24;
  private const AI_FAST_TIMEOUT_SEC = 13;
  private const MAX_CHAT_HISTORY_ROWS = 120;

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
   * Memetakan preset periode atau rentang kustom menjadi rentang tanggal valid.
   *
   * @return array{preset: string, start_date: string|null, end_date: string|null, label: string}
   */
  public function resolvePeriod(?string $preset = 'all', ?string $startDate = null, ?string $endDate = null): array
  {
    $clean = in_array($preset, ['all', '30d', 'this_month', '6m', 'this_year', 'custom'], true)
      ? $preset
      : 'all';

    $today = Carbon::today();

    if ($clean === 'custom') {
      $s = $this->safeParseDate($startDate);
      $e = $this->safeParseDate($endDate);

      if ($s !== null && $e !== null && $s->gt($e)) {
        [$s, $e] = [$e, $s];
      }

      if ($s === null && $e === null) {
        return ['preset' => 'all', 'start_date' => null, 'end_date' => null, 'label' => 'Semua Periode'];
      }

      $label = match (true) {
        $s !== null && $e !== null => $this->formatIndoDateShort($s) . ' – ' . $this->formatIndoDateShort($e),
        $s !== null => 'Mulai ' . $this->formatIndoDateShort($s),
        default => 'Hingga ' . $this->formatIndoDateShort($e),
      };

      return [
        'preset' => 'custom',
        'start_date' => $s?->format('Y-m-d'),
        'end_date' => $e?->format('Y-m-d'),
        'label' => $label,
      ];
    }

    return match ($clean) {
      '30d' => [
        'preset' => '30d',
        'start_date' => $today->copy()->subDays(29)->format('Y-m-d'),
        'end_date' => $today->format('Y-m-d'),
        'label' => '30 Hari Terakhir',
      ],
      'this_month' => [
        'preset' => 'this_month',
        'start_date' => $today->copy()->startOfMonth()->format('Y-m-d'),
        'end_date' => $today->format('Y-m-d'),
        'label' => 'Bulan Ini',
      ],
      '6m' => [
        'preset' => '6m',
        'start_date' => $today->copy()->subMonthsNoOverflow(5)->startOfMonth()->format('Y-m-d'),
        'end_date' => $today->format('Y-m-d'),
        'label' => '6 Bulan Terakhir',
      ],
      'this_year' => [
        'preset' => 'this_year',
        'start_date' => $today->copy()->startOfYear()->format('Y-m-d'),
        'end_date' => $today->format('Y-m-d'),
        'label' => 'Tahun Ini (' . $today->year . ')',
      ],
      default => [
        'preset' => 'all',
        'start_date' => null,
        'end_date' => null,
        'label' => 'Semua Periode',
      ],
    };
  }

    // =========================================================================
    // 1. LAPORAN REKAP PENGADUAN PRODI (LINTAS BIDANG & ANONIM)
    // =========================================================================

  /**
   * @param  array{preset?: string|null, start_date?: string|null, end_date?: string|null, kategori_id?: int|null, status?: string|null}  $filters
   * @return array<string, mixed>
   */
  public function buildComplaintsReportPayload(array $filters = []): array
  {
    $period = $this->resolvePeriod(
      $filters['preset'] ?? 'all',
      $filters['start_date'] ?? null,
      $filters['end_date'] ?? null
    );

    $kategoriId = isset($filters['kategori_id']) && (int) $filters['kategori_id'] > 0
      ? (int) $filters['kategori_id']
      : null;

    $statusFilter = in_array($filters['status'] ?? '', ['pending', 'diproses', 'selesai', 'tidak_valid'], true)
      ? (string) $filters['status']
      : null;

    $categories = $this->getCategories();
    $catMap = [];
    foreach ($categories as $c) {
      $catMap[$c['id']] = $c['nama'];
    }

    $hasReroute = Schema::hasColumn('pengaduan', 'rerouted_at');
    $selectCols = [
      'id_pengaduan',
      'id_mhs',
      'id_kategori',
      'judul_pengaduan',
      'file_bukti',
      'status_pengaduan',
      'tanggal_pengaduan',
    ];
    if ($hasReroute) {
      $selectCols[] = 'rerouted_at';
    }

    $query = DB::table('pengaduan')->select($selectCols);
    if ($period['start_date'] !== null) {
      $query->whereDate('tanggal_pengaduan', '>=', $period['start_date']);
    }
    if ($period['end_date'] !== null) {
      $query->whereDate('tanggal_pengaduan', '<=', $period['end_date']);
    }
    if ($kategoriId !== null) {
      $query->where('id_kategori', $kategoriId);
    }
    if ($statusFilter !== null) {
      $query->whereRaw('LOWER(status_pengaduan) = ?', [$statusFilter]);
    }

    $complaints = $query
      ->orderByDesc('tanggal_pengaduan')
      ->orderByDesc('id_pengaduan')
      ->get();

    $complaintIds = $complaints->pluck('id_pengaduan')->map(static fn($v): int => (int) $v)->all();
    $mhsIds = $complaints->pluck('id_mhs')->filter()->unique()->map(static fn($v): int => (int) $v)->values()->all();

    $respMap = [];
    if ($complaintIds !== [] && Schema::hasTable('tanggapan')) {
      $respQ = DB::table('tanggapan')
        ->leftJoin('petugas', 'petugas.id_petugas', '=', 'tanggapan.id_petugas')
        ->whereIn('tanggapan.id_pengaduan', $complaintIds)
        ->select(['tanggapan.id_pengaduan', 'tanggapan.tanggal_tanggapan', 'petugas.nama_petugas'])
        ->orderByDesc('tanggapan.tanggal_tanggapan');

      if (Schema::hasColumn('tanggapan', 'id_tanggapan')) {
        $respQ->orderByDesc('tanggapan.id_tanggapan');
      }

      foreach ($respQ->get() as $r) {
        $pid = (int) $r->id_pengaduan;
        if (!isset($respMap[$pid])) {
          $respMap[$pid] = $r;
        }
      }
    }

    $studentLookup = [];
    if ($mhsIds !== [] && Schema::hasTable('mahasiswa')) {
      foreach (DB::table('mahasiswa')->whereIn('id_mhs', $mhsIds)->select(['id_mhs', 'nim', 'nama_mhs', 'email', 'no_hp'])->get() as $st) {
        $studentLookup[(int) $st->id_mhs] = $st;
      }
    }

    $byCategory = [];
    foreach ($categories as $cat) {
      if ($kategoriId !== null && $cat['id'] !== $kategoriId) {
        continue;
      }
      $byCategory[$cat['id']] = [
        'id_kategori' => $cat['id'],
        'bidang' => $cat['nama'],
        'total' => 0,
        'valid' => 0,
        'selesai' => 0,
        'diproses' => 0,
        'pending' => 0,
        'tidak_valid' => 0,
        'with_evidence' => 0,
        'rerouted' => 0,
        'duration_sum' => 0,
        'duration_count' => 0,
      ];
    }

    $total = 0;
    $selesai = 0;
    $diproses = 0;
    $pending = 0;
    $tidakValid = 0;
    $withEvidence = 0;
    $reroutedCount = 0;
    $totalDurationSum = 0;
    $totalDurationCount = 0;

    $today = Carbon::today();
    $recentItems = [];

    foreach ($complaints as $c) {
      $total++;
      $pid = (int) $c->id_pengaduan;
      $cid = (int) $c->id_kategori;
      $st = strtolower(trim((string) $c->status_pengaduan));
      $hasEv = trim((string) ($c->file_bukti ?? '')) !== '';
      $isRerouted = $hasReroute && !empty($c->rerouted_at);

      if (!isset($byCategory[$cid])) {
        $byCategory[$cid] = [
          'id_kategori' => $cid,
          'bidang' => $catMap[$cid] ?? ('Bidang #' . $cid),
          'total' => 0,
          'valid' => 0,
          'selesai' => 0,
          'diproses' => 0,
          'pending' => 0,
          'tidak_valid' => 0,
          'with_evidence' => 0,
          'rerouted' => 0,
          'duration_sum' => 0,
          'duration_count' => 0,
        ];
      }

      $byCategory[$cid]['total']++;
      if ($hasEv) {
        $withEvidence++;
        $byCategory[$cid]['with_evidence']++;
      }
      if ($isRerouted) {
        $reroutedCount++;
        $byCategory[$cid]['rerouted']++;
      }

      if ($st === 'selesai') {
        $selesai++;
        $byCategory[$cid]['selesai']++;
        $byCategory[$cid]['valid']++;
      } elseif ($st === 'diproses') {
        $diproses++;
        $byCategory[$cid]['diproses']++;
        $byCategory[$cid]['valid']++;
      } elseif ($st === 'pending') {
        $pending++;
        $byCategory[$cid]['pending']++;
        $byCategory[$cid]['valid']++;
      } else {
        $tidakValid++;
        $byCategory[$cid]['tidak_valid']++;
      }

      $submittedDt = $this->safeParseDate((string) ($c->tanggal_pengaduan ?? ''));
      $resp = $respMap[$pid] ?? null;
      $respDt = $resp ? $this->safeParseDate((string) ($resp->tanggal_tanggapan ?? '')) : null;

      $durasiLabel = '–';
      if ($submittedDt !== null && $respDt !== null && in_array($st, ['selesai', 'tidak_valid'], true)) {
        $days = max(0, (int) $submittedDt->diffInDays($respDt, false));
        if ($st === 'selesai') {
          $totalDurationSum += $days;
          $totalDurationCount++;
          $byCategory[$cid]['duration_sum'] += $days;
          $byCategory[$cid]['duration_count']++;
        }
        $durasiLabel = $days === 0 ? 'Hari sama' : "{$days} hari";
      } elseif ($submittedDt !== null && in_array($st, ['pending', 'diproses'], true)) {
        $wait = max(0, (int) $submittedDt->diffInDays($today, false));
        $durasiLabel = $wait === 0 ? 'Hari ini' : "Tunggu {$wait} hr";
      }

      if (count($recentItems) < 50) {
        $student = $studentLookup[(int) ($c->id_mhs ?? 0)] ?? null;
        $recentItems[] = [
          'id_pengaduan' => $pid,
          'tanggal_label' => $submittedDt ? $this->formatIndoDateShort($submittedDt) : '–',
          'bidang' => $catMap[$cid] ?? ('Bidang #' . $cid),
          'judul' => $this->anonymizeText((string) $c->judul_pengaduan, $student),
          'status' => $st,
          'status_label' => $this->statusLabel($st),
          'durasi_label' => $durasiLabel,
          'penanggap' => $resp ? trim((string) ($resp->nama_petugas ?? '')) : 'Belum ditanggapi',
          'has_evidence' => $hasEv,
          'is_rerouted' => $isRerouted,
        ];
      }
    }

    $categoryRows = [];
    foreach ($byCategory as $row) {
      $valid = $row['valid'];
      $rate = $valid > 0 ? round(($row['selesai'] / $valid) * 100, 1) : 0.0;
      $avgDays = $row['duration_count'] > 0 ? round($row['duration_sum'] / $row['duration_count'], 1) : null;
      $belum = $row['pending'] + $row['diproses'];

      $categoryRows[] = [
        'id_kategori' => $row['id_kategori'],
        'bidang' => $row['bidang'],
        'total' => $row['total'],
        'valid' => $valid,
        'selesai' => $row['selesai'],
        'diproses' => $row['diproses'],
        'pending' => $row['pending'],
        'belum_selesai' => $belum,
        'tidak_valid' => $row['tidak_valid'],
        'completion_rate' => $rate,
        'avg_days' => $avgDays,
        'avg_days_label' => $avgDays !== null ? ($avgDays . ' hr') : '–',
        'with_evidence' => $row['with_evidence'],
        'rerouted' => $row['rerouted'],
        'tier' => $valid === 0 ? 'empty' : ($rate >= 75 ? 'optimal' : ($rate >= 50 ? 'good' : 'attention')),
      ];
    }

    usort($categoryRows, static fn(array $a, array $b): int => [$b['total'], $b['completion_rate']] <=> [$a['total'], $a['completion_rate']]);

    $validTotal = max(0, $total - $tidakValid);
    $belumSelesai = $pending + $diproses;
    $completionRate = $validTotal > 0 ? round(($selesai / $validTotal) * 100, 1) : 0.0;
    $avgCompletionDays = $totalDurationCount > 0 ? round($totalDurationSum / $totalDurationCount, 1) : null;

    return [
      'report_type' => 'complaints',
      'period' => $period,
      'filters' => [
        'kategori_id' => $kategoriId,
        'status' => $statusFilter,
      ],
      'categories' => $categories,
      'ai_configured' => $this->isGeminiConfigured(),
      'kpis' => [
        'total' => $total,
        'valid' => $validTotal,
        'selesai' => $selesai,
        'diproses' => $diproses,
        'pending' => $pending,
        'belum_selesai' => $belumSelesai,
        'tidak_valid' => $tidakValid,
        'completion_rate' => $completionRate,
        'avg_days' => $avgCompletionDays,
        'avg_days_label' => $avgCompletionDays !== null ? ($avgCompletionDays . ' hari') : '–',
        'with_evidence' => $withEvidence,
        'with_evidence_pct' => $total > 0 ? round(($withEvidence / $total) * 100, 1) : 0.0,
        'rerouted' => $reroutedCount,
      ],
      'category_rows' => $categoryRows,
      'recent_items' => $recentItems,
      'generated_at_label' => $this->formatDateTimeIndo(now()->toDateTimeString()),
    ];
  }

    // =========================================================================
    // 2. LAPORAN KINERJA PETUGAS
    // =========================================================================

  /**
   * @param  array{preset?: string|null, start_date?: string|null, end_date?: string|null, kategori_id?: int|null}  $filters
   * @return array<string, mixed>
   */
  public function buildPetugasReportPayload(array $filters = []): array
  {
    $period = $this->resolvePeriod(
      $filters['preset'] ?? 'all',
      $filters['start_date'] ?? null,
      $filters['end_date'] ?? null
    );

    $kategoriId = isset($filters['kategori_id']) && (int) $filters['kategori_id'] > 0
      ? (int) $filters['kategori_id']
      : null;

    $categories = $this->getCategories();
    $catMap = [];
    foreach ($categories as $c) {
      $catMap[$c['id']] = $c['nama'];
    }

    $petugasQuery = DB::table('petugas')
      ->select(['id_petugas', 'nip', 'nama_petugas', 'jabatan', 'id_kategori', 'email']);

    if (Schema::hasColumn('petugas', 'deleted_at')) {
      $petugasQuery->whereNull('deleted_at');
    }
    if (Schema::hasColumn('petugas', 'is_active')) {
      $petugasQuery->addSelect('is_active');
    }
    if ($kategoriId !== null) {
      $petugasQuery->where('id_kategori', $kategoriId);
    }

    $officers = $petugasQuery->orderBy('nama_petugas')->get();
    $officerIds = $officers->pluck('id_petugas')->map(static fn($v): int => (int) $v)->all();

    $responsesByOfficer = [];
    if ($officerIds !== [] && Schema::hasTable('tanggapan')) {
      $respQ = DB::table('tanggapan')
        ->join('pengaduan', 'pengaduan.id_pengaduan', '=', 'tanggapan.id_pengaduan')
        ->whereIn('tanggapan.id_petugas', $officerIds)
        ->select([
          'tanggapan.id_petugas',
          'tanggapan.id_pengaduan',
          'tanggapan.tanggal_tanggapan',
          'pengaduan.status_pengaduan',
          'pengaduan.tanggal_pengaduan',
        ]);

      if ($period['start_date'] !== null) {
        $respQ->whereDate('tanggapan.tanggal_tanggapan', '>=', $period['start_date']);
      }
      if ($period['end_date'] !== null) {
        $respQ->whereDate('tanggapan.tanggal_tanggapan', '<=', $period['end_date']);
      }

      foreach ($respQ->get() as $r) {
        $oid = (int) $r->id_petugas;
        $responsesByOfficer[$oid][] = $r;
      }
    }

    $openByCat = DB::table('pengaduan')
      ->whereIn(DB::raw('LOWER(status_pengaduan)'), ['pending', 'diproses'])
      ->select(['id_kategori', DB::raw('COUNT(*) as open_count')])
      ->groupBy('id_kategori')
      ->pluck('open_count', 'id_kategori')
      ->all();

    $rows = [];
    $activeOfficersCount = 0;
    $totalResponses = 0;
    $totalResolved = 0;
    $globalDaysSum = 0;
    $globalDaysCount = 0;

    foreach ($officers as $off) {
      $oid = (int) $off->id_petugas;
      $cid = (int) ($off->id_kategori ?? 0);
      $bidang = $catMap[$cid] ?? ($cid > 0 ? 'Bidang #' . $cid : 'Belum Ditugaskan');
      $isActive = !property_exists($off, 'is_active') || (bool) $off->is_active;

      if ($isActive) {
        $activeOfficersCount++;
      }

      $list = $responsesByOfficer[$oid] ?? [];
      $respCount = count($list);
      $uniqueHandled = [];
      $resolvedCount = 0;
      $invalidCount = 0;
      $inProgressCount = 0;
      $daysSum = 0;
      $daysCount = 0;

      foreach ($list as $r) {
        $pid = (int) $r->id_pengaduan;
        $st = strtolower(trim((string) $r->status_pengaduan));

        if (!isset($uniqueHandled[$pid])) {
          $uniqueHandled[$pid] = true;
          if ($st === 'selesai') {
            $resolvedCount++;
          } elseif ($st === 'tidak_valid') {
            $invalidCount++;
          } else {
            $inProgressCount++;
          }

          $subDt = $this->safeParseDate((string) ($r->tanggal_pengaduan ?? ''));
          $resDt = $this->safeParseDate((string) ($r->tanggal_tanggapan ?? ''));
          if ($subDt !== null && $resDt !== null) {
            $days = max(0, (int) $subDt->diffInDays($resDt, false));
            $daysSum += $days;
            $daysCount++;
            $globalDaysSum += $days;
            $globalDaysCount++;
          }
        }
      }

      $totalResponses += $respCount;
      $totalResolved += $resolvedCount;

      $handledTotal = count($uniqueHandled);
      $avgDays = $daysCount > 0 ? round($daysSum / $daysCount, 1) : null;
      $resolvePct = $handledTotal > 0 ? round(($resolvedCount / $handledTotal) * 100, 1) : 0.0;

      $rating = match (true) {
        $respCount === 0 => ['key' => 'idle', 'label' => 'Belum Ada Aktivitas'],
        $avgDays !== null && $avgDays <= 3 && $resolvePct >= 75 => ['key' => 'excellent', 'label' => 'Sangat Responsif'],
        $avgDays !== null && $avgDays <= 7 && $resolvePct >= 50 => ['key' => 'good', 'label' => 'Baik'],
        default => ['key' => 'attention', 'label' => 'Perlu Evaluasi'],
      };

      $rows[] = [
        'id_petugas' => $oid,
        'nip' => (string) ($off->nip ?? ''),
        'nama_petugas' => (string) $off->nama_petugas,
        'initials' => $this->makeInitials((string) $off->nama_petugas),
        'jabatan' => (string) ($off->jabatan ?? ''),
        'id_kategori' => $cid,
        'bidang' => $bidang,
        'is_active' => $isActive,
        'total_tanggapan' => $respCount,
        'kasus_ditangani' => $handledTotal,
        'kasus_selesai' => $resolvedCount,
        'kasus_tidak_valid' => $invalidCount,
        'kasus_proses' => $inProgressCount,
        'resolve_rate' => $resolvePct,
        'avg_days' => $avgDays,
        'avg_days_label' => $avgDays !== null ? ($avgDays . ' hr') : '–',
        'bidang_open_queue' => (int) ($openByCat[$cid] ?? 0),
        'rating_key' => $rating['key'],
        'rating_label' => $rating['label'],
      ];
    }

    usort($rows, static fn(array $a, array $b): int => [
      $b['kasus_selesai'],
      $b['total_tanggapan'],
      - ($a['avg_days'] ?? 999),
    ] <=> [
      $a['kasus_selesai'],
      $a['total_tanggapan'],
      - ($b['avg_days'] ?? 999),
    ]);

    $topChartRows = array_slice($rows, 0, 8);
    $globalAvgDays = $globalDaysCount > 0 ? round($globalDaysSum / $globalDaysCount, 1) : null;
    $productiveCount = count(array_filter($rows, static fn(array $r): bool => $r['total_tanggapan'] > 0));

    return [
      'report_type' => 'petugas',
      'period' => $period,
      'filters' => [
        'kategori_id' => $kategoriId,
      ],
      'categories' => $categories,
      'ai_configured' => $this->isGeminiConfigured(),
      'kpis' => [
        'total_petugas' => count($rows),
        'petugas_aktif' => $activeOfficersCount,
        'petugas_produktif' => $productiveCount,
        'total_tanggapan' => $totalResponses,
        'total_selesai' => $totalResolved,
        'avg_response_days' => $globalAvgDays,
        'avg_response_label' => $globalAvgDays !== null ? ($globalAvgDays . ' hari') : '–',
      ],
      'charts' => [
        'top_officers' => [
          'labels' => array_map(static fn(array $r): string => mb_substr($r['nama_petugas'], 0, 22), $topChartRows),
          'tanggapan' => array_map(static fn(array $r): int => $r['total_tanggapan'], $topChartRows),
          'selesai' => array_map(static fn(array $r): int => $r['kasus_selesai'], $topChartRows),
        ],
      ],
      'rows' => $rows,
      'generated_at_label' => $this->formatDateTimeIndo(now()->toDateTimeString()),
    ];
  }

    // =========================================================================
    // 3. LAPORAN KONSULTASI AI & AUDIT SISTEM
    // =========================================================================

  /**
   * @param  array{preset?: string|null, start_date?: string|null, end_date?: string|null}  $filters
   * @return array<string, mixed>
   */
  public function buildAiAuditReportPayload(array $filters = []): array
  {
    $period = $this->resolvePeriod(
      $filters['preset'] ?? 'all',
      $filters['start_date'] ?? null,
      $filters['end_date'] ?? null
    );

    $categories = $this->getCategories();
    $catMap = [];
    foreach ($categories as $c) {
      $catMap[$c['id']] = $c['nama'];
    }

    $aiMetrics = $this->collectAiConsultationMetrics($period['start_date'], $period['end_date']);

    $kbCols = ['id_kategori', 'is_active', 'is_locked'];
    if (Schema::hasColumn('ai_knowledge_bases', 'kode_butir')) {
      $kbCols[] = 'kode_butir';
    }
    $kbAll = Schema::hasTable('ai_knowledge_bases')
      ? DB::table('ai_knowledge_bases')->select($kbCols)->get()
      : collect();

    $faqAll = Schema::hasTable('faq')
      ? DB::table('faq')->select(array_values(array_filter([
        'id_kategori',
        Schema::hasColumn('faq', 'is_active') ? 'is_active' : null,
      ])))->get()
      : collect();

    $kbActiveTotal = 0;
    $kbLockedTotal = 0;
    $faqActiveTotal = 0;
    $kbCodeToScope = [];

    $readinessMap = [
      'global' => [
        'scope' => 'Global · Semua Bidang',
        'short_scope' => 'Global (Umum)',
        'is_global' => true,
        'kb_aktif' => 0,
        'kb_terkunci' => 0,
        'faq_aktif' => 0,
      ],
    ];

    foreach ($categories as $cat) {
      $readinessMap[(string) $cat['id']] = [
        'scope' => $cat['nama'],
        'short_scope' => $cat['nama'],
        'is_global' => false,
        'kb_aktif' => 0,
        'kb_terkunci' => 0,
        'faq_aktif' => 0,
      ];
    }

    foreach ($kbAll as $kb) {
      $active = (bool) ($kb->is_active ?? true);
      $locked = (bool) ($kb->is_locked ?? false);
      $key = $kb->id_kategori === null ? 'global' : (string) $kb->id_kategori;

      if (property_exists($kb, 'kode_butir') && !empty($kb->kode_butir)) {
        $scopeName = $kb->id_kategori === null
          ? 'Umum / Global'
          : ($catMap[(int) $kb->id_kategori] ?? ('Bidang #' . $kb->id_kategori));
        $kbCodeToScope[mb_strtolower(trim((string) $kb->kode_butir))] = $scopeName;
      }

      if ($active) {
        $kbActiveTotal++;
        if (isset($readinessMap[$key])) {
          $readinessMap[$key]['kb_aktif']++;
        }
      }
      if ($locked) {
        $kbLockedTotal++;
        if (isset($readinessMap[$key])) {
          $readinessMap[$key]['kb_terkunci']++;
        }
      }
    }

    foreach ($faqAll as $faq) {
      $active = !property_exists($faq, 'is_active') || (bool) $faq->is_active;
      if (!$active) {
        continue;
      }
      $faqActiveTotal++;
      $key = $faq->id_kategori === null ? 'global' : (string) $faq->id_kategori;
      if (isset($readinessMap[$key])) {
        $readinessMap[$key]['faq_aktif']++;
      }
    }

    $readinessRows = [];
    $optimalScopes = 0;
    $needsWorkScopes = 0;
    foreach ($readinessMap as $item) {
      $score = $item['kb_aktif'] + $item['faq_aktif'];
      $status = $score >= 4 ? 'siap' : ($score >= 1 ? 'parsial' : 'kosong');
      if ($status === 'siap') {
        $optimalScopes++;
      } else {
        $needsWorkScopes++;
      }
      $readinessRows[] = [
        ...$item,
        'total_rujukan' => $score,
        'status' => $status,
        'status_label' => match ($status) {
          'siap' => 'Siap Optimal',
          'parsial' => 'Perlu Pengayaan',
          default => 'Belum Ada Rujukan',
        },
      ];
    }

    $readinessChart = [
      'labels' => array_map(static fn(array $r): string => $r['short_scope'], $readinessRows),
      'kb_aktif' => array_map(static fn(array $r): int => $r['kb_aktif'], $readinessRows),
      'faq_aktif' => array_map(static fn(array $r): int => $r['faq_aktif'], $readinessRows),
      'kb_terkunci' => array_map(static fn(array $r): int => $r['kb_terkunci'], $readinessRows),
      'totals' => array_map(static fn(array $r): int => $r['total_rujukan'], $readinessRows),
      'statuses' => array_map(static fn(array $r): string => $r['status_label'], $readinessRows),
    ];

    $chatHistory = $this->buildAiChatHistoryRows($period['start_date'], $period['end_date'], $catMap, $kbCodeToScope);
    $chatBidangOptions = array_values(array_unique(array_filter(array_column($chatHistory, 'bidang'))));
    sort($chatBidangOptions);

    $auditTotal = 0;
    $auditByModule = [
      'Akses & Keamanan' => ['count' => 0, 'desc' => 'Login, logout, dan reset kata sandi'],
      'Pengaduan' => ['count' => 0, 'desc' => 'Alih bidang dan pengawasan laporan'],
      'Master Data' => ['count' => 0, 'desc' => 'Kelola bidang, petugas, mahasiswa, & impor massal'],
      'Pengetahuan & FAQ' => ['count' => 0, 'desc' => 'Pedoman AI, kunci aturan baku, & FAQ umum'],
      'Sistem' => ['count' => 0, 'desc' => 'Pengaturan institusi & pembuatan ringkasan laporan'],
    ];
    $actionFreq = [];

    if (Schema::hasTable('audit_logs')) {
      $aq = DB::table('audit_logs')->select(['action', 'actor_type', 'created_at']);
      if ($period['start_date'] !== null) {
        $aq->whereDate('created_at', '>=', $period['start_date']);
      }
      if ($period['end_date'] !== null) {
        $aq->whereDate('created_at', '<=', $period['end_date']);
      }

      foreach ($aq->get() as $log) {
        $auditTotal++;
        $act = (string) ($log->action ?? 'system');
        $mod = $this->classifyAuditModuleLabel($act);
        if (!isset($auditByModule[$mod])) {
          $auditByModule[$mod] = ['count' => 0, 'desc' => 'Aktivitas modul sistem'];
        }
        $auditByModule[$mod]['count']++;
        $actionFreq[$act] = ($actionFreq[$act] ?? 0) + 1;
      }
    }

    $auditModuleRows = [];
    foreach ($auditByModule as $modName => $modData) {
      $cnt = $modData['count'];
      $auditModuleRows[] = [
        'module' => $modName,
        'description' => $modData['desc'],
        'count' => $cnt,
        'share_pct' => $auditTotal > 0 ? round(($cnt / $auditTotal) * 100, 1) : 0.0,
      ];
    }
    usort($auditModuleRows, static fn(array $a, array $b): int => $b['count'] <=> $a['count']);

    arsort($actionFreq);
    $topAuditActions = [];
    foreach (array_slice($actionFreq, 0, 8, true) as $actKey => $cnt) {
      $topAuditActions[] = [
        'action' => $actKey,
        'label' => $this->friendlyAuditActionLabel($actKey),
        'module' => $this->classifyAuditModuleLabel($actKey),
        'count' => $cnt,
        'share_pct' => $auditTotal > 0 ? round(($cnt / $auditTotal) * 100, 1) : 0.0,
      ];
    }

    $compQ = DB::table('pengaduan');
    if ($period['start_date'] !== null) {
      $compQ->whereDate('tanggal_pengaduan', '>=', $period['start_date']);
    }
    if ($period['end_date'] !== null) {
      $compQ->whereDate('tanggal_pengaduan', '<=', $period['end_date']);
    }
    $complaintsInPeriod = $compQ->count();

    return [
      'report_type' => 'ai',
      'period' => $period,
      'ai_configured' => $this->isGeminiConfigured(),
      'kpis' => [
        'ai_total_turns' => $aiMetrics['total_turns'],
        'ai_tuntas_count' => $aiMetrics['tuntas_count'],
        'ai_tuntas_rate' => $aiMetrics['tuntas_rate'],
        'ai_escalated_count' => $aiMetrics['escalated_count'],
        'ai_escalated_rate' => $aiMetrics['total_turns'] > 0
          ? round(($aiMetrics['escalated_count'] / $aiMetrics['total_turns']) * 100, 1)
          : 0.0,
        'complaints_in_period' => $complaintsInPeriod,
        'kb_aktif' => $kbActiveTotal,
        'kb_terkunci' => $kbLockedTotal,
        'faq_aktif' => $faqActiveTotal,
        'optimal_scopes' => $optimalScopes,
        'needs_work_scopes' => $needsWorkScopes,
        'audit_total' => $auditTotal,
      ],
      'charts' => [
        'readiness' => $readinessChart,
      ],
      'audit_module_rows' => $auditModuleRows,
      'readiness_rows' => $readinessRows,
      'chat_history' => $chatHistory,
      'chat_bidang_options' => $chatBidangOptions,
      'top_audit_actions' => $topAuditActions,
      'generated_at_label' => $this->formatDateTimeIndo(now()->toDateTimeString()),
    ];
  }

  /**
   * @param  array<int, string>  $catMap
   * @param  array<string, string>  $kbCodeToScope
   * @return array<int, array<string, mixed>>
   */
  private function buildAiChatHistoryRows(
    ?string $startDate,
    ?string $endDate,
    array $catMap,
    array $kbCodeToScope
  ): array {
    if (!Schema::hasTable('ai_chat_messages')) {
      return [];
    }

    $q = DB::table('ai_chat_messages')
      ->select(['id', 'id_mhs', 'session_key', 'role', 'content', 'model_used', 'metadata', 'created_at']);

    if ($startDate !== null) {
      $q->whereDate('created_at', '>=', $startDate);
    }
    if ($endDate !== null) {
      $q->whereDate('created_at', '<=', $endDate);
    }

    $messages = $q->orderBy('id')->get();
    if ($messages->isEmpty()) {
      return [];
    }

    $mhsIds = $messages->pluck('id_mhs')->filter()->unique()->map(static fn($v): int => (int) $v)->values()->all();
    $studentLookup = [];
    if ($mhsIds !== [] && Schema::hasTable('mahasiswa')) {
      foreach (DB::table('mahasiswa')->whereIn('id_mhs', $mhsIds)->select(['id_mhs', 'nim', 'nama_mhs', 'email', 'no_hp'])->get() as $st) {
        $studentLookup[(int) $st->id_mhs] = $st;
      }
    }

    $pendingUserBySession = [];
    $turns = [];

    foreach ($messages as $msg) {
      $sessionKey = trim((string) ($msg->session_key ?? '')) ?: ('mhs-' . (int) ($msg->id_mhs ?? 0));
      $role = strtolower(trim((string) ($msg->role ?? '')));

      if ($role === 'user') {
        $pendingUserBySession[$sessionKey] = $msg;
        continue;
      }

      if ($role !== 'assistant') {
        continue;
      }

      $userMsg = $pendingUserBySession[$sessionKey] ?? null;
      unset($pendingUserBySession[$sessionKey]);

      $meta = [];
      if (is_string($msg->metadata) && trim($msg->metadata) !== '') {
        $decoded = json_decode($msg->metadata, true);
        if (is_array($decoded)) {
          $meta = $decoded;
        }
      }

      $student = $studentLookup[(int) ($msg->id_mhs ?? ($userMsg->id_mhs ?? 0))] ?? null;
      $rawQuestion = $userMsg ? (string) ($userMsg->content ?? '') : '(Lanjutan sesi konsultasi)';
      $rawAnswer = (string) ($msg->content ?? '');

      $cleanQuestion = $this->anonymizeText($rawQuestion, $student);
      $cleanAnswer = $this->cleanChatReplyForDisplay($this->anonymizeText($rawAnswer, $student));

      $citations = [];
      if (is_array($meta['citations'] ?? null)) {
        foreach ($meta['citations'] as $cit) {
          $cStr = trim((string) $cit);
          if ($cStr !== '') {
            $citations[] = $cStr;
          }
        }
      }

      $bidang = $this->resolveChatBidang($meta, $citations, $catMap, $kbCodeToScope, $cleanQuestion);
      $isEscalated = !empty($meta['suggest_complaint'])
        || !empty($meta['escalated_to_complaint'])
        || !empty($meta['is_escalated']);

      $suggestedTitle = !empty($meta['suggested_title'])
        ? $this->anonymizeText((string) $meta['suggested_title'], $student)
        : null;

      $createdRaw = $msg->created_at ? (string) $msg->created_at : ($userMsg?->created_at ? (string) $userMsg->created_at : null);
      [$dateLabel, $timeLabel] = $this->splitDateAndTimeIndo($createdRaw);

      $sessionShort = strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $sessionKey) ?: 'SESI', 0, 6));

      $turns[] = [
        'id' => (int) $msg->id,
        'session_code' => '#' . $sessionShort,
        'tanggal_label' => $dateLabel,
        'waktu_label' => $timeLabel,
        'bidang' => $bidang,
        'pertanyaan' => $cleanQuestion,
        'pertanyaan_ringkas' => $this->truncateText($cleanQuestion, 115),
        'jawaban' => $cleanAnswer,
        'jawaban_ringkas' => $this->truncateText($cleanAnswer, 145),
        'citations' => $citations,
        'model_used' => trim((string) ($msg->model_used ?? '')) ?: 'Gemini AI',
        'is_escalated' => $isEscalated,
        'status_label' => $isEscalated ? 'Eskalasi Aduan' : 'Tuntas di Chatbot',
        'suggested_title' => $suggestedTitle,
      ];
    }

    $turns = array_reverse($turns);

    return array_slice($turns, 0, self::MAX_CHAT_HISTORY_ROWS);
  }

  /**
   * @param  array<string, mixed>  $meta
   * @param  array<int, string>  $citations
   * @param  array<int, string>  $catMap
   * @param  array<string, string>  $kbCodeToScope
   */
  private function resolveChatBidang(
    array $meta,
    array $citations,
    array $catMap,
    array $kbCodeToScope,
    string $question
  ): string {
    if (!empty($meta['suggested_category_name'])) {
      return trim((string) $meta['suggested_category_name']);
    }

    if (!empty($meta['suggested_category_id']) && isset($catMap[(int) $meta['suggested_category_id']])) {
      return $catMap[(int) $meta['suggested_category_id']];
    }

    foreach ($citations as $cit) {
      $low = mb_strtolower($cit);
      if (isset($kbCodeToScope[$low])) {
        return $kbCodeToScope[$low];
      }
      $cleaned = trim(preg_replace('/^butir\s+/i', '', $low) ?? $low);
      foreach ($kbCodeToScope as $code => $scopeName) {
        if ($code === $cleaned || str_contains($code, $cleaned) || str_contains($cleaned, $code)) {
          return $scopeName;
        }
      }
    }

    $qLow = mb_strtolower($question);
    $keywordHints = [
      'akademik' => ['krs', 'sks', 'ips', 'ipk', 'cuti', 'nilai', 'skripsi', 'transkrip', 'jadwal', 'dosen', 'kuliah', 'wisuda', 'ujian', 'uts', 'uas', 'semester'],
      'keuangan' => ['ukt', 'spp', 'bayar', 'pembayaran', 'beasiswa', 'keringanan', 'cicil', 'biaya', 'tagihan'],
      'sarana' => ['ruang', 'kelas', 'ac ', 'proyektor', 'wifi', 'laboratorium', 'lab ', 'toilet', 'parkir', 'kursi', 'fasilitas', 'gedung', 'listrik'],
      'kemahasiswaan' => ['organisasi', 'ukm', 'hmj', 'dema', 'sema', 'lomba', 'kegiatan', 'sertifikat', 'skpi', 'surat izin'],
    ];

    foreach ($catMap as $catName) {
      $cLow = mb_strtolower($catName);
      foreach ($keywordHints as $groupKey => $words) {
        if (!str_contains($cLow, $groupKey)) {
          continue;
        }
        foreach ($words as $w) {
          if (str_contains($qLow, $w)) {
            return $catName;
          }
        }
      }
    }

    return 'Umum / Global';
  }

    // =========================================================================
    // 4. RINGKASAN EKSEKUTIF AI TERSTRUKTUR (OPTIMASI CEPAT + CACHE 30 MENIT)
    // =========================================================================

  /**
   * @param  array<string, mixed>  $reportPayload
   * @return array{
   *     paragraphs: array<int, string>,
   *     report_highlights: array<int, string>,
   *     recommendations: array<int, string>,
   *     source: string,
   *     generated_at_label: string,
   *     cached: bool
   * }
   */
  public function generateExecutiveSummary(
    string $reportType,
    array $reportPayload,
    SuperAdmin $actor,
    bool $forceRefresh = false,
    bool $fastMode = false
  ): array {
    $compactFactSheet = $this->buildFactSheetForAi($reportType, $reportPayload);
    $cacheKey = 'sa_report_ai_sum:v5:' . $reportType . ':' . sha1((string) json_encode($compactFactSheet));

    if (!$forceRefresh) {
      $cached = Cache::get($cacheKey);
      if (
        is_array($cached)
        && count($cached['paragraphs'] ?? []) >= 2
        && count($cached['report_highlights'] ?? []) >= 2
        && count($cached['recommendations'] ?? []) >= 2
      ) {
        return [
          'paragraphs' => $cached['paragraphs'],
          'report_highlights' => $cached['report_highlights'],
          'recommendations' => $cached['recommendations'],
          'source' => (string) ($cached['source'] ?? 'gemini'),
          'generated_at_label' => (string) ($cached['generated_at_label'] ?? $this->formatDateTimeIndo(now()->toDateTimeString())),
          'cached' => true,
        ];
      }
    }

    $aiResult = null;
    $source = 'fallback';

    if ($this->isGeminiConfigured()) {
      $aiResult = $this->requestGeminiExecutiveSummary($reportType, $compactFactSheet, $fastMode);
      if ($aiResult !== null) {
        $source = 'gemini';
      }
    }

    if ($aiResult === null) {
      $aiResult = $this->buildDeterministicSummary($reportType, $reportPayload);
      $source = 'fallback';
    }

    $result = [
      'paragraphs' => array_slice(array_values($aiResult['paragraphs']), 0, 2),
      'report_highlights' => array_slice(array_values($aiResult['report_highlights']), 0, 6),
      'recommendations' => array_slice(array_values($aiResult['recommendations']), 0, 6),
      'source' => $source,
      'generated_at_label' => $this->formatDateTimeIndo(now()->toDateTimeString()),
    ];

    Cache::put($cacheKey, $result, now()->addMinutes(self::AI_SUMMARY_CACHE_MINUTES));

    // Hindari duplikasi log audit bila dipanggil langsung dari proses ekspor
    if (!$fastMode) {
      $typeLabels = [
        'complaints' => 'Rekap Pengaduan Prodi',
        'petugas' => 'Kinerja Petugas',
        'ai' => 'Konsultasi AI & Audit',
      ];

      $this->audit->record($actor, 'report.ai_summary', 'reports', null, [
        'report_type' => $reportType,
        'source' => $source,
        'period' => (string) ($reportPayload['period']['label'] ?? 'Semua Periode'),
        'note' => 'Menyusun Ringkasan Eksekutif AI lengkap untuk Laporan ' . ($typeLabels[$reportType] ?? $reportType),
      ]);
    }

    return [
      ...$result,
      'cached' => false,
    ];
  }

  /**
   * @param  array<string, mixed>  $factSheet
   * @return array{paragraphs: array<int, string>, report_highlights: array<int, string>, recommendations: array<int, string>}|null
   */
  private function requestGeminiExecutiveSummary(string $reportType, array $factSheet, bool $fastMode = false): ?array
  {
    $titleMap = [
      'complaints' => 'Laporan Rekapitulasi Pengaduan Mahasiswa Prodi',
      'petugas' => 'Laporan Evaluasi Kinerja Petugas Layanan Pengaduan',
      'ai' => 'Laporan Konsultasi Asisten AI dan Audit Tata Kelola Sistem',
    ];
    $docTitle = $titleMap[$reportType] ?? 'Laporan Konsolidasi SILAPMA';

    $p2Guidance = match ($reportType) {
      'complaints' => 'Bedah detail isi pengaduan dari sampel_topik_pengaduan_anonim (aduan tentang apa saja), bidang terpadat beserta angka selesai/belum selesai, rata-rata waktu tuntas, kelengkapan bukti, dan alih bidang.',
      'petugas' => 'Sebutkan eksplisit nama petugas paling produktif beserta bidang, jumlah tanggapan, kasus selesai, dan kecepatan responnya; bandingkan dengan petugas lain serta yang belum aktif.',
      default => 'Bedah topik konsultasi chatbot dari sampel_riwayat_chat_anonim, bidang yang sudah Siap Optimal vs perlu pengayaan pedoman/FAQ, serta aktivitas audit terbanyak.',
    };

    $prompt = "Susun analisis resmi untuk \"{$docTitle}\" (UINSU Medan) dalam JSON berbahasa Indonesia baku & padat:\n"
      . "- `paragraph_1` (4-5 kalimat): Ringkasan umum periode, volume, KPI utama, dan rasio penyelesaian/efektivitas.\n"
      . "- `paragraph_2` (4-5 kalimat): {$p2Guidance}\n"
      . "- `report_highlights` (4 poin padat berbasis angka).\n"
      . "- `recommendations` (4 saran operasional konkret untuk Pihak Prodi).\n"
      . "Pakai HANYA angka dari DATA berikut, tanpa markdown (*, #), jaga 100% anonimitas mahasiswa.\n"
      . 'DATA: ' . json_encode($factSheet, JSON_UNESCAPED_UNICODE);

    $schema = [
      'type' => 'OBJECT',
      'properties' => [
        'paragraph_1' => ['type' => 'STRING'],
        'paragraph_2' => ['type' => 'STRING'],
        'report_highlights' => [
          'type' => 'ARRAY',
          'items' => ['type' => 'STRING'],
        ],
        'recommendations' => [
          'type' => 'ARRAY',
          'items' => ['type' => 'STRING'],
        ],
      ],
      'required' => ['paragraph_1', 'paragraph_2', 'report_highlights', 'recommendations'],
    ];

    $baseUrl = rtrim((string) config('services.gemini.base_url'), '/');
    $apiKey = (string) config('services.gemini.api_key');
    $models = $this->configuredModels();
    $healthy = array_values(array_filter(
      $models,
      fn(string $m): bool => !Cache::has('gemini_model_cooldown:' . md5($m))
    ));
    $candidates = $healthy !== [] ? $healthy : $models;

    // Di mode ekspor cepat, cukup coba maksimal 2 model tercepat agar tidak pernah menunggu 1 menit
    if ($fastMode) {
      $candidates = array_slice($candidates, 0, 2);
    }

    $timeoutSec = $fastMode ? self::AI_FAST_TIMEOUT_SEC : self::AI_TIMEOUT_SEC;
    $connectTimeoutSec = $fastMode ? 4 : 6;
    $maxTokens = $fastMode ? 1536 : 2048;

    foreach ($candidates as $model) {
      $endpoint = "{$baseUrl}/{$model}:generateContent";
      $disableThinking = !Cache::has('gemini_no_thinking_cfg:' . md5($model));

      try {
        $genConfig = [
          'temperature' => 0.2,
          'maxOutputTokens' => $maxTokens,
          'responseMimeType' => 'application/json',
          'responseSchema' => $schema,
        ];
        if ($disableThinking) {
          $genConfig['thinkingConfig'] = ['thinkingBudget' => 0];
        }

        $response = $this->postGeminiSummary($endpoint, $apiKey, $prompt, $genConfig, $connectTimeoutSec, $timeoutSec);

        if (
          !$response->successful()
          && $response->status() === 400
          && $disableThinking
          && str_contains(strtolower($response->body()), 'thinking')
        ) {
          Cache::put('gemini_no_thinking_cfg:' . md5($model), true, now()->addDay());
          unset($genConfig['thinkingConfig']);
          $response = $this->postGeminiSummary($endpoint, $apiKey, $prompt, $genConfig, $connectTimeoutSec, $timeoutSec);
        }

        if (!$response->successful()) {
          if (in_array($response->status(), [429, 404], true)) {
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

        $raw = trim(implode("\n", $textParts));
        if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/su', $raw, $m)) {
          $raw = trim($m[1]);
        }

        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
          $p1 = $this->stripMarkdown(trim((string) ($decoded['paragraph_1'] ?? '')));
          $p2 = $this->stripMarkdown(trim((string) ($decoded['paragraph_2'] ?? '')));
          $highlights = array_values(array_filter(array_map(
            fn($v): string => $this->stripMarkdown(trim((string) $v)),
            is_array($decoded['report_highlights'] ?? null) ? $decoded['report_highlights'] : []
          )));
          $recs = array_values(array_filter(array_map(
            fn($v): string => $this->stripMarkdown(trim((string) $v)),
            is_array($decoded['recommendations'] ?? null) ? $decoded['recommendations'] : []
          )));

          if (mb_strlen($p1) >= 60 && mb_strlen($p2) >= 60 && count($highlights) >= 2 && count($recs) >= 2) {
            return [
              'paragraphs' => [$p1, $p2],
              'report_highlights' => $highlights,
              'recommendations' => $recs,
            ];
          }
        }
      } catch (Throwable $e) {
        Log::warning('Ringkasan eksekutif AI gagal pada model ' . $model, [
          'fast_mode' => $fastMode,
          'error' => $e->getMessage(),
        ]);
      }
    }

    return null;
  }

  /**
   * @param  array<string, mixed>  $genConfig
   */
  private function postGeminiSummary(
    string $endpoint,
    string $apiKey,
    string $prompt,
    array $genConfig,
    int $connectTimeout,
    int $timeout
  ) {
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
      ->connectTimeout($connectTimeout)
      ->timeout($timeout)
      ->post($endpoint, [
        'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
        'generationConfig' => $genConfig,
      ]);
  }

  /**
   * @param  array<string, mixed>  $payload
   * @return array<string, mixed>
   */
  private function buildFactSheetForAi(string $reportType, array $payload): array
  {
    if ($reportType === 'complaints') {
      return [
        'periode' => $payload['period']['label'] ?? 'Semua Periode',
        'kpi' => $payload['kpis'] ?? [],
        'per_bidang' => array_map(static fn(array $r): array => [
          'bidang' => $r['bidang'],
          'total' => $r['total'],
          'selesai' => $r['selesai'],
          'diproses' => $r['diproses'],
          'menunggu' => $r['pending'],
          'tidak_valid' => $r['tidak_valid'],
          'persen_selesai' => $r['completion_rate'],
          'rata_hari' => $r['avg_days'],
        ], array_slice($payload['category_rows'] ?? [], 0, 8)),
        'sampel_topik_pengaduan_anonim' => array_map(static fn(array $it): array => [
          'bidang' => $it['bidang'],
          'perihal' => mb_substr($it['judul'], 0, 95),
          'status' => $it['status_label'],
        ], array_slice($payload['recent_items'] ?? [], 0, 12)),
      ];
    }

    if ($reportType === 'petugas') {
      return [
        'periode' => $payload['period']['label'] ?? 'Semua Periode',
        'kpi' => $payload['kpis'] ?? [],
        'peringkat_petugas' => array_map(static fn(array $r): array => [
          'nama' => $r['nama_petugas'],
          'jabatan' => $r['jabatan'],
          'bidang' => $r['bidang'],
          'tanggapan' => $r['total_tanggapan'],
          'kasus_selesai' => $r['kasus_selesai'],
          'tidak_valid' => $r['kasus_tidak_valid'],
          'rata_hari' => $r['avg_days'],
          'kategori_kinerja' => $r['rating_label'],
        ], array_slice($payload['rows'] ?? [], 0, 12)),
      ];
    }

    return [
      'periode' => $payload['period']['label'] ?? 'Semua Periode',
      'kpi' => $payload['kpis'] ?? [],
      'kesiapan_pengetahuan' => array_map(static fn(array $r): array => [
        'cakupan' => $r['scope'],
        'kb' => $r['kb_aktif'],
        'kunci' => $r['kb_terkunci'],
        'faq' => $r['faq_aktif'],
        'status' => $r['status_label'],
      ], array_slice($payload['readiness_rows'] ?? [], 0, 10)),
      'sampel_riwayat_chat_anonim' => array_map(static fn(array $ch): array => [
        'bidang' => $ch['bidang'],
        'pertanyaan' => mb_substr($ch['pertanyaan'], 0, 90),
        'status' => $ch['status_label'],
      ], array_slice($payload['chat_history'] ?? [], 0, 10)),
      'aktivitas_audit_terbanyak' => array_slice($payload['top_audit_actions'] ?? [], 0, 6),
    ];
  }

  /**
   * @param  array<string, mixed>  $payload
   * @return array{paragraphs: array<int, string>, report_highlights: array<int, string>, recommendations: array<int, string>}
   */
  private function buildDeterministicSummary(string $reportType, array $payload): array
  {
    $periodLabel = (string) ($payload['period']['label'] ?? 'Semua Periode');
    $k = $payload['kpis'] ?? [];

    if ($reportType === 'complaints') {
      $cats = $payload['category_rows'] ?? [];
      $topCat = $cats[0] ?? null;
      $sampleTitles = array_slice(array_column($payload['recent_items'] ?? [], 'judul'), 0, 4);
      $topicsText = $sampleTitles !== [] ? implode('; ', $sampleTitles) : 'berbagai kendala layanan akademik dan fasilitas';

      $p1 = sprintf(
        'Pada periode %s, portal layanan pengaduan SILAPMA menerima total %d pengaduan mahasiswa lintas bidang dengan %d laporan dinyatakan valid dan %d laporan tidak valid. Dari keseluruhan laporan valid tersebut, sebanyak %d pengaduan (%s%%) telah berhasil dituntaskan oleh petugas bidang terkait, sementara %d pengaduan lainnya masih berada dalam antrean penanganan (%d menunggu verifikasi awal dan %d sedang diproses). Rata-rata waktu penyelesaian tercatat selama %s dengan tingkat kelengkapan bukti lampiran mencapai %s%%.',
        $periodLabel,
        (int) ($k['total'] ?? 0),
        (int) ($k['valid'] ?? 0),
        (int) ($k['tidak_valid'] ?? 0),
        (int) ($k['selesai'] ?? 0),
        (string) ($k['completion_rate'] ?? 0),
        (int) ($k['belum_selesai'] ?? 0),
        (int) ($k['pending'] ?? 0),
        (int) ($k['diproses'] ?? 0),
        (string) ($k['avg_days_label'] ?? 'belum terukur'),
        (string) ($k['with_evidence_pct'] ?? 0)
      );

      $p2 = sprintf(
        'Secara teknis, substansi pengaduan mahasiswa yang tercatat pada periode ini mencakup isu-isu utama seperti %s. %s Selain itu, tercatat sebanyak %d pengaduan sempat mengalami pengalihan bidang oleh Super Admin akibat ketidaktepatan pemilihan kategori awal oleh pelapor, yang mengindikasikan perlunya penegasan deskripsi layanan agar aduan langsung masuk ke unit penanggung jawab yang tepat.',
        $topicsText,
        $topCat
          ? sprintf(
            'Bidang %s menjadi unit dengan beban tertinggi sebanyak %d laporan (%d selesai, %d belum selesai, capaian %s%%, rata-rata penanganan %s).',
            $topCat['bidang'],
            $topCat['total'],
            $topCat['selesai'],
            $topCat['belum_selesai'],
            $topCat['completion_rate'],
            $topCat['avg_days_label']
          )
          : 'Distribusi laporan tersebar pada bidang-bidang layanan prodi.',
        (int) ($k['rerouted'] ?? 0)
      );

      return [
        'paragraphs' => [$p1, $p2],
        'report_highlights' => [
          sprintf('Total %d pengaduan masuk pada periode %s (%d valid, %d selesai / %s%%).', (int) ($k['total'] ?? 0), $periodLabel, (int) ($k['valid'] ?? 0), (int) ($k['selesai'] ?? 0), (string) ($k['completion_rate'] ?? 0)),
          sprintf('Sisa antrean aktif sebanyak %d laporan terdiri dari %d status Menunggu dan %d status Diproses.', (int) ($k['belum_selesai'] ?? 0), (int) ($k['pending'] ?? 0), (int) ($k['diproses'] ?? 0)),
          sprintf('Rata-rata waktu penyelesaian berada pada %s dengan %s%% laporan dilengkapi dokumen/foto bukti.', (string) ($k['avg_days_label'] ?? '–'), (string) ($k['with_evidence_pct'] ?? 0)),
          $topCat
            ? sprintf('Bidang dengan volume laporan tertinggi adalah %s (%d laporan, tingkat penyelesaian %s%%).', $topCat['bidang'], $topCat['total'], $topCat['completion_rate'])
            : 'Belum terdapat bidang dengan konsentrasi laporan dominan pada periode ini.',
        ],
        'recommendations' => [
          'Lakukan rapat koordinasi mingguan khusus untuk menuntaskan antrean berstatus Menunggu dan Diproses agar usia tunggu tidak melewati batas kewajaran layanan.',
          'Ubah topik-topik pengaduan berulang yang muncul pada laporan ini menjadi butir Basis Pengetahuan AI dan FAQ Umum agar mahasiswa memperoleh jawaban mandiri lebih cepat.',
          'Perjelas deskripsi cakupan bidang pada menu Master Data Bidang guna menekan angka salah sasaran kategori dan kebutuhan alih bidang.',
          'Dorong petugas di bidang dengan capaian penyelesaian di bawah 75% untuk mempercepat verifikasi awal maksimal 2 hari kerja sejak aduan masuk.',
        ],
      ];
    }

    if ($reportType === 'petugas') {
      $rows = $payload['rows'] ?? [];
      $top = $rows[0] ?? null;
      $second = $rows[1] ?? null;
      $idleCount = count(array_filter($rows, static fn(array $r): bool => $r['total_tanggapan'] === 0));

      $p1 = sprintf(
        'Pada periode %s, portal SILAPMA didukung oleh %d akun petugas aktif dengan %d petugas tercatat produktif memberikan tanggapan resmi terhadap laporan mahasiswa. Secara akumulatif, seluruh petugas menghasilkan %d tanggapan resmi dan menuntaskan %d kasus pengaduan, dengan rata-rata kecepatan respon penanganan lintas unit berada pada angka %s sejak pengaduan diterima sistem.',
        $periodLabel,
        (int) ($k['petugas_aktif'] ?? 0),
        (int) ($k['petugas_produktif'] ?? 0),
        (int) ($k['total_tanggapan'] ?? 0),
        (int) ($k['total_selesai'] ?? 0),
        (string) ($k['avg_response_label'] ?? 'belum terukur')
      );

      $p2 = $top
        ? sprintf(
          'Secara detail, petugas paling produktif pada periode ini adalah %s (%s — Bidang %s) yang mencatatkan %d tanggapan resmi dengan %d kasus selesai dan rata-rata waktu respon %s (kategori %s). %s Di sisi lain, masih terdapat %d petugas yang belum mencatatkan aktivitas tanggapan pada periode ini sehingga pemerataan beban kerja antar personel perlu ditinjau kembali.',
          $top['nama_petugas'],
          $top['jabatan'],
          $top['bidang'],
          $top['total_tanggapan'],
          $top['kasus_selesai'],
          $top['avg_days_label'],
          $top['rating_label'],
          $second && $second['total_tanggapan'] > 0
            ? sprintf('Posisi berikutnya ditempati %s (Bidang %s) dengan %d tanggapan dan %d kasus selesai.', $second['nama_petugas'], $second['bidang'], $second['total_tanggapan'], $second['kasus_selesai'])
            : '',
          $idleCount
        )
        : 'Belum terdapat catatan tanggapan resmi dari petugas pada periode pelaporan yang dipilih sehingga pemeringkatan produktivitas individu belum dapat dibandingkan.';

      return [
        'paragraphs' => [$p1, $p2],
        'report_highlights' => [
          sprintf('Terdapat %d petugas aktif dengan %d petugas produktif menghasilkan %d tanggapan resmi (%d kasus tuntas).', (int) ($k['petugas_aktif'] ?? 0), (int) ($k['petugas_produktif'] ?? 0), (int) ($k['total_tanggapan'] ?? 0), (int) ($k['total_selesai'] ?? 0)),
          sprintf('Rata-rata kecepatan respon penanganan lintas petugas berada pada %s.', (string) ($k['avg_response_label'] ?? '–')),
          $top
            ? sprintf('Petugas paling produktif: %s (Bidang %s) dengan %d kasus selesai dan respon rata-rata %s.', $top['nama_petugas'], $top['bidang'], $top['kasus_selesai'], $top['avg_days_label'])
            : 'Belum ada petugas dengan catatan kasus selesai pada periode ini.',
          sprintf('Sebanyak %d akun petugas belum mencatatkan tanggapan resmi selama periode %s.', $idleCount, $periodLabel),
        ],
        'recommendations' => [
          'Berikan apresiasi kinerja kepada petugas berkategori Sangat Responsif sebagai standar acuan mutu layanan prodi.',
          'Lakukan pemerataan beban atau mutasi bidang bagi petugas yang belum memiliki aktivitas tanggapan ke unit dengan volume antrean tinggi.',
          'Tetapkan target standar waktu tanggap awal (SLA) maksimal 2–3 hari kerja agar kategori Perlu Evaluasi dapat ditekan secara konsisten.',
          'Gunakan evaluasi individu ini sebagai agenda rutin rapat koordinasi bulanan antara Pimpinan Prodi dan seluruh koordinator bidang.',
        ],
      ];
    }

    $readiness = $payload['readiness_rows'] ?? [];
    $weakScopes = array_values(array_map(
      static fn(array $r): string => $r['scope'],
      array_filter($readiness, static fn(array $r): bool => $r['status'] !== 'siap')
    ));
    $sampleQs = array_slice(array_column($payload['chat_history'] ?? [], 'pertanyaan_ringkas'), 0, 3);
    $topAct = $payload['top_audit_actions'][0] ?? null;

    $p1 = sprintf(
      'Pada periode %s, layanan Asisten AI SILAPMA menangani %d interaksi konsultasi mahasiswa dengan tingkat penyelesaian mandiri sebesar %s%% (%d pertanyaan tuntas langsung di chatbot dan %d interaksi berlanjut menjadi eskalasi pengaduan). Efektivitas layanan informasi otomatis ini ditopang oleh %d butir Basis Pengetahuan AI aktif (%d di antaranya dikunci sebagai aturan baku institusi) serta %d item FAQ aktif yang tersinkronisasi ke portal mahasiswa.',
      $periodLabel,
      (int) ($k['ai_total_turns'] ?? 0),
      (string) ($k['ai_tuntas_rate'] ?? 0),
      (int) ($k['ai_tuntas_count'] ?? 0),
      (int) ($k['ai_escalated_count'] ?? 0),
      (int) ($k['kb_aktif'] ?? 0),
      (int) ($k['kb_terkunci'] ?? 0),
      (int) ($k['faq_aktif'] ?? 0)
    );

    $p2 = sprintf(
      'Secara teknis, pertanyaan yang diajukan mahasiswa ke Asisten AI meliputi topik seperti %s. Dari sisi kesiapan rujukan, terdapat %d cakupan berstatus Siap Optimal dan %d cakupan yang masih memerlukan pengayaan pedoman%s. Sementara itu, tata kelola sistem merekam %d aktivitas audit%s.',
      $sampleQs !== [] ? implode('; ', $sampleQs) : 'pertanyaan seputar ketentuan akademik dan layanan prodi',
      (int) ($k['optimal_scopes'] ?? 0),
      (int) ($k['needs_work_scopes'] ?? 0),
      $weakScopes !== [] ? ' (' . implode(', ', array_slice($weakScopes, 0, 4)) . ')' : '',
      (int) ($k['audit_total'] ?? 0),
      $topAct ? ' dengan jenis aktivitas terbanyak berupa ' . $topAct['label'] . ' (' . $topAct['count'] . ' kali)' : ''
    );

    return [
      'paragraphs' => [$p1, $p2],
      'report_highlights' => [
        sprintf('Interaksi Chatbot AI mencapai %d sesi dengan tingkat tuntas mandiri %s%% (%d eskalasi ke pengaduan).', (int) ($k['ai_total_turns'] ?? 0), (string) ($k['ai_tuntas_rate'] ?? 0), (int) ($k['ai_escalated_count'] ?? 0)),
        sprintf('Ketersediaan rujukan AI: %d pedoman aktif (%d aturan baku terkunci) dan %d FAQ aktif.', (int) ($k['kb_aktif'] ?? 0), (int) ($k['kb_terkunci'] ?? 0), (int) ($k['faq_aktif'] ?? 0)),
        sprintf('Sebanyak %d cakupan bidang sudah Siap Optimal, sedangkan %d cakupan masih memerlukan tambahan pedoman/FAQ.', (int) ($k['optimal_scopes'] ?? 0), (int) ($k['needs_work_scopes'] ?? 0)),
        sprintf('Total %d jejak audit terekam pada periode %s untuk menjamin akuntabilitas perubahan sistem.', (int) ($k['audit_total'] ?? 0), $periodLabel),
      ],
      'recommendations' => [
        'Prioritaskan impor dokumen SK/SOP dan penambahan FAQ pada bidang yang masih berada di bawah target 4 rujukan aktif agar akurasi Asisten AI merata.',
        'Kunci seluruh pedoman kebijakan baku tingkat prodi dan fakultas melalui fitur Proteksi Basis Pengetahuan AI agar tidak berubah tanpa persetujuan pimpinan.',
        'Tinjau riwayat chat berstatus Eskalasi Aduan secara berkala untuk menemukan celah informasi yang perlu ditambahkan ke FAQ Umum.',
        'Lakukan peninjauan rutin pada Log Aktivitas setiap akhir bulan guna memverifikasi perubahan akun master data, mutasi petugas, dan pengaturan sistem.',
      ],
    ];
  }

    // =========================================================================
    // HELPER DETEKSI TABEL AI (ai_chat_messages), FORMAT, & PENYENSORAN PII
    // =========================================================================

  /**
   * @return array{table: string|null, date_col: string|null, total_turns: int, tuntas_count: int, escalated_count: int, tuntas_rate: float}
   */
  private function collectAiConsultationMetrics(?string $startDate, ?string $endDate): array
  {
    if (Schema::hasTable('ai_chat_messages')) {
      $q = DB::table('ai_chat_messages')
        ->where('role', 'assistant')
        ->select(['metadata', 'created_at']);

      if ($startDate !== null) {
        $q->whereDate('created_at', '>=', $startDate);
      }
      if ($endDate !== null) {
        $q->whereDate('created_at', '<=', $endDate);
      }

      $rows = $q->get();
      $total = $rows->count();
      $escalated = 0;

      foreach ($rows as $r) {
        $meta = [];
        if (is_string($r->metadata) && trim($r->metadata) !== '') {
          $decoded = json_decode($r->metadata, true);
          if (is_array($decoded)) {
            $meta = $decoded;
          }
        }

        $isEsc = !empty($meta['suggest_complaint'])
          || !empty($meta['escalated_to_complaint'])
          || !empty($meta['is_escalated']);

        if ($isEsc) {
          $escalated++;
        }
      }

      if ($total === 0) {
        $userQ = DB::table('ai_chat_messages')->where('role', 'user');
        if ($startDate !== null) {
          $userQ->whereDate('created_at', '>=', $startDate);
        }
        if ($endDate !== null) {
          $userQ->whereDate('created_at', '<=', $endDate);
        }
        $total = $userQ->count();
      }

      $tuntas = max(0, $total - $escalated);
      $rate = $total > 0 ? round(($tuntas / $total) * 100, 1) : 0.0;

      return [
        'table' => 'ai_chat_messages',
        'date_col' => 'created_at',
        'total_turns' => $total,
        'tuntas_count' => $tuntas,
        'escalated_count' => $escalated,
        'tuntas_rate' => $rate,
      ];
    }

    return [
      'table' => null,
      'date_col' => null,
      'total_turns' => 0,
      'tuntas_count' => 0,
      'escalated_count' => 0,
      'tuntas_rate' => 0.0,
    ];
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

  /**
   * @return array<int, array{id: int, nama: string, is_active: bool}>
   */
  private function getCategories(): array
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

  private function classifyAuditModuleLabel(string $action): string
  {
    $low = strtolower($action);
    if (str_contains($low, 'login') || str_contains($low, 'logout') || str_contains($low, 'password')) {
      return 'Akses & Keamanan';
    }
    if (str_contains($low, 'pengaduan') || str_contains($low, 'tanggapan')) {
      return 'Pengaduan';
    }
    if (str_starts_with($low, 'kategori.') || str_starts_with($low, 'petugas.') || str_starts_with($low, 'mahasiswa.')) {
      return 'Master Data';
    }
    if (str_starts_with($low, 'knowledge.') || str_starts_with($low, 'faq.')) {
      return 'Pengetahuan & FAQ';
    }

    return 'Sistem';
  }

  private function friendlyAuditActionLabel(string $action): string
  {
    $map = [
      'super_admin.login' => 'Masuk Portal Super Admin',
      'super_admin.logout' => 'Keluar Portal Super Admin',
      'pengaduan.reroute' => 'Alih Bidang Pengaduan',
      'petugas.import' => 'Impor Massal Akun Petugas',
      'mahasiswa.import' => 'Impor Massal Akun Mahasiswa',
      'knowledge.create' => 'Tambah Pedoman AI',
      'knowledge.import' => 'Impor Dokumen Pedoman AI',
      'knowledge.lock' => 'Kunci Aturan Baku AI',
      'faq.create' => 'Tambah FAQ Umum',
      'settings.update' => 'Perbarui Pengaturan Sistem',
      'report.ai_summary' => 'Buat Ringkasan Eksekutif AI',
      'report.export' => 'Ekspor Dokumen Laporan',
    ];

    return $map[$action] ?? ucwords(str_replace(['.', '_', '-'], ' ', $action));
  }

  private function cleanChatReplyForDisplay(string $text): string
  {
    $clean = preg_replace('/\*{1,3}([^*]+)\*{1,3}/u', '$1', $text) ?? $text;
    $clean = preg_replace('/\n{3,}/', "\n\n", trim($clean)) ?? trim($clean);

    return $clean;
  }

  private function truncateText(string $text, int $limit): string
  {
    $single = preg_replace('/\s+/u', ' ', trim($text)) ?? trim($text);
    if (mb_strlen($single) <= $limit) {
      return $single;
    }

    return rtrim(mb_substr($single, 0, $limit)) . '…';
  }

  private function stripMarkdown(string $text): string
  {
    $clean = preg_replace('/\*{1,3}([^*]+)\*{1,3}/u', '$1', $text) ?? $text;
    $clean = preg_replace('/^[\s\-\*•\d\.]+\s*/u', '', trim($clean)) ?? trim($clean);

    return trim($clean);
  }

  private function anonymizeText(string $text, ?object $student): string
  {
    $clean = trim($text);
    if ($clean === '') {
      return '';
    }
    if ($student !== null) {
      foreach (['nama_mhs', 'nim', 'email', 'no_hp'] as $field) {
        $val = trim((string) ($student->{$field} ?? ''));
        if (mb_strlen($val) >= 4) {
          $clean = str_ireplace($val, '[disensor]', $clean);
        }
      }
    }
    $clean = preg_replace('/[a-z0-9._%+\-]+@[a-z0-9.\-]+\.[a-z]{2,}/i', '[email disensor]', $clean) ?? $clean;
    $clean = preg_replace('/(?<!\d)(?:\+62|62|0)8\d{7,12}(?!\d)/', '[kontak disensor]', $clean) ?? $clean;
    $clean = preg_replace('/\b070\d{7,9}\b/', '[NIM disensor]', $clean) ?? $clean;

    return $clean;
  }

  private function statusLabel(string $status): string
  {
    return match ($status) {
      'selesai' => 'Selesai',
      'diproses' => 'Diproses',
      'pending' => 'Menunggu',
      'tidak_valid' => 'Tidak Valid',
      default => ucfirst($status),
    };
  }

  private function makeInitials(string $name): string
  {
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $letters = array_map(static fn(string $p): string => mb_strtoupper(mb_substr($p, 0, 1)), array_slice($parts, 0, 2));

    return implode('', $letters) ?: 'PT';
  }

  private function safeParseDate(?string $raw): ?Carbon
  {
    $val = trim((string) $raw);
    if ($val === '') {
      return null;
    }
    try {
      return Carbon::parse($val)->startOfDay();
    } catch (Throwable) {
      return null;
    }
  }

  /**
   * @return array{0: string, 1: string}
   */
  private function splitDateAndTimeIndo(?string $raw): array
  {
    if (empty($raw)) {
      return ['–', '–'];
    }
    try {
      $dt = Carbon::parse($raw);

      return [$this->formatIndoDateShort($dt), $dt->format('H:i') . ' WIB'];
    } catch (Throwable) {
      return [(string) $raw, '–'];
    }
  }

  private function formatIndoDateShort(Carbon $dt): string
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

    return $dt->format('d') . ' ' . ($months[$dt->month] ?? $dt->format('M')) . ' ' . $dt->format('Y');
  }

  private function formatDateTimeIndo(?string $raw): string
  {
    if (empty($raw)) {
      return '–';
    }
    try {
      $dt = Carbon::parse($raw);

      return $this->formatIndoDateShort($dt) . ', ' . $dt->format('H:i') . ' WIB';
    } catch (Throwable) {
      return (string) $raw;
    }
  }
}
