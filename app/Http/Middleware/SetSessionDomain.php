<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SetSessionDomain
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $host = $request->getHost();

        if ($host === domain() || is_subdomain($host)) {
            config(['session.domain' => subdomain()]);
        } else {
            config(['session.domain' => null]);
        }

        return $next($request);
    }
}
