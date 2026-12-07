<?php

namespace Tests\Feature;

use App\Models\KategoriPengaduan;
use App\Models\Mahasiswa;
use App\Models\Pengaduan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MahasiswaPengaduanTest extends TestCase
{
    use RefreshDatabase;

    private function student(string $nim): Mahasiswa
    {
        return Mahasiswa::create([
            'nim' => $nim, 'nama_mhs' => 'Mahasiswa '.$nim, 'jenis_kelamin' => 'L',
            'angkatan' => 2025, 'semester' => 2, 'kelas' => 'SI-1', 'no_hp' => '081234567890',
            'alamat' => 'Medan', 'status_mhs' => 'aktif', 'email' => $nim.'@test.local',
            'password' => Hash::make('secret-pass'), 'verifikasi_email' => now()->toDateString(), 'kode_otp' => null,
        ]);
    }

    public function test_student_can_create_complaint_with_private_evidence(): void
    {
        Storage::fake('local');
        $student = $this->student('1111111111');
        $category = KategoriPengaduan::create(['nama_kategori' => 'Akademik', 'deskripsi_kategori' => 'Test']);
        $file = UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf');

        $response = $this->actingAs($student, 'mahasiswa')->post(route('mahasiswa.pengaduan.store'), [
            'judul_pengaduan' => 'Nilai belum tersedia', 'id_kategori' => $category->id_kategori,
            'isi_pengaduan' => 'Nilai mata kuliah belum tampil di portal akademik.', 'file_bukti' => $file,
        ]);

        $response->assertRedirectToRoute('mahasiswa.dashboard');
        $complaint = Pengaduan::firstOrFail();
        $this->assertSame($student->id_mhs, $complaint->id_mhs);
        $this->assertSame('pending', $complaint->status_pengaduan);
        Storage::disk('local')->assertExists($complaint->file_bukti);
    }

    public function test_student_cannot_access_another_students_complaint(): void
    {
        $owner = $this->student('2222222222');
        $other = $this->student('3333333333');
        $category = KategoriPengaduan::create(['nama_kategori' => 'Akademik', 'deskripsi_kategori' => 'Test']);
        $complaint = Pengaduan::create([
            'id_mhs' => $owner->id_mhs, 'id_kategori' => $category->id_kategori, 'judul_pengaduan' => 'Private',
            'isi_pengaduan' => 'Isi privat yang tidak boleh dibaca mahasiswa lain.', 'file_bukti' => '',
            'status_pengaduan' => 'pending', 'tanggal_pengaduan' => now()->toDateString(),
        ]);

        $this->actingAs($other, 'mahasiswa')->get(route('mahasiswa.pengaduan.show', $complaint))->assertForbidden();
    }

    public function test_student_is_limited_to_three_active_complaints(): void
    {
        $student = $this->student('4444444444');
        $category = KategoriPengaduan::create(['nama_kategori' => 'Akademik', 'deskripsi_kategori' => 'Test']);
        for ($i = 1; $i <= 3; $i++) {
            Pengaduan::create([
                'id_mhs' => $student->id_mhs, 'id_kategori' => $category->id_kategori, 'judul_pengaduan' => 'Aduan '.$i,
                'isi_pengaduan' => 'Isi pengaduan aktif yang cukup panjang untuk validasi.', 'file_bukti' => '',
                'status_pengaduan' => 'pending', 'tanggal_pengaduan' => now()->toDateString(),
            ]);
        }

        $response = $this->actingAs($student, 'mahasiswa')->post(route('mahasiswa.pengaduan.store'), [
            'judul_pengaduan' => 'Aduan keempat', 'id_kategori' => $category->id_kategori,
            'isi_pengaduan' => 'Isi pengaduan keempat yang seharusnya ditolak.',
        ]);

        $response->assertStatus(422);
        $this->assertCount(3, Pengaduan::all());
    }
}
