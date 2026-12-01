<?php

namespace App\Services;

use App\Models\MaintenanceSetting;
use Illuminate\Support\Facades\DB;

class MaintenanceScheduleService
{
    public function current(): MaintenanceSetting
    {
        return MaintenanceSetting::query()->firstOrCreate(
            ['id' => 1],
            ['status' => 'operational', 'is_active' => false],
        );
    }

    public function isActive(): bool
    {
        $setting = MaintenanceSetting::query()->find(1);
        if ($setting?->status === 'scheduled' && $setting->scheduled_start_at?->lte(now())) {
            $this->processScheduledMaintenance();
        }

        return (bool) MaintenanceSetting::query()->whereKey(1)->value('is_active');
    }

    public function processScheduledMaintenance(): void
    {
        DB::transaction(function (): void {
            $setting = MaintenanceSetting::query()->whereKey(1)->lockForUpdate()->first();
            if (! $setting || $setting->status !== 'scheduled' || ! $setting->scheduled_start_at) {
                return;
            }

            $now = now();
            if (! $setting->reminder_sent_at && $setting->reminder_at && $setting->reminder_at->lte($now) && $setting->scheduled_start_at->gt($now)) {
                $time = $setting->scheduled_start_at->timezone(config('app.timezone'))->format('g:i A');
                $this->notifyActiveUsers('AIS will be under maintenance at '.$time.' '.strtoupper($setting->scheduled_start_at->timezone(config('app.timezone'))->format('T')).'. Please complete any ongoing work before then.');
                $setting->reminder_sent_at = $now;
            }

            if ($setting->scheduled_start_at->lte($now)) {
                $setting->is_active = true;
                $setting->status = 'active';
                $setting->activated_at = $now;
            }

            $setting->save();
        });
    }

    public function notifyActiveUsers(string $message): void
    {
        $now = now();
        $recipients = DB::table('users')->whereIn('role', ['staff', 'agent'])->where('status', 'active')->pluck('id');

        foreach ($recipients as $userId) {
            DB::table('activity_notifications')->insert([
                'user_id' => $userId,
                'message' => $message,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
