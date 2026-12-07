<?php

namespace Database\Seeders;

use App\Models\SuperAdmin;
use App\Models\SystemSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            [
                'nip' => '197805142005011002',
                'nama_super_admin' => 'Dr. Ahmad Fauzi, M.Kom.',
                'jabatan' => 'Ketua Program Studi Sistem Informasi',
                'unit_level' => 'prodi',
                'unit_name' => 'Program Studi Sistem Informasi FST UINSU',
                'email' => 'kaprodi.si@uinsu.ac.id',
                'no_hp' => '081260001101',
                'password' => Hash::make('prodi12345'),
                'is_active' => true,
            ],
            [
                'nip' => '197209211998031001',
                'nama_super_admin' => 'Prof. Dr. H. Ridwan Lubis, M.Ag.',
                'jabatan' => 'Wakil Rektor Bidang Kemahasiswaan',
                'unit_level' => 'rektorat',
                'unit_name' => 'Rektorat Universitas Islam Negeri Sumatera Utara',
                'email' => 'rektorat@uinsu.ac.id',
                'no_hp' => '081260001102',
                'password' => Hash::make('rektorat12345'),
                'is_active' => true,
            ],
        ];

        foreach ($accounts as $account) {
            SuperAdmin::withTrashed()->updateOrCreate(
                ['email' => $account['email']],
                array_merge($account, ['deleted_at' => null])
            );
        }

        foreach (SystemSetting::defaultDefinitions() as $key => $meta) {
            SystemSetting::query()->firstOrCreate(
                ['key' => $key],
                [
                    'value' => $meta['value'],
                    'group' => $meta['group'],
                    'label' => $meta['label'],
                ]
            );
        }

        SystemSetting::clearCache();
    }
}
