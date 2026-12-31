<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserFavorite extends Model
{
    use HasFactory;

    public const LIMIT = 20;

    public const ICONS = [
        'star',
        'dashboard',
        'home',
        'users',
        'folder',
        'calendar',
        'user',
        'user-plus',
        'list',
        'check-square',
        'file-text',
        'chart',
        'briefcase',
        'link',
        'trending-up',
    ];

    protected $fillable = [
        'label',
        'path',
        'icon',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function toPayload(): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label,
            'path' => $this->path,
            'icon' => $this->icon,
            'deleteUrl' => route('favorites.destroy', $this),
        ];
    }
}
