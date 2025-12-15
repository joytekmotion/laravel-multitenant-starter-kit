<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCentralDomain
{
    /**
     * Handle an incoming request.
     *
     * Ensures the request is coming from a central domain, not a tenant subdomain.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $hostname = $request->getHost();
        $centralDomains = config('tenancy.central_domains', []);

        // Check if the hostname is a central domain
        foreach ($centralDomains as $domain) {
            if ($hostname === $domain) {
                return $next($request);
            }
        }

        // Not a central domain - abort with 404 to not expose the route exists
        abort(404);
    }
}
