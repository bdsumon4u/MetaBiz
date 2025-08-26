<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Filament\Http\Controllers\RedirectToTenantController;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class IgnoreTenantOnHostDomain
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->getHost() !== domain()) {
            return $next($request);
        }

        if ($request->url() !== action(RedirectToTenantController::class)) {
            return $next($request);
        }

        // forget parameter 'tenant' from url
        $request->route()->forgetParameter('tenant');

        return $next($request);
    }
}
