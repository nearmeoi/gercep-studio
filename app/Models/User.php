<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_DIRECTOR = 'director';

    public const ROLE_STAFF = 'staff';

    public const ROLES = [
        self::ROLE_DIRECTOR => 'Direktur / Admin',
        self::ROLE_STAFF => 'Staff',
    ];

    protected $fillable = [
        'employee_code',
        'name',
        'email',
        'role',
        'password',
        'is_active',
        'google_id',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'google_id',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function setEmployeeCodeAttribute(?string $value): void
    {
        $this->attributes['employee_code'] = $value === null ? null : strtoupper(trim($value));
    }

    public function setEmailAttribute(?string $value): void
    {
        $this->attributes['email'] = $value === null ? null : strtolower(trim($value));
    }

    public function isDirector(): bool
    {
        return $this->role === self::ROLE_DIRECTOR;
    }

    public function isStaff(): bool
    {
        return $this->role === self::ROLE_STAFF;
    }

    public function getRoleLabelAttribute(): string
    {
        return self::ROLES[$this->role] ?? Str::title($this->role);
    }

    public function initials(): string
    {
        $words = preg_split('/\s+/', trim($this->name)) ?: [];

        return strtoupper(collect($words)->filter()->take(2)->map(fn ($word) => mb_substr($word, 0, 1))->implode('')) ?: '?';
    }

    public function avatarClasses(): string
    {
        $palettes = [
            'bg-[#E9F2FF] text-[#0C66E4]',
            'bg-[#F3F0FF] text-[#5E4DB2]',
            'bg-[#DCFFF1] text-[#216E4E]',
            'bg-[#FFF7D6] text-[#7F5F01]',
            'bg-[#FFEDEB] text-[#AE2E24]',
            'bg-[#E6FCFF] text-[#206A83]',
        ];

        return $palettes[($this->id ?: crc32($this->name)) % count($palettes)];
    }

    public function assignedTasks(): HasMany
    {
        return $this->hasMany(Task::class, 'assignee_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
