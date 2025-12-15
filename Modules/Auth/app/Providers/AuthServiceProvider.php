<?php

namespace Modules\Auth\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Fortify;
use Livewire\Livewire;
use Modules\Auth\Actions\Central\CreateNewUser as CentralCreateNewUser;
use Modules\Auth\Actions\Central\ResetUserPassword as CentralResetUserPassword;
use Modules\Auth\Actions\Tenant\CreateNewUser as TenantCreateNewUser;
use Modules\Auth\Actions\Tenant\ResetUserPassword as TenantResetUserPassword;
use Nwidart\Modules\Traits\PathNamespace;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class AuthServiceProvider extends ServiceProvider
{
    use PathNamespace;

    protected string $name = 'Auth';

    protected string $nameLower = 'auth';

    /**
     * Boot the application events.
     */
    public function boot(): void
    {
        $this->registerCommands();
        $this->registerCommandSchedules();
        $this->registerTranslations();
        $this->registerConfig();
        $this->registerViews();
        $this->loadMigrationsFrom(module_path($this->name, 'database/migrations'));
        $this->configureFortify();
        $this->registerLivewireComponents();
    }

    /**
     * Register the service provider.
     */
    public function register(): void
    {
        $this->app->register(EventServiceProvider::class);
        $this->app->register(RouteServiceProvider::class);
        $this->app->register(GateServiceProvider::class);
    }

    /**
     * Register commands in the format of Command::class
     */
    protected function registerCommands(): void
    {
        // $this->commands([]);
    }

    /**
     * Register command Schedules.
     */
    protected function registerCommandSchedules(): void
    {
        // $this->app->booted(function () {
        //     $schedule = $this->app->make(Schedule::class);
        //     $schedule->command('inspire')->hourly();
        // });
    }

    /**
     * Register translations.
     */
    public function registerTranslations(): void
    {
        $langPath = resource_path('lang/modules/'.$this->nameLower);

        if (is_dir($langPath)) {
            $this->loadTranslationsFrom($langPath, $this->nameLower);
            $this->loadJsonTranslationsFrom($langPath);
        } else {
            $this->loadTranslationsFrom(module_path($this->name, 'lang'), $this->nameLower);
            $this->loadJsonTranslationsFrom(module_path($this->name, 'lang'));
        }
    }

    /**
     * Register config.
     */
    protected function registerConfig(): void
    {
        $configPath = module_path($this->name, config('modules.paths.generator.config.path'));

        if (is_dir($configPath)) {
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($configPath));

            foreach ($iterator as $file) {
                if ($file->isFile() && $file->getExtension() === 'php') {
                    $config = str_replace($configPath.DIRECTORY_SEPARATOR, '', $file->getPathname());
                    $config_key = str_replace([DIRECTORY_SEPARATOR, '.php'], ['.', ''], $config);
                    $segments = explode('.', $this->nameLower.'.'.$config_key);

                    // Remove duplicated adjacent segments
                    $normalized = [];
                    foreach ($segments as $segment) {
                        if (end($normalized) !== $segment) {
                            $normalized[] = $segment;
                        }
                    }

                    $key = ($config === 'config.php') ? $this->nameLower : implode('.', $normalized);

                    $this->publishes([$file->getPathname() => config_path($config)], 'config');
                    $this->merge_config_from($file->getPathname(), $key);
                }
            }
        }
    }

    /**
     * Merge config from the given path recursively.
     */
    protected function merge_config_from(string $path, string $key): void
    {
        $existing = config($key, []);
        $module_config = require $path;

        config([$key => array_replace_recursive($existing, $module_config)]);
    }

    /**
     * Register views.
     */
    public function registerViews(): void
    {
        $viewPath = resource_path('views/modules/'.$this->nameLower);
        $sourcePath = module_path($this->name, 'resources/views');

        $this->publishes([$sourcePath => $viewPath], ['views', $this->nameLower.'-module-views']);

        $this->loadViewsFrom(array_merge($this->getPublishableViewPaths(), [$sourcePath]), $this->nameLower);

        Blade::componentNamespace(config('modules.namespace').'\\'.$this->name.'\\View\\Components', $this->nameLower);
    }

    /**
     * Get the services provided by the provider.
     */
    public function provides(): array
    {
        return [];
    }

    private function getPublishableViewPaths(): array
    {
        $paths = [];
        foreach (config('view.paths') as $path) {
            if (is_dir($path.'/modules/'.$this->nameLower)) {
                $paths[] = $path.'/modules/'.$this->nameLower;
            }
        }

        return $paths;
    }

    /**
     * Configure Fortify for multi-guard authentication.
     */
    protected function configureFortify(): void
    {
        // Determine which guard we're using based on context
        $isTenantContext = function_exists('tenant') && tenant();

        if ($isTenantContext) {
            // Tenant context - use tenant guard and actions
            Fortify::createUsersUsing(TenantCreateNewUser::class);
            Fortify::resetUserPasswordsUsing(TenantResetUserPassword::class);
        } else {
            // Central context - use web guard and actions
            Fortify::createUsersUsing(CentralCreateNewUser::class);
            Fortify::resetUserPasswordsUsing(CentralResetUserPassword::class);
        }
    }

    /**
     * Register Livewire components.
     */
    protected function registerLivewireComponents(): void
    {
        // Central (Web guard) components
        Livewire::component('auth.central.login', \Modules\Auth\Livewire\Central\Login::class);
        Livewire::component('auth.central.forgot-password', \Modules\Auth\Livewire\Central\ForgotPassword::class);
        Livewire::component('auth.central.reset-password', \Modules\Auth\Livewire\Central\ResetPassword::class);
        Livewire::component('auth.central.verify-email', \Modules\Auth\Livewire\Central\VerifyEmail::class);
        Livewire::component('auth.central.two-factor-challenge', \Modules\Auth\Livewire\Central\TwoFactorChallenge::class);
        Livewire::component('auth.central.confirm-password', \Modules\Auth\Livewire\Central\ConfirmPassword::class);

        // Tenant guard components
        Livewire::component('auth.tenant.login', \Modules\Auth\Livewire\Tenant\Login::class);
        Livewire::component('auth.tenant.register', \Modules\Auth\Livewire\Tenant\Register::class);
        Livewire::component('auth.tenant.forgot-password', \Modules\Auth\Livewire\Tenant\ForgotPassword::class);
        Livewire::component('auth.tenant.reset-password', \Modules\Auth\Livewire\Tenant\ResetPassword::class);
        Livewire::component('auth.tenant.verify-email', \Modules\Auth\Livewire\Tenant\VerifyEmail::class);
        Livewire::component('auth.tenant.two-factor-challenge', \Modules\Auth\Livewire\Tenant\TwoFactorChallenge::class);
        Livewire::component('auth.tenant.confirm-password', \Modules\Auth\Livewire\Tenant\ConfirmPassword::class);
    }
}
