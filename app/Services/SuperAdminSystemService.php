<?php

namespace App\Services;

use App\Models\SuperAdmin;
use App\Models\SystemSetting;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SuperAdminSystemService
{
  private const MAX_AUDIT_ROWS = 400;

  public function __construct(
    private readonly SuperAdminAuditService $audit
  ) {}

    // =========================================================================
    // BAGIAN 1: PENGATURAN SISTEM (system_settings)
    // =========================================================================

  /**
   * Menyusun payload halaman Pengaturan Sistem beserta status API AI & pembaruan terakhir.
   *
   * @return array<string, mixed>
   */
  public function getSettingsPayload(): array
  {
    $map = SystemSetting::allMap();
    $defaults = array_map(static fn(array $d): string => $d['value'], SystemSetting::defaultDefinitions());

    $lastUpdate = Schema::hasTable('system_settings')
      ? DB::table('system_settings')->max('updated_at')
      : null;

    $lastAudit = Schema::hasTable('audit_logs')
      ? DB::table('audit_logs')
      ->whereIn('action', ['settings.update', 'settings.reset'])
      ->orderByDesc('created_at')
      ->orderByDesc('id')
      ->first()
      : null;

    $lastEditor = null;
    if ($lastAudit && is_string($lastAudit->metadata)) {
      $meta = json_decode($lastAudit->metadata, true);
      if (is_array($meta) && !empty($meta['actor_name'])) {
        $lastEditor = (string) $meta['actor_name'];
      }
    }

    $aiEnvConfigured = (bool) config('services.gemini.enabled', false)
      && filled(config('services.gemini.api_key'));

    return [
      'settings' => [
        'institution_university' => (string) ($map['institution_university'] ?? $defaults['institution_university']),
        'institution_faculty' => (string) ($map['institution_faculty'] ?? $defaults['institution_faculty']),
        'institution_department' => (string) ($map['institution_department'] ?? $defaults['institution_department']),
        'institution_address' => (string) ($map['institution_address'] ?? $defaults['institution_address']),
        'institution_contact' => (string) ($map['institution_contact'] ?? $defaults['institution_contact']),
        'institution_web_email' => (string) ($map['institution_web_email'] ?? $defaults['institution_web_email']),
        'report_signer_title' => (string) ($map['report_signer_title'] ?? $defaults['report_signer_title']),
        'report_signer_name' => (string) ($map['report_signer_name'] ?? $defaults['report_signer_name']),
        'report_signer_nip' => (string) ($map['report_signer_nip'] ?? $defaults['report_signer_nip']),
        'ai_assistant_enabled' => ($map['ai_assistant_enabled'] ?? '1') === '1',
      ],
      'defaults' => [
        ...$defaults,
        'ai_assistant_enabled' => ($defaults['ai_assistant_enabled'] ?? '1') === '1',
      ],
      'meta' => [
        'ai_env_configured' => $aiEnvConfigured,
        'last_updated_label' => $this->formatDateTimeIndo($lastUpdate ? (string) $lastUpdate : null),
        'last_editor' => $lastEditor,
        'today_indo_label' => $this->formatIndoDateLong(Carbon::today()),
        'logo_url' => is_file(public_path('images/logo-uinsu.png')) ? asset('images/logo-uinsu.png') : null,
      ],
    ];
  }

  /**
   * Menyimpan perubahan Pengaturan Sistem dan mencatat daftar kolom yang berubah ke audit_logs.
   *
   * @param  array<string, mixed>  $data
   * @return array<int, string>
   */
  public function updateSettings(array $data, SuperAdmin $actor): array
  {
    $definitions = SystemSetting::defaultDefinitions();
    $beforeMap = SystemSetting::allMap();
    $changedLabels = [];

    DB::transaction(function () use ($data, $definitions, $beforeMap, &$changedLabels): void {
      foreach ($definitions as $key => $meta) {
        if (!array_key_exists($key, $data)) {
          continue;
        }

        $newValue = $key === 'ai_assistant_enabled'
          ? (!empty($data[$key]) ? '1' : '0')
          : trim((string) ($data[$key] ?? ''));

        $oldValue = (string) ($beforeMap[$key] ?? '');

        SystemSetting::setValue($key, $newValue, $meta['group'], $meta['label']);

        if ($oldValue !== $newValue) {
          $changedLabels[] = $meta['label'];
        }
      }
    });

    SystemSetting::clearCache();

    if ($changedLabels !== []) {
      $summaryText = implode(', ', array_slice($changedLabels, 0, 4))
        . (count($changedLabels) > 4 ? ' (+' . (count($changedLabels) - 4) . ' lainnya)' : '');

      $this->audit->record($actor, 'settings.update', 'system_settings', null, [
        'changed_count' => count($changedLabels),
        'changed_fields' => $changedLabels,
        'ai_assistant_enabled' => !empty($data['ai_assistant_enabled']),
        'note' => 'Memperbarui pengaturan sistem: ' . $summaryText,
      ]);
    }

    return $changedLabels;
  }

  /**
   * Mengembalikan seluruh pengaturan ke nilai standar bawaan SILAPMA UINSU.
   */
  public function resetDefaultSettings(SuperAdmin $actor): void
  {
    $definitions = SystemSetting::defaultDefinitions();

    DB::transaction(function () use ($definitions): void {
      foreach ($definitions as $key => $meta) {
        SystemSetting::setValue($key, $meta['value'], $meta['group'], $meta['label']);
      }
    });

    SystemSetting::clearCache();

    $this->audit->record($actor, 'settings.reset', 'system_settings', null, [
      'note' => 'Mengembalikan seluruh Pengaturan Sistem ke standar bawaan institusi',
    ]);
  }

    // =========================================================================
    // BAGIAN 2: LOG AKTIVITAS SISTEM (audit_logs)
    // =========================================================================

  /**
   * Memetakan preset periode atau rentang kustom menjadi rentang tanggal.
   *
   * @return array{preset: string, start_date: string|null, end_date: string|null, label: string}
   */
  public function resolvePeriod(?string $preset = 'all', ?string $startDate = null, ?string $endDate = null): array
  {
    $clean = in_array($preset, ['all', 'today', '7d', '30d', 'this_month', 'custom'], true)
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
      'today' => [
        'preset' => 'today',
        'start_date' => $today->format('Y-m-d'),
        'end_date' => $today->format('Y-m-d'),
        'label' => 'Hari Ini',
      ],
      '7d' => [
        'preset' => '7d',
        'start_date' => $today->copy()->subDays(6)->format('Y-m-d'),
        'end_date' => $today->format('Y-m-d'),
        'label' => '7 Hari Terakhir',
      ],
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
      default => [
        'preset' => 'all',
        'start_date' => null,
        'end_date' => null,
        'label' => 'Semua Periode',
      ],
    };
  }

  /**
   * Menyusun payload Log Aktivitas lintas modul dari tabel audit_logs.
   *
   * @param  array{preset?: string|null, start_date?: string|null, end_date?: string|null, actor_type?: string|null, module?: string|null}  $filters
   * @return array<string, mixed>
   */
  public function buildAuditPayload(array $filters = []): array
  {
    $period = $this->resolvePeriod(
      $filters['preset'] ?? 'all',
      $filters['start_date'] ?? null,
      $filters['end_date'] ?? null
    );

    $actorFilter = in_array($filters['actor_type'] ?? '', ['super_admin', 'petugas', 'mahasiswa', 'system'], true)
      ? (string) $filters['actor_type']
      : null;

    $moduleFilter = in_array($filters['module'] ?? '', ['auth', 'pengaduan', 'master_data', 'knowledge_faq', 'system'], true)
      ? (string) $filters['module']
      : null;

    if (!Schema::hasTable('audit_logs')) {
      return [
        'period' => $period,
        'filters' => ['actor_type' => $actorFilter, 'module' => $moduleFilter],
        'kpis' => ['total' => 0, 'today' => 0, 'super_admin' => 0, 'data_changes' => 0],
        'truncated' => false,
        'rows' => [],
      ];
    }

    // Lookup aktor sebagai fallback bila metadata belum menyertakan actor_name
    $saLookup = [];
    if (Schema::hasTable('super_admins')) {
      foreach (DB::table('super_admins')->select(['id_super_admin', 'nama_super_admin', 'unit_level'])->get() as $sa) {
        $saLookup[(int) $sa->id_super_admin] = [
          'nama' => (string) $sa->nama_super_admin,
          'unit' => $sa->unit_level === 'rektorat' ? 'Pihak Rektorat' : 'Pihak Prodi',
        ];
      }
    }

    $petugasLookup = [];
    if (Schema::hasTable('petugas')) {
      foreach (DB::table('petugas')->select(['id_petugas', 'nama_petugas'])->get() as $p) {
        $petugasLookup[(int) $p->id_petugas] = (string) $p->nama_petugas;
      }
    }

    $baseQuery = DB::table('audit_logs');
    if ($period['start_date'] !== null) {
      $baseQuery->whereDate('created_at', '>=', $period['start_date']);
    }
    if ($period['end_date'] !== null) {
      $baseQuery->whereDate('created_at', '<=', $period['end_date']);
    }

    // KPI berbasis periode terpilih
    $totalInPeriod = (clone $baseQuery)->count();
    $todayCount = DB::table('audit_logs')->whereDate('created_at', Carbon::today()->format('Y-m-d'))->count();
    $saCount = (clone $baseQuery)->where('actor_type', 'super_admin')->count();
    $dataChangesCount = (clone $baseQuery)
      ->where(function ($q): void {
        $q->where('action', 'NOT LIKE', '%.login')
          ->where('action', 'NOT LIKE', '%.logout');
      })
      ->count();

    // Terapkan filter aktor pada query utama
    $rowsQuery = clone $baseQuery;
    if ($actorFilter !== null) {
      if ($actorFilter === 'system') {
        $rowsQuery->whereNotIn('actor_type', ['super_admin', 'petugas', 'mahasiswa']);
      } else {
        $rowsQuery->where('actor_type', $actorFilter);
      }
    }

    $rawLogs = $rowsQuery
      ->orderByDesc('created_at')
      ->orderByDesc('id')
      ->limit(self::MAX_AUDIT_ROWS + 1)
      ->get();

    $truncated = $rawLogs->count() > self::MAX_AUDIT_ROWS;
    if ($truncated) {
      $rawLogs = $rawLogs->slice(0, self::MAX_AUDIT_ROWS)->values();
    }

    $rows = [];
    foreach ($rawLogs as $log) {
      $action = (string) ($log->action ?? '');
      $moduleInfo = $this->classifyActionModule($action);

      if ($moduleFilter !== null && $moduleInfo['key'] !== $moduleFilter) {
        continue;
      }

      $meta = [];
      if (is_string($log->metadata) && trim($log->metadata) !== '') {
        $decoded = json_decode($log->metadata, true);
        if (is_array($decoded)) {
          $meta = $decoded;
        }
      }

      $actorType = strtolower(trim((string) ($log->actor_type ?? 'system')));
      $actorId = (int) ($log->actor_id ?? 0);

      [$actorName, $actorRoleLabel, $actorBadge] = $this->resolveActorDisplay(
        $actorType,
        $actorId,
        $meta,
        $saLookup,
        $petugasLookup
      );

      $actionMeta = $this->describeAction($action);
      $note = $this->extractSummaryNote($meta, $log->auditable_type, $log->auditable_id);
      $ipAddress = (string) ($meta['ip'] ?? '–');

      // Siapkan rincian metadata bersih untuk Modal Detail (tanpa field redundan/PII mahasiswa)
      $detailPairs = $this->buildReadableMetadataPairs($meta, $actorType);

      $createdRaw = $log->created_at ? (string) $log->created_at : null;
      [$dateLabel, $timeLabel, $relativeLabel] = $this->formatAuditTimestamps($createdRaw);

      $rows[] = [
        'id' => (int) $log->id,
        'action' => $action,
        'action_label' => $actionMeta['label'],
        'action_tone' => $actionMeta['tone'],
        'module_key' => $moduleInfo['key'],
        'module_label' => $moduleInfo['label'],
        'actor_type' => $actorType,
        'actor_name' => $actorName,
        'actor_role_label' => $actorRoleLabel,
        'actor_badge' => $actorBadge,
        'auditable_label' => $this->formatAuditableTarget($log->auditable_type, $log->auditable_id),
        'note' => $note,
        'ip' => $ipAddress,
        'date_label' => $dateLabel,
        'time_label' => $timeLabel,
        'relative_label' => $relativeLabel,
        'detail_pairs' => $detailPairs,
      ];
    }

    return [
      'period' => $period,
      'filters' => [
        'actor_type' => $actorFilter,
        'module' => $moduleFilter,
      ],
      'kpis' => [
        'total' => $totalInPeriod,
        'today' => $todayCount,
        'super_admin' => $saCount,
        'data_changes' => $dataChangesCount,
      ],
      'truncated' => $truncated,
      'rows' => $rows,
    ];
  }

    // =========================================================================
    // HELPER KLASIFIKASI & FORMAT AUDIT
    // =========================================================================

  /**
   * @return array{key: string, label: string}
   */
  private function classifyActionModule(string $action): array
  {
    $low = strtolower($action);

    if (str_contains($low, 'login') || str_contains($low, 'logout') || str_contains($low, 'password')) {
      return ['key' => 'auth', 'label' => 'Akses & Keamanan'];
    }
    if (str_contains($low, 'pengaduan') || str_contains($low, 'tanggapan') || str_contains($low, 'complaint')) {
      return ['key' => 'pengaduan', 'label' => 'Pengaduan'];
    }
    if (str_starts_with($low, 'kategori.') || str_starts_with($low, 'petugas.') || str_starts_with($low, 'mahasiswa.')) {
      return ['key' => 'master_data', 'label' => 'Master Data'];
    }
    if (str_starts_with($low, 'knowledge.') || str_starts_with($low, 'faq.')) {
      return ['key' => 'knowledge_faq', 'label' => 'Pengetahuan & FAQ'];
    }

    return ['key' => 'system', 'label' => 'Sistem'];
  }

  /**
   * @return array{label: string, tone: string}
   */
  private function describeAction(string $action): array
  {
    $map = [
      'super_admin.login' => ['label' => 'Masuk Portal Super Admin', 'tone' => 'info'],
      'super_admin.logout' => ['label' => 'Keluar Portal Super Admin', 'tone' => 'neutral'],
      'pengaduan.reroute' => ['label' => 'Alih Bidang Pengaduan', 'tone' => 'gold'],
      'kategori.create' => ['label' => 'Tambah Bidang Pengaduan', 'tone' => 'success'],
      'kategori.update' => ['label' => 'Perbarui Bidang Pengaduan', 'tone' => 'info'],
      'kategori.toggle' => ['label' => 'Ubah Status Bidang', 'tone' => 'warning'],
      'kategori.delete' => ['label' => 'Arsipkan Bidang Pengaduan', 'tone' => 'danger'],
      'kategori.restore' => ['label' => 'Pulihkan Bidang Arsip', 'tone' => 'success'],
      'petugas.create' => ['label' => 'Tambah Akun Petugas', 'tone' => 'success'],
      'petugas.update' => ['label' => 'Perbarui Profil Petugas', 'tone' => 'info'],
      'petugas.mutate' => ['label' => 'Mutasi Bidang Petugas', 'tone' => 'gold'],
      'petugas.toggle' => ['label' => 'Ubah Status Akun Petugas', 'tone' => 'warning'],
      'petugas.reset_password' => ['label' => 'Reset Sandi Petugas', 'tone' => 'gold'],
      'petugas.delete' => ['label' => 'Arsipkan Akun Petugas', 'tone' => 'danger'],
      'petugas.restore' => ['label' => 'Pulihkan Akun Petugas', 'tone' => 'success'],
      'petugas.import' => ['label' => 'Impor Massal Akun Petugas', 'tone' => 'success'],
      'mahasiswa.create' => ['label' => 'Tambah Akun Mahasiswa', 'tone' => 'success'],
      'mahasiswa.update' => ['label' => 'Perbarui Data Mahasiswa', 'tone' => 'info'],
      'mahasiswa.toggle' => ['label' => 'Ubah Status Akses Mahasiswa', 'tone' => 'warning'],
      'mahasiswa.reset_password' => ['label' => 'Reset Sandi Mahasiswa', 'tone' => 'gold'],
      'mahasiswa.delete' => ['label' => 'Arsipkan Akun Mahasiswa', 'tone' => 'danger'],
      'mahasiswa.restore' => ['label' => 'Pulihkan Akun Mahasiswa', 'tone' => 'success'],
      'mahasiswa.import' => ['label' => 'Impor Massal Akun Mahasiswa', 'tone' => 'success'],
      'knowledge.create' => ['label' => 'Tambah Pedoman AI', 'tone' => 'success'],
      'knowledge.update' => ['label' => 'Perbarui Pedoman AI', 'tone' => 'info'],
      'knowledge.toggle' => ['label' => 'Ubah Status Pedoman AI', 'tone' => 'warning'],
      'knowledge.lock' => ['label' => 'Kunci Aturan Baku AI', 'tone' => 'gold'],
      'knowledge.unlock' => ['label' => 'Buka Kunci Pedoman AI', 'tone' => 'warning'],
      'knowledge.delete' => ['label' => 'Hapus Pedoman AI', 'tone' => 'danger'],
      'knowledge.import' => ['label' => 'Impor Dokumen Pedoman AI', 'tone' => 'success'],
      'faq.create' => ['label' => 'Tambah FAQ Umum', 'tone' => 'success'],
      'faq.update' => ['label' => 'Perbarui FAQ Umum', 'tone' => 'info'],
      'faq.toggle' => ['label' => 'Ubah Status FAQ', 'tone' => 'warning'],
      'faq.reorder' => ['label' => 'Ubah Urutan Tampil FAQ', 'tone' => 'neutral'],
      'faq.delete' => ['label' => 'Hapus Item FAQ', 'tone' => 'danger'],
      'settings.update' => ['label' => 'Perbarui Pengaturan Sistem', 'tone' => 'gold'],
      'settings.reset' => ['label' => 'Reset Pengaturan Sistem', 'tone' => 'warning'],
    ];

    if (isset($map[$action])) {
      return $map[$action];
    }

    $low = strtolower($action);
    $tone = match (true) {
      str_contains($low, 'delete') || str_contains($low, 'destroy') => 'danger',
      str_contains($low, 'create') || str_contains($low, 'store') || str_contains($low, 'import') => 'success',
      str_contains($low, 'lock') || str_contains($low, 'reroute') || str_contains($low, 'setting') => 'gold',
      str_contains($low, 'toggle') || str_contains($low, 'warning') => 'warning',
      default => 'info',
    };

    return [
      'label' => ucwords(str_replace(['.', '_', '-'], ' ', $action ?: 'Aktivitas Sistem')),
      'tone' => $tone,
    ];
  }

  /**
   * @param  array<string, mixed>  $meta
   * @param  array<int, array{nama: string, unit: string}>  $saLookup
   * @param  array<int, string>  $petugasLookup
   * @return array{0: string, 1: string, 2: string}
   */
  private function resolveActorDisplay(
    string $actorType,
    int $actorId,
    array $meta,
    array $saLookup,
    array $petugasLookup
  ): array {
    if ($actorType === 'super_admin') {
      $sa = $saLookup[$actorId] ?? null;
      $name = (string) ($meta['actor_name'] ?? $sa['nama'] ?? ('Super Admin #' . $actorId));
      $unitLevel = (string) ($meta['unit_level'] ?? '');
      $unitLabel = match ($unitLevel) {
        'rektorat' => 'Pihak Rektorat',
        'prodi' => 'Pihak Prodi',
        default => $sa['unit'] ?? 'Super Admin',
      };

      return [$name, $unitLabel, 'super_admin'];
    }

    if ($actorType === 'petugas') {
      $name = (string) ($meta['actor_name'] ?? $petugasLookup[$actorId] ?? ('Petugas #' . $actorId));

      return [$name, 'Petugas Bidang', 'petugas'];
    }

    if ($actorType === 'mahasiswa') {
      // Tetap jaga anonimitas pelapor mahasiswa di seluruh portal Super Admin
      return ['Mahasiswa (Anonim)', 'Portal Mahasiswa', 'mahasiswa'];
    }

    return ['Sistem SILAPMA', 'Otomatis Sistem', 'system'];
  }

  /**
   * @param  array<string, mixed>  $meta
   */
  private function extractSummaryNote(array $meta, mixed $auditableType, mixed $auditableId): string
  {
    foreach (['note', 'summary', 'message', 'unit_name'] as $k) {
      if (!empty($meta[$k]) && is_string($meta[$k])) {
        return trim($meta[$k]);
      }
    }

    $target = $this->formatAuditableTarget($auditableType, $auditableId);

    return $target !== '–' ? ('Objek terkait: ' . $target) : 'Aktivitas terekam oleh sistem.';
  }

  private function formatAuditableTarget(mixed $type, mixed $id): string
  {
    $cleanType = trim((string) ($type ?? ''));
    if ($cleanType === '') {
      return '–';
    }

    $short = class_basename($cleanType);
    $nice = match (strtolower($short)) {
      'superadmin', 'super_admins' => 'Akun Super Admin',
      'pengaduan' => 'Pengaduan',
      'kategori_pengaduan' => 'Bidang Pengaduan',
      'petugas' => 'Akun Petugas',
      'mahasiswa' => 'Akun Mahasiswa',
      'ai_knowledge_bases' => 'Pedoman AI',
      'faq' => 'FAQ Umum',
      'system_settings' => 'Pengaturan Sistem',
      default => ucwords(str_replace('_', ' ', $short)),
    };

    $intId = (int) ($id ?? 0);

    return $intId > 0 ? "{$nice} #{$intId}" : $nice;
  }

  /**
   * @param  array<string, mixed>  $meta
   * @return array<int, array{label: string, value: string}>
   */
  private function buildReadableMetadataPairs(array $meta, string $actorType): array
  {
    $ignore = ['actor_name', 'unit_level', 'ip'];
    if ($actorType === 'mahasiswa') {
      $ignore = array_merge($ignore, ['nim', 'nama_mhs', 'email', 'no_hp']);
    }

    $labelMap = [
      'note' => 'Catatan Aktivitas',
      'unit_name' => 'Unit Kerja',
      'kode_pengaduan' => 'Kode Pengaduan',
      'kode_butir' => 'Kode Butir AI',
      'from_kategori_name' => 'Dari Bidang',
      'to_kategori_name' => 'Ke Bidang',
      'inserted' => 'Jumlah Ditambahkan',
      'skipped' => 'Jumlah Dilewati',
      'password_mode' => 'Mode Sandi Awal',
      'changed_count' => 'Jumlah Kolom Diubah',
      'changed_fields' => 'Kolom Diperbarui',
      'ai_assistant_enabled' => 'Status Asisten AI',
      'direction' => 'Arah Urutan',
      'new_position' => 'Posisi Baru',
    ];

    $pairs = [];
    foreach ($meta as $k => $v) {
      if (in_array((string) $k, $ignore, true) || $v === null || $v === '') {
        continue;
      }

      $label = $labelMap[$k] ?? ucwords(str_replace(['_', '.'], ' ', (string) $k));

      if (is_bool($v)) {
        $valStr = $v ? 'Aktif / Ya' : 'Nonaktif / Tidak';
      } elseif (is_array($v)) {
        $valStr = implode(', ', array_map(static fn($x): string => is_scalar($x) ? (string) $x : json_encode($x), $v));
      } else {
        $valStr = (string) $v;
      }

      if (trim($valStr) !== '') {
        $pairs[] = ['label' => $label, 'value' => $valStr];
      }
    }

    return $pairs;
  }

  /**
   * @return array{0: string, 1: string, 2: string}
   */
  private function formatAuditTimestamps(?string $raw): array
  {
    if (empty($raw)) {
      return ['–', '–', '–'];
    }

    try {
      $dt = Carbon::parse($raw);
      $dateLabel = $this->formatIndoDateShort($dt);
      $timeLabel = $dt->format('H:i:s') . ' WIB';
      $diffMinutes = (int) $dt->diffInMinutes(Carbon::now());

      if ($diffMinutes < 1) {
        $rel = 'Baru saja';
      } elseif ($diffMinutes < 60) {
        $rel = $diffMinutes . ' menit lalu';
      } elseif ($diffMinutes < 1440) {
        $rel = (int) floor($diffMinutes / 60) . ' jam lalu';
      } else {
        $rel = (int) floor($diffMinutes / 1440) . ' hari lalu';
      }

      return [$dateLabel, $timeLabel, $rel];
    } catch (Throwable) {
      return [(string) $raw, '–', '–'];
    }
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

  private function formatIndoDateLong(Carbon $dt): string
  {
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

    return $dt->format('d') . ' ' . ($months[$dt->month] ?? $dt->format('F')) . ' ' . $dt->format('Y');
  }

  private function formatDateTimeIndo(?string $raw): string
  {
    if (empty($raw)) {
      return 'Belum pernah diubah';
    }
    try {
      $dt = Carbon::parse($raw);

      return $this->formatIndoDateShort($dt) . ', ' . $dt->format('H:i') . ' WIB';
    } catch (Throwable) {
      return (string) $raw;
    }
  }
}
