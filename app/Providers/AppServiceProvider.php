<?php

namespace App\Providers;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // can:module,pos (any listed key passes) and can:manage,pos; see App\Domains\Shared\Authorization\Permissions.
        Gate::define('module', fn (User $user, string ...$modules): bool => collect($modules)->contains(fn (string $module): bool => $user->canUseModule($module)));
        Gate::define('manage', fn (User $user, string $module): bool => $user->canManage($module));

        // @inr($amount, $decimals): rupees with Indian grouping, e.g. ₹12,34,567.
        Blade::directive('inr', fn (string $expression): string => "<?php echo e(\\App\\Services\\CurrencyFormatter::inr({$expression})); ?>");

        // Only the views that print the business identity; '*' also ran for every component and partial.
        View::composer(['layouts.app', 'auth.login', 'crm.index', 'inventory.labels', 'pos.invoice'], function ($view) {
            try {
                $settings = Setting::whereIn('key', ['business_name', 'tagline'])->pluck('value', 'key');
            } catch (\Throwable) {
                $settings = collect(); // settings table not migrated yet
            }

            $view->with('businessName', $settings->get('business_name') ?: 'JewelERP');
            $view->with('businessTagline', $settings->get('tagline') ?: 'Jewellery Suite');
        });
    }
}
