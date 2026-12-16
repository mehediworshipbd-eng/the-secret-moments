<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** auth:admin + optional permission: ->middleware('admin:orders.edit') */
class AdminAuth
{
    public function handle(Request $request, Closure $next, ?string $permission = null): Response
    {
        $admin = auth('admin')->user();
        if (! $admin || ! $admin->is_active) {
            auth('admin')->logout();
            return redirect()->route('admin.login');
        }
        if ($permission && ! $admin->hasPermission($permission)) {
            abort(403, 'You do not have permission for this page.');
        }
        return $next($request);
    }
}
