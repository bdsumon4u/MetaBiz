<?php

declare(strict_types=1);

use Illuminate\Support\Str;

if (! function_exists('test')) {
    function test(): string
    {
        return 'test';
    }
}

if (! function_exists('domain')) {
    function domain($url = ''): string
    {
        return parse_url((string) $url !== '' && (string) $url !== '0' ? (string) $url : (string) config('app.url'), PHP_URL_HOST);
    }
}

if (! function_exists('is_tld')) {
    function is_tld($value): bool
    {
        if (! filter_var($value, FILTER_VALIDATE_DOMAIN)) {
            return false;
        }

        return Str::contains($value, '.');
    }
}

if (! function_exists('subdomain')) {
    function subdomain(string $prefix = ''): string
    {
        return $prefix.'.'.domain();
    }
}

if (! function_exists('is_subdomain')) {
    function is_subdomain(string $value): bool
    {
        return Str::endsWith($value, subdomain());
    }
}

if (! function_exists('domain_verification_txt_prefix')) {
    /**
     * Get the TXT record prefix for domain verification
     * Generates a short prefix from the app domain (e.g., mbizcrm.test -> _mbizcrm)
     */
    function domain_verification_txt_prefix(): string
    {
        $appDomain = domain();
        // Extract the main domain part (before first dot)
        $mainDomain = str($appDomain)->before('.')->toString();
        // Create a short prefix (max 10 chars, lowercase, alphanumeric only)
        $prefix = str($mainDomain)
            ->lower()
            ->replaceMatches('/[^a-z0-9]/', '')
            ->limit(10)
            ->toString();

        return '_'.$prefix;
    }
}
