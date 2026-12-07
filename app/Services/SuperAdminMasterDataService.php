<?php

namespace App\Services;

use App\Models\SuperAdmin;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class SuperAdminMasterDataService
{
  public function __construct(
    private readonly SuperAdminAuditService $audit
  ) {}

    // =========================================================================
    // BAGIAN 1: KELOLA BIDANG PENGADUAN (kategori_pengaduan)
    // =========================================================================

  /**
   * Menyusun payload halaman Kelola Bidang Pengaduan beserta KPI & statistik keterkaitan.
   *
   * @return array<string, mixed>
   */
  public function buildCategoriesPayload(string $scope = 'active_all'): array
  {
    $hasSoftDelete = Schema::hasColumn('kategori_pengaduan', 'deleted_at');
    $hasIsActive = Schema::hasColumn('kategori_pengaduan', 'is_active');

    $allCategories = DB::table('kategori_pengaduan')
      ->orderBy('nama_kategori')
      ->get();

    // Hitung petugas aktif per bidang
    $petugasQuery = DB::table('petugas')
      ->select(['id_kategori', 'nama_petugas', 'jabatan']);
    if (Schema::hasColumn('petugas', 'deleted_at')) {
      $petugasQuery->whereNull('deleted_at');
    }
    if (Schema::hasColumn('petugas', 'is_active')) {
      $petugasQuery->where('is_active', true);
    }

    $petugasByCat = [];
    foreach ($petugasQuery->orderBy('nama_petugas')->get() as $p) {
      $cid = (int) $p->id_kategori;
      $petugasByCat[$cid][] = [
        'nama' => (string) $p->nama_petugas,
        'jabatan' => (string) ($p->jabatan ?? ''),
      ];
    }

    // Hitung pengaduan total & aktif (pending/diproses) per bidang
    $complaintCounts = DB::table('pengaduan')
      ->select([
        'id_kategori',
        DB::raw('COUNT(*) as total_count'),
        DB::raw("SUM(CASE WHEN LOWER(status_pengaduan) IN ('pending', 'diproses') THEN 1 ELSE 0 END) as open_count"),
      ])
      ->groupBy('id_kategori')
      ->get()
      ->keyBy('id_kategori');

    // Hitung pedoman AI per bidang
    $kbCounts = Schema::hasTable('ai_knowledge_bases')
      ? DB::table('ai_knowledge_bases')
      ->whereNotNull('id_kategori')
      ->select(['id_kategori', DB::raw('COUNT(*) as kb_count')])
      ->groupBy('id_kategori')
      ->pluck('kb_count', 'id_kategori')
      ->all()
      : [];

    $totalNonDeleted = 0;
    $aktifCount = 0;
    $nonaktifCount = 0;
    $deletedCount = 0;
    $unmannedActiveCount = 0;
    $totalComplaintsMapped = 0;
    $totalKbMapped = 0;

    $rows = [];

    foreach ($allCategories as $cat) {
      $id = (int) $cat->id_kategori;
      $isDeleted = $hasSoftDelete && !empty($cat->deleted_at);
      $isActive = !$isDeleted && (!$hasIsActive || (bool) $cat->is_active);

      $officers = $petugasByCat[$id] ?? [];
      $officerCount = count($officers);
      $cStat = $complaintCounts->get($id);
      $totalPengaduan = (int) ($cStat->total_count ?? 0);
      $openPengaduan = (int) ($cStat->open_count ?? 0);
      $kbCount = (int) ($kbCounts[$id] ?? 0);

      if ($isDeleted) {
        $deletedCount++;
      } else {
        $totalNonDeleted++;
        $totalComplaintsMapped += $totalPengaduan;
        $totalKbMapped += $kbCount;

        if ($isActive) {
          $aktifCount++;
          if ($officerCount === 0) {
            $unmannedActiveCount++;
          }
        } else {
          $nonaktifCount++;
        }
      }

      if ($scope === 'trashed' && !$isDeleted) {
        continue;
      }
      if ($scope !== 'trashed' && $isDeleted) {
        continue;
      }

      $rows[] = [
        'id_kategori' => $id,
        'nama_kategori' => (string) $cat->nama_kategori,
        'deskripsi_kategori' => (string) ($cat->deskripsi_kategori ?? ''),
        'is_active' => $isActive,
        'is_deleted' => $isDeleted,
        'deleted_at' => $isDeleted ? (string) $cat->deleted_at : null,
        'petugas_count' => $officerCount,
        'petugas_preview' => array_slice($officers, 0, 3),
        'pengaduan_total' => $totalPengaduan,
        'pengaduan_open' => $openPengaduan,
        'kb_count' => $kbCount,
        'can_delete' => !$isDeleted && $officerCount === 0 && $openPengaduan === 0,
      ];
    }

    return [
      'scope' => $scope,
      'kpis' => [
        'total' => $totalNonDeleted,
        'aktif' => $aktifCount,
        'nonaktif' => $nonaktifCount,
        'trashed' => $deletedCount,
        'tanpa_petugas' => $unmannedActiveCount,
        'total_pengaduan' => $totalComplaintsMapped,
        'total_kb' => $totalKbMapped,
      ],
      'rows' => $rows,
    ];
  }

  /**
   * @param  array{nama_kategori: string, deskripsi_kategori?: string|null, is_active?: bool}  $data
   */
  public function createCategory(array $data, SuperAdmin $actor): int
  {
    $nama = trim($data['nama_kategori']);
    $deskripsi = trim((string) ($data['deskripsi_kategori'] ?? ''));
    $isActive = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true;

    $exists = DB::table('kategori_pengaduan')
      ->whereRaw('LOWER(nama_kategori) = ?', [mb_strtolower($nama)])
      ->first();

    if ($exists) {
      $inTrash = Schema::hasColumn('kategori_pengaduan', 'deleted_at') && !empty($exists->deleted_at);
      throw new RuntimeException(
        $inTrash
          ? "Bidang \"{$nama}\" sudah pernah ada di Arsip Terhapus. Silakan pulihkan dari filter Arsip Terhapus."
          : "Bidang \"{$nama}\" sudah terdaftar. Gunakan nama bidang yang berbeda."
      );
    }

    $payload = [
      'nama_kategori' => $nama,
      'deskripsi_kategori' => $deskripsi,
    ];
    if (Schema::hasColumn('kategori_pengaduan', 'is_active')) {
      $payload['is_active'] = $isActive;
    }

    $id = (int) DB::table('kategori_pengaduan')->insertGetId($payload, 'id_kategori');

    $this->audit->record($actor, 'kategori.create', 'kategori_pengaduan', $id, [
      'note' => "Menambahkan bidang baru: {$nama}",
    ]);

    return $id;
  }

  /**
   * @param  array{nama_kategori: string, deskripsi_kategori?: string|null, is_active?: bool}  $data
   */
  public function updateCategory(int $id, array $data, SuperAdmin $actor): void
  {
    $existing = DB::table('kategori_pengaduan')->where('id_kategori', $id)->first();
    if (!$existing || (Schema::hasColumn('kategori_pengaduan', 'deleted_at') && !empty($existing->deleted_at))) {
      throw new RuntimeException('Data bidang tidak ditemukan.');
    }

    $nama = trim($data['nama_kategori']);
    $deskripsi = trim((string) ($data['deskripsi_kategori'] ?? ''));

    $duplicate = DB::table('kategori_pengaduan')
      ->where('id_kategori', '!=', $id)
      ->whereRaw('LOWER(nama_kategori) = ?', [mb_strtolower($nama)])
      ->first();

    if ($duplicate) {
      throw new RuntimeException("Nama bidang \"{$nama}\" sudah digunakan oleh bidang lain.");
    }

    $payload = [
      'nama_kategori' => $nama,
      'deskripsi_kategori' => $deskripsi,
    ];
    if (Schema::hasColumn('kategori_pengaduan', 'is_active') && array_key_exists('is_active', $data)) {
      $payload['is_active'] = (bool) $data['is_active'];
    }

    DB::table('kategori_pengaduan')->where('id_kategori', $id)->update($payload);

    $this->audit->record($actor, 'kategori.update', 'kategori_pengaduan', $id, [
      'note' => "Memperbarui bidang: {$existing->nama_kategori} -> {$nama}",
    ]);
  }

  public function toggleCategoryStatus(int $id, SuperAdmin $actor): bool
  {
    $existing = DB::table('kategori_pengaduan')->where('id_kategori', $id)->first();
    if (!$existing || (Schema::hasColumn('kategori_pengaduan', 'deleted_at') && !empty($existing->deleted_at))) {
      throw new RuntimeException('Data bidang tidak ditemukan.');
    }

    $nextState = !((bool) ($existing->is_active ?? true));
    DB::table('kategori_pengaduan')->where('id_kategori', $id)->update([
      'is_active' => $nextState,
    ]);

    $this->audit->record($actor, 'kategori.toggle', 'kategori_pengaduan', $id, [
      'note' => ($nextState ? 'Mengaktifkan' : 'Menonaktifkan') . " bidang: {$existing->nama_kategori}",
    ]);

    return $nextState;
  }

  public function softDeleteCategory(int $id, SuperAdmin $actor): string
  {
    $existing = DB::table('kategori_pengaduan')->where('id_kategori', $id)->first();
    if (!$existing || !empty($existing->deleted_at)) {
      throw new RuntimeException('Data bidang tidak ditemukan atau sudah dihapus.');
    }

    $activeOfficers = DB::table('petugas')
      ->where('id_kategori', $id)
      ->when(Schema::hasColumn('petugas', 'deleted_at'), fn($q) => $q->whereNull('deleted_at'))
      ->when(Schema::hasColumn('petugas', 'is_active'), fn($q) => $q->where('is_active', true))
      ->count();

    if ($activeOfficers > 0) {
      throw new RuntimeException(
        "Bidang \"{$existing->nama_kategori}\" masih memiliki {$activeOfficers} petugas aktif. Mutasikan petugas ke bidang lain atau nonaktifkan bidang ini terlebih dahulu."
      );
    }

    $openComplaints = DB::table('pengaduan')
      ->where('id_kategori', $id)
      ->whereIn(DB::raw('LOWER(status_pengaduan)'), ['pending', 'diproses'])
      ->count();

    if ($openComplaints > 0) {
      throw new RuntimeException(
        "Bidang \"{$existing->nama_kategori}\" masih memiliki {$openComplaints} pengaduan belum selesai. Alihkan pengaduan tersebut terlebih dahulu melalui menu Pantauan Pengaduan."
      );
    }

    DB::table('kategori_pengaduan')->where('id_kategori', $id)->update([
      'is_active' => false,
      'deleted_at' => now(),
    ]);

    $nama = (string) $existing->nama_kategori;

    $this->audit->record($actor, 'kategori.delete', 'kategori_pengaduan', $id, [
      'note' => "Menghapus (arsip) bidang: {$nama}",
    ]);

    return $nama;
  }

  public function restoreCategory(int $id, SuperAdmin $actor): string
  {
    $existing = DB::table('kategori_pengaduan')->where('id_kategori', $id)->first();
    if (!$existing || empty($existing->deleted_at)) {
      throw new RuntimeException('Data bidang arsip tidak ditemukan.');
    }

    DB::table('kategori_pengaduan')->where('id_kategori', $id)->update([
      'deleted_at' => null,
      'is_active' => true,
    ]);

    $nama = (string) $existing->nama_kategori;

    $this->audit->record($actor, 'kategori.restore', 'kategori_pengaduan', $id, [
      'note' => "Memulihkan bidang dari arsip: {$nama}",
    ]);

    return $nama;
  }

    // =========================================================================
    // BAGIAN 2: KELOLA AKUN PETUGAS (petugas)
    // =========================================================================

  /**
   * Menyusun payload halaman Kelola Akun Petugas beserta KPI, filter bidang, & jumlah tanggapan.
   *
   * @return array<string, mixed>
   */
  public function buildPetugasPayload(string $scope = 'active_all'): array
  {
    $hasSoftDelete = Schema::hasColumn('petugas', 'deleted_at');
    $hasIsActive = Schema::hasColumn('petugas', 'is_active');

    $categoriesQuery = DB::table('kategori_pengaduan')->orderBy('nama_kategori');
    if (Schema::hasColumn('kategori_pengaduan', 'deleted_at')) {
      $categoriesQuery->whereNull('deleted_at');
    }
    $categoriesRaw = $categoriesQuery->get();

    $categories = [];
    $categoryMap = [];
    $activeCategoryIds = [];

    foreach ($categoriesRaw as $cat) {
      $cid = (int) $cat->id_kategori;
      $catActive = !property_exists($cat, 'is_active') || (bool) $cat->is_active;
      $categoryMap[$cid] = (string) $cat->nama_kategori;
      if ($catActive) {
        $activeCategoryIds[$cid] = true;
      }
      $categories[] = [
        'id' => $cid,
        'nama' => (string) $cat->nama_kategori,
        'is_active' => $catActive,
      ];
    }

    // Hitung jumlah tanggapan resmi per petugas
    $responseCounts = Schema::hasTable('tanggapan')
      ? DB::table('tanggapan')
      ->select(['id_petugas', DB::raw('COUNT(*) as total_resp')])
      ->groupBy('id_petugas')
      ->pluck('total_resp', 'id_petugas')
      ->all()
      : [];

    $allPetugas = DB::table('petugas')
      ->orderBy('nama_petugas')
      ->get();

    $totalNonDeleted = 0;
    $aktifCount = 0;
    $nonaktifCount = 0;
    $deletedCount = 0;
    $totalResponses = 0;
    $coveredActiveCats = [];

    $rows = [];

    foreach ($allPetugas as $p) {
      $id = (int) $p->id_petugas;
      $cid = (int) ($p->id_kategori ?? 0);
      $isDeleted = $hasSoftDelete && !empty($p->deleted_at);
      $isActive = !$isDeleted && (!$hasIsActive || (bool) $p->is_active);
      $respCount = (int) ($responseCounts[$id] ?? 0);

      if ($isDeleted) {
        $deletedCount++;
      } else {
        $totalNonDeleted++;
        $totalResponses += $respCount;
        if ($isActive) {
          $aktifCount++;
          if (isset($activeCategoryIds[$cid])) {
            $coveredActiveCats[$cid] = true;
          }
        } else {
          $nonaktifCount++;
        }
      }

      if ($scope === 'trashed' && !$isDeleted) {
        continue;
      }
      if ($scope !== 'trashed' && $isDeleted) {
        continue;
      }

      $rows[] = [
        'id_petugas' => $id,
        'nip' => (string) ($p->nip ?? ''),
        'nama_petugas' => (string) $p->nama_petugas,
        'initials' => $this->makeInitials((string) $p->nama_petugas),
        'jabatan' => (string) ($p->jabatan ?? ''),
        'id_kategori' => $cid,
        'bidang_nama' => $categoryMap[$cid] ?? ($cid > 0 ? 'Bidang #' . $cid : 'Belum Ditugaskan'),
        'no_hp' => (string) ($p->no_hp ?? ''),
        'email' => (string) ($p->email ?? ''),
        'is_active' => $isActive,
        'is_deleted' => $isDeleted,
        'tanggapan_count' => $respCount,
      ];
    }

    $activePct = $totalNonDeleted > 0 ? round(($aktifCount / $totalNonDeleted) * 100, 1) : 0.0;

    return [
      'scope' => $scope,
      'categories' => $categories,
      'kpis' => [
        'total' => $totalNonDeleted,
        'aktif' => $aktifCount,
        'nonaktif' => $nonaktifCount,
        'trashed' => $deletedCount,
        'aktif_pct' => $activePct,
        'bidang_terisi' => count($coveredActiveCats),
        'total_bidang_aktif' => count($activeCategoryIds),
        'total_tanggapan' => $totalResponses,
      ],
      'rows' => $rows,
    ];
  }

  /**
   * @param  array{
   *     nip: string,
   *     nama_petugas: string,
   *     jabatan: string,
   *     id_kategori: int,
   *     email: string,
   *     no_hp?: string|null,
   *     password: string,
   *     is_active?: bool
   * }  $data
   */
  public function createPetugas(array $data, SuperAdmin $actor): int
  {
    $nip = trim($data['nip']);
    $email = mb_strtolower(trim($data['email']));
    $nama = trim($data['nama_petugas']);
    $jabatan = trim($data['jabatan']);
    $noHp = trim((string) ($data['no_hp'] ?? ''));
    $kategoriId = (int) $data['id_kategori'];

    $this->assertCategoryAvailable($kategoriId);
    $this->assertPetugasUnique($nip, $email, null);

    $payload = [
      'nip' => $nip,
      'nama_petugas' => $nama,
      'jabatan' => $jabatan,
      'id_kategori' => $kategoriId,
      'no_hp' => $noHp,
      'email' => $email,
      'password' => Hash::make($data['password']),
      'verifikasi_email' => $this->resolveVerifiedEmailValue('petugas'),
    ];

    if (Schema::hasColumn('petugas', 'is_active')) {
      $payload['is_active'] = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true;
    }

    $id = (int) DB::table('petugas')->insertGetId($payload, 'id_petugas');
    $catName = (string) (DB::table('kategori_pengaduan')->where('id_kategori', $kategoriId)->value('nama_kategori') ?? ('Bidang #' . $kategoriId));

    $this->audit->record($actor, 'petugas.create', 'petugas', $id, [
      'note' => "Menambahkan akun petugas {$nama} (NIP {$nip}) pada Bidang {$catName}",
    ]);

    return $id;
  }

  /**
   * Memperbarui profil petugas sekaligus menangani mutasi bidang layanan.
   *
   * @param  array{
   *     nip: string,
   *     nama_petugas: string,
   *     jabatan: string,
   *     id_kategori: int,
   *     email: string,
   *     no_hp?: string|null,
   *     is_active?: bool
   * }  $data
   * @return array{mutated: bool, old_bidang: string, new_bidang: string}
   */
  public function updatePetugas(int $id, array $data, SuperAdmin $actor): array
  {
    $existing = DB::table('petugas')->where('id_petugas', $id)->first();
    if (!$existing || (Schema::hasColumn('petugas', 'deleted_at') && !empty($existing->deleted_at))) {
      throw new RuntimeException('Akun petugas tidak ditemukan.');
    }

    $nip = trim($data['nip']);
    $email = mb_strtolower(trim($data['email']));
    $nama = trim($data['nama_petugas']);
    $jabatan = trim($data['jabatan']);
    $noHp = trim((string) ($data['no_hp'] ?? ''));
    $newKategoriId = (int) $data['id_kategori'];
    $oldKategoriId = (int) ($existing->id_kategori ?? 0);

    $this->assertCategoryAvailable($newKategoriId);
    $this->assertPetugasUnique($nip, $email, $id);

    $payload = [
      'nip' => $nip,
      'nama_petugas' => $nama,
      'jabatan' => $jabatan,
      'id_kategori' => $newKategoriId,
      'no_hp' => $noHp,
      'email' => $email,
    ];

    if (Schema::hasColumn('petugas', 'is_active') && array_key_exists('is_active', $data)) {
      $payload['is_active'] = (bool) $data['is_active'];
    }

    DB::table('petugas')->where('id_petugas', $id)->update($payload);

    $oldBidang = (string) (DB::table('kategori_pengaduan')->where('id_kategori', $oldKategoriId)->value('nama_kategori') ?? ('Bidang #' . $oldKategoriId));
    $newBidang = (string) (DB::table('kategori_pengaduan')->where('id_kategori', $newKategoriId)->value('nama_kategori') ?? ('Bidang #' . $newKategoriId));
    $mutated = $oldKategoriId !== $newKategoriId;

    $this->audit->record(
      $actor,
      $mutated ? 'petugas.mutate' : 'petugas.update',
      'petugas',
      $id,
      [
        'note' => $mutated
          ? "Mutasi bidang petugas {$nama}: {$oldBidang} -> {$newBidang}"
          : "Memperbarui profil petugas {$nama} (NIP {$nip})",
      ]
    );

    return [
      'mutated' => $mutated,
      'old_bidang' => $oldBidang,
      'new_bidang' => $newBidang,
    ];
  }

  public function togglePetugasStatus(int $id, SuperAdmin $actor): bool
  {
    $existing = DB::table('petugas')->where('id_petugas', $id)->first();
    if (!$existing || (Schema::hasColumn('petugas', 'deleted_at') && !empty($existing->deleted_at))) {
      throw new RuntimeException('Akun petugas tidak ditemukan.');
    }

    $nextState = !((bool) ($existing->is_active ?? true));
    DB::table('petugas')->where('id_petugas', $id)->update([
      'is_active' => $nextState,
    ]);

    $this->audit->record($actor, 'petugas.toggle', 'petugas', $id, [
      'note' => ($nextState ? 'Mengaktifkan' : 'Menonaktifkan') . " akun petugas {$existing->nama_petugas}",
    ]);

    return $nextState;
  }

  public function resetPetugasPassword(int $id, string $newPassword, SuperAdmin $actor): string
  {
    $existing = DB::table('petugas')->where('id_petugas', $id)->first();
    if (!$existing || (Schema::hasColumn('petugas', 'deleted_at') && !empty($existing->deleted_at))) {
      throw new RuntimeException('Akun petugas tidak ditemukan.');
    }

    $update = [
      'password' => Hash::make($newPassword),
    ];
    if (Schema::hasColumn('petugas', 'remember_token')) {
      $update['remember_token'] = null;
    }

    DB::table('petugas')->where('id_petugas', $id)->update($update);

    $nama = (string) $existing->nama_petugas;

    $this->audit->record($actor, 'petugas.reset_password', 'petugas', $id, [
      'note' => "Mereset kata sandi petugas {$nama} (NIP {$existing->nip})",
    ]);

    return $nama;
  }

  public function softDeletePetugas(int $id, SuperAdmin $actor): string
  {
    $existing = DB::table('petugas')->where('id_petugas', $id)->first();
    if (!$existing || !empty($existing->deleted_at)) {
      throw new RuntimeException('Akun petugas tidak ditemukan atau sudah dihapus.');
    }

    DB::table('petugas')->where('id_petugas', $id)->update([
      'is_active' => false,
      'deleted_at' => now(),
    ]);

    $nama = (string) $existing->nama_petugas;

    $this->audit->record($actor, 'petugas.delete', 'petugas', $id, [
      'note' => "Menghapus (arsip) akun petugas {$nama} (NIP {$existing->nip})",
    ]);

    return $nama;
  }

  public function restorePetugas(int $id, SuperAdmin $actor): string
  {
    $existing = DB::table('petugas')->where('id_petugas', $id)->first();
    if (!$existing || empty($existing->deleted_at)) {
      throw new RuntimeException('Data petugas arsip tidak ditemukan.');
    }

    DB::table('petugas')->where('id_petugas', $id)->update([
      'deleted_at' => null,
      'is_active' => true,
    ]);

    $nama = (string) $existing->nama_petugas;

    $this->audit->record($actor, 'petugas.restore', 'petugas', $id, [
      'note' => "Memulihkan akun petugas {$nama} dari arsip",
    ]);

    return $nama;
  }

  // =========================================================================
  // HELPER VALIDASI & KOMPATIBILITAS SKEMA
  // =========================================================================

  private function assertCategoryAvailable(int $kategoriId): void
  {
    $cat = DB::table('kategori_pengaduan')
      ->where('id_kategori', $kategoriId)
      ->when(Schema::hasColumn('kategori_pengaduan', 'deleted_at'), fn($q) => $q->whereNull('deleted_at'))
      ->first();

    if (!$cat) {
      throw new RuntimeException('Bidang layanan yang dipilih tidak ditemukan.');
    }
  }

  private function assertPetugasUnique(string $nip, string $email, ?int $ignoreId): void
  {
    $nipMatch = DB::table('petugas')
      ->where('nip', $nip)
      ->when($ignoreId !== null, fn($q) => $q->where('id_petugas', '!=', $ignoreId))
      ->first();

    if ($nipMatch) {
      $inTrash = Schema::hasColumn('petugas', 'deleted_at') && !empty($nipMatch->deleted_at);
      throw new RuntimeException(
        $inTrash
          ? "NIP {$nip} sudah terdaftar pada Arsip Terhapus ({$nipMatch->nama_petugas}). Pulihkan akun tersebut atau gunakan NIP lain."
          : "NIP {$nip} sudah digunakan oleh petugas lain ({$nipMatch->nama_petugas})."
      );
    }

    $emailMatch = DB::table('petugas')
      ->whereRaw('LOWER(email) = ?', [mb_strtolower($email)])
      ->when($ignoreId !== null, fn($q) => $q->where('id_petugas', '!=', $ignoreId))
      ->first();

    if ($emailMatch) {
      $inTrash = Schema::hasColumn('petugas', 'deleted_at') && !empty($emailMatch->deleted_at);
      throw new RuntimeException(
        $inTrash
          ? "Email {$email} sudah terdaftar pada Arsip Terhapus ({$emailMatch->nama_petugas}). Pulihkan akun tersebut atau gunakan email lain."
          : "Email {$email} sudah digunakan oleh petugas lain ({$emailMatch->nama_petugas})."
      );
    }
  }

  /**
   * Menyesuaikan nilai kolom verifikasi_email secara dinamis dengan tipe kolom MySQL.
   */
  private function resolveVerifiedEmailValue(string $table): mixed
  {
    $col = collect(DB::select("SHOW COLUMNS FROM `{$table}` LIKE 'verifikasi_email'"))->first();
    if (!$col) {
      return 1;
    }

    $type = strtolower(trim((string) ($col->Type ?? '')));

    if ($type === 'date') {
      return now()->toDateString();
    }

    if (str_contains($type, 'timestamp') || str_contains($type, 'datetime')) {
      return now()->toDateTimeString();
    }

    if (str_contains($type, 'enum(')) {
      if (preg_match_all("/'([^']+)'/", (string) $col->Type, $matches) && !empty($matches[1])) {
        foreach ($matches[1] as $opt) {
          $low = strtolower($opt);
          if (in_array($low, ['sudah', 'terverifikasi', 'verified', 'ya', 'yes', 'aktif', '1'], true)) {
            return $opt;
          }
        }

        return end($matches[1]);
      }
    }

    return 1;
  }

  private function makeInitials(string $name): string
  {
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $letters = array_map(static fn(string $p): string => mb_strtoupper(mb_substr($p, 0, 1)), array_slice($parts, 0, 2));

    return implode('', $letters) ?: 'PT';
  }
}
