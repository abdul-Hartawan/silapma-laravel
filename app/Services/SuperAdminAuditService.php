<?php

namespace App\Services;

use App\Models\SuperAdmin;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SuperAdminAuditService
{
  /**
   * Mencatat aktivitas penting Super Admin ke tabel audit_logs.
   *
   * @param  array<string, mixed>  $metadata
   */
  public function record(
    ?SuperAdmin $actor,
    string $action,
    ?string $auditableType = null,
    ?int $auditableId = null,
    array $metadata = []
  ): void {
    if (!Schema::hasTable('audit_logs')) {
      return;
    }

    try {
      $payload = array_merge([
        'actor_name' => $actor?->nama_super_admin,
        'unit_level' => $actor?->unit_level,
        'ip' => request()?->ip(),
      ], $metadata);

      DB::table('audit_logs')->insert([
        'actor_type' => 'super_admin',
        'actor_id' => $actor?->id_super_admin ?? 0,
        'action' => $action,
        'auditable_type' => $auditableType,
        'auditable_id' => $auditableId,
        'metadata' => json_encode($payload, JSON_UNESCAPED_UNICODE),
        'created_at' => now(),
      ]);
    } catch (Throwable) {
      // Jangan menggagalkan aksi utama jika pencatatan audit terkendala
    }
  }
}
