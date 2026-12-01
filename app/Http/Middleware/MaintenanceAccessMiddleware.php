<?php

namespace App\Http\Middleware;

use App\Services\MaintenanceScheduleService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MaintenanceAccessMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && $user->role !== 'admin' && app(MaintenanceScheduleService::class)->isActive()) {
            return redirect()->route('maintenance');
        }

        return $next($request);
    }
}
