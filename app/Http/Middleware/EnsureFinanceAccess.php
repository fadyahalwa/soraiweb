<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureFinanceAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $roleName = (string) ($request->user()?->role?->name ?? '');
        if (! in_array($roleName, ['super_admin', 'founder', 'admin'], true)) {
            abort(403, 'Akses modul keuangan terbatas untuk founder dan admin.');
        }

        return $next($request);
    }
}
