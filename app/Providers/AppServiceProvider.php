<?php

namespace App\Providers;

use App\Models\BookshopItem;
use App\Models\BookshopSchool;
use App\Models\Customer;
use App\Models\DailySession;
use App\Models\GiftLabOrder;
use App\Models\RequiredItem;
use App\Models\Vendor;
use App\Policies\BookshopItemPolicy;
use App\Policies\BookshopSchoolPolicy;
use App\Policies\CustomerPolicy;
use App\Policies\DailySessionPolicy;
use App\Policies\RequiredItemPolicy;
use App\Policies\VendorPolicy;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Vite;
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
        Paginator::useBootstrapFive();
        Vite::useBuildDirectory('dist');

        Gate::policy(Vendor::class, VendorPolicy::class);
        Gate::policy(Customer::class, CustomerPolicy::class);
        Gate::policy(BookshopItem::class, BookshopItemPolicy::class);
        Gate::policy(BookshopSchool::class, BookshopSchoolPolicy::class);
        Gate::policy(DailySession::class, DailySessionPolicy::class);
        Gate::policy(RequiredItem::class, RequiredItemPolicy::class);

        View::composer('layouts.app', function ($view) {
            $alerts = collect();
            if (auth()->check() && request()->routeIs('gift-lab.*')) {
                $alerts = GiftLabOrder::todayPendingAlerts()->get();
            }
            $view->with('giftTodayAlerts', $alerts);
        });
    }
}
