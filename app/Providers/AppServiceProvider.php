<?php

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Schema;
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
        // @inr($amount, $decimals): rupees with Indian grouping, e.g. ₹12,34,567.
        Blade::directive('inr', fn (string $expression): string => "<?php echo e(\\App\\Services\\CurrencyFormatter::inr({$expression})); ?>");

        View::composer('*', function ($view) {
            $businessName = 'JewelERP';
            $tagline = 'Jewellery Suite';

            if (Schema::hasTable('settings')) {
                try {
                    $businessName = Setting::get('business_name', 'JewelERP') ?: 'JewelERP';
                    $tagline = Setting::get('tagline', 'Jewellery Suite') ?: 'Jewellery Suite';
                } catch (\Throwable) {
                    // fallback
                }
            }

            $view->with('businessName', $businessName);
            $view->with('businessTagline', $tagline);
        });
    }
}
