<?php

namespace App\Services;

use App\Models\SuperAdmin;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class SuperAdminComplaintService
{
  private const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

  public function __construct(
    private readonly SuperAdminAuditService $audit
  ) {}

  /**
   * Memetakan preset periode atau rentang kustom menjadi rentang tanggal valid.
   *
   * @return array{preset: string, start_date: string|null, end_date: string|null, label: string}
   */
  public function resolvePeriod(?string $preset = 'all', ?string $startDate = null, ?string $endDate = null): array
  {
    $cleanPreset = in_array($preset, ['all', '30d', 'this_month', '6m', 'this_year', 'custom'], true)
      ? $preset
      : 'all';

    $today = Carbon::today();

    if ($cleanPreset === 'custom') {
      $parsedStart = $this->safeParseDate($startDate);
      $parsedEnd = $this->safeParseDate($endDate);

      if ($parsedStart !== null && $parsedEnd !== null && $parsedStart->gt($parsedEnd)) {
        [$parsedStart, $parsedEnd] = [$parsedEnd, $parsedStart];
      }

      if ($parsedStart === null && $parsedEnd === null) {
        return [
          'preset' => 'all',
          'start_date' => null,
          'end_date' => null,
          'label' => 'Semua Periode',
        ];
      }

      $label = match (true) {
        $parsedStart !== null && $parsedEnd !== null => $this->formatIndoDate($parsedStart) . ' – ' . $this->formatIndoDate($parsedEnd),
        $parsedStart !== null => 'Mulai ' . $this->formatIndoDate($parsedStart),
        default => 'Hingga ' . $this->formatIndoDate($parsedEnd),
      };

      return [
        'preset' => 'custom',
        'start_date' => $parsedStart?->format('Y-m-d'),
        'end_date' => $parsedEnd?->format('Y-m-d'),
        'label' => $label,
      ];
    }

    return match ($cleanPreset) {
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

  /**
   * Daftar bidang layanan untuk filter & pilihan tujuan alih bidang.
   *
   * @return array<int, array{id: int, nama: string, deskripsi: string, is_active: bool}>
   */
  public function getCategories(): array
  {
    $query = DB::table('kategori_pengaduan')->orderBy('nama_kategori');
    if (Schema::hasColumn('kategori_pengaduan', 'deleted_at')) {
      $query->whereNull('deleted_at');
    }

    return $query->get()->map(static fn(object $cat): array => [
      'id' => (int) $cat->id_kategori,
      'nama' => (string) $cat->nama_kategori,
      'deskripsi' => (string) ($cat->deskripsi_kategori ?? ''),
      'is_active' => property_exists($cat, 'is_active') ? (bool) $cat->is_active : true,
    ])->values()->all();
  }

  /**
   * Menyusun payload Pantauan Pengaduan Lintas Bidang (100% Anonim & Read-Only).
   *
   * @param  array{preset?: string|null, start_date?: string|null, end_date?: string|null, kategori_id?: int|null, status?: string|null}  $filters
   * @return array<string, mixed>
   */
  public function buildMonitoringPayload(array $filters = []): array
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
    $categoryNameMap = [];
    foreach ($categories as $cat) {
      $categoryNameMap[$cat['id']] = $cat['nama'];
    }

    $hasRerouteCols = Schema::hasColumn('pengaduan', 'rerouted_at');

    $selectCols = [
      'id_pengaduan',
      'id_mhs',
      'id_kategori',
      'judul_pengaduan',
      'isi_pengaduan',
      'file_bukti',
      'status_pengaduan',
      'tanggal_pengaduan',
    ];
    if ($hasRerouteCols) {
      $selectCols[] = 'rerouted_at';
      $selectCols[] = 'rerouted_by';
      $selectCols[] = 'reroute_note';
    }

    // Ambil dataset sesuai periode + bidang (tanpa memotong status dulu agar 4 KPI selalu konsisten)
    $baseQuery = DB::table('pengaduan')->select($selectCols);
    if ($period['start_date'] !== null) {
      $baseQuery->whereDate('tanggal_pengaduan', '>=', $period['start_date']);
    }
    if ($period['end_date'] !== null) {
      $baseQuery->whereDate('tanggal_pengaduan', '<=', $period['end_date']);
    }
    if ($kategoriId !== null) {
      $baseQuery->where('id_kategori', $kategoriId);
    }

    $allItems = $baseQuery
      ->orderByDesc('tanggal_pengaduan')
      ->orderByDesc('id_pengaduan')
      ->get();

    // Hitung 4 KPI utama (berdasarkan periode & bidang terpilih)
    $total = 0;
    $selesai = 0;
    $pending = 0;
    $diproses = 0;
    $tidakValid = 0;
    $withEvidence = 0;

    foreach ($allItems as $item) {
      $total++;
      $st = strtolower(trim((string) $item->status_pengaduan));
      if (trim((string) ($item->file_bukti ?? '')) !== '') {
        $withEvidence++;
      }

      if ($st === 'selesai') {
        $selesai++;
      } elseif ($st === 'diproses') {
        $diproses++;
      } elseif ($st === 'pending') {
        $pending++;
      } else {
        $tidakValid++;
      }
    }

    $validTotal = max(0, $total - $tidakValid);
    $belumSelesai = $pending + $diproses;
    $completionRate = $validTotal > 0 ? round(($selesai / $validTotal) * 100, 1) : 0.0;
    $withEvidencePct = $total > 0 ? round(($withEvidence / $total) * 100, 1) : 0.0;

    // Saring baris berdasarkan status (jika filter status dipilih)
    $filteredItems = $statusFilter !== null
      ? $allItems->filter(static fn(object $it): bool => strtolower(trim((string) $it->status_pengaduan)) === $statusFilter)->values()
      : $allItems;

    $pengaduanIds = $filteredItems->pluck('id_pengaduan')->map(static fn($id): int => (int) $id)->all();
    $mhsIds = $filteredItems->pluck('id_mhs')->filter()->unique()->map(static fn($id): int => (int) $id)->values()->all();
    $rerouterIds = $hasRerouteCols
      ? $filteredItems->pluck('rerouted_by')->filter()->unique()->map(static fn($id): int => (int) $id)->values()->all()
      : [];

    // Lookup mahasiswa hanya untuk penyensoran PII otomatis
    $studentLookup = [];
    if ($mhsIds !== []) {
      $students = DB::table('mahasiswa')
        ->whereIn('id_mhs', $mhsIds)
        ->select(['id_mhs', 'nim', 'nama_mhs', 'email', 'no_hp'])
        ->get();

      foreach ($students as $st) {
        $studentLookup[(int) $st->id_mhs] = $st;
      }
    }

    // Lookup tanggapan resmi terbaru per pengaduan beserta nama petugas
    $responseLookup = [];
    if ($pengaduanIds !== []) {
      $respQuery = DB::table('tanggapan')
        ->leftJoin('petugas', 'petugas.id_petugas', '=', 'tanggapan.id_petugas')
        ->whereIn('tanggapan.id_pengaduan', $pengaduanIds)
        ->select([
          'tanggapan.id_pengaduan',
          'tanggapan.tanggapan',
          'tanggapan.tanggal_tanggapan',
          'petugas.nama_petugas',
          'petugas.jabatan',
        ])
        ->orderByDesc('tanggapan.tanggal_tanggapan');

      if (Schema::hasColumn('tanggapan', 'id_tanggapan')) {
        $respQuery->orderByDesc('tanggapan.id_tanggapan');
      }

      foreach ($respQuery->get() as $resp) {
        $pid = (int) $resp->id_pengaduan;
        if (!isset($responseLookup[$pid])) {
          $responseLookup[$pid] = $resp;
        }
      }
    }

    // Lookup nama Super Admin yang pernah melakukan alih bidang
    $rerouterLookup = [];
    if ($rerouterIds !== [] && Schema::hasTable('super_admins')) {
      $admins = DB::table('super_admins')
        ->whereIn('id_super_admin', $rerouterIds)
        ->select(['id_super_admin', 'nama_super_admin', 'unit_level'])
        ->get();

      foreach ($admins as $adm) {
        $rerouterLookup[(int) $adm->id_super_admin] = [
          'nama' => (string) $adm->nama_super_admin,
          'unit' => $adm->unit_level === 'rektorat' ? 'Rektorat' : 'Prodi',
        ];
      }
    }

    $today = Carbon::today();
    $rows = [];

    foreach ($filteredItems as $item) {
      $idPengaduan = (int) $item->id_pengaduan;
      $catId = (int) $item->id_kategori;
      $status = strtolower(trim((string) $item->status_pengaduan));
      $student = $studentLookup[(int) ($item->id_mhs ?? 0)] ?? null;
      $resp = $responseLookup[$idPengaduan] ?? null;

      $submittedDate = $this->safeParseDate((string) ($item->tanggal_pengaduan ?? ''));
      $responseDate = $resp ? $this->safeParseDate((string) ($resp->tanggal_tanggapan ?? '')) : null;

      $durasiHari = null;
      $durasiLabel = '–';

      if ($submittedDate !== null && $responseDate !== null && in_array($status, ['selesai', 'tidak_valid'], true)) {
        $days = max(0, (int) $submittedDate->diffInDays($responseDate, false));
        $durasiHari = $days;
        $durasiLabel = $days === 0 ? 'Hari yang sama' : "{$days} hari";
      } elseif ($submittedDate !== null && in_array($status, ['pending', 'diproses'], true)) {
        $waitDays = max(0, (int) $submittedDate->diffInDays($today, false));
        $durasiHari = $waitDays;
        $durasiLabel = $waitDays === 0 ? 'Hari ini' : "Menunggu {$waitDays} hari";
      }

      $judulClean = $this->anonymizeText((string) $item->judul_pengaduan, $student);
      $isiClean = $this->anonymizeText((string) $item->isi_pengaduan, $student);
      $tanggapanClean = $resp
        ? $this->anonymizeText((string) $resp->tanggapan, $student)
        : null;

      $evidenceMeta = $this->resolveEvidenceMetadata($item->file_bukti, $idPengaduan);

      $reroutedAtLabel = null;
      $reroutedByName = null;
      $rerouteNote = null;
      if ($hasRerouteCols && !empty($item->rerouted_at)) {
        try {
          $dt = Carbon::parse((string) $item->rerouted_at);
          $reroutedAtLabel = $this->formatIndoDate($dt) . ', ' . $dt->format('H:i');
        } catch (\Throwable) {
          $reroutedAtLabel = (string) $item->rerouted_at;
        }
        $actor = $rerouterLookup[(int) ($item->rerouted_by ?? 0)] ?? null;
        $reroutedByName = $actor ? ($actor['nama'] . ' (' . $actor['unit'] . ')') : 'Super Admin';
        $rerouteNote = trim((string) ($item->reroute_note ?? '')) ?: null;
      }

      $rows[] = [
        'id_pengaduan' => $idPengaduan,
        'kode_pengaduan' => sprintf('PGD-%04d', $idPengaduan),
        'id_kategori' => $catId,
        'bidang_nama' => $categoryNameMap[$catId] ?? ('Bidang #' . $catId),
        'tanggal_pengaduan' => (string) $item->tanggal_pengaduan,
        'tanggal_label' => $submittedDate ? $this->formatIndoDate($submittedDate) : '–',
        'judul' => $judulClean,
        'isi_ringkas' => $this->truncateClean($isiClean, 160),
        'isi_lengkap' => $isiClean,
        'status' => $status,
        'status_label' => $this->statusLabel($status),
        'can_reroute' => in_array($status, ['pending', 'diproses'], true),
        'durasi_hari' => $durasiHari,
        'durasi_label' => $durasiLabel,
        'petugas_penanggap' => $resp ? trim((string) ($resp->nama_petugas ?? '')) : null,
        'petugas_jabatan' => $resp ? trim((string) ($resp->jabatan ?? '')) : null,
        'tanggal_tanggapan_label' => $responseDate ? $this->formatIndoDate($responseDate) : 'Belum ditanggapi',
        'tanggapan' => $tanggapanClean,
        'is_rerouted' => $reroutedAtLabel !== null,
        'rerouted_at_label' => $reroutedAtLabel,
        'rerouted_by_label' => $reroutedByName,
        'reroute_note' => $rerouteNote,
        ...$evidenceMeta,
      ];
    }

    return [
      'period' => $period,
      'filters' => [
        'kategori_id' => $kategoriId,
        'status' => $statusFilter,
      ],
      'categories' => $categories,
      'kpis' => [
        'total' => $total,
        'valid' => $validTotal,
        'tidak_valid' => $tidakValid,
        'selesai' => $selesai,
        'completion_rate' => $completionRate,
        'with_evidence' => $withEvidence,
        'with_evidence_pct' => $withEvidencePct,
        'belum_selesai' => $belumSelesai,
        'pending' => $pending,
        'diproses' => $diproses,
      ],
      'rows' => $rows,
    ];
  }

  /**
   * Memindahkan pengaduan aktif ke bidang lain + mencatat jejak audit.
   *
   * @return array{kode_pengaduan: string, from_name: string, to_name: string}
   */
  public function rerouteComplaint(
    int $idPengaduan,
    int $targetKategoriId,
    string $reason,
    SuperAdmin $actor
  ): array {
    $complaint = DB::table('pengaduan')->where('id_pengaduan', $idPengaduan)->first();
    if (!$complaint) {
      throw new RuntimeException('Data pengaduan tidak ditemukan.');
    }

    $status = strtolower(trim((string) $complaint->status_pengaduan));
    if (!in_array($status, ['pending', 'diproses'], true)) {
      throw new RuntimeException('Pengaduan yang sudah berstatus Selesai atau Tidak Valid tidak dapat dialihkan bidangnya.');
    }

    $currentKategoriId = (int) $complaint->id_kategori;
    if ($currentKategoriId === $targetKategoriId) {
      throw new RuntimeException('Bidang tujuan harus berbeda dengan bidang pengaduan saat ini.');
    }

    $targetQuery = DB::table('kategori_pengaduan')->where('id_kategori', $targetKategoriId);
    if (Schema::hasColumn('kategori_pengaduan', 'deleted_at')) {
      $targetQuery->whereNull('deleted_at');
    }
    $targetCategory = $targetQuery->first();

    if (!$targetCategory) {
      throw new RuntimeException('Bidang tujuan tidak ditemukan.');
    }

    if (property_exists($targetCategory, 'is_active') && !$targetCategory->is_active) {
      throw new RuntimeException('Bidang tujuan sedang nonaktif dan tidak dapat menerima pengaduan.');
    }

    $fromCategory = DB::table('kategori_pengaduan')->where('id_kategori', $currentKategoriId)->first();
    $fromName = (string) ($fromCategory->nama_kategori ?? ('Bidang #' . $currentKategoriId));
    $toName = (string) $targetCategory->nama_kategori;
    $cleanReason = trim($reason);

    $updatePayload = [
      'id_kategori' => $targetKategoriId,
    ];

    if (Schema::hasColumn('pengaduan', 'rerouted_at')) {
      $updatePayload['rerouted_at'] = now();
      $updatePayload['rerouted_by'] = (int) $actor->id_super_admin;
      $updatePayload['reroute_note'] = mb_substr($cleanReason, 0, 255);
    }

    DB::table('pengaduan')
      ->where('id_pengaduan', $idPengaduan)
      ->update($updatePayload);

    $kode = sprintf('PGD-%04d', $idPengaduan);

    $this->audit->record(
      $actor,
      'pengaduan.reroute',
      'pengaduan',
      $idPengaduan,
      [
        'kode_pengaduan' => $kode,
        'from_kategori_id' => $currentKategoriId,
        'from_kategori_name' => $fromName,
        'to_kategori_id' => $targetKategoriId,
        'to_kategori_name' => $toName,
        'note' => "{$kode}: {$fromName} -> {$toName} ({$cleanReason})",
      ]
    );

    return [
      'kode_pengaduan' => $kode,
      'from_name' => $fromName,
      'to_name' => $toName,
    ];
  }

  /**
   * @return array{
   *     has_evidence: bool,
   *     evidence_exists: bool,
   *     evidence_label: string,
   *     evidence_name: string|null,
   *     evidence_ext: string|null,
   *     evidence_size_label: string|null,
   *     evidence_is_image: bool,
   *     evidence_is_pdf: bool,
   *     evidence_preview_url: string|null,
   *     evidence_download_url: string|null
   * }
   */
  private function resolveEvidenceMetadata(?string $relativePath, int $idPengaduan): array
  {
    $cleanPath = trim((string) $relativePath);
    if ($cleanPath === '') {
      return [
        'has_evidence' => false,
        'evidence_exists' => false,
        'evidence_label' => 'Tanpa Lampiran',
        'evidence_name' => null,
        'evidence_ext' => null,
        'evidence_size_label' => null,
        'evidence_is_image' => false,
        'evidence_is_pdf' => false,
        'evidence_preview_url' => null,
        'evidence_download_url' => null,
      ];
    }

    $filename = basename($cleanPath);
    $extLower = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    $isImage = in_array($extLower, self::IMAGE_EXTENSIONS, true);
    $isPdf = $extLower === 'pdf';

    $disk = Storage::disk('local');
    $exists = $disk->exists($cleanPath);
    $sizeLabel = null;

    if ($exists) {
      $bytes = @filesize($disk->path($cleanPath));
      if ($bytes !== false) {
        $sizeLabel = $this->formatBytes((int) $bytes);
      }
    }

    return [
      'has_evidence' => true,
      'evidence_exists' => $exists,
      'evidence_label' => $isPdf ? 'Lampiran PDF' : ($isImage ? 'Lampiran Gambar' : 'Ada Lampiran'),
      'evidence_name' => $filename,
      'evidence_ext' => $extLower !== '' ? strtoupper($extLower) : 'FILE',
      'evidence_size_label' => $sizeLabel,
      'evidence_is_image' => $isImage,
      'evidence_is_pdf' => $isPdf,
      'evidence_preview_url' => $exists
        ? route('super_admin.complaints.evidence.preview', ['id' => $idPengaduan])
        : null,
      'evidence_download_url' => $exists
        ? route('super_admin.complaints.evidence.download', ['id' => $idPengaduan])
        : null,
    ];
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

  private function truncateClean(string $text, int $limit): string
  {
    $singleLine = preg_replace('/\s+/u', ' ', trim($text)) ?? trim($text);
    if (mb_strlen($singleLine) <= $limit) {
      return $singleLine;
    }

    return rtrim(mb_substr($singleLine, 0, $limit)) . '…';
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

  private function safeParseDate(?string $raw): ?Carbon
  {
    $val = trim((string) $raw);
    if ($val === '') {
      return null;
    }

    try {
      return Carbon::parse($val)->startOfDay();
    } catch (\Throwable) {
      return null;
    }
  }

  private function formatIndoDate(Carbon $date): string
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

    return $date->format('d') . ' ' . ($months[$date->month] ?? $date->format('M')) . ' ' . $date->format('Y');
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
