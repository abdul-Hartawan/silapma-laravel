<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tanggapan extends Model
{
    protected $table = 'tanggapan';
    protected $primaryKey = 'id_tanggapan';
    public $timestamps = false;
    protected $fillable = ['id_pengaduan', 'id_petugas', 'tanggal_tanggapan', 'tanggapan'];
    protected function casts(): array
    {
        return ['id_pengaduan' => 'integer', 'id_petugas' => 'integer', 'tanggal_tanggapan' => 'date'];
    }

    public function pengaduan(): BelongsTo
    {
        return $this->belongsTo(Pengaduan::class, 'id_pengaduan', 'id_pengaduan');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(Petugas::class, 'id_petugas', 'id_petugas');
    }
}
