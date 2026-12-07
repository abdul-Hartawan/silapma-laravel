<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tabel Akun Super Admin (Mendukung Pihak Prodi & Pihak Rektorat)
        if (!Schema::hasTable('super_admins')) {
            Schema::create('super_admins', function (Blueprint $table) {
                $table->id('id_super_admin');
                $table->string('nip', 30)->unique();
                $table->string('nama_super_admin', 120);
                $table->string('jabatan', 120);
                $table->enum('unit_level', ['prodi', 'rektorat'])->default('prodi');
                $table->string('unit_name', 150);
                $table->string('email', 150)->unique();
                $table->string('no_hp', 25)->nullable();
                $table->string('password');
                $table->boolean('is_active')->default(true);
                $table->timestamp('last_login_at')->nullable();
                $table->rememberToken();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        // 2. Tabel Pengaturan Sistem (Kop Laporan, Penandatangan, Saklar AI)
        if (!Schema::hasTable('system_settings')) {
            Schema::create('system_settings', function (Blueprint $table) {
                $table->id();
                $table->string('key', 100)->unique();
                $table->text('value')->nullable();
                $table->string('group', 50)->default('general');
                $table->string('label', 150)->nullable();
                $table->timestamps();
            });
        }

        // 3. Lengkapi Kolom Soft Delete & Status Aktif pada Petugas
        Schema::table('petugas', function (Blueprint $table) {
            if (!Schema::hasColumn('petugas', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('verifikasi_email');
            }
            if (!Schema::hasColumn('petugas', 'remember_token')) {
                $table->rememberToken()->after('password');
            }
            if (!Schema::hasColumn('petugas', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        // 4. Lengkapi Kolom Soft Delete & Status Akses Portal pada Mahasiswa
        Schema::table('mahasiswa', function (Blueprint $table) {
            if (!Schema::hasColumn('mahasiswa', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('verifikasi_email');
            }
            if (!Schema::hasColumn('mahasiswa', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        // 5. Lengkapi Kolom Status Aktif & Soft Delete pada Kategori Pengaduan
        Schema::table('kategori_pengaduan', function (Blueprint $table) {
            if (!Schema::hasColumn('kategori_pengaduan', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('deskripsi_kategori');
            }
            if (!Schema::hasColumn('kategori_pengaduan', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        // 6. Kolom Pelacakan Alih Bidang pada Pengaduan (Khusus Super Admin)
        Schema::table('pengaduan', function (Blueprint $table) {
            if (!Schema::hasColumn('pengaduan', 'rerouted_at')) {
                $table->timestamp('rerouted_at')->nullable()->after('tanggal_pengaduan');
            }
            if (!Schema::hasColumn('pengaduan', 'rerouted_by')) {
                $table->unsignedBigInteger('rerouted_by')->nullable()->after('rerouted_at');
            }
            if (!Schema::hasColumn('pengaduan', 'reroute_note')) {
                $table->string('reroute_note', 255)->nullable()->after('rerouted_by');
            }
        });

        // 7. Kolom Status Aktif & Urutan pada FAQ (Untuk Manajemen FAQ Super Admin)
        Schema::table('faq', function (Blueprint $table) {
            if (!Schema::hasColumn('faq', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('jawaban');
            }
            if (!Schema::hasColumn('faq', 'urutan')) {
                $table->unsignedInteger('urutan')->default(0)->after('is_active');
            }
        });
    }

    public function down(): void
    {
        Schema::table('faq', function (Blueprint $table) {
            foreach (['urutan', 'is_active'] as $col) {
                if (Schema::hasColumn('faq', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('pengaduan', function (Blueprint $table) {
            foreach (['reroute_note', 'rerouted_by', 'rerouted_at'] as $col) {
                if (Schema::hasColumn('pengaduan', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('kategori_pengaduan', function (Blueprint $table) {
            foreach (['deleted_at', 'is_active'] as $col) {
                if (Schema::hasColumn('kategori_pengaduan', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('mahasiswa', function (Blueprint $table) {
            foreach (['deleted_at', 'is_active'] as $col) {
                if (Schema::hasColumn('mahasiswa', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('petugas', function (Blueprint $table) {
            foreach (['deleted_at', 'remember_token', 'is_active'] as $col) {
                if (Schema::hasColumn('petugas', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('super_admins');
    }
};
