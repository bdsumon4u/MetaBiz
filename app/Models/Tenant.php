<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\UlidBinaryCast;
use App\Enums\DomainStatus;
use App\Exceptions\TenantNotFoundException;
use Filament\Facades\Filament;
use Filament\Models\Contracts\HasAvatar;
use Illuminate\Database\Eloquent\Casts\Attribute as AttributeCast;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Uid\Ulid;

final class Tenant extends Model implements HasAvatar
{
    /** @use HasFactory<\Database\Factories\TenantFactory> */
    use HasFactory;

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
        if (Str::endsWith($host, subdomain())) {
            $subdomain = Str::beforeLast($host, subdomain());

            return self::query()->where('domain', $subdomain)->first();
        }

        // For custom domains, check tenant_domains table
        return TenantDomain::query()
            ->where('domain', $host)
            ->where('status', DomainStatus::VERIFIED)
            ->first()?->tenant;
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
        return AttributeCast::make(
            get: function (?string $value): string {
                /** @var TenantDomain|null $primaryDomain */
                $primaryDomain = $this->domains()
                    ->where('is_primary', true)
                    ->where('status', DomainStatus::VERIFIED)
                    ->first();

                if ($primaryDomain) {
                    return $primaryDomain->domain;
                }

                // Fallback to subdomain from tenants table
                if ($value === null || $value === '' || $value === '0') {
                    return '';
                }

                // Return full subdomain URL (e.g., "acme.mbizcrm.test")
                return subdomain($value);
            },
        );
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
}
