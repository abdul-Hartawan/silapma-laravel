<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SuperAdminOverviewService
{
  /**
   * Memetakan preset periode menjadi rentang tanggal & label berbahasa Indonesia.
   *
   * @return array{preset: string, start_date: string|null, end_date: string|null, label: string}
   */
  public function resolvePeriod(?string $preset = 'all'): array
  {
    $clean = in_array($preset, ['all', '30d', 'this_month', '6m', 'this_year'], true)
      ? $preset
      : 'all';

    $today = Carbon::today();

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
        'label' => 'Bulan Ini (' . $this->indoMonthName($today->month) . ' ' . $today->year . ')',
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

  /**
   * Menyusun seluruh payload Ringkasan Eksekutif Super Admin (100% Anonim).
   *
   * @return array<string, mixed>
   */
  public function buildOverview(?string $preset = 'all'): array
  {
    $period = $this->resolvePeriod($preset);
    $today = Carbon::today();

    // 1. Ambil daftar bidang layanan
    $kategoriQuery = DB::table('kategori_pengaduan')->orderBy('nama_kategori');
    if (Schema::hasColumn('kategori_pengaduan', 'deleted_at')) {
      $kategoriQuery->whereNull('deleted_at');
    }
    $categories = $kategoriQuery->get();
    $categoryMap = [];
    foreach ($categories as $cat) {
      $categoryMap[(int) $cat->id_kategori] = [
        'id' => (int) $cat->id_kategori,
        'nama' => (string) $cat->nama_kategori,
        'is_active' => property_exists($cat, 'is_active') ? (bool) $cat->is_active : true,
        'total' => 0,
        'valid' => 0,
        'selesai' => 0,
        'belum_selesai' => 0,
        'pending' => 0,
        'diproses' => 0,
        'tidak_valid' => 0,
        'completion_rate' => 0.0,
      ];
    }

    // 2. Ambil pengaduan sesuai periode
    $complaintQuery = DB::table('pengaduan')
      ->select([
        'id_pengaduan',
        'id_mhs',
        'id_kategori',
        'judul_pengaduan',
        'file_bukti',
        'status_pengaduan',
        'tanggal_pengaduan',
      ]);

    if ($period['start_date'] !== null) {
      $complaintQuery->whereDate('tanggal_pengaduan', '>=', $period['start_date']);
    }
    if ($period['end_date'] !== null) {
      $complaintQuery->whereDate('tanggal_pengaduan', '<=', $period['end_date']);
    }

    $complaints = $complaintQuery->orderByDesc('tanggal_pengaduan')->orderByDesc('id_pengaduan')->get();

    $total = 0;
    $selesai = 0;
    $pending = 0;
    $diproses = 0;
    $tidakValid = 0;
    $withEvidence = 0;
    $openRowsRaw = [];

    foreach ($complaints as $item) {
      $total++;
      $status = strtolower(trim((string) $item->status_pengaduan));
      $catId = (int) $item->id_kategori;
      $hasEvidence = trim((string) ($item->file_bukti ?? '')) !== '';

      if ($hasEvidence) {
        $withEvidence++;
      }

      if (!isset($categoryMap[$catId])) {
        $categoryMap[$catId] = [
          'id' => $catId,
          'nama' => 'Bidang #' . $catId,
          'is_active' => true,
          'total' => 0,
          'valid' => 0,
          'selesai' => 0,
          'belum_selesai' => 0,
          'pending' => 0,
          'diproses' => 0,
          'tidak_valid' => 0,
          'completion_rate' => 0.0,
        ];
      }

      $categoryMap[$catId]['total']++;

      if ($status === 'selesai') {
        $selesai++;
        $categoryMap[$catId]['selesai']++;
        $categoryMap[$catId]['valid']++;
      } elseif ($status === 'diproses') {
        $diproses++;
        $categoryMap[$catId]['diproses']++;
        $categoryMap[$catId]['belum_selesai']++;
        $categoryMap[$catId]['valid']++;
        $openRowsRaw[] = $item;
      } elseif ($status === 'pending') {
        $pending++;
        $categoryMap[$catId]['pending']++;
        $categoryMap[$catId]['belum_selesai']++;
        $categoryMap[$catId]['valid']++;
        $openRowsRaw[] = $item;
      } else {
        $tidakValid++;
        $categoryMap[$catId]['tidak_valid']++;
      }
    }

    $validTotal = max(0, $total - $tidakValid);
    $activeBacklog = $pending + $diproses;
    $completionRate = $validTotal > 0 ? round(($selesai / $validTotal) * 100, 1) : 0.0;
    $withEvidencePct = $total > 0 ? round(($withEvidence / $total) * 100, 1) : 0.0;

    // Hitung persentase selesai per bidang & urutkan dari beban terbesar
    $categoryStats = [];
    foreach ($categoryMap as $stat) {
      $stat['completion_rate'] = $stat['valid'] > 0
        ? round(($stat['selesai'] / $stat['valid']) * 100, 1)
        : 0.0;
      $categoryStats[] = $stat;
    }
    usort($categoryStats, static fn(array $a, array $b): int => [$b['total'], $b['belum_selesai']] <=> [$a['total'], $a['belum_selesai']]);

    // 3. Tren 6 Bulan Terakhir (selalu ditarik 6 bulan penuh agar grafik tren bermakna)
    $trendSeries = $this->buildSixMonthTrend($today);

    // 4. Antrean Pengaduan Terlama Lintas Bidang (Maks. 6, 100% Anonim)
    $oldestOpen = $this->buildOldestOpenTickets($openRowsRaw, $categoryMap, $today);

    // 5. Statistik Chatbot AI Konsolidasi Prodi
    $aiStats = $this->buildChatbotStats($period);

    // 6. Kapasitas Sistem (Master Data & Pengetahuan)
    $capacity = $this->buildSystemCapacity($categories);

    // 7. Jejak Audit Terbaru
    $recentAudits = $this->buildRecentAuditLogs();

    return [
      'period' => $period,
      'kpis' => [
        'total_pengaduan' => $total,
        'valid_pengaduan' => $validTotal,
        'tidak_valid' => $tidakValid,
        'selesai' => $selesai,
        'completion_rate' => $completionRate,
        'belum_selesai' => $activeBacklog,
        'pending' => $pending,
        'diproses' => $diproses,
        'with_evidence' => $withEvidence,
        'with_evidence_pct' => $withEvidencePct,
        'ai_total_turns' => $aiStats['total_turns'],
        'ai_tuntas_count' => $aiStats['tuntas_count'],
        'ai_tuntas_rate' => $aiStats['tuntas_rate'],
        'ai_escalated_count' => $aiStats['escalated_count'],
      ],
      'capacity' => $capacity,
      'charts' => [
        'monthly_trend' => $trendSeries,
        'category_comparison' => [
          'labels' => array_column($categoryStats, 'nama'),
          'selesai' => array_column($categoryStats, 'selesai'),
          'belum_selesai' => array_column($categoryStats, 'belum_selesai'),
          'tidak_valid' => array_column($categoryStats, 'tidak_valid'),
        ],
      ],
      'category_leaderboard' => $categoryStats,
      'oldest_open' => $oldestOpen,
      'recent_audits' => $recentAudits,
      'refreshed_at_label' => Carbon::now()->format('d M Y, H:i') . ' WIB',
    ];
  }

  /**
   * @return array{labels: array<int, string>, masuk: array<int, int>, selesai: array<int, int>}
   */
  private function buildSixMonthTrend(Carbon $today): array
  {
    $buckets = [];
    $startMonth = $today->copy()->subMonthsNoOverflow(5)->startOfMonth();

    for ($i = 0; $i < 6; $i++) {
      $m = $startMonth->copy()->addMonthsNoOverflow($i);
      $key = $m->format('Y-m');
      $buckets[$key] = [
        'label' => $this->indoMonthShort($m->month) . ' ' . $m->format('y'),
        'masuk' => 0,
        'selesai' => 0,
      ];
    }

    $rows = DB::table('pengaduan')
      ->select(['tanggal_pengaduan', 'status_pengaduan'])
      ->whereDate('tanggal_pengaduan', '>=', $startMonth->format('Y-m-d'))
      ->get();

    foreach ($rows as $row) {
      if (empty($row->tanggal_pengaduan)) {
        continue;
      }
      try {
        $key = Carbon::parse((string) $row->tanggal_pengaduan)->format('Y-m');
      } catch (\Throwable) {
        continue;
      }

      if (!isset($buckets[$key])) {
        continue;
      }

      $buckets[$key]['masuk']++;
      if (strtolower(trim((string) $row->status_pengaduan)) === 'selesai') {
        $buckets[$key]['selesai']++;
      }
    }

    return [
      'labels' => array_values(array_column($buckets, 'label')),
      'masuk' => array_values(array_column($buckets, 'masuk')),
      'selesai' => array_values(array_column($buckets, 'selesai')),
    ];
  }

  /**
   * @param  array<int, object>  $openRowsRaw
   * @param  array<int, array<string, mixed>>  $categoryMap
   * @return array<int, array<string, mixed>>
   */
  private function buildOldestOpenTickets(array $openRowsRaw, array $categoryMap, Carbon $today): array
  {
    if ($openRowsRaw === []) {
      return [];
    }

    $scored = [];
    foreach ($openRowsRaw as $row) {
      $waitDays = 0;
      $tglLabel = '–';
      if (!empty($row->tanggal_pengaduan)) {
        try {
          $dt = Carbon::parse((string) $row->tanggal_pengaduan)->startOfDay();
          $waitDays = max(0, (int) $dt->diffInDays($today, false));
          $tglLabel = $dt->format('d') . ' ' . $this->indoMonthShort($dt->month) . ' ' . $dt->format('Y');
        } catch (\Throwable) {
          $waitDays = 0;
        }
      }

      $scored[] = [
        'row' => $row,
        'wait_days' => $waitDays,
        'tgl_label' => $tglLabel,
      ];
    }

    usort($scored, static fn(array $a, array $b): int => $b['wait_days'] <=> $a['wait_days']);
    $topSix = array_slice($scored, 0, 6);

    // Muat data mahasiswa terkait hanya untuk menyensor PII jika muncul di judul
    $mhsIds = array_values(array_unique(array_filter(array_map(
      static fn(array $item): int => (int) ($item['row']->id_mhs ?? 0),
      $topSix
    ))));

    $mhsLookup = [];
    if ($mhsIds !== []) {
      $students = DB::table('mahasiswa')
        ->whereIn('id_mhs', $mhsIds)
        ->select(['id_mhs', 'nim', 'nama_mhs', 'email', 'no_hp'])
        ->get();

      foreach ($students as $st) {
        $mhsLookup[(int) $st->id_mhs] = $st;
      }
    }

    $result = [];
    foreach ($topSix as $entry) {
      $row = $entry['row'];
      $id = (int) $row->id_pengaduan;
      $catId = (int) $row->id_kategori;
      $status = strtolower(trim((string) $row->status_pengaduan));
      $student = $mhsLookup[(int) ($row->id_mhs ?? 0)] ?? null;
      $cleanTitle = $this->anonymizeSnippet((string) $row->judul_pengaduan, $student);

      $result[] = [
        'id_pengaduan' => $id,
        'kode_pengaduan' => sprintf('PGD-%04d', $id),
        'judul' => $cleanTitle,
        'bidang' => $categoryMap[$catId]['nama'] ?? ('Bidang #' . $catId),
        'status' => $status,
        'status_label' => $status === 'diproses' ? 'Diproses' : 'Menunggu',
        'tanggal_label' => $entry['tgl_label'],
        'wait_days' => $entry['wait_days'],
        'durasi_label' => $entry['wait_days'] === 0 ? 'Hari ini' : ($entry['wait_days'] . ' hari'),
        'has_evidence' => trim((string) ($row->file_bukti ?? '')) !== '',
      ];
    }

    return $result;
  }

  /**
   * @param  array{start_date: string|null, end_date: string|null}  $period
   * @return array{total_turns: int, tuntas_count: int, tuntas_rate: float, escalated_count: int}
   */
  private function buildChatbotStats(array $period): array
  {
    if (!Schema::hasTable('ai_chat_messages')) {
      return [
        'total_turns' => 0,
        'tuntas_count' => 0,
        'tuntas_rate' => 0.0,
        'escalated_count' => 0,
      ];
    }

    $query = DB::table('ai_chat_messages')
      ->select(['metadata', 'created_at'])
      ->where('role', 'assistant');

    if ($period['start_date'] !== null) {
      $query->whereDate('created_at', '>=', $period['start_date']);
    }
    if ($period['end_date'] !== null) {
      $query->whereDate('created_at', '<=', $period['end_date']);
    }

    $messages = $query->get();
    $total = $messages->count();
    $escalated = 0;

    foreach ($messages as $msg) {
      $meta = is_string($msg->metadata) ? json_decode($msg->metadata, true) : null;
      if (is_array($meta) && !empty($meta['suggest_complaint'])) {
        $escalated++;
      }
    }

    $tuntas = max(0, $total - $escalated);
    $rate = $total > 0 ? round(($tuntas / $total) * 100, 1) : 0.0;

    return [
      'total_turns' => $total,
      'tuntas_count' => $tuntas,
      'tuntas_rate' => $rate,
      'escalated_count' => $escalated,
    ];
  }

  /**
   * @param  \Illuminate\Support\Collection<int, object>  $categories
   * @return array<string, int>
   */
  private function buildSystemCapacity($categories): array
  {
    $activeCategories = $categories->filter(
      static fn(object $c): bool => !property_exists($c, 'is_active') || (bool) $c->is_active
    )->count();

    $petugasQuery = DB::table('petugas');
    if (Schema::hasColumn('petugas', 'deleted_at')) {
      $petugasQuery->whereNull('deleted_at');
    }
    if (Schema::hasColumn('petugas', 'is_active')) {
      $petugasQuery->where('is_active', true);
    }

    $mhsQuery = DB::table('mahasiswa');
    if (Schema::hasColumn('mahasiswa', 'deleted_at')) {
      $mhsQuery->whereNull('deleted_at');
    }
    if (Schema::hasColumn('mahasiswa', 'is_active')) {
      $mhsQuery->where('is_active', true);
    }

    $kbActive = Schema::hasTable('ai_knowledge_bases')
      ? DB::table('ai_knowledge_bases')->where('is_active', true)->count()
      : 0;

    $kbLocked = Schema::hasTable('ai_knowledge_bases')
      ? DB::table('ai_knowledge_bases')->where(function ($q): void {
        $q->where('is_locked', true)->orWhere('created_by_type', 'super_admin');
      })->count()
      : 0;

    return [
      'bidang_aktif' => $activeCategories,
      'petugas_aktif' => $petugasQuery->count(),
      'mahasiswa_aktif' => $mhsQuery->count(),
      'pedoman_aktif' => $kbActive,
      'pedoman_terkunci' => $kbLocked,
    ];
  }

  /**
   * @return array<int, array{action_label: string, actor_name: string, unit_label: string, time_label: string, detail: string}>
   */
  private function buildRecentAuditLogs(): array
  {
    if (!Schema::hasTable('audit_logs')) {
      return [];
    }

    $rows = DB::table('audit_logs')
      ->orderByDesc('created_at')
      ->orderByDesc('id')
      ->limit(5)
      ->get();

    $labels = [
      'super_admin.login' => 'Masuk Portal Super Admin',
      'super_admin.logout' => 'Keluar Portal Super Admin',
      'pengaduan.reroute' => 'Alih Bidang Pengaduan',
      'kategori.create' => 'Tambah Bidang Pengaduan',
      'kategori.update' => 'Ubah Bidang Pengaduan',
      'petugas.create' => 'Tambah Akun Petugas',
      'petugas.import' => 'Impor Massal Akun Petugas',
      'mahasiswa.create' => 'Tambah Akun Mahasiswa',
      'mahasiswa.import' => 'Impor Massal Akun Mahasiswa',
      'knowledge.lock' => 'Kunci Pedoman Baku AI',
      'settings.update' => 'Perbarui Pengaturan Sistem',
    ];

    $items = [];
    foreach ($rows as $row) {
      $meta = is_string($row->metadata) ? json_decode($row->metadata, true) : [];
      if (!is_array($meta)) {
        $meta = [];
      }

      $action = (string) ($row->action ?? '');
      $unitLevel = (string) ($meta['unit_level'] ?? '');
      $unitLabel = match ($unitLevel) {
        'rektorat' => 'Rektorat',
        'prodi' => 'Prodi',
        default => ucfirst(str_replace('_', ' ', (string) ($row->actor_type ?? 'Sistem'))),
      };

      $timeLabel = '–';
      if (!empty($row->created_at)) {
        try {
          $dt = Carbon::parse((string) $row->created_at);
          $timeLabel = $dt->format('d') . ' ' . $this->indoMonthShort($dt->month) . ', ' . $dt->format('H:i');
        } catch (\Throwable) {
          $timeLabel = '–';
        }
      }

      $detail = (string) ($meta['note'] ?? $meta['unit_name'] ?? $meta['summary'] ?? '');

      $items[] = [
        'action_label' => $labels[$action] ?? ucwords(str_replace(['.', '_'], ' ', $action)),
        'actor_name' => (string) ($meta['actor_name'] ?? ('ID #' . ($row->actor_id ?? 0))),
        'unit_label' => $unitLabel,
        'time_label' => $timeLabel,
        'detail' => $detail,
      ];
    }

    return $items;
  }

  private function anonymizeSnippet(string $text, ?object $student): string
  {
    $clean = trim($text);
    if ($clean === '') {
      return 'Tanpa judul';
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

    return $clean;
  }

  private function indoMonthShort(int $month): string
  {
    return [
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
    ][$month] ?? 'Jan';
  }

  private function indoMonthName(int $month): string
  {
    return [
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
    ][$month] ?? 'Januari';
  }
}
