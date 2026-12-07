<?php

namespace App\Services;

use App\Models\SuperAdmin;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

class SuperAdminFaqService
{
  public function __construct(
    private readonly SuperAdminAuditService $audit
  ) {}

  /**
   * Menyusun payload lengkap halaman Manajemen FAQ Umum beserta KPI & cakupan bidang.
   *
   * @return array<string, mixed>
   */
  public function buildPayload(): array
  {
    $categories = $this->getCategories();
    $categoryMap = [];
    $activeCategoryIds = [];

    foreach ($categories as $cat) {
      $categoryMap[$cat['id']] = $cat['nama'];
      if ($cat['is_active']) {
        $activeCategoryIds[$cat['id']] = true;
      }
    }

    $saMap = [];
    if (Schema::hasTable('super_admins')) {
      foreach (DB::table('super_admins')->select(['id_super_admin', 'nama_super_admin', 'unit_level'])->get() as $sa) {
        $saMap[(int) $sa->id_super_admin] = [
          'nama' => (string) $sa->nama_super_admin,
          'role' => $sa->unit_level === 'rektorat' ? 'Rektorat' : 'Prodi',
        ];
      }
    }

    $petugasMap = [];
    if (Schema::hasTable('petugas')) {
      foreach (DB::table('petugas')->select(['id_petugas', 'nama_petugas'])->get() as $p) {
        $petugasMap[(int) $p->id_petugas] = (string) $p->nama_petugas;
      }
    }

    $hasIsActive = Schema::hasColumn('faq', 'is_active');
    $hasUrutan = Schema::hasColumn('faq', 'urutan');
    $hasUpdatedBy = Schema::hasColumn('faq', 'updated_by_type');
    $hasTimestamps = Schema::hasColumn('faq', 'updated_at');

    $query = DB::table('faq');
    if ($hasUrutan) {
      $query->orderByRaw('CASE WHEN urutan > 0 THEN urutan ELSE 999999 END ASC');
    }
    $records = $query->orderBy('id_faq')->get();

    $total = 0;
    $aktif = 0;
    $nonaktif = 0;
    $globalCount = 0;
    $bidangCount = 0;
    $coveredActiveCats = [];

    $rows = [];
    $displayIndex = 1;

    foreach ($records as $rec) {
      $total++;
      $id = (int) $rec->id_faq;
      $catId = $rec->id_kategori !== null ? (int) $rec->id_kategori : null;
      $isGlobal = $catId === null;
      $isActive = !$hasIsActive || (bool) $rec->is_active;
      $urutan = $hasUrutan && (int) ($rec->urutan ?? 0) > 0 ? (int) $rec->urutan : $displayIndex;

      if ($isActive) {
        $aktif++;
        if ($catId !== null && isset($activeCategoryIds[$catId])) {
          $coveredActiveCats[$catId] = true;
        }
      } else {
        $nonaktif++;
      }

      if ($isGlobal) {
        $globalCount++;
      } else {
        $bidangCount++;
      }

      // Tentukan label penyusun/pengelola terakhir
      $authorLabel = 'Admin SILAPMA';
      if ($hasUpdatedBy && !empty($rec->updated_by_type)) {
        $uType = (string) $rec->updated_by_type;
        $uId = (int) ($rec->updated_by_id ?? 0);
        if ($uType === 'super_admin') {
          $sa = $saMap[$uId] ?? null;
          $authorLabel = $sa ? ($sa['nama'] . ' (' . $sa['role'] . ')') : 'Super Admin';
        } elseif ($uType === 'petugas') {
          $authorLabel = $petugasMap[$uId] ?? 'Petugas Bidang';
        }
      } elseif (!empty($rec->id_petugas)) {
        $authorLabel = $petugasMap[(int) $rec->id_petugas] ?? 'Petugas Bidang';
      }

      $jawaban = (string) ($rec->jawaban ?? '');
      $updatedLabel = $hasTimestamps
        ? $this->formatDateTimeIndo($rec->updated_at ?? $rec->created_at ?? null)
        : '–';

      $rows[] = [
        'id_faq' => $id,
        'id_kategori' => $catId,
        'is_global' => $isGlobal,
        'scope_label' => $isGlobal ? 'Global · Umum' : ($categoryMap[$catId] ?? ('Bidang #' . $catId)),
        'pertanyaan' => (string) ($rec->pertanyaan ?? ''),
        'jawaban' => $jawaban,
        'jawaban_ringkas' => $this->truncateClean($jawaban, 190),
        'is_active' => $isActive,
        'urutan' => $urutan,
        'author_label' => $authorLabel,
        'updated_at_label' => $updatedLabel,
      ];

      $displayIndex++;
    }

    return [
      'categories' => $categories,
      'kpis' => [
        'total' => $total,
        'aktif' => $aktif,
        'nonaktif' => $nonaktif,
        'aktif_pct' => $total > 0 ? round(($aktif / $total) * 100, 1) : 0.0,
        'global' => $globalCount,
        'bidang' => $bidangCount,
        'bidang_tercakup' => count($coveredActiveCats),
        'total_bidang_aktif' => count($activeCategoryIds),
      ],
      'rows' => $rows,
    ];
  }

