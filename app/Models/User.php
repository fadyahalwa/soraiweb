<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $table = 'users';

    protected $fillable = [
        'role_id',
        'username',
        'email',
        'password_hash',
        'full_name',
        'phone',
        'avatar_path',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function getAuthPassword(): string
    {
        return (string) $this->password_hash;
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function getRememberTokenName(): string
    {
        return '';
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class, 'user_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'user_id');
    }

    public function isFounder(): bool
    {
        return in_array($this->role?->name, ['super_admin', 'founder'], true);
    }

    public function hasFinanceAccess(): bool
    {
        return in_array($this->role?->name, ['super_admin', 'founder', 'admin'], true);
    }

    public function hasPermission(string $code): bool
    {
        if ($this->isFounder()) {
            return true;
        }

        $role = $this->role;
        if (! $role) {
            return false;
        }

        return $role->permissions()->where('code', $code)->exists();
    }

    public function founderId(): ?int
    {
        return $this->employee?->founder?->id;
    }

    public function positionLabel(): string
    {
        $employee = $this->employee;
        if (! $employee) {
            return ucfirst((string) ($this->role?->name ?? 'Tim'));
        }

        $primary = $employee->position?->title ?: 'Founder';
        $extras = $employee->additionalPositions->pluck('title')->all();

        if (! empty($extras)) {
            return $primary . ' · ' . implode(' · ', $extras);
        }

        return $primary;
    }

    public function ownershipPercent(): ?string
    {
        $founder = $this->employee?->founder;
        if (! $founder) {
            return null;
        }

        $today = now()->toDateString();
        $row = $founder->ownerships()
            ->where('effective_from', '<=', $today)
            ->where(function ($q) use ($today) {
                $q->whereNull('effective_until')->orWhere('effective_until', '>=', $today);
            })
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->first();

        return $row ? rtrim(rtrim((string) $row->ownership_percent, '0'), '.') . '%' : null;
    }

    public function avatarUrl(): ?string
    {
        if (empty($this->avatar_path)) {
            return null;
        }
        return asset(ltrim((string) $this->avatar_path, '/'));
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->full_name)) ?: [];
        $initials = '';
        foreach (array_slice($parts, 0, 2) as $part) {
            $initials .= strtoupper(substr($part, 0, 1));
        }
        return $initials !== '' ? $initials : 'SW';
    }
}
