<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BindSessionToTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $id = (string) Tenant::current()->getKey();
        if ($request->session()->get('tenant_id') !== $id) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $request->session()->put('tenant_id', $id);
        }

        return $next($request);
    }
}
