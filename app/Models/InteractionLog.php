<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InteractionLog extends Model
{
    use HasFactory;

    public const TYPES = [
        'WhatsApp',
        'Meeting Offline',
        'Zoom/Call',
        'Kopi Darat',
        'Email/LinkedIn',
    ];

    protected $fillable = [
        'relation_id',
        'user_id',
        'interaction_date',
        'interaction_type',
        'summary',
        'next_followup_date',
    ];

    protected function casts(): array
    {
        return [
            'interaction_date' => 'date',
            'next_followup_date' => 'date',
        ];
    }

    public function relation(): BelongsTo
    {
        return $this->belongsTo(Relation::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
