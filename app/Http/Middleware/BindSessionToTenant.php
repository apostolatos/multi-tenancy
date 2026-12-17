<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BindSessionToTenant
{
    private const SESSION_TENANT_ID = 'tenant_id';

    public function handle(Request $request, Closure $next): Response
    {
        $id = (string) Tenant::current()->getKey();
        if ($request->session()->get(self::SESSION_TENANT_ID) !== $id) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $request->session()->put(self::SESSION_TENANT_ID, $id);
        }

        return $next($request);
    }
}