  /**
   * @param  array{
   *     id_kategori?: int|null,
   *     pertanyaan: string,
   *     jawaban: string,
   *     urutan?: int|null,
   *     is_active?: bool
   * }  $data
   */
  public function createFaq(array $data, SuperAdmin $actor): int
  {
    $catId = !empty($data['id_kategori']) ? (int) $data['id_kategori'] : null;
    if ($catId !== null) {
      $this->assertCategoryExists($catId);
    }

    $pertanyaan = trim($data['pertanyaan']);
    $jawaban = trim($data['jawaban']);
    $urutan = isset($data['urutan']) && (int) $data['urutan'] > 0
      ? (int) $data['urutan']
      : $this->nextOrderNumber();

    $payload = [
      'id_petugas' => null,
      'id_kategori' => $catId,
      'pertanyaan' => $pertanyaan,
      'jawaban' => $jawaban,
    ];

    if (Schema::hasColumn('faq', 'is_active')) {
      $payload['is_active'] = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true;
    }
    if (Schema::hasColumn('faq', 'urutan')) {
      $payload['urutan'] = $urutan;
    }
    if (Schema::hasColumn('faq', 'updated_by_type')) {
      $payload['updated_by_type'] = 'super_admin';
      $payload['updated_by_id'] = (int) $actor->id_super_admin;
    }
    if (Schema::hasColumn('faq', 'created_at')) {
      $payload['created_at'] = now();
      $payload['updated_at'] = now();
    }

    $id = (int) DB::table('faq')->insertGetId($payload, 'id_faq');

    $scopeText = $catId === null ? 'Global' : ('Bidang #' . $catId);
    $this->audit->record($actor, 'faq.create', 'faq', $id, [
      'note' => "Menambahkan FAQ ({$scopeText}): \"" . mb_substr($pertanyaan, 0, 110) . '"',
    ]);

    return $id;
  }

  /**
   * @param  array{
   *     id_kategori?: int|null,
   *     pertanyaan: string,
   *     jawaban: string,
   *     urutan?: int|null,
   *     is_active?: bool
   * }  $data
   */
  public function updateFaq(int $id, array $data, SuperAdmin $actor): void
  {
    $existing = DB::table('faq')->where('id_faq', $id)->first();
    if (!$existing) {
      throw new RuntimeException('Data FAQ tidak ditemukan.');
    }

    $catId = !empty($data['id_kategori']) ? (int) $data['id_kategori'] : null;
    if ($catId !== null) {
      $this->assertCategoryExists($catId);
    }

    $pertanyaan = trim($data['pertanyaan']);
    $jawaban = trim($data['jawaban']);

    $payload = [
      'id_kategori' => $catId,
      'pertanyaan' => $pertanyaan,
      'jawaban' => $jawaban,
    ];

    if (Schema::hasColumn('faq', 'is_active') && array_key_exists('is_active', $data)) {
      $payload['is_active'] = (bool) $data['is_active'];
    }
    if (Schema::hasColumn('faq', 'urutan') && isset($data['urutan']) && (int) $data['urutan'] > 0) {
      $payload['urutan'] = (int) $data['urutan'];
    }
    if (Schema::hasColumn('faq', 'updated_by_type')) {
      $payload['updated_by_type'] = 'super_admin';
      $payload['updated_by_id'] = (int) $actor->id_super_admin;
    }
    if (Schema::hasColumn('faq', 'updated_at')) {
      $payload['updated_at'] = now();
    }

    DB::table('faq')->where('id_faq', $id)->update($payload);

    $this->audit->record($actor, 'faq.update', 'faq', $id, [
      'note' => 'Memperbarui FAQ: "' . mb_substr($pertanyaan, 0, 110) . '"',
    ]);
  }

