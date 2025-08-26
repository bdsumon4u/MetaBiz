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
