<?php

namespace Tests\Feature;

use App\Models\KategoriPengaduan;
use App\Models\Mahasiswa;
use App\Models\Petugas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FoundationAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_mahasiswa_can_login_with_legacy_password_and_password_is_upgraded(): void
    {
        $student = Mahasiswa::create([
            'nim' => '1234567890', 'nama_mhs' => 'Test Mahasiswa', 'jenis_kelamin' => 'L',
            'angkatan' => 2025, 'semester' => 2, 'kelas' => 'SI-1', 'no_hp' => '081234567890',
            'alamat' => 'Medan', 'status_mhs' => 'aktif', 'email' => 'student@test.local',
            'password' => 'legacy-pass', 'verifikasi_email' => now()->toDateString(), 'kode_otp' => null,
        ]);

        $response = $this->post(route('mahasiswa.login.store'), [
            'nim' => $student->nim, 'password' => 'legacy-pass',
        ]);

        $response->assertRedirectToRoute('mahasiswa.dashboard');
        $this->assertAuthenticatedAs($student, 'mahasiswa');
        $this->assertTrue(Hash::check('legacy-pass', $student->fresh()->password));
    }

    public function test_petugas_can_login_with_hashed_password(): void
    {
        $category = KategoriPengaduan::create(['nama_kategori' => 'Akademik', 'deskripsi_kategori' => 'Test']);
        $officer = Petugas::create([
            'nip' => '198501012010011000', 'nama_petugas' => 'Test Petugas', 'jabatan' => 'Petugas',
            'id_kategori' => $category->id_kategori, 'no_hp' => '081234567890',
            'email' => 'officer@test.local', 'password' => Hash::make('secret-pass'),
            'verifikasi_email' => now()->toDateString(),
        ]);

        $response = $this->post(route('petugas.login.store'), [
            'nip' => $officer->nip, 'password' => 'secret-pass',
        ]);

        $response->assertRedirectToRoute('petugas.dashboard');
        $this->assertAuthenticatedAs($officer, 'petugas');
    }
}
