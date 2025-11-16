<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DomainStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * @property DomainStatus $status
 */
final class TenantDomain extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'domain',
        'token',
        'status',
        'verified_at',
        'last_verified_at',
        'is_primary',
    ];

    /**
     * Get the cache key for domain verification
     */
    public static function getDomainVerificationCacheKey(string $domain): string
    {
        return 'verified_domain:'.$domain;
    }

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function getVerificationTxtRecord(): string
    {
        return domain_verification_txt_prefix().'='.$this->token;
    }

    public function isVerified(): bool
    {
        return $this->status === DomainStatus::VERIFIED;
    }

    public function markAsVerified(): void
    {
        // Check if another tenant has already verified this domain
        $existingVerified = self::query()
            ->where('domain', $this->domain)
            ->where('status', DomainStatus::VERIFIED)
            ->where('id', '!=', $this->id)
            ->exists();

        if ($existingVerified) {
            throw new RuntimeException(
                "Domain '{$this->domain}' has already been verified by another tenant. Only one tenant can verify a domain."
            );
        }

        $this->update([
            'status' => DomainStatus::VERIFIED,
            'verified_at' => now(),
            'last_verified_at' => now(),
        ]);

        // If this is the first verified domain for the tenant, make it primary by default
        $tenant = $this->tenant;
        if ($tenant && ! $tenant->domains()->where('is_primary', true)->exists()) {
            $this->update(['is_primary' => true]);
        }

        // Clear cache when domain is verified
        Cache::forget(self::getDomainVerificationCacheKey($this->domain));
    }

    public function markAsFailed(): void
    {
        $this->update([
            'status' => DomainStatus::FAILED,
            'last_verified_at' => now(),
        ]);

        // If this was the primary domain and it failed, unset it as primary
        // This prevents using expired/failed domains for emails and links
        if ($this->is_primary) {
            $this->update(['is_primary' => false]);
        }

        // Clear cache when domain verification fails
        Cache::forget(self::getDomainVerificationCacheKey($this->domain));
    }

    public function markAsPending(): void
    {
        $this->update([
            'status' => DomainStatus::PENDING,
            'last_verified_at' => now(),
        ]);
    }

    protected static function booted(): void
    {
        self::creating(function (TenantDomain $tenantDomain): void {
            if (blank($tenantDomain->token)) {
                $tenantDomain->token = Str::random();
            }
        });

        self::deleting(function (TenantDomain $tenantDomain): void {
            // Clear cache when domain is deleted
            Cache::forget(self::getDomainVerificationCacheKey($tenantDomain->domain));
        });

        self::updated(function (TenantDomain $tenantDomain): void {
            // Clear cache when domain is updated (e.g., status change)
            if ($tenantDomain->isDirty('status') || $tenantDomain->isDirty('domain')) {
                Cache::forget(self::getDomainVerificationCacheKey($tenantDomain->domain));
                // Also clear cache for old domain if domain was changed
                if ($tenantDomain->isDirty('domain') && $tenantDomain->getOriginal('domain')) {
                    Cache::forget(self::getDomainVerificationCacheKey($tenantDomain->getOriginal('domain')));
                }
            }
        });
    }

    protected function casts(): array
    {
        return [
            'status' => DomainStatus::class,
            'verified_at' => 'datetime',
            'last_verified_at' => 'datetime',
            'is_primary' => 'boolean',
        ];
    }
}
