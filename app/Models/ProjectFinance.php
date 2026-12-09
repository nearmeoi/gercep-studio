<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectFinance extends Model
{
    protected $fillable = [
        'project_id',
        'contract_value',
        'amount_received',
        'cost_value',
        'notes',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'contract_value' => 'decimal:2',
            'amount_received' => 'decimal:2',
            'cost_value' => 'decimal:2',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function outstanding(): float
    {
        return max(0, round((float) $this->contract_value - (float) $this->amount_received, 2));
    }

    public function margin(): float
    {
        return round((float) $this->contract_value - (float) $this->cost_value, 2);
    }
}
