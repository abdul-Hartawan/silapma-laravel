<?php

namespace Database\Seeders;

use App\Models\AiKnowledgeBase;
use App\Models\KategoriPengaduan;
use Illuminate\Database\Seeder;

class AiKnowledgeSeeder extends Seeder
{
    public function run(): void
    {
        $academicCategoryId = KategoriPengaduan::query()
            ->where('nama_kategori', 'Akademik')
            ->value('id_kategori')
            ?? KategoriPengaduan::query()->orderBy('id_kategori')->value('id_kategori');

        $items = [
            [
                'kode_butir' => 'A1',
                'judul' => 'Ketentuan Beban Studi (SKS) Berdasarkan IPS',
                'konten' => 'Beban studi semester berikutnya ditentukan IPS: IPS 3,00 atau lebih paling banyak 24 SKS; IPS 2,50 sampai di bawah 3,00 paling banyak 21 SKS; IPS di bawah 2,50 paling banyak 18 SKS.',
            ],
            [
                'kode_butir' => 'A2',
                'judul' => 'Syarat dan Batas Pengajuan Cuti Akademik',
                'konten' => 'Mahasiswa dapat mengajukan cuti akademik paling lama dua semester selama masa studi, tidak berturut-turut lebih dari satu semester, setelah menempuh minimal dua semester.',
            ],
            [
                'kode_butir' => 'A3',
                'judul' => 'Pengaruh Cuti Akademik terhadap Masa Studi',
                'konten' => 'Masa cuti akademik tidak dihitung dalam batas masa studi.',
            ],
            [
                'kode_butir' => 'A4',
                'judul' => 'Batas Masa Studi Program Sarjana',
                'konten' => 'Batas masa studi program sarjana adalah 14 semester.',
            ],
            [
                'kode_butir' => 'A5',
                'judul' => 'Status Mahasiswa Nonaktif Tanpa Izin Cuti',
                'konten' => 'Mahasiswa yang tidak melakukan registrasi tanpa izin cuti dinyatakan nonaktif pada semester tersebut, dan masa nonaktif dihitung dalam masa studi.',
            ],
            [
                'kode_butir' => 'A6',
                'judul' => 'Aturan Perbaikan Nilai dan Mengulang Mata Kuliah',
                'konten' => 'Mahasiswa dapat memperbaiki nilai dengan mengulang mata kuliah pada semester berikutnya; nilai yang dipakai adalah nilai terbaik.',
            ],
            [
                'kode_butir' => 'A7',
                'judul' => 'Syarat Pengajuan Seminar Proposal Skripsi',
                'konten' => 'Mahasiswa dapat mengajukan seminar proposal skripsi setelah lulus minimal 120 SKS dengan IPK minimal 2,75.',
            ],
            [
                'kode_butir' => 'A8',
                'judul' => 'Batas Keterlambatan Registrasi Semester',
                'konten' => 'Keterlambatan registrasi dapat dilayani paling lambat dua minggu setelah jadwal registrasi berakhir dengan persetujuan wakil dekan bidang akademik.',
            ],
        ];

        foreach ($items as $item) {
            AiKnowledgeBase::updateOrCreate(
                ['kode_butir' => $item['kode_butir']],
                [
                    'id_kategori' => $academicCategoryId,
                    'judul' => $item['judul'],
                    'konten' => $item['konten'],
                    'sumber_pedoman' => 'Pedoman Akademik Latihan',
                    'is_active' => true,
                    'is_locked' => true,
                    'created_by_type' => 'super_admin',
                    'created_by_id' => null,
                ]
            );
        }
    }
}
