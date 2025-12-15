<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Tenant\Models\TenantUser;
use Modules\User\Models\User;
use Symfony\Component\HttpFoundation\Response;

class EnsureCorrectGuard
{
    /**
     * Ensure the authenticated user belongs to the expected guard.
     *
     * This middleware prevents User tokens from being used on tenant routes
     * and TenantUser tokens from being used on central routes.
     *
     * @param  string  $expectedGuard  The expected guard ('web' for User, 'tenant' for TenantUser)
     */
    public function handle(Request $request, Closure $next, string $expectedGuard = 'web'): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        // Validate the user type matches the expected guard
        $isValid = match ($expectedGuard) {
            'web' => $user instanceof User,
            'tenant' => $user instanceof TenantUser,
            default => false,
        };

        if (! $isValid) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid token for this context.',
            ], 403);
        }

        return $next($request);
    }
}
