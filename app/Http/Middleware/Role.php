<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class Role
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $u = $request->user();
        if (!$u || !in_array($u->role, $roles, true)) abort(403, 'Anda tidak memiliki hak akses untuk halaman ini.');
        return $next($request);
    }
}
