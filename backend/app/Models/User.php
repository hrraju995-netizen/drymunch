<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
        'admin_role_id',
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

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function adminRole(): BelongsTo
    {
        return $this->belongsTo(AdminRole::class, 'admin_role_id');
    }

    public function isSuperAdmin(): bool
    {
        if ($this->role !== 'admin' || !$this->is_active || $this->admin_role_id === null) {
            return false;
        }

        $role = $this->relationLoaded('adminRole') ? $this->adminRole : $this->adminRole()->first();
        if (!$role) {
            return false;
        }

        $perms = is_array($role->permissions) ? $role->permissions : [];

        return $role->slug === 'super_admin' || in_array('*', $perms, true);
    }

    public function hasAdminPermission(string $permission): bool
    {
        if ($this->role !== 'admin' || !$this->is_active) {
            return false;
        }

        if ($this->isSuperAdmin()) {
            return true;
        }

        $role = $this->relationLoaded('adminRole') ? $this->adminRole : $this->adminRole()->first();

        return $role ? $role->hasPermission($permission) : false;
    }

    public function roleLabel(): string
    {
        if ($this->role !== 'admin') {
            return 'Customer';
        }

        $role = $this->relationLoaded('adminRole') ? $this->adminRole : $this->adminRole()->first();

        return $role?->name ?: 'Super Admin';
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function cart(): HasOne
    {
        return $this->hasOne(Cart::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }
}
