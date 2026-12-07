<?php

namespace App\Models;

use Illuminate\Auth\Authenticatable as AuthenticatableTrait;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;

class Petugas extends Model implements Authenticatable
{
    use AuthenticatableTrait, Notifiable;

    protected $table = 'petugas';
    protected $primaryKey = 'id_petugas';
    public $timestamps = false;
    protected $fillable = [
        'nip', 'nama_petugas', 'jabatan', 'id_kategori', 'no_hp', 'email', 'password', 'verifikasi_email',
    ];
    protected $hidden = ['password'];
    protected function casts(): array
    {
        return ['id_kategori' => 'integer', 'verifikasi_email' => 'date'];
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriPengaduan::class, 'id_kategori', 'id_kategori');
    }

    public function tanggapan(): HasMany
    {
        return $this->hasMany(Tanggapan::class, 'id_petugas', 'id_petugas');
    }

    public function faq(): HasMany
    {
        return $this->hasMany(Faq::class, 'id_petugas', 'id_petugas');
    }
}
