<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SilapmaSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            foreach (['faq', 'tanggapan', 'pengaduan', 'petugas', 'mahasiswa', 'kategori_pengaduan'] as $table) {
                DB::table($table)->delete();
            }

            $sql = file_get_contents(database_path('seeders/sql/silapma_seed.sql'));
            if ($sql === false) {
                throw new \RuntimeException('Fixture SQL SILAPMA tidak ditemukan.');
            }

            DB::unprepared($sql);
        });
    }
}
