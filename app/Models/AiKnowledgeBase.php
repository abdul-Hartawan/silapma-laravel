<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class AiKnowledgeBase extends Model
{
    protected $table = 'ai_knowledge_bases';

    protected $fillable = [
        'kode_butir',
        'id_kategori',
        'judul',
        'konten',
        'sumber_pedoman',
        'source_file_path',
        'source_file_name',
        'source_file_mime',
        'source_file_size',
        'is_active',
        'is_locked',
        'created_by_type',
        'created_by_id',
    ];

    protected function casts(): array
    {
        return [
            'id_kategori' => 'integer',
            'source_file_size' => 'integer',
            'is_active' => 'boolean',
            'is_locked' => 'boolean',
            'created_by_id' => 'integer',
        ];
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriPengaduan::class, 'id_kategori', 'id_kategori');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(Petugas::class, 'created_by_id', 'id_petugas');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function canBeViewedByPetugas(Petugas $petugas): bool
    {
        if ($this->id_kategori === null) {
            return true;
        }

        return (int) $this->id_kategori === (int)$petugas->id_kategori;
    }

    public function canBeManagedByPetugas(Petugas $petugas): bool
    {
        if ($this->is_locked) {
            return false;
        }

        if ($this->created_by_type === 'super_admin') {
            return false;
        }

        return $this->id_kategori !== null
            && (int) $this->id_kategori === (int)$petugas->id_kategori;
    }

    public function creatorLabel(): string
    {
        if ($this->created_by_type === 'super_admin') {
            return 'Super Admin';
        }

        if ($this->created_by_type === 'system') {
            return 'Sistem SILAPMA';
        }

        return $this->petugas?->nama_petugas ?? 'Petugas Bidang';
    }

    public function hasSourceDocument(): bool
    {
        return filled($this->source_file_path)
            && Storage::disk('local')->exists((string) $this->source_file_path);
    }

    public function isSourcePdf(): bool
    {
        $mime = strtolower((string)$this->source_file_mime);
        if ($mime === 'application/pdf') {
            return true;
        }

        return $this->sourceFileExtension() === 'PDF';
    }

    public function isSourceImage(): bool
    {
        $mime = strtolower((string)$this->source_file_mime);
        if (str_starts_with($mime, 'image/')) {
            return true;
        }

        return in_array($this->sourceFileExtension(), ['JPG', 'JPEG', 'PNG'], true);
    }

    public function sourceFileExtension(): string
    {
        $name = (string) ($this->source_file_name ?: $this->source_file_path);
        $ext = strtoupper((string) pathinfo($name, PATHINFO_EXTENSION));

        return $ext !== '' ? $ext : 'FILE';
    }

    public function formattedSourceFileSize(): ?string
    {
        $bytes = $this->source_file_size;
        if ($bytes === null) {
            return null;
        }
        if ($bytes <= 0) {
            return null;
        }

        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1) . ' KB';
        }

        return $bytes . ' B';
    }
}
