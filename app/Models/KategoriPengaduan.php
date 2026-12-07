<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriPengaduan extends Model
{
    protected $table = 'kategori_pengaduan';
    protected $primaryKey = 'id_kategori';
    public $timestamps = false;
    protected $fillable = ['nama_kategori', 'deskripsi_kategori'];

    public function petugas(): HasMany
    {
        return $this->hasMany(Petugas::class, 'id_kategori', 'id_kategori');
    }

    public function pengaduan(): HasMany
    {
        return $this->hasMany(Pengaduan::class, 'id_kategori', 'id_kategori');
    }

    public function faq(): HasMany
    {
        return $this->hasMany(Faq::class, 'id_kategori', 'id_kategori');
    }
}
