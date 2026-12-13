<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'email_verified_at', 'password', 'role', 'staff_role_id', 'is_host', 'host_verified_at', 'role_confirmed_at', 'suspended_at', 'suspension_reason'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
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
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_host' => 'boolean',
            'host_verified_at' => 'datetime',
            'role_confirmed_at' => 'datetime',
            'suspended_at' => 'datetime',
        ];
    }

    public function hasRole(UserRole $role): bool
    {
        return $this->role === $role;
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(UserRole::Admin);
    }

    public function isEmployer(): bool
    {
        return $this->hasRole(UserRole::Employer);
    }

    public function isStudent(): bool
    {
        return $this->hasRole(UserRole::Student);
    }

    public function isVerifiedHost(): bool
    {
        return $this->is_host && $this->host_verified_at !== null;
    }

    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    public function hasConfirmedRole(): bool
    {
        return ($this->attributes['role_confirmed_at'] ?? null) !== null;
    }

    public function socialAccounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
    }

    public function staffRole(): BelongsTo
    {
        return $this->belongsTo(AdminRole::class, 'staff_role_id');
    }

    /**
     * Super administrators are admin accounts without a restricted staff
     * role; they can access every admin segment at manage level.
     */
    public function isSuperAdmin(): bool
    {
        // Read the raw attributes array so factory-built instances that
        // never set staff_role_id (strict attribute mode) do not throw.
        return $this->isAdmin() && ($this->attributes['staff_role_id'] ?? null) === null;
    }

    public function canAccessAdminSegment(string $segment, string $requiredLevel = 'view'): bool
    {
        if (! $this->isAdmin()) {
            return false;
        }

        if ($this->isSuperAdmin()) {
            return true;
        }

        $role = $this->relationLoaded('staffRole') ? $this->staffRole : $this->staffRole()->first();

        return $role !== null && $role->allows($segment, $requiredLevel);
    }

    /**
     * Scope to admin accounts (super or restricted) whose staff role
     * grants at least view access to the given segment.
     */
    public function scopeAdminsWithSegment(Builder $query, string $segment): Builder
    {
        return $query
            ->where('role', UserRole::Admin)
            ->where(function (Builder $query) use ($segment): void {
                $query
                    ->whereNull('staff_role_id')
                    ->orWhereHas('staffRole', function (Builder $query) use ($segment): void {
                        $query->where(function (Builder $query) use ($segment): void {
                            $query
                                ->whereJsonContains('segments->'.$segment, 'view')
                                ->orWhereJsonContains('segments->'.$segment, 'manage');
                        });
                    });
            });
    }

    public function hasGoogleAccount(): bool
    {
        return $this->relationLoaded('socialAccounts')
            ? $this->socialAccounts->contains('provider', 'google')
            : $this->socialAccounts()->where('provider', 'google')->exists();
    }

    public function isActive(): bool
    {
        return ! $this->isSuspended();
    }

    public function dashboardRouteName(): string
    {
        return ($this->role ?? UserRole::Student)->dashboardRouteName();
    }

    public function studentProfile(): HasOne
    {
        return $this->hasOne(StudentProfile::class);
    }

    public function studentProfileOrCreate(): StudentProfile
    {
        return $this->studentProfile()->firstOrCreate();
    }

    public function company(): HasOne
    {
        return $this->hasOne(Company::class);
    }

    public function companyOrCreate(): Company
    {
        return $this->company()->firstOrCreate([], [
            'name' => $this->name,
        ]);
    }

    public function hostProfile(): HasOne
    {
        return $this->hasOne(HostProfile::class);
    }

    public function hostProfileOrCreate(): HostProfile
    {
        return $this->hostProfile()->firstOrCreate();
    }

    public function profilePhotoUrl(): ?string
    {
        return match ($this->role) {
            UserRole::Student => $this->studentProfile?->avatar_url,
            UserRole::Host => $this->hostProfile?->avatar_url,
            default => null,
        };
    }
}
