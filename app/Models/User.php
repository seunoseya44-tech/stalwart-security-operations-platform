<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'guard_id_number', 'status', 'permissions', 'last_login_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'permissions' => 'array',
            'password' => 'hashed',
        ];
    }

    public const ADMIN_MODULES = [
        'services',
        'quotes',
        'contacts',
        'guards',
        'deployments',
        'clients',
        'vehicles',
        'incidents',
        'blog',
        'testimonials',
        'careers',
        'settings',
        'archive',
    ];

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['super_admin', 'admin'], true);
    }

    public function isStaff(): bool
    {
        return in_array($this->role, ['super_admin', 'admin', 'staff'], true);
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            'super_admin' => 'Super Admin',
            'admin' => 'Admin',
            default => 'Staff',
        };
    }

    public function canAccessModule(string $module): bool
    {
        if ($this->status !== 'active') {
            return false;
        }

        if ($this->isSuperAdmin()) {
            return true;
        }

        if (! $this->isAdmin()) {
            return false;
        }

        $permissions = $this->permissions ?: self::ADMIN_MODULES;

        return in_array('*', $permissions, true)
            || in_array($module, $permissions, true)
            || in_array('admin.'.$module, $permissions, true);
    }

    public function adminPermissions(): array
    {
        if ($this->isSuperAdmin()) {
            return ['*'];
        }

        if (! $this->isAdmin()) {
            return [];
        }

        return $this->permissions ?: self::ADMIN_MODULES;
    }
}
