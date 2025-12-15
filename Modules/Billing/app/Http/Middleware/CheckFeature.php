<?php

namespace Modules\Billing\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Billing\Services\FeatureService;
use Symfony\Component\HttpFoundation\Response;

class CheckFeature
{
    public function __construct(protected FeatureService $featureService) {}

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$features  Any of these features grants access
     */
    public function handle(Request $request, Closure $next, string ...$features): Response
    {
        foreach ($features as $feature) {
            if ($this->featureService->tenantHasFeature($feature)) {
                return $next($request);
            }
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Your subscription plan does not include access to this feature.',
                'error' => 'feature_not_available',
            ], 403);
        }

        abort(403, 'Your subscription plan does not include access to this feature.');
    }
}
