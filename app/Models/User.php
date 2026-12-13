<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Spatie\Permission\Traits\HasRoles;
use TypeError;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles {
        hasRole as hasDirectRole;
    }

    use Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'must_change_credentials',
        'temporary_credentials_expires_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_credentials' => 'boolean',
            'temporary_credentials_expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(AccessGroup::class, 'access_group_user');
    }

    public function effectiveRoles(): Collection
    {
        $this->loadMissing(['roles', 'groups.roles']);

        $groupRoles = $this->groups
            ->pluck('roles')
            ->flatten();

        return $this->roles
            ->concat($groupRoles)
            ->unique(fn (Role $role) => $role->getKey())
            ->values();
    }

    public function hasRole($roles, ?string $guard = null): bool
    {
        if ($this->hasDirectRole($roles, $guard)) {
            return true;
        }

        if (is_string($roles) && str_contains($roles, '|')) {
            $roles = explode('|', $roles);
        }

        if ($roles instanceof \BackedEnum) {
            $roles = $roles->value;
        }

        $effectiveRoles = $this->effectiveRoles()
            ->when($guard, fn (Collection $roles) => $roles->where('guard_name', $guard));

        if (is_int($roles) || PermissionRegistrar::isUid($roles)) {
            return $effectiveRoles->contains('id', $roles);
        }

        if (is_string($roles)) {
            return $effectiveRoles->contains('name', $roles);
        }

        if ($roles instanceof Role) {
            return $effectiveRoles->contains('id', $roles->getKey());
        }

        if (is_array($roles)) {
            foreach ($roles as $role) {
                if ($this->hasRole($role, $guard)) {
                    return true;
                }
            }

            return false;
        }

        if ($roles instanceof Collection) {
            return $roles->intersect($effectiveRoles)->isNotEmpty();
        }

        throw new TypeError('Unsupported type for $roles parameter to hasRole().');
    }

    public function hasAllRoles($roles, ?string $guard = null): bool
    {
        if (is_string($roles) && str_contains($roles, '|')) {
            $roles = explode('|', $roles);
        } elseif (! is_array($roles) && ! $roles instanceof Collection) {
            $roles = [$roles];
        }

        foreach ($roles as $role) {
            if (! $this->hasRole($role, $guard)) {
                return false;
            }
        }

        return true;
    }

    public function hasExactRoles($roles, ?string $guard = null): bool
    {
        if (is_string($roles) && str_contains($roles, '|')) {
            $roles = explode('|', $roles);
        } elseif ($roles instanceof Role || ! is_array($roles) && ! $roles instanceof Collection) {
            $roles = [$roles];
        }

        $roleNames = collect($roles)->map(fn ($role) => match (true) {
            $role instanceof Role => $role->name,
            $role instanceof \BackedEnum => $role->value,
            default => $role,
        });
        $effectiveRoleNames = $this->effectiveRoles()
            ->when($guard, fn (Collection $roles) => $roles->where('guard_name', $guard))
            ->pluck('name');

        return $roleNames->count() === $effectiveRoleNames->count()
            && $roleNames->diff($effectiveRoleNames)->isEmpty();
    }

    public function getRoleNames(): Collection
    {
        return $this->effectiveRoles()->pluck('name')->unique()->values();
    }

    public function getPermissionsViaRoles(): Collection
    {
        return $this->effectiveRoles()
            ->flatMap(fn (Role $role) => $role->loadMissing('permissions')->permissions)
            ->unique('id')
            ->values();
    }

    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    public function teachingAssignments(): HasMany
    {
        return $this->hasMany(TeachingAssignment::class, 'professor_id');
    }
}
