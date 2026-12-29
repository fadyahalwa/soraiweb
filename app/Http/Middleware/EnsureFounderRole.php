<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureFounderRole
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || ! $user->isFounder()) {
            abort(403, 'Halaman ini khusus pendiri atau pengelola utama.');
        }

        return $next($request);
    }
}
