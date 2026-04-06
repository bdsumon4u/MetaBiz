<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\UlidBinaryCast;
use App\Enums\DomainStatus;
use App\Exceptions\TenantNotFoundException;
use App\Traits\MustVerifyPhone;
use Filament\Facades\Filament;
use Filament\Models\Contracts\HasAvatar;
use Illuminate\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute as AttributeCast;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Uid\Ulid;

final class Tenant extends Model implements HasAvatar
{
    /** @use HasFactory<\Database\Factories\TenantFactory> */
    use HasFactory;

    use MustVerifyEmail;
    use MustVerifyPhone;
    use Notifiable;

    protected $fillable = [
        'name', 'ulid', 'domain',
        'email', 'phone', 'about',
        'logo', 'favicon', 'social',
    ];

    /**
     * Resolve tenant by domain (subdomain or custom domain)
     */
    public static function resolveByDomain(string $host): ?self
    {
        // Check if it's a subdomain (tenant subdomain, not custom domain)
        if (is_subdomain($host)) {
            $prefix = Str::beforeLast($host, subdomain());

            return self::query()->where('domain', $prefix)->first();
        }

        // For custom domains, check tenant_domains table
        return self::query()
            ->whereRelation('domains', fn (Builder $query) => $query
                ->where(['domain' => $host, 'status' => DomainStatus::VERIFIED])
            )
            ->first();
    }

    public function resolveRouteBinding(mixed $value, mixed $field = null): Model
    {
        if ($field === 'domain') {
            $resolved = self::resolveByDomain((string) $value);

            throw_unless($resolved, (new TenantNotFoundException())->setModel(self::class, [$value]));

            return $resolved;
        }

        if ($field === 'ulid' && Str::isUlid($value)) {
            $value = Ulid::fromString($value)->toBinary();
        }

        $record = parent::resolveRouteBinding($value, $field);

        throw_unless($record, (new TenantNotFoundException())->setModel(self::class, [$value]));

        return $record;
    }

    public function domain(): AttributeCast
    {
        return AttributeCast::get(function (string $value): string {
            if (is_subdomain(request()->getHost())) {
                return subdomain($value);
            }

            // Use loaded relationship if available to avoid N+1 queries
            return when(
                $this->relationLoaded('domains'),
                fn () => $this->domains,
                fn (): HasMany => $this->domains()
            )
                ->where('is_primary', true)
                ->where('status', DomainStatus::VERIFIED)
                ->value('domain') ?? subdomain($value);
        });
    }

    public function getFilamentAvatarUrl(): ?string
    {
        return isset($this->favicon) ? Storage::url($this->favicon) : null;
    }

    public function getFilamentLogoUrl(): ?string
    {
        return isset($this->logo) ? Storage::url($this->logo) : null;
    }

    /**
     * @return BelongsToMany<User, $this, \Illuminate\Database\Eloquent\Relations\Pivot>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('is_owner');
    }

    public function owners(): BelongsToMany
    {
        return $this->users()->wherePivot('is_owner', true);
    }

    /**
     * @return HasMany<TenantDomain, $this>
     */
    public function domains(): HasMany
    {
        return $this->hasMany(TenantDomain::class);
    }

    public function getCurrentTenantLabel(): string
    {
        if (optional(Filament::auth()->user())->isOwner($this)) {
            return 'Owner';
        }

        return '';
    }

    /**
     * Check if tenant is older than 1 month
     */
    public function isOlderThanOneMonth(): bool
    {
        return $this->created_at->copy()->addMonth()->isPast();
    }

    /**
     * Check if tenant requires verification (older than 1 month and not fully verified)
     */
    public function requiresVerification(): bool
    {
        return $this->isOlderThanOneMonth() && ! $this->isFullyVerified();
    }

    /**
     * Check if verification is recommended (under 1 month and not fully verified)
     */
    public function shouldRecommendVerification(): bool
    {
        return ! $this->isOlderThanOneMonth() && ! $this->isFullyVerified();
    }

    /**
     * Check if tenant is fully verified (both email and phone verified)
     */
    public function isFullyVerified(): bool
    {
        return $this->hasVerifiedEmail() && $this->hasVerifiedPhone();
    }

    // public function giveSuperAdminRoleTo(User $user)
    // {
    //     // temporary: get session team_id for restore at end
    //     $session_team_id = getPermissionsTeamId();
    //     // set actual new team_id to package instance
    //     setPermissionsTeamId($this);
    //     // get the admin user and assign roles/permissions on new team model
    //     $user->assignRole($this->getSuperAdminRole());
    //     // restore session team_id to package instance using temporary value stored above
    //     setPermissionsTeamId($session_team_id);
    // }
    // private function getSuperAdminRole(): Role
    // {
    //     return tap(Utils::getRoleModel()::firstOrCreate(
    //         [
    //             'name' => Utils::getSuperAdminName(),
    //             Utils::getTenantModelForeignKey() => $this->getKey(),
    //         ],
    //         ['guard_name' => Utils::getFilamentAuthGuard()]
    //     ), fn (Role $role) => $role->givePermissionTo(
    //         Utils::getPermissionModel()::where('guard_name', Utils::getFilamentAuthGuard())->pluck('id')->toArray()
    //     ));
    // }
    /**
     * @return HasMany<BusinessManager, $this>
     */
    public function businessManagers(): HasMany
    {
        return $this->hasMany(BusinessManager::class);
    }

    /**
     * @return HasMany<AdAccount, $this>
     */
    public function adAccounts(): HasMany
    {
        return $this->hasMany(AdAccount::class);
    }

    protected static function booted(): void
    {
        self::creating(function (Tenant $tenant): void {
            $tenant->ulid = mb_strtolower((string) Str::ulid());
        });
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'social' => 'array',
            'ulid' => UlidBinaryCast::class,
        ];
    }
}
