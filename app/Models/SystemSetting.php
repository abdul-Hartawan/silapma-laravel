<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SystemSetting extends Model
{
    private const CACHE_KEY = 'silapma_system_settings_map';

    protected $table = 'system_settings';

    protected $fillable = [
        'key',
        'value',
        'group',
        'label',
    ];

    public static function defaultDefinitions(): array
    {
        return [
            'institution_university' => [
                'value' => 'Universitas Islam Negeri Sumatera Utara Medan',
                'group' => 'report',
                'label' => 'Nama Universitas',
            ],
            'institution_faculty' => [
                'value' => 'Fakultas Sains dan Teknologi',
                'group' => 'report',
                'label' => 'Nama Fakultas',
            ],
            'institution_department' => [
                'value' => 'Program Studi Sistem Informasi',
                'group' => 'report',
                'label' => 'Nama Program Studi',
            ],
            'institution_address' => [
                'value' => "Jln. Lapangan Golf, Desa Durian Jangak, Kecamatan Pancur Batu, Kabupaten Deli Serdang\nProvinsi Sumatera Utara, Kode Pos: 20353",
                'group' => 'report',
                'label' => 'Alamat Kop Laporan',
            ],
            'institution_contact' => [
                'value' => 'Telp. (061) 6615683 - 6622925, Fax. (061) 6615683',
                'group' => 'report',
                'label' => 'Telepon & Fax Kop',
            ],
            'institution_web_email' => [
                'value' => 'URL: www.saintek.uinsu.ac.id, email: saintek@uinsu.ac.id',
                'group' => 'report',
                'label' => 'Website & Email Kop',
            ],
            'report_signer_title' => [
                'value' => 'Ketua Program Studi Sistem Informasi',
                'group' => 'report',
                'label' => 'Jabatan Penandatangan Laporan',
            ],
            'report_signer_name' => [
                'value' => 'Dr. Pimpinan Prodi Sistem Informasi, M.Kom.',
                'group' => 'report',
                'label' => 'Nama Penandatangan Laporan',
            ],
            'report_signer_nip' => [
                'value' => '197805142005011002',
                'group' => 'report',
                'label' => 'NIP Penandatangan Laporan',
            ],
            'ai_assistant_enabled' => [
                'value' => '1',
                'group' => 'ai',
                'label' => 'Aktifkan Layanan Asisten AI Mahasiswa',
            ],
        ];
    }
    /**
     * @return array<string, string>
     */
    public static function allMap(): array
    {
        $defaults = array_map(static fn(array $item): string => $item['value'], self::defaultDefinitions());

        if (!Schema::hasTable('system_settings')) {
            return $defaults;
        }

        $stored = Cache::remember(self::CACHE_KEY, now()->addHours(6), static function (): array {
            return static::query()->pluck('value', 'key')->map(static fn($v): string => (string) ($v ?? ''))->all();
        });

        return array_merge($defaults, $stored);
    }

    public static function getValue(string $key, ?string $fallback = null): string
    {
        $map = self::allMap();

        return $map[$key] ?? ($fallback ?? '');
    }

    public static function setValue(string $key, ?string $value, string $group = 'general', ?string $label = null): void
    {
        static::query()->updateOrCreate(
            ['key' => $key],
            [
                'value' => $value,
                'group' => $group,
                'label' => $label ?? (self::defaultDefinitions()[$key]['label'] ?? $key),
            ]
        );

        Cache::forget(self::CACHE_KEY);
    }

    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
