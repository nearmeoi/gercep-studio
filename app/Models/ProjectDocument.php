<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectDocument extends Model
{
    public const CATEGORIES = [
        'perjanjian_kerja' => 'Perjanjian kerja',
        'perjanjian_kerja_tim' => 'Perjanjian Kerja Proyek (Tim)',
        'spesifikasi' => 'Spesifikasi',
        'berita_acara' => 'Berita acara',
        'invoice' => 'Invoice',
        'kuitansi' => 'Kuitansi',
    ];

    protected $fillable = [
        'project_id',
        'category',
        'title',
        'path',
        'original_name',
        'mime_type',
        'size',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }

    public function getSizeLabelAttribute(): string
    {
        $bytes = (int) $this->size;

        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1, ',', '.').' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 0, ',', '.').' KB';
        }

        return $bytes.' B';
    }
}
