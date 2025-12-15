<?php

namespace Modules\Billing\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Billing\Services\SubscriptionService;
use Symfony\Component\HttpFoundation\Response;

class CheckPlan
{
    public function __construct(protected SubscriptionService $subscriptionService) {}

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$plans  Allowed plan slugs
     */
    public function handle(Request $request, Closure $next, string ...$plans): Response
    {
        foreach ($plans as $plan) {
            if ($this->subscriptionService->isOnPlan($plan)) {
                return $next($request);
            }
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Your current plan does not allow access to this resource. Please upgrade.',
                'error' => 'plan_upgrade_required',
            ], 403);
        }

        abort(403, 'Your current plan does not allow access to this resource. Please upgrade.');
    }
}
