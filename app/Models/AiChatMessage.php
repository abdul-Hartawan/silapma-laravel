<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiChatMessage extends Model
{
    protected $table = 'ai_chat_messages';

    public $timestamps = false;

    protected $fillable = [
        'id_mhs',
        'session_key',
        'role',
        'content',
        'model_used',
        'metadata',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'id_mhs' => 'integer',
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class, 'id_mhs', 'id_mhs');
    }
}
