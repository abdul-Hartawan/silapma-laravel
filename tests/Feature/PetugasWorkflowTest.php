<?php

namespace Tests\Feature;

use App\Models\Faq;
use App\Models\KategoriPengaduan;
use App\Models\Mahasiswa;
use App\Models\Pengaduan;
use App\Models\Petugas;
use App\Models\Tanggapan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PetugasWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function category(string $name): KategoriPengaduan
    {
        return KategoriPengaduan::create(['nama_kategori' => $name, 'deskripsi_kategori' => 'Test category']);
    }

    private function officer(KategoriPengaduan $category, string $suffix): Petugas
    {
        return Petugas::create([
            'nip' => '19850101201001'.$suffix, 'nama_petugas' => 'Petugas '.$suffix, 'jabatan' => 'Petugas',
            'id_kategori' => $category->id_kategori, 'no_hp' => '081234567890', 'email' => 'officer'.$suffix.'@test.local',
            'password' => Hash::make('secret-pass'), 'verifikasi_email' => now()->toDateString(),
        ]);
    }

    private function complaint(Mahasiswa $student, KategoriPengaduan $category, string $title = 'Aduan'): Pengaduan
    {
        return Pengaduan::create([
            'id_mhs' => $student->id_mhs, 'id_kategori' => $category->id_kategori, 'judul_pengaduan' => $title,
            'isi_pengaduan' => 'Isi pengaduan yang cukup panjang untuk pengujian workflow petugas.', 'file_bukti' => '',
            'status_pengaduan' => 'pending', 'tanggal_pengaduan' => now()->toDateString(),
        ]);
    }

    private function student(string $nim, string $email): Mahasiswa
    {
        return Mahasiswa::create([
            'nim' => $nim, 'nama_mhs' => 'Mahasiswa '.$nim, 'jenis_kelamin' => 'L', 'angkatan' => 2025,
            'semester' => 2, 'kelas' => 'SI-1', 'no_hp' => '081234567890', 'alamat' => 'Medan',
            'status_mhs' => 'aktif', 'email' => $email, 'password' => Hash::make('secret-pass'),
            'verifikasi_email' => now()->toDateString(), 'kode_otp' => null,
        ]);
    }

    public function test_officer_can_process_and_resolve_complaint_with_response(): void
    {
        $category = $this->category('Akademik');
        $officer = $this->officer($category, '01');
        $student = $this->student('5555555555', 'workflow@test.local');
        $complaint = $this->complaint($student, $category);

        $this->actingAs($officer, 'petugas')->patch(route('petugas.pengaduan.process', $complaint))->assertRedirect();
        $this->assertSame('diproses', $complaint->fresh()->status_pengaduan);

        $this->actingAs($officer, 'petugas')->post(route('petugas.pengaduan.resolve', $complaint), ['tanggapan' => 'Pengaduan sudah kami tindak lanjuti.'])->assertRedirect();
        $this->assertSame('selesai', $complaint->fresh()->status_pengaduan);
        $this->assertDatabaseHas('tanggapan', ['id_pengaduan' => $complaint->id_pengaduan, 'id_petugas' => $officer->id_petugas]);
    }

    public function test_officer_cannot_access_another_category(): void
    {
        $categoryA = $this->category('Akademik');
        $categoryB = $this->category('Keuangan');
        $officer = $this->officer($categoryA, '02');
        $student = $this->student('6666666666', 'other@test.local');
        $complaint = $this->complaint($student, $categoryB, 'Aduan rahasia');

        $this->actingAs($officer, 'petugas')->get(route('petugas.pengaduan.show', $complaint))->assertForbidden();
        $this->actingAs($officer, 'petugas')->patch(route('petugas.pengaduan.process', $complaint))->assertForbidden();
    }

    public function test_faq_is_scoped_to_creator_and_category(): void
    {
        $category = $this->category('Sarana');
        $otherCategory = $this->category('Administrasi');
        $officer = $this->officer($category, '03');
        $otherOfficer = $this->officer($otherCategory, '04');
        $faq = Faq::create(['id_petugas' => $otherOfficer->id_petugas, 'id_kategori' => $otherCategory->id_kategori, 'pertanyaan' => 'Rahasia?', 'jawaban' => 'Tidak']);

        $this->actingAs($officer, 'petugas')->put(route('petugas.faq.update', $faq), ['pertanyaan' => 'Diubah', 'jawaban' => 'Tidak boleh'])->assertForbidden();
        $this->actingAs($officer, 'petugas')->post(route('petugas.faq.store'), ['pertanyaan' => 'Pertanyaan baru', 'jawaban' => 'Jawaban baru'])->assertRedirect();
        $this->assertDatabaseHas('faq', ['id_petugas' => $officer->id_petugas, 'id_kategori' => $category->id_kategori]);
    }

    public function test_officer_cannot_delete_own_account(): void
    {
        $category = $this->category('Administrasi');
        $officer = $this->officer($category, '05');
        $this->actingAs($officer, 'petugas')->delete(route('petugas.staff.destroy', $officer))->assertStatus(422);
        $this->assertDatabaseHas('petugas', ['id_petugas' => $officer->id_petugas]);
    }

    public function test_officer_dashboard_renders_its_category_context(): void
    {
        $category = $this->category('Sarana');
        $officer = $this->officer($category, '06');

        $this->actingAs($officer, 'petugas')->get(route('petugas.dashboard'))
            ->assertOk()
            ->assertSee('Sarana')
            ->assertSee('Dashboard Petugas');
    }

    public function test_status_change_writes_audit_log_and_dashboard_filter_is_server_side(): void
    {
        $category = $this->category('Akademik');
        $officer = $this->officer($category, '07');
        $student = $this->student('7777777777', 'filter@test.local');
        $first = $this->complaint($student, $category, 'Nilai belum muncul');
        $this->complaint($student, $category, 'Jadwal kuliah keliru');

        $this->actingAs($officer, 'petugas')->patch(route('petugas.pengaduan.process', $first));
        $this->assertDatabaseHas('audit_logs', ['action' => 'complaint.processed', 'auditable_id' => $first->id_pengaduan]);

        $this->actingAs($officer, 'petugas')->get(route('petugas.dashboard', ['page' => 'pengaduan', 'q' => 'Nilai belum']))
            ->assertOk()->assertSee('Nilai belum muncul')->assertDontSee('Jadwal kuliah keliru');
    }

    public function test_officer_can_update_owned_faq_and_staff_record(): void
    {
        $category = $this->category('Sarana');
        $officer = $this->officer($category, '08');
        $faq = Faq::create(['id_petugas' => $officer->id_petugas, 'id_kategori' => $category->id_kategori, 'pertanyaan' => 'Lama?', 'jawaban' => 'Singkat']);
        $staff = $this->officer($category, '09');

        $this->actingAs($officer, 'petugas')->put(route('petugas.faq.update', $faq), ['pertanyaan' => 'Berapa lama?', 'jawaban' => 'Sesuai antrean.'])->assertRedirect();
        $this->actingAs($officer, 'petugas')->put(route('petugas.staff.update', $staff), [
            'nip' => $staff->nip, 'nama_petugas' => 'Petugas Diperbarui', 'jabatan' => 'Koordinator',
            'no_hp' => $staff->no_hp, 'email' => $staff->email, 'password' => '',
        ])->assertRedirect();

        $this->assertDatabaseHas('faq', ['id_faq' => $faq->id_faq, 'pertanyaan' => 'Berapa lama?']);
        $this->assertDatabaseHas('petugas', ['id_petugas' => $staff->id_petugas, 'nama_petugas' => 'Petugas Diperbarui']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'faq.updated', 'auditable_id' => $faq->id_faq]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'staff.updated', 'auditable_id' => $staff->id_petugas]);
    }
}
