<?php

namespace App\Providers;

use App\Database\PatientMySqlConnector;
use App\Models\Category;
use App\Services\MenuPhotos;
use App\Services\Settings;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Settings::class);
        $this->app->bind('db.connector.mysql', PatientMySqlConnector::class);
    }

    public function boot(): void
    {
        // separate buckets so storefront API calls never block the dashboard login
        RateLimiter::for('shop-api', fn ($r) => Limit::perMinute(120)->by('api|'.$r->ip()));
        RateLimiter::for('otp', fn ($r) => Limit::perMinute(10)->by('otp|'.$r->ip()));
        RateLimiter::for('checkout', fn ($r) => Limit::perMinute(10)->by('co|'.$r->ip()));
        RateLimiter::for('admin-login', fn ($r) => Limit::perMinute(8)->by('al|'.$r->ip()));
        Paginator::defaultView('admin.partials.pagination');
        View::composer(['store.partials.header', 'store.partials.footer'], function ($view) {
            $view->with('menuCats', Cache::rememberForever('menu_cats', fn () => Category::whereNull('parent_id')->where('is_active', 1)->where('show_in_menu', 1)
                ->with(['children' => fn ($q) => $q->where('is_active', 1)->with(['children' => fn ($q) => $q->where('is_active', 1)])])
                ->orderBy('sort_order')->get()));
        });
        View::composer('store.partials.header', fn ($view) => $view->with('menuPhotos', app(MenuPhotos::class)->all()));
    }
}
