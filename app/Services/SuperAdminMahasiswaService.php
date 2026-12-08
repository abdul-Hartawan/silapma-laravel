<?php

namespace App\Services;

use App\Models\SuperAdmin;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class SuperAdminMahasiswaService
{
  private const ACADEMIC_STATUSES = ['aktif', 'cuti', 'lulus', 'do'];

  public function __construct(
    private readonly SuperAdminAuditService $audit
  ) {}

  /**
   * Menyusun payload halaman Kelola Akun Mahasiswa (tanpa menautkan histori pengaduan agar tetap anonim).
   *
   * @return array<string, mixed>
   */
  public function buildPayload(string $scope = 'active_all'): array
  {
    $hasSoftDelete = Schema::hasColumn('mahasiswa', 'deleted_at');
    $hasIsActive = Schema::hasColumn('mahasiswa', 'is_active');

    $allStudents = DB::table('mahasiswa')
      ->orderByDesc('angkatan')
      ->orderBy('nama_mhs')
      ->get();

    $totalNonDeleted = 0;
    $accessActive = 0;
    $accessBlocked = 0;
    $deletedCount = 0;

    $academicCounts = [
      'aktif' => 0,
      'cuti' => 0,
      'lulus' => 0,
      'do' => 0,
    ];

    $angkatanSet = [];
    $rows = [];

    foreach ($allStudents as $mhs) {
      $id = (int) $mhs->id_mhs;
      $isDeleted = $hasSoftDelete && !empty($mhs->deleted_at);
      $isActive = !$isDeleted && (!$hasIsActive || (bool) $mhs->is_active);
      $statusMhs = strtolower(trim((string) ($mhs->status_mhs ?? 'aktif')));
      if (!in_array($statusMhs, self::ACADEMIC_STATUSES, true)) {
        $statusMhs = 'aktif';
      }

      $angkatan = trim((string) ($mhs->angkatan ?? ''));
      if ($angkatan !== '' && !$isDeleted) {
        $angkatanSet[$angkatan] = true;
      }

      if ($isDeleted) {
        $deletedCount++;
      } else {
        $totalNonDeleted++;
        $academicCounts[$statusMhs]++;
        if ($isActive) {
          $accessActive++;
        } else {
          $accessBlocked++;
        }
      }

      if ($scope === 'trashed' && !$isDeleted) {
        continue;
      }
      if ($scope !== 'trashed' && $isDeleted) {
        continue;
      }

      $rows[] = [
        'id_mhs' => $id,
        'nim' => (string) ($mhs->nim ?? ''),
        'nama_mhs' => (string) ($mhs->nama_mhs ?? ''),
        'initials' => $this->makeInitials((string) ($mhs->nama_mhs ?? '')),
        'jenis_kelamin' => (string) ($mhs->jenis_kelamin ?? ''),
        'jenis_kelamin_label' => $this->genderLabel((string) ($mhs->jenis_kelamin ?? '')),
        'angkatan' => $angkatan,
        'semester' => $mhs->semester !== null ? (int) $mhs->semester : null,
        'kelas' => (string) ($mhs->kelas ?? ''),
        'no_hp' => (string) ($mhs->no_hp ?? ''),
        'alamat' => (string) ($mhs->alamat ?? ''),
        'status_mhs' => $statusMhs,
        'status_mhs_label' => $this->academicStatusLabel($statusMhs),
        'email' => (string) ($mhs->email ?? ''),
        'is_active' => $isActive,
        'is_deleted' => $isDeleted,
      ];
    }

    $angkatanList = array_keys($angkatanSet);
    rsort($angkatanList, SORT_NATURAL);

    $accessActivePct = $totalNonDeleted > 0
      ? round(($accessActive / $totalNonDeleted) * 100, 1)
      : 0.0;

    return [
      'scope' => $scope,
      'angkatan_options' => $angkatanList,
      'gender_options' => $this->resolveGenderOptions(),
      'kpis' => [
        'total' => $totalNonDeleted,
        'access_active' => $accessActive,
        'access_active_pct' => $accessActivePct,
        'access_blocked' => $accessBlocked,
        'trashed' => $deletedCount,
        'aktif_kuliah' => $academicCounts['aktif'],
        'cuti' => $academicCounts['cuti'],
        'lulus' => $academicCounts['lulus'],
        'do' => $academicCounts['do'],
        'non_aktif_kuliah' => $academicCounts['cuti'] + $academicCounts['lulus'] + $academicCounts['do'],
      ],
      'rows' => $rows,
    ];
  }

  /**
   * @param  array<string, mixed>  $data
   */
  public function createMahasiswa(array $data, SuperAdmin $actor): int
  {
    $nim = trim((string) $data['nim']);
    $email = mb_strtolower(trim((string) $data['email']));
    $nama = trim((string) $data['nama_mhs']);
    $statusMhs = $this->normalizeAcademicStatus((string) ($data['status_mhs'] ?? 'aktif'));
    $hasSoftDelete = Schema::hasColumn('mahasiswa', 'deleted_at');

    // Cek keunikan hanya pada akun aktif (abaikan yang ada di Arsip Terhapus)
    $this->assertMahasiswaUnique($nim, $email, null, $hasSoftDelete);

    $payload = [
      'nim' => $nim,
      'nama_mhs' => $nama,
      'jenis_kelamin' => $this->normalizeGenderForStorage((string) ($data['jenis_kelamin'] ?? '')),
      'angkatan' => (string) ($data['angkatan'] ?? date('Y')),
      'semester' => (int) ($data['semester'] ?? 1),
      'kelas' => trim((string) ($data['kelas'] ?? '')),
      'no_hp' => trim((string) ($data['no_hp'] ?? '')),
      'alamat' => trim((string) ($data['alamat'] ?? '')),
      'status_mhs' => $statusMhs,
      'email' => $email,
      'password' => Hash::make((string) $data['password']),
      'verifikasi_email' => $this->resolveVerifiedEmailValue(),
    ];

    if (Schema::hasColumn('mahasiswa', 'is_active')) {
      $payload['is_active'] = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true;
    }

    // Pengaman kolom kode_otp untuk MySQL Railway (strict mode)
    $otpCol = collect(DB::select("SHOW COLUMNS FROM `mahasiswa` LIKE 'kode_otp'"))->first();
    if ($otpCol && strtoupper((string) ($otpCol->Null ?? 'YES')) === 'NO' && $otpCol->Default === null) {
      $payload['kode_otp'] = '';
    }

    $purgedNotes = [];
    $reusedId = null;

    $id = DB::transaction(function () use ($nim, $email, $payload, $hasSoftDelete, &$purgedNotes, &$reusedId): int {
      if ($hasSoftDelete) {
        $trashedMatches = DB::table('mahasiswa')
          ->whereNotNull('deleted_at')
          ->where(function ($q) use ($nim, $email): void {
            $q->where('nim', $nim)
              ->orWhereRaw('LOWER(email) = ?', [$email]);
          })
          ->get();

        foreach ($trashedMatches as $trashed) {
          $trashedId = (int) $trashed->id_mhs;
          try {
            DB::table('mahasiswa')->where('id_mhs', $trashedId)->delete();
            $purgedNotes[] = "{$trashed->nama_mhs} (NIM {$trashed->nim})";
          } catch (QueryException $e) {
            $mysqlCode = (int) ($e->errorInfo[1] ?? 0);
            // Jika terikat riwayat pengaduan/chat (FK 1451) & hanya 1 arsip cocok, timpa ulang baris tersebut
            if ($mysqlCode === 1451 && $trashedMatches->count() === 1) {
              $reusedId = $trashedId;
              break;
            }

            throw new RuntimeException(
              "Akun arsip {$trashed->nama_mhs} (NIM {$trashed->nim}) tidak dapat dihapus permanen karena masih memiliki riwayat pengaduan/chat. Silakan pulihkan akun tersebut dari Arsip Terhapus lalu ubah datanya."
            );
          }
        }
      }

      if ($reusedId !== null) {
        $updatePayload = $payload;
        $updatePayload['deleted_at'] = null;
        if (Schema::hasColumn('mahasiswa', 'remember_token')) {
          $updatePayload['remember_token'] = null;
        }
        DB::table('mahasiswa')->where('id_mhs', $reusedId)->update($updatePayload);

        return $reusedId;
      }

      return (int) DB::table('mahasiswa')->insertGetId($payload, 'id_mhs');
    });

    $note = "Menambahkan akun mahasiswa {$nama} (NIM {$nim}, Angkatan {$payload['angkatan']})";
    if ($purgedNotes !== []) {
      $note .= ' — otomatis menghapus permanen arsip lama: ' . implode(', ', $purgedNotes);
    } elseif ($reusedId !== null) {
      $note .= ' — menimpa arsip lama yang masih memiliki riwayat layanan';
    }

    $this->audit->record($actor, 'mahasiswa.create', 'mahasiswa', $id, [
      'note' => $note,
    ]);

    return $id;
  }

  /**
   * @param  array<string, mixed>  $data
   */
  public function updateMahasiswa(int $id, array $data, SuperAdmin $actor): void
  {
    $existing = DB::table('mahasiswa')->where('id_mhs', $id)->first();
    if (!$existing || (Schema::hasColumn('mahasiswa', 'deleted_at') && !empty($existing->deleted_at))) {
      throw new RuntimeException('Akun mahasiswa tidak ditemukan.');
    }

    $nim = trim((string) $data['nim']);
    $email = mb_strtolower(trim((string) $data['email']));
    $nama = trim((string) $data['nama_mhs']);
    $statusMhs = $this->normalizeAcademicStatus((string) ($data['status_mhs'] ?? 'aktif'));

    $this->assertMahasiswaUnique($nim, $email, $id);

    $payload = [
      'nim' => $nim,
      'nama_mhs' => $nama,
      'jenis_kelamin' => $this->normalizeGenderForStorage((string) ($data['jenis_kelamin'] ?? '')),
      'angkatan' => (string) ($data['angkatan'] ?? $existing->angkatan),
      'semester' => (int) ($data['semester'] ?? $existing->semester),
      'kelas' => trim((string) ($data['kelas'] ?? '')),
      'no_hp' => trim((string) ($data['no_hp'] ?? '')),
      'alamat' => trim((string) ($data['alamat'] ?? '')),
      'status_mhs' => $statusMhs,
      'email' => $email,
    ];

    if (Schema::hasColumn('mahasiswa', 'is_active') && array_key_exists('is_active', $data)) {
      $payload['is_active'] = (bool) $data['is_active'];
    }

    DB::table('mahasiswa')->where('id_mhs', $id)->update($payload);

    $this->audit->record($actor, 'mahasiswa.update', 'mahasiswa', $id, [
      'note' => "Memperbarui data mahasiswa {$nama} (NIM {$nim})",
    ]);
  }

  public function toggleAccess(int $id, SuperAdmin $actor): bool
  {
    $existing = DB::table('mahasiswa')->where('id_mhs', $id)->first();
    if (!$existing || (Schema::hasColumn('mahasiswa', 'deleted_at') && !empty($existing->deleted_at))) {
      throw new RuntimeException('Akun mahasiswa tidak ditemukan.');
    }

    $nextState = !((bool) ($existing->is_active ?? true));

    $update = ['is_active' => $nextState];
    if (!$nextState && Schema::hasColumn('mahasiswa', 'remember_token')) {
      $update['remember_token'] = null;
    }

    DB::table('mahasiswa')->where('id_mhs', $id)->update($update);

    $this->audit->record($actor, 'mahasiswa.toggle', 'mahasiswa', $id, [
      'note' => ($nextState ? 'Mengaktifkan kembali akses portal' : 'Membekukan akses portal')
        . " mahasiswa {$existing->nama_mhs} (NIM {$existing->nim})",
    ]);

    return $nextState;
  }

  public function resetPassword(int $id, string $newPassword, SuperAdmin $actor): string
  {
    $existing = DB::table('mahasiswa')->where('id_mhs', $id)->first();
    if (!$existing || (Schema::hasColumn('mahasiswa', 'deleted_at') && !empty($existing->deleted_at))) {
      throw new RuntimeException('Akun mahasiswa tidak ditemukan.');
    }

    $update = ['password' => Hash::make($newPassword)];
    if (Schema::hasColumn('mahasiswa', 'remember_token')) {
      $update['remember_token'] = null;
    }

    DB::table('mahasiswa')->where('id_mhs', $id)->update($update);

    $nama = (string) $existing->nama_mhs;

    $this->audit->record($actor, 'mahasiswa.reset_password', 'mahasiswa', $id, [
      'note' => "Mereset kata sandi mahasiswa {$nama} (NIM {$existing->nim})",
    ]);

    return $nama;
  }

  public function softDelete(int $id, SuperAdmin $actor): string
  {
    $existing = DB::table('mahasiswa')->where('id_mhs', $id)->first();
    if (!$existing || !empty($existing->deleted_at)) {
      throw new RuntimeException('Akun mahasiswa tidak ditemukan atau sudah diarsipkan.');
    }

    $update = [
      'is_active' => false,
      'deleted_at' => now(),
    ];
    if (Schema::hasColumn('mahasiswa', 'remember_token')) {
      $update['remember_token'] = null;
    }

    DB::table('mahasiswa')->where('id_mhs', $id)->update($update);

    $nama = (string) $existing->nama_mhs;

    $this->audit->record($actor, 'mahasiswa.delete', 'mahasiswa', $id, [
      'note' => "Mengarsipkan (soft delete) akun mahasiswa {$nama} (NIM {$existing->nim})",
    ]);

    return $nama;
  }

  public function restore(int $id, SuperAdmin $actor): string
  {
    $existing = DB::table('mahasiswa')->where('id_mhs', $id)->first();
    if (!$existing || empty($existing->deleted_at)) {
      throw new RuntimeException('Data arsip mahasiswa tidak ditemukan.');
    }

    DB::table('mahasiswa')->where('id_mhs', $id)->update([
      'deleted_at' => null,
      'is_active' => true,
    ]);

    $nama = (string) $existing->nama_mhs;

    $this->audit->record($actor, 'mahasiswa.restore', 'mahasiswa', $id, [
      'note' => "Memulihkan akun mahasiswa {$nama} (NIM {$existing->nim}) dari arsip",
    ]);

    return $nama;
  }

  // =========================================================================
  // HELPER VALIDASI & ADAPTASI SKEMA MYSQL
  // =========================================================================

  private function assertMahasiswaUnique(string $nim, string $email, ?int $ignoreId, bool $ignoreTrashed = false): void
  {
    $hasSoftDelete = Schema::hasColumn('mahasiswa', 'deleted_at');

    $nimMatch = DB::table('mahasiswa')
      ->where('nim', $nim)
      ->when($ignoreId !== null, fn($q) => $q->where('id_mhs', '!=', $ignoreId))
      ->when($ignoreTrashed && $hasSoftDelete, fn($q) => $q->whereNull('deleted_at'))
      ->first();

    if ($nimMatch) {
      $inTrash = $hasSoftDelete && !empty($nimMatch->deleted_at);
      throw new RuntimeException(
        $inTrash
          ? "NIM {$nim} sudah terdaftar pada Arsip Terhapus ({$nimMatch->nama_mhs}). Pulihkan akun tersebut atau gunakan NIM lain."
          : "NIM {$nim} sudah terdaftar atas nama {$nimMatch->nama_mhs}."
      );
    }

    $emailMatch = DB::table('mahasiswa')
      ->whereRaw('LOWER(email) = ?', [mb_strtolower($email)])
      ->when($ignoreId !== null, fn($q) => $q->where('id_mhs', '!=', $ignoreId))
      ->when($ignoreTrashed && $hasSoftDelete, fn($q) => $q->whereNull('deleted_at'))
      ->first();

    if ($emailMatch) {
      $inTrash = $hasSoftDelete && !empty($emailMatch->deleted_at);
      throw new RuntimeException(
        $inTrash
          ? "Email {$email} sudah terdaftar pada Arsip Terhapus ({$emailMatch->nama_mhs})."
          : "Email {$email} sudah digunakan oleh akun mahasiswa lain ({$emailMatch->nama_mhs})."
      );
    }
  }

  /**
   * Membaca opsi jenis_kelamin langsung dari definisi kolom MySQL agar 100% cocok.
   *
   * @return array<int, array{value: string, label: string}>
   */
  public function resolveGenderOptions(): array
  {
    $col = collect(DB::select("SHOW COLUMNS FROM `mahasiswa` LIKE 'jenis_kelamin'"))->first();
    if ($col && str_contains(strtolower((string) ($col->Type ?? '')), 'enum(')) {
      if (preg_match_all("/'([^']+)'/", (string) $col->Type, $matches) && !empty($matches[1])) {
        return array_map(fn(string $opt): array => [
          'value' => $opt,
          'label' => $this->genderLabel($opt),
        ], $matches[1]);
      }
    }

    return [
      ['value' => 'L', 'label' => 'Laki-laki'],
      ['value' => 'P', 'label' => 'Perempuan'],
    ];
  }

  private function normalizeGenderForStorage(string $raw): string
  {
    $options = $this->resolveGenderOptions();
    $values = array_column($options, 'value');
    $clean = trim($raw);

    if (in_array($clean, $values, true)) {
      return $clean;
    }

    $low = mb_strtolower($clean);
    $isFemale = str_starts_with($low, 'p') || str_contains($low, 'wanita') || str_contains($low, 'female');

    foreach ($values as $val) {
      $vLow = mb_strtolower($val);
      if ($isFemale && (str_starts_with($vLow, 'p') || str_contains($vLow, 'wanita'))) {
        return $val;
      }
      if (!$isFemale && (str_starts_with($vLow, 'l') || str_contains($vLow, 'pria'))) {
        return $val;
      }
    }

    return $values[0] ?? 'L';
  }

  private function resolveVerifiedEmailValue(): mixed
  {
    $col = collect(DB::select("SHOW COLUMNS FROM `mahasiswa` LIKE 'verifikasi_email'"))->first();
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

  private function normalizeAcademicStatus(string $status): string
  {
    $low = strtolower(trim($status));

    return in_array($low, self::ACADEMIC_STATUSES, true) ? $low : 'aktif';
  }

  private function academicStatusLabel(string $status): string
  {
    return match ($status) {
      'aktif' => 'Aktif Kuliah',
      'cuti' => 'Cuti',
      'lulus' => 'Lulus',
      'do' => 'DO',
      default => ucfirst($status),
    };
  }

  private function genderLabel(string $raw): string
  {
    $low = mb_strtolower(trim($raw));
    if ($low === 'l' || str_starts_with($low, 'laki')) {
      return 'Laki-laki';
    }
    if ($low === 'p' || str_starts_with($low, 'perem')) {
      return 'Perempuan';
    }

    return $raw !== '' ? $raw : '–';
  }

  private function makeInitials(string $name): string
  {
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $letters = array_map(static fn(string $p): string => mb_strtoupper(mb_substr($p, 0, 1)), array_slice($parts, 0, 2));

    return implode('', $letters) ?: 'MH';
  }
}
