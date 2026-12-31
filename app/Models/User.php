<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_SUPERADMIN = 'superadmin';

    public const ROLE_DIRECTOR = 'director';

    public const ROLE_FINANCE = 'finance';

    public const ROLE_STAFF = 'staff';

    public const ROLES = [
        self::ROLE_SUPERADMIN => 'Superadmin',
        self::ROLE_DIRECTOR => 'Direktur / Admin',
        self::ROLE_FINANCE => 'Staf Keuangan',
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
        'tutorial_completed_at',
        'tutorial_step',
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
            'tutorial_completed_at' => 'datetime',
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

    public function isSuperadmin(): bool
    {
        return $this->role === self::ROLE_SUPERADMIN;
    }

    public function isDirector(): bool
    {
        return $this->role === self::ROLE_DIRECTOR;
    }

    public function isAdmin(): bool
    {
        return $this->isSuperadmin() || $this->isDirector();
    }

    public function isStaff(): bool
    {
        return $this->role === self::ROLE_STAFF;
    }

    /**
     * Single source of truth for full finance access. This is intentionally a
     * method instead of a database marker so the role hierarchy stays the only
     * access model in the application.
     */
    public function isFinanceTeam(): bool
    {
        return $this->isAdmin() || $this->role === self::ROLE_FINANCE;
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
        return 'bg-surface-hover text-subtle';
    }

    public function assignedTasks(): HasMany
    {
        return $this->hasMany(Task::class, 'assignee_id');
    }

    public function payrollItems(): HasMany
    {
        return $this->hasMany(PayrollItem::class)->latest('id');
    }

    public function salary(): HasOne
    {
        return $this->hasOne(EmployeeSalary::class);
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(UserFavorite::class)->latest('id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
