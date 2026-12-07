<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class SuperAdmin extends Authenticatable
{
    use Notifiable, SoftDeletes;

    protected $table = 'super_admins';

    protected $primaryKey = 'id_super_admin';

    protected $fillable = [
        'nip',
        'nama_super_admin',
        'jabatan',
        'unit_level',
        'unit_name',
        'email',
        'no_hp',
        'password',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function isProdi(): bool
    {
        return $this->unit_level === 'prodi';
    }

    public function isRektorat(): bool
    {
        return $this->unit_level === 'rektorat';
    }

    public function unitLevelLabel(): string
    {
        return $this->isRektorat() ? 'Pihak Rektorat' : 'Pihak Prodi';
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->nama_super_admin)) ?: [];
        $letters = array_map(static fn(string $p): string => mb_strtoupper(mb_substr($p, 0, 1)), array_slice($parts, 0, 2));

        return implode('', $letters) ?: 'SA';
    }
}