  public function toggleActive(int $id, SuperAdmin $actor): bool
  {
    $existing = DB::table('faq')->where('id_faq', $id)->first();
    if (!$existing) {
      throw new RuntimeException('Data FAQ tidak ditemukan.');
    }

    $next = !((bool) ($existing->is_active ?? true));
    $payload = ['is_active' => $next];

    if (Schema::hasColumn('faq', 'updated_by_type')) {
      $payload['updated_by_type'] = 'super_admin';
      $payload['updated_by_id'] = (int) $actor->id_super_admin;
    }
    if (Schema::hasColumn('faq', 'updated_at')) {
      $payload['updated_at'] = now();
    }

    DB::table('faq')->where('id_faq', $id)->update($payload);

    $this->audit->record($actor, 'faq.toggle', 'faq', $id, [
      'note' => ($next ? 'Mengaktifkan' : 'Menonaktifkan') . ' FAQ: "' . mb_substr((string) $existing->pertanyaan, 0, 100) . '"',
    ]);

    return $next;
  }

  /**
   * Menggeser posisi urutan tampil FAQ ke atas ('up') atau ke bawah ('down') secara aman & berurutan.
   */
  public function moveOrder(int $id, string $direction, SuperAdmin $actor): void
  {
    if (!in_array($direction, ['up', 'down'], true)) {
      throw new RuntimeException('Arah pengurutan tidak valid.');
    }

    $ordered = DB::table('faq')
      ->orderByRaw('CASE WHEN urutan > 0 THEN urutan ELSE 999999 END ASC')
      ->orderBy('id_faq')
      ->pluck('id_faq')
      ->map(static fn($v): int => (int) $v)
      ->values()
      ->all();

    $currentIdx = array_search($id, $ordered, true);
    if ($currentIdx === false) {
      throw new RuntimeException('Data FAQ tidak ditemukan.');
    }

    $targetIdx = $direction === 'up' ? $currentIdx - 1 : $currentIdx + 1;
    if ($targetIdx < 0 || $targetIdx >= count($ordered)) {
      return;
    }

    // Tukar posisi lalu normalisasi seluruh urutan menjadi 1..N agar selalu rapi tanpa angka kembar
    [$ordered[$currentIdx], $ordered[$targetIdx]] = [$ordered[$targetIdx], $ordered[$currentIdx]];

    $hasUpdatedAt = Schema::hasColumn('faq', 'updated_at');

    DB::transaction(function () use ($ordered, $hasUpdatedAt): void {
      foreach ($ordered as $idx => $faqId) {
        $upd = ['urutan' => $idx + 1];
        if ($hasUpdatedAt) {
          $upd['updated_at'] = now();
        }
        DB::table('faq')->where('id_faq', $faqId)->update($upd);
      }
    });

    $this->audit->record($actor, 'faq.reorder', 'faq', $id, [
      'direction' => $direction,
      'new_position' => $targetIdx + 1,
      'note' => 'Mengubah urutan tampil FAQ #' . $id . ' ke posisi #' . ($targetIdx + 1),
    ]);
  }

  public function deleteFaq(int $id, SuperAdmin $actor): string
  {
    $existing = DB::table('faq')->where('id_faq', $id)->first();
    if (!$existing) {
      throw new RuntimeException('Data FAQ tidak ditemukan.');
    }

    $question = (string) $existing->pertanyaan;
    DB::table('faq')->where('id_faq', $id)->delete();

    $this->audit->record($actor, 'faq.delete', 'faq', $id, [
      'note' => 'Menghapus FAQ: "' . mb_substr($question, 0, 110) . '"',
    ]);

    return $question;
  }

    // =========================================================================
    // HELPER INTERNAL
    // =========================================================================

  /**
   * @return array<int, array{id: int, nama: string, is_active: bool}>
   */
  public function getCategories(): array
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

  private function assertCategoryExists(int $catId): void
  {
    $exists = DB::table('kategori_pengaduan')
      ->where('id_kategori', $catId)
      ->when(Schema::hasColumn('kategori_pengaduan', 'deleted_at'), fn($q) => $q->whereNull('deleted_at'))
      ->exists();

    if (!$exists) {
      throw new RuntimeException('Bidang layanan yang dipilih tidak ditemukan.');
    }
  }

  private function nextOrderNumber(): int
  {
    if (!Schema::hasColumn('faq', 'urutan')) {
      return 1;
    }

    $max = (int) (DB::table('faq')->max('urutan') ?? 0);

    return $max + 1;
  }

  private function truncateClean(string $text, int $limit): string
  {
    $single = preg_replace('/\s+/u', ' ', trim($text)) ?? trim($text);
    if (mb_strlen($single) <= $limit) {
      return $single;
    }

    return rtrim(mb_substr($single, 0, $limit)) . '…';
  }

  private function formatDateTimeIndo(?string $raw): string
  {
    if (empty($raw)) {
      return '–';
    }
    try {
      $dt = Carbon::parse($raw);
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

      return $dt->format('d') . ' ' . ($months[$dt->month] ?? $dt->format('M')) . ' ' . $dt->format('Y') . ', ' . $dt->format('H:i');
    } catch (Throwable) {
      return (string) $raw;
    }
  }
}
