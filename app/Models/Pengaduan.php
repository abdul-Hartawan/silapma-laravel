<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pengaduan extends Model
{
    protected $table = 'pengaduan';
    protected $primaryKey = 'id_pengaduan';
    public $timestamps = false;
    protected $fillable = [
        'id_mhs',
        'id_kategori',
        'judul_pengaduan',
        'isi_pengaduan',
        'file_bukti',
        'status_pengaduan',
        'tanggal_pengaduan',
    ];
    protected function casts(): array
    {
        return ['id_mhs' => 'integer', 'id_kategori' => 'integer', 'tanggal_pengaduan' => 'date'];
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class, 'id_mhs', 'id_mhs');
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriPengaduan::class, 'id_kategori', 'id_kategori');
    }

    public function tanggapan(): HasMany
    {
        return $this->hasMany(Tanggapan::class, 'id_pengaduan', 'id_pengaduan');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status_pengaduan', ['pending', 'diproses']);
    }
}
