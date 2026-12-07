<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Faq extends Model
{
    protected $table = 'faq';
    protected $primaryKey = 'id_faq';
    public $timestamps = false;
    protected $fillable = ['id_petugas', 'id_kategori', 'pertanyaan', 'jawaban'];
    protected function casts(): array
    {
        return ['id_petugas' => 'integer', 'id_kategori' => 'integer'];
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(Petugas::class, 'id_petugas', 'id_petugas');
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriPengaduan::class, 'id_kategori', 'id_kategori');
    }
}
