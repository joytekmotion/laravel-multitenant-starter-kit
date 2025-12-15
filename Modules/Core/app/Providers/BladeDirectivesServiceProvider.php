<?php

namespace Modules\Core\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class BladeDirectivesServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->registerRoleDirectives();
        $this->registerPermissionDirectives();
        $this->registerFeatureDirectives();
        $this->registerPlanDirectives();
    }

    /**
     * Register role-based directives.
     */
    protected function registerRoleDirectives(): void
    {
        // @role('admin') ... @endrole
        Blade::directive('role', function ($expression) {
            return "<?php if(auth('tenant')->check() && auth('tenant')->user()->hasRole({$expression})): ?>";
        });

        Blade::directive('endrole', fn () => '<?php endif; ?>');

        // @hasanyrole(['admin', 'editor']) ... @endhasanyrole
        Blade::directive('hasanyrole', function ($expression) {
            return "<?php if(auth('tenant')->check() && auth('tenant')->user()->hasAnyRole({$expression})): ?>";
        });

        Blade::directive('endhasanyrole', fn () => '<?php endif; ?>');

        // @unlessrole('admin') ... @endunlessrole
        Blade::directive('unlessrole', function ($expression) {
            return "<?php if(!auth('tenant')->check() || !auth('tenant')->user()->hasRole({$expression})): ?>";
        });

        Blade::directive('endunlessrole', fn () => '<?php endif; ?>');
    }

    /**
     * Register permission-based directives.
     */
    protected function registerPermissionDirectives(): void
    {
        // @permission('users.create') ... @endpermission
        Blade::directive('permission', function ($expression) {
            return "<?php if(auth('tenant')->check() && auth('tenant')->user()->hasPermissionTo({$expression})): ?>";
        });

        Blade::directive('endpermission', fn () => '<?php endif; ?>');

        // @hasanypermission(['users.view', 'users.create']) ... @endhasanypermission
        Blade::directive('hasanypermission', function ($expression) {
            return "<?php if(auth('tenant')->check() && auth('tenant')->user()->hasAnyPermission({$expression})): ?>";
        });

        Blade::directive('endhasanypermission', fn () => '<?php endif; ?>');
    }

    /**
     * Register feature-based directives.
     */
    protected function registerFeatureDirectives(): void
    {
        // @feature('advanced_reporting') ... @endfeature
        Blade::directive('feature', function ($expression) {
            return "<?php if(app(\Modules\Billing\Services\FeatureService::class)->tenantHasFeature({$expression})): ?>";
        });

        Blade::directive('endfeature', fn () => '<?php endif; ?>');

        // @unlessfeature('premium_support') ... @endunlessfeature
        Blade::directive('unlessfeature', function ($expression) {
            return "<?php if(!app(\Modules\Billing\Services\FeatureService::class)->tenantHasFeature({$expression})): ?>";
        });

        Blade::directive('endunlessfeature', fn () => '<?php endif; ?>');
    }

    /**
     * Register plan-based directives.
     */
    protected function registerPlanDirectives(): void
    {
        // @plan('pro', 'enterprise') ... @endplan
        Blade::directive('plan', function ($expression) {
            $plans = array_map('trim', explode(',', $expression));
            $plansArray = '['.implode(',', $plans).']';

            return "<?php
                \$__plans = {$plansArray};
                \$__subscriptionService = app(\Modules\Billing\Services\SubscriptionService::class);
                \$__hasAccess = false;
                foreach (\$__plans as \$__plan) {
                    if (\$__subscriptionService->isOnPlan(\$__plan)) {
                        \$__hasAccess = true;
                        break;
                    }
                }
                if (\$__hasAccess):
            ?>";
        });

        Blade::directive('endplan', fn () => '<?php endif; ?>');

        // @subscribed ... @endsubscribed
        Blade::directive('subscribed', fn () => "<?php if(app(\Modules\Billing\Services\SubscriptionService::class)->isActive()): ?>");

        Blade::directive('endsubscribed', fn () => '<?php endif; ?>');

        // @trialing ... @endtrialing
        Blade::directive('trialing', fn () => "<?php if(app(\Modules\Billing\Services\SubscriptionService::class)->isTrialing()): ?>");

        Blade::directive('endtrialing', fn () => '<?php endif; ?>');
    }
}
