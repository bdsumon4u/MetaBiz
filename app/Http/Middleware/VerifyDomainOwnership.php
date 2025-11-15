<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\DomainStatus;
use App\Models\TenantDomain;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

final class VerifyDomainOwnership
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $host = $request->getHost();

        // Allow root domain access (handled by other middleware)
        if ($host === domain()) {
            return $next($request);
        }

        // Allow health check routes from any domain (for monitoring)
        if ($request->is('up') || $request->is('health')) {
            return $next($request);
        }

        // Check if it's a subdomain (tenant subdomain, not custom domain)
        if (is_subdomain($host)) {
            // Subdomains are handled by the tenant's domain field in tenants table
            // No verification needed for subdomains as they're managed by the platform
            return $next($request);
        }

        // Check cache first (much faster than database query)
        $isVerified = Cache::remember(
            TenantDomain::getDomainVerificationCacheKey($host),
            now()->addDay(),
            fn (): bool => TenantDomain::query()
                ->where('status', DomainStatus::VERIFIED)
                ->where('domain', $host)
                ->exists(),
        );

        if ($isVerified) {
            // Domain is verified, allow access
            return $next($request);
        }

        // Domain not found or not verified - block access
        abort(403, 'This domain is not registered or verified. Please add and verify this domain in your tenant settings before using it.');
    }
}
