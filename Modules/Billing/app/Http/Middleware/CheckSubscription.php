<?php

namespace Modules\Billing\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Billing\Services\SubscriptionService;
use Symfony\Component\HttpFoundation\Response;

class CheckSubscription
{
    public function __construct(protected SubscriptionService $subscriptionService) {}

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->subscriptionService->isActive()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'An active subscription is required to access this resource.',
                    'error' => 'subscription_required',
                ], 403);
            }

            return redirect()->route('billing.index')
                ->with('error', 'Please subscribe to access this feature.');
        }

        return $next($request);
    }
}
