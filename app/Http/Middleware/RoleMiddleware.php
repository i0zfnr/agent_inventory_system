<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $roles = array_merge(...array_map(fn ($x) => explode(',', $x), $roles));
        abort_unless(auth()->check() && auth()->user()->status !== 'inactive' && in_array(auth()->user()->role, $roles, true), 403);

        return $next($request);
    }
}
