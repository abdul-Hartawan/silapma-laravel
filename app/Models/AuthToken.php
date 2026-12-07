<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuthToken extends Model
{
    public $timestamps = false;
    protected $table = 'auth_tokens';
    protected $fillable = ['user_type', 'user_id', 'purpose', 'token_hash', 'expires_at', 'consumed_at', 'attempts'];
    protected function casts(): array
    {
        return ['user_id' => 'integer', 'expires_at' => 'datetime', 'consumed_at' => 'datetime', 'attempts' => 'integer', 'created_at' => 'datetime'];
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class, 'user_id', 'id_mhs');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(Petugas::class, 'user_id', 'id_petugas');
    }
}
