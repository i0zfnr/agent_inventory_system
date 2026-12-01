<?php

namespace Tests\Feature;

use App\Models\MaintenanceSetting;
use App\Models\User;
use App\Services\MaintenanceScheduleService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MaintenanceModeTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_settings_exposes_maintenance_controls_only_to_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $html = $this->actingAs($admin)->get(route('settings'))->assertOk()->getContent();
        $this->assertStringContainsString('System &amp; Maintenance', $html);
        $this->assertStringContainsString('Enable Maintenance Now', $html);
        $this->assertStringContainsString('Schedule Maintenance', $html);

        foreach (['staff', 'agent'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user)->get(route('settings'))->assertOk()->assertDontSee('System &amp; Maintenance');
            $this->post(route('admin.maintenance.enable'), ['message' => 'Private maintenance'])->assertForbidden();
            $this->post(route('admin.maintenance.schedule'), [])->assertForbidden();
            $this->post(route('admin.maintenance.disable'))->assertForbidden();
            $this->post(route('admin.maintenance.cancel'))->assertForbidden();
        }
    }

    public function test_admin_can_enable_and_disable_maintenance_while_staff_and_agents_are_blocked(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create(['role' => 'staff']);
        $agent = User::factory()->create(['role' => 'agent']);

        $this->actingAs($admin)->post(route('admin.maintenance.enable'), [
            'message' => 'AIS is undergoing scheduled maintenance.',
            'expected_end_at' => now()->addHours(2)->format('Y-m-d\\TH:i'),
        ])->assertRedirect(route('settings', ['section' => 'system-maintenance']));
        $this->assertDatabaseHas('maintenance_settings', ['id' => 1, 'is_active' => true, 'status' => 'active']);
        $this->get(route('admin.dashboard'))->assertOk();
        $this->get(route('products.index'))->assertOk();

        foreach ([[$staff, 'staff.dashboard', route('products.index')], [$agent, 'agent.dashboard', route('agent.catalogue')]] as [$user, $dashboard, $protectedPath]) {
            $this->actingAs($user)->get(route($dashboard))->assertRedirect(route('maintenance'));
            $this->get($protectedPath)->assertRedirect(route('maintenance'));
            $this->get(route('maintenance'))->assertOk()->assertSee('AIS is temporarily unavailable')->assertSee('AIS is undergoing scheduled maintenance.');
            $this->assertAuthenticatedAs($user);
        }

        $this->post('/logout');
        $this->post(route('login.submit'), [
            'email' => $staff->email,
            'password' => 'password',
            'role' => 'staff',
        ])->assertRedirect(route('maintenance'));
        $this->assertAuthenticatedAs($staff);

        $this->actingAs($admin)->post(route('admin.maintenance.disable'))->assertRedirect(route('settings', ['section' => 'system-maintenance']));
        $this->assertDatabaseHas('maintenance_settings', ['id' => 1, 'is_active' => false, 'status' => 'completed']);
        $this->actingAs($staff)->get(route('staff.dashboard'))->assertOk();
        $this->actingAs($agent)->get(route('agent.dashboard'))->assertOk();
    }

    public function test_scheduler_sends_one_hour_reminders_once_then_activates_maintenance(): void
    {
        CarbonImmutable::setTestNow('2026-10-07 20:00:00');
        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create(['role' => 'staff']);
        $agent = User::factory()->create(['role' => 'agent']);
        $inactiveAgent = User::factory()->create(['role' => 'agent', 'status' => 'inactive']);

        $this->actingAs($admin)->post(route('admin.maintenance.schedule'), [
            'scheduled_start_at' => '2026-10-07T22:00',
            'expected_end_at' => '2026-10-07T22:30',
            'message' => 'The system will be updated.',
        ])->assertRedirect(route('settings', ['section' => 'system-maintenance']));
        $setting = MaintenanceSetting::query()->findOrFail(1);
        $this->assertSame('2026-10-07 21:00:00', $setting->reminder_at->format('Y-m-d H:i:s'));
        $this->assertSame(0, DB::table('activity_notifications')->count());

        CarbonImmutable::setTestNow('2026-10-07 20:59:00');
        app(MaintenanceScheduleService::class)->processScheduledMaintenance();
        $this->assertDatabaseCount('activity_notifications', 0);

        CarbonImmutable::setTestNow('2026-10-07 21:00:00');
        Artisan::call('ais:process-maintenance-schedule');
        Artisan::call('ais:process-maintenance-schedule');
        $this->assertDatabaseCount('activity_notifications', 2);
        $this->assertDatabaseHas('activity_notifications', ['user_id' => $staff->id, 'message' => 'AIS will be under maintenance at 10:00 PM UTC. Please complete any ongoing work before then.']);
        $this->assertDatabaseHas('activity_notifications', ['user_id' => $agent->id, 'message' => 'AIS will be under maintenance at 10:00 PM UTC. Please complete any ongoing work before then.']);
        $this->assertDatabaseMissing('activity_notifications', ['user_id' => $admin->id]);
        $this->assertDatabaseMissing('activity_notifications', ['user_id' => $inactiveAgent->id]);
        $this->actingAs($staff)->get(route('staff.dashboard'))->assertOk()->assertSee('Scheduled maintenance in');
        $this->getJson(route('notifications.count'))->assertJsonPath('notifications.0.category', 'Scheduled Maintenance');

        CarbonImmutable::setTestNow('2026-10-07 22:00:00');
        Artisan::call('ais:process-maintenance-schedule');
        Artisan::call('ais:process-maintenance-schedule');
        $this->assertDatabaseHas('maintenance_settings', ['id' => 1, 'status' => 'active', 'is_active' => true]);
        $this->assertDatabaseCount('activity_notifications', 2);
        $this->actingAs($staff)->get(route('staff.dashboard'))->assertRedirect(route('maintenance'));
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();

        CarbonImmutable::setTestNow();
    }

    public function test_cancelling_after_reminder_notifies_staff_and_agents_and_removes_banner(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create(['role' => 'staff']);
        $agent = User::factory()->create(['role' => 'agent']);
        $inactiveStaff = User::factory()->create(['role' => 'staff', 'status' => 'inactive']);
        MaintenanceSetting::query()->whereKey(1)->update([
            'status' => 'scheduled',
            'is_active' => false,
            'message' => 'Planned maintenance.',
            'scheduled_start_at' => now()->addMinutes(50),
            'reminder_at' => now()->subMinutes(10),
            'reminder_sent_at' => now()->subMinutes(10),
        ]);

        $this->actingAs($admin)->post(route('admin.maintenance.cancel'))->assertRedirect(route('settings', ['section' => 'system-maintenance']));
        $this->assertDatabaseHas('maintenance_settings', ['id' => 1, 'status' => 'cancelled', 'is_active' => false]);
        $this->assertDatabaseCount('activity_notifications', 2);
        $this->assertDatabaseHas('activity_notifications', ['user_id' => $staff->id, 'message' => 'The scheduled AIS maintenance has been cancelled. You may continue using the system normally.']);
        $this->assertDatabaseHas('activity_notifications', ['user_id' => $agent->id, 'message' => 'The scheduled AIS maintenance has been cancelled. You may continue using the system normally.']);
        $this->assertDatabaseMissing('activity_notifications', ['user_id' => $inactiveStaff->id]);
        $this->actingAs($staff)->getJson(route('notifications.count'))->assertJsonPath('notifications.0.category', 'Maintenance Cancelled');
        $this->actingAs($staff)->get(route('staff.dashboard'))->assertOk()->assertDontSee('Scheduled maintenance in');
        $this->actingAs($agent)->get(route('agent.dashboard'))->assertOk()->assertDontSee('Scheduled maintenance in');
    }
}
