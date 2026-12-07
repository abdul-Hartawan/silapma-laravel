<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kategori_pengaduan', function (Blueprint $table): void {
            $table->increments('id_kategori');
            $table->string('nama_kategori', 50);
            $table->text('deskripsi_kategori');
        });

        Schema::create('mahasiswa', function (Blueprint $table): void {
            $table->increments('id_mhs');
            $table->string('nim', 10);
            $table->string('nama_mhs', 100);
            $table->enum('jenis_kelamin', ['L', 'P']);
            $table->year('angkatan');
            $table->unsignedTinyInteger('semester');
            $table->string('kelas', 10);
            $table->string('no_hp', 15);
            $table->string('alamat', 100);
            $table->enum('status_mhs', ['aktif', 'cuti', 'lulus', 'do']);
            $table->string('email', 100);
            $table->string('password', 255);
            $table->date('verifikasi_email');
            $table->string('kode_otp', 6)->nullable();

            $table->unique('nim', 'uq_mahasiswa_nim');
            $table->unique('email', 'uq_mahasiswa_email');
        });

        Schema::create('petugas', function (Blueprint $table): void {
            $table->increments('id_petugas');
            $table->string('nip', 18);
            $table->string('nama_petugas', 100);
            $table->string('jabatan', 50);
            $table->unsignedInteger('id_kategori');
            $table->string('no_hp', 15);
            $table->string('email', 100);
            $table->string('password', 255);
            $table->date('verifikasi_email');

            $table->unique('nip', 'uq_petugas_nip');
            $table->unique('email', 'uq_petugas_email');
            $table->index('id_kategori', 'fk_petugas_kategori');
            $table->foreign('id_kategori', 'fk_petugas_kategori_fk')
                ->references('id_kategori')->on('kategori_pengaduan')
                ->cascadeOnUpdate();
        });

        Schema::create('pengaduan', function (Blueprint $table): void {
            $table->increments('id_pengaduan');
            $table->unsignedInteger('id_mhs');
            $table->unsignedInteger('id_kategori');
            $table->string('judul_pengaduan', 150);
            $table->text('isi_pengaduan');
            $table->string('file_bukti', 100);
            $table->enum('status_pengaduan', ['pending', 'diproses', 'selesai', 'tidak_valid']);
            $table->date('tanggal_pengaduan');

            $table->index('id_mhs', 'fk_pengaduan_mahasiswa');
            $table->index('id_kategori', 'fk_pengaduan_kategori');
            $table->foreign('id_mhs', 'fk_pengaduan_mahasiswa_fk')
                ->references('id_mhs')->on('mahasiswa')->cascadeOnUpdate();
            $table->foreign('id_kategori', 'fk_pengaduan_kategori_fk')
                ->references('id_kategori')->on('kategori_pengaduan')->cascadeOnUpdate();
        });

        Schema::create('tanggapan', function (Blueprint $table): void {
            $table->increments('id_tanggapan');
            $table->unsignedInteger('id_pengaduan');
            $table->unsignedInteger('id_petugas');
            $table->date('tanggal_tanggapan');
            $table->text('tanggapan');

            $table->index('id_pengaduan', 'fk_tanggapan_pengaduan');
            $table->index('id_petugas', 'fk_tanggapan_petugas');
            $table->foreign('id_pengaduan', 'fk_tanggapan_pengaduan_fk')
                ->references('id_pengaduan')->on('pengaduan')->cascadeOnUpdate();
            $table->foreign('id_petugas', 'fk_tanggapan_petugas_fk')
                ->references('id_petugas')->on('petugas')->cascadeOnUpdate();
        });

        Schema::create('faq', function (Blueprint $table): void {
            $table->increments('id_faq');
            $table->unsignedInteger('id_petugas');
            $table->unsignedInteger('id_kategori');
            $table->string('pertanyaan', 255);
            $table->text('jawaban');

            $table->index('id_petugas', 'fk_faq_petugas');
            $table->index('id_kategori', 'fk_faq_kategori');
            $table->foreign('id_petugas', 'fk_faq_petugas_fk')
                ->references('id_petugas')->on('petugas')->cascadeOnUpdate();
            $table->foreign('id_kategori', 'fk_faq_kategori_fk')
                ->references('id_kategori')->on('kategori_pengaduan')->cascadeOnUpdate();
        });

        Schema::create('auth_tokens', function (Blueprint $table): void {
            $table->id();
            $table->enum('user_type', ['mahasiswa', 'petugas']);
            $table->unsignedBigInteger('user_id');
            $table->enum('purpose', ['registration', 'password_reset']);
            $table->char('token_hash', 64)->unique();
            $table->dateTime('expires_at');
            $table->dateTime('consumed_at')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->dateTime('created_at')->useCurrent();
            $table->index(['user_type', 'user_id', 'purpose'], 'auth_tokens_user_purpose_index');
            $table->index('expires_at', 'auth_tokens_expires_at_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auth_tokens');
        Schema::dropIfExists('faq');
        Schema::dropIfExists('tanggapan');
        Schema::dropIfExists('pengaduan');
        Schema::dropIfExists('petugas');
        Schema::dropIfExists('mahasiswa');
        Schema::dropIfExists('kategori_pengaduan');
    }
};
