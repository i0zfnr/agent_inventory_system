<?php

namespace App\Http\Controllers;

use App\Models\MaintenanceSetting;
use App\Services\MaintenanceScheduleService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminMaintenanceController extends Controller
{
    public function enable(Request $request, MaintenanceScheduleService $maintenance): RedirectResponse
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'expected_end_at' => ['nullable', 'date_format:Y-m-d\\TH:i'],
        ]);
        $expectedEnd = isset($data['expected_end_at']) && $data['expected_end_at'] !== ''
            ? CarbonImmutable::createFromFormat('Y-m-d\\TH:i', $data['expected_end_at'], config('app.timezone'))
            : null;
        if ($expectedEnd && $expectedEnd->lte(now())) {
            throw ValidationException::withMessages(['expected_end_at' => 'The expected completion time must be in the future.']);
        }

        $setting = $maintenance->current();
        abort_if($setting->is_active, 409, 'Maintenance is already active.');
        $setting->fill([
            'is_active' => true,
            'status' => 'active',
            'message' => $data['message'],
            'scheduled_start_at' => null,
            'expected_end_at' => $expectedEnd,
            'reminder_at' => null,
            'reminder_sent_at' => null,
            'activated_at' => now(),
            'deactivated_at' => null,
            'scheduled_by' => auth()->id(),
            'cancelled_at' => null,
        ])->save();

        return redirect()->route('settings', ['section' => 'system-maintenance'])->with('success', 'Maintenance mode is now active.');
    }

    public function schedule(Request $request, MaintenanceScheduleService $maintenance): RedirectResponse
    {
        $data = $request->validate([
            'scheduled_start_at' => ['required', 'date_format:Y-m-d\\TH:i'],
            'expected_end_at' => ['nullable', 'date_format:Y-m-d\\TH:i', 'after:scheduled_start_at'],
            'message' => ['required', 'string', 'max:2000'],
        ]);
        $timezone = config('app.timezone');
        $start = CarbonImmutable::createFromFormat('Y-m-d\\TH:i', $data['scheduled_start_at'], $timezone);
        $end = isset($data['expected_end_at']) && $data['expected_end_at'] !== ''
            ? CarbonImmutable::createFromFormat('Y-m-d\\TH:i', $data['expected_end_at'], $timezone)
            : null;
        if ($start->lte(now())) {
            throw ValidationException::withMessages(['scheduled_start_at' => 'The maintenance start time must be in the future.']);
        }

        $setting = $maintenance->current();
        abort_if($setting->is_active || $setting->status === 'scheduled', 409, 'Disable or cancel the current maintenance state before creating another schedule.');
        $setting->fill([
            'is_active' => false,
            'status' => 'scheduled',
            'message' => $data['message'],
            'scheduled_start_at' => $start,
            'expected_end_at' => $end,
            'reminder_at' => $start->subHour(),
            'reminder_sent_at' => null,
            'activated_at' => null,
            'deactivated_at' => null,
            'scheduled_by' => auth()->id(),
            'cancelled_at' => null,
        ])->save();

        return redirect()->route('settings', ['section' => 'system-maintenance'])->with('success', 'Maintenance has been scheduled. Staff and Agents will be notified one hour beforehand.');
    }

    public function disable(MaintenanceScheduleService $maintenance): RedirectResponse
    {
        $setting = $maintenance->current();
        abort_unless($setting->is_active, 409, 'Maintenance is not active.');
        $setting->fill(['is_active' => false, 'status' => 'completed', 'deactivated_at' => now()])->save();

        return redirect()->route('settings', ['section' => 'system-maintenance'])->with('success', 'Maintenance mode has been disabled.');
    }

    public function cancel(MaintenanceScheduleService $maintenance): RedirectResponse
    {
        DB::transaction(function () use ($maintenance): void {
            $setting = MaintenanceSetting::query()->whereKey(1)->lockForUpdate()->firstOrFail();
            abort_unless($setting->status === 'scheduled', 409, 'There is no scheduled maintenance to cancel.');

            if ($setting->reminder_sent_at) {
                $maintenance->notifyActiveUsers('The scheduled AIS maintenance has been cancelled. You may continue using the system normally.');
            }

            $setting->fill(['status' => 'cancelled', 'is_active' => false, 'cancelled_at' => now()])->save();
        });

        return redirect()->route('settings', ['section' => 'system-maintenance'])->with('success', 'Scheduled maintenance has been cancelled.');
    }
}
