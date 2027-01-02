<?php

namespace App\Http\Middleware;

use App\Services\ProductFilter;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-page HTML cache for guests (TRD 4.1). Personal bits (cart count, wishlist) are filled
 * by JavaScript from localStorage, so the cached HTML is the same for everyone.
 * Cleared whenever products, categories, banners, pages or settings change.
 */
class PageCache
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('shop.page_cache') || ! $request->isMethod('GET') || auth('customer')->check() || $request->hasSession() && $request->session()->has('errors')
            || ProductFilter::isFiltered($request)) { // endless filter combinations would only fill the disk
            return $next($request);
        }
        $key = 'page:'.Cache::get('page_cache_version', 1).':'.sha1($request->fullUrl());
        if ($html = Cache::get($key)) {
            return response($html)->header('X-Page-Cache', 'HIT')->header('Content-Type', 'text/html; charset=UTF-8');
        }
        $response = $next($request);
        if ($response->getStatusCode() === 200 && str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            Cache::put($key, $response->getContent(), $request->routeIs('home') ? min(600, (int) config('shop.page_cache_ttl')) : (int) config('shop.page_cache_ttl'));
            $response->headers->set('X-Page-Cache', 'MISS');
        }
        return $response;
    }

    public static function flush(): void
    {
        Cache::forever('page_cache_version', (int) Cache::get('page_cache_version', 1) + 1);
        Cache::forget('menu_cats');
    }
}
