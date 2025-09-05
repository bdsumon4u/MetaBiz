<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class BlockRootDomainAccess
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Allow access if not on root domain
        if ($request->getHost() !== domain()) {
            return $next($request);
        }

        // Block access to root domain - redirect to a 404 or show error
        abort(404, 'Access not allowed from root domain.');
    }
}
