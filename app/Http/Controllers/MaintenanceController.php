<?php

namespace App\Http\Controllers;

use App\Services\MaintenanceScheduleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class MaintenanceController extends Controller
{
    public function status(MaintenanceScheduleService $maintenance): JsonResponse
    {
        $setting = $maintenance->current();

        return response()->json([
            'active' => (bool) $setting->is_active,
            'scheduled' => $setting->status === 'scheduled' && $setting->scheduled_start_at?->isFuture(),
            'starts_at' => $setting->scheduled_start_at?->timezone(config('app.timezone'))->toIso8601String(),
        ]);
    }

    public function show(MaintenanceScheduleService $maintenance): View|RedirectResponse
    {
        $setting = $maintenance->current();
        if (! $setting->is_active) {
            if (auth()->check()) {
                return redirect()->route(match (auth()->user()->role) {
                    'admin' => 'admin.dashboard',
                    'staff' => 'staff.dashboard',
                    default => 'agent.dashboard',
                });
            }

            return redirect()->route('login');
        }

        return view('maintenance', ['maintenanceSetting' => $setting]);
    }
}
