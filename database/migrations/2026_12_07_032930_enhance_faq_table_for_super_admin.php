<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('faq')) {
            return;
        }

        // 1. Buat id_petugas & id_kategori menjadi NULL-able dengan mempertahankan tipe kolom asli MySQL
        foreach (['id_petugas', 'id_kategori'] as $column) {
            $colMeta = collect(DB::select("SHOW COLUMNS FROM `faq` LIKE '{$column}'"))->first();
            if ($colMeta && strtoupper((string) ($colMeta->Null ?? '')) === 'NO') {
                $exactType = (string) $colMeta->Type;
                DB::statement("ALTER TABLE `faq` MODIFY COLUMN `{$column}` {$exactType} NULL DEFAULT NULL");
            }
        }

        // 2. Pastikan kolom is_active, urutan, jejak pembaruan, dan timestamps tersedia
        Schema::table('faq', function (Blueprint $table) {
            if (!Schema::hasColumn('faq', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('jawaban');
            }
            if (!Schema::hasColumn('faq', 'urutan')) {
                $table->unsignedInteger('urutan')->default(0)->after('is_active');
            }
            if (!Schema::hasColumn('faq', 'updated_by_type')) {
                $table->string('updated_by_type', 30)->nullable()->after('urutan');
            }
            if (!Schema::hasColumn('faq', 'updated_by_id')) {
                $table->unsignedBigInteger('updated_by_id')->nullable()->after('updated_by_type');
            }
            if (!Schema::hasColumn('faq', 'created_at')) {
                $table->timestamp('created_at')->nullable();
            }
            if (!Schema::hasColumn('faq', 'updated_at')) {
                $table->timestamp('updated_at')->nullable();
            }
        });

        // 3. Inisialisasi urutan berurutan (1, 2, 3, ...) untuk data FAQ lama yang masih bernilai 0
        $existing = DB::table('faq')
            ->orderByRaw('CASE WHEN urutan > 0 THEN 0 ELSE 1 END ASC')
            ->orderBy('urutan')
            ->orderBy('id_faq')
            ->get(['id_faq', 'urutan', 'created_at', 'updated_at']);

        $seq = 1;
        foreach ($existing as $row) {
            $updates = [];
            if ((int) ($row->urutan ?? 0) <= 0) {
                $updates['urutan'] = $seq;
            }
            if (empty($row->created_at)) {
                $updates['created_at'] = now();
            }
            if (empty($row->updated_at)) {
                $updates['updated_at'] = now();
            }
            if ($updates !== []) {
                DB::table('faq')->where('id_faq', $row->id_faq)->update($updates);
            }
            $seq++;
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('faq')) {
            return;
        }

        Schema::table('faq', function (Blueprint $table) {
            foreach (['updated_by_id', 'updated_by_type', 'created_at', 'updated_at'] as $col) {
                if (Schema::hasColumn('faq', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
