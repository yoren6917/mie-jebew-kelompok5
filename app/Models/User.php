<?php

namespace App\Models;

use App\Enums\RoleName;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'role_id',
        'name',
        'email',
        'phone',
        'password',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function orderStatusLogs(): HasMany
    {
        return $this->hasMany(OrderStatusLog::class);
    }

    public function recordedPayments(): HasMany
    {
        return $this->hasMany(Payment::class, 'recorded_by');
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function roleName(): ?RoleName
    {
        $slug = $this->role?->name;

        return $slug ? RoleName::tryFrom($slug) : null;
    }

    /**
     * Check whether the user holds any of the provided role slugs.
     *
     * @param  array<int, string|RoleName>|string|RoleName  $roles
     */
    public function hasRole(array|string|RoleName $roles): bool
    {
        $currentRole = $this->role?->name;
        if ($currentRole === null) {
            return false;
        }

        if ($currentRole === RoleName::Owner->value) {
            return true;
        }

        $allowed = collect(is_array($roles) ? $roles : [$roles])
            ->map(fn (string|RoleName $role) => $role instanceof RoleName ? $role->value : $role)
            ->all();

        return in_array($currentRole, $allowed, true);
    }

    public function isExactRole(string|RoleName $role): bool
    {
        $slug = $role instanceof RoleName ? $role->value : $role;

        return $this->role?->name === $slug;
    }
}
