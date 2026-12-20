<?php

namespace App\Providers;

use App\Services\Admin\StaffNotifications;
use App\Services\Brand\BrandService;
use App\Services\Pricing\PricingService;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PricingService::class);
        $this->app->singleton(BrandService::class);
        $this->app->singleton(StaffNotifications::class);
    }

    public function boot(): void
    {
        // Staff permissions (config/permissions.php) are Gates: @can('domains.manage'), Gate::allows(), $user->can().
        Gate::before(fn ($user, string $ability) => \App\Support\Permissions::exists($ability) ? $user->hasPermission($ability) : null);

        // UI kit pagination (resources/views/vendor/pagination/ui.blade.php) for every ->links().
        Paginator::defaultView('pagination::ui');
        Paginator::defaultSimpleView('pagination::simple-ui');

        // Links in emails and redirects always use APP_URL in production, never the request's Host header.
        if ($this->app->environment('production') && config('app.url')) {
            \Illuminate\Support\Facades\URL::forceRootUrl(config('app.url'));
            if (str_starts_with((string) config('app.url'), 'https://')) {
                \Illuminate\Support\Facades\URL::forceScheme('https');
            }
        }

        // White-label: admin settings overlay config('ambition.*').
        $this->app->make(BrandService::class)->apply();
    }
}
