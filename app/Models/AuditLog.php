<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    public $timestamps = false;
    protected $fillable = ['actor_type', 'actor_id', 'action', 'auditable_type', 'auditable_id', 'metadata', 'created_at'];
    protected function casts(): array
    {
        return ['actor_id' => 'integer', 'auditable_id' => 'integer', 'metadata' => 'array', 'created_at' => 'datetime'];
    }
}
