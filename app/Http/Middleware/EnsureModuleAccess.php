<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureModuleAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $module = explode('.', $request->route()->getName())[0];
        abort_unless($request->user()->availableModules()[$module] ?? false, 403);

        return $next($request);
    }
}
