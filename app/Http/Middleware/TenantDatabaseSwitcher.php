<?php

namespace App\Http\Middleware;

use Closure;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Spatie\Permission\PermissionRegistrar;

class TenantDatabaseSwitcher
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        Tenant::forgetCurrent();
        $tenant = Tenant::query()->where('domain', $request->getHost())->first();
        abort_unless($tenant, 404);

        $tenant->makeCurrent();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        try {
            return $next($request);
        } finally {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
            Tenant::forgetCurrent();
        }
    }
}
