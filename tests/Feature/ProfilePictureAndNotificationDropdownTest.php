<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfilePictureAndNotificationDropdownTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_picture_upload_replacement_removal_and_server_side_validation(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'agent']);
        $initials = collect(preg_split('/\s+/', trim($user->name)))->filter()->take(2)->map(fn ($word) => strtoupper(substr($word, 0, 1)))->implode('');
        $profileHtml = $this->actingAs($user)->get(route('profile'))->assertOk()->assertSee('>'.$initials.'<', false)
            ->assertSee('Change profile picture')->assertSee('Profile Information')->assertSee('agentPictureCropDialog')
            ->assertSee('agentCropFrame')->assertDontSee('Save Picture')
            ->assertDontSee('id="profile-picture-current"', false)->assertDontSee('class="glass profile-form-card"', false)->getContent();
        $this->assertSame(1, substr_count($profileHtml, 'class="glass agent-my-profile-workspace"'));
        $this->assertStringContainsString('border-radius:21px', str_replace(' ', '', $profileHtml));
        $this->assertStringNotContainsString('name="address"', $profileHtml);

        $png = $this->onePixelPng();
        $this->post(route('profile.picture.store'), ['profile_picture' => UploadedFile::fake()->createWithContent('original-name.png', $png)])->assertRedirect();
        $firstPath = DB::table('users')->where('id', $user->id)->value('profile_picture_path');
        $this->assertStringStartsWith('profile-pictures/', $firstPath);
        $this->assertStringNotContainsString('original-name', $firstPath);
        Storage::disk('public')->assertExists($firstPath);

        $response = $this->postJson(route('profile.picture.store'), ['profile_picture' => UploadedFile::fake()->createWithContent('replacement.png', $png)]);
        $response->assertOk()->assertJsonPath('message', 'Profile picture updated.');
        $secondPath = DB::table('users')->where('id', $user->id)->value('profile_picture_path');
        $this->assertSame(Storage::disk('public')->url($secondPath), $response->json('url'));
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($secondPath);
        $this->get(route('profile'))->assertSee(Storage::disk('public')->url($secondPath));

        $this->deleteJson(route('profile.picture.destroy'))->assertOk()->assertJsonPath('url', null);
        $this->assertNull(DB::table('users')->where('id', $user->id)->value('profile_picture_path'));
        Storage::disk('public')->assertMissing($secondPath);

        $this->post(route('profile.picture.store'), ['profile_picture' => UploadedFile::fake()->create('payload.jpg', 5, 'text/plain')])->assertSessionHasErrors('profile_picture');
        $this->post(route('profile.picture.store'), ['profile_picture' => UploadedFile::fake()->createWithContent('picture.svg', $png)])->assertSessionHasErrors('profile_picture');
        $this->post(route('profile.picture.store'), ['profile_picture' => UploadedFile::fake()->create('too-large.png', 5121, 'image/png')])->assertSessionHasErrors('profile_picture');
    }

    public function test_admin_and_staff_self_profiles_use_the_shared_agent_workspace_and_cropper(): void
    {
        foreach (['admin', 'staff'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $html = $this->actingAs($user)->get(route('profile'))->assertOk()->getContent();
            $this->assertSame(1, substr_count($html, 'class="glass agent-my-profile-workspace"'));
            $this->assertStringContainsString('>'.$role.'<', strtolower($html));
            $this->assertStringContainsString('Change profile picture', $html);
            $this->assertStringContainsString('agentPictureCropDialog', $html);
            $this->assertStringContainsString('agentCropFrame', $html);
            $this->assertStringContainsString('Profile Information', $html);
            $this->assertStringContainsString('Password &amp; Security', $html);
            $this->assertStringContainsString('name="current_password"', $html);
            $this->assertStringContainsString('name="password_confirmation"', $html);
            $this->assertStringNotContainsString('class="glass profile-form-card', $html);
            $this->assertStringNotContainsString('Save Picture', $html);
            $this->assertStringNotContainsString('Agent Category', $html);
            $this->assertStringNotContainsString('Regular Agent', $html);
            $this->assertStringNotContainsString('Not assigned', $html);
        }
    }

    public function test_admin_and_staff_can_upload_and_remove_their_own_profile_picture(): void
    {
        Storage::fake('public');
        $png = $this->onePixelPng();

        foreach (['admin', 'staff'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user)->post(route('profile.picture.store'), [
                'profile_picture' => UploadedFile::fake()->createWithContent('profile.png', $png),
            ])->assertRedirect();

            $path = DB::table('users')->where('id', $user->id)->value('profile_picture_path');
            $this->assertNotNull($path);
            Storage::disk('public')->assertExists($path);
            $this->get(route('profile'))->assertSee(Storage::disk('public')->url($path));

            $this->delete(route('profile.picture.destroy'))->assertRedirect();
            $this->assertNull(DB::table('users')->where('id', $user->id)->value('profile_picture_path'));
            Storage::disk('public')->assertMissing($path);
        }
    }

    public function test_admin_profile_edit_cannot_change_another_users_profile_picture(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);
        $agent = User::factory()->create(['role' => 'agent']);
        $path = 'profile-pictures/agent-existing.jpg';
        Storage::disk('public')->put($path, 'existing image data');
        DB::table('users')->where('id', $agent->id)->update(['profile_picture_path' => $path]);

        $this->actingAs($admin)->put(route('admin.profiles.update', $agent->id), [
            'name' => $agent->name,
            'email' => $agent->email,
            'phone' => $agent->phone,
            'agent_category_id' => $agent->agent_category_id,
            'profile_picture_path' => 'profile-pictures/attacker.jpg',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', ['id' => $agent->id, 'profile_picture_path' => $path]);
        Storage::disk('public')->assertExists($path);
    }

    public function test_notification_dropdown_returns_three_latest_and_keeps_total_unread_accurate(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $ids = [];
        foreach (range(1, 5) as $number) {
            $ids[] = DB::table('activity_notifications')->insertGetId([
                'user_id' => $user->id,
                'message' => 'Payment update '.$number,
                'read_at' => $number === 4 ? now() : null,
                'created_at' => now()->addSeconds($number),
                'updated_at' => now(),
            ]);
        }

        $this->actingAs($user)->getJson(route('notifications.count'))->assertOk()->assertJsonPath('unread', 4)
            ->assertJsonCount(3, 'notifications')->assertJsonPath('notifications.0.id', $ids[4])
            ->assertJsonPath('has_notifications', true)->assertJsonPath('notifications.0.category', 'Payment')
            ->assertJsonPath('notifications.0.destination', route('staff.payments'));
        $this->actingAs($user)->get('/notifications')->assertNotFound();
    }

    public function test_empty_notification_dropdown_uses_no_notifications_message_without_full_page_link(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $this->actingAs($user)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('No notifications yet.')
            ->assertDontSee('View all notifications')
            ->assertDontSee('href="/notifications"', false);
    }

    public function test_notification_without_a_safe_destination_does_not_redirect_to_removed_page(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        DB::table('activity_notifications')->insert([
            'user_id' => $user->id,
            'message' => 'General system notice',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)->getJson(route('notifications.count'))
            ->assertJsonPath('has_notifications', true)
            ->assertJsonPath('notifications.0.destination', null);
    }

    public function test_notification_mark_read_json_updates_only_the_selected_notification(): void
    {
        $user = User::factory()->create(['role' => 'agent']);
        $other = User::factory()->create(['role' => 'agent']);
        $staff = User::factory()->create(['role' => 'staff']);
        $first = DB::table('activity_notifications')->insertGetId(['user_id' => $user->id, 'message' => 'Order received', 'created_at' => now(), 'updated_at' => now()]);
        $second = DB::table('activity_notifications')->insertGetId(['user_id' => $user->id, 'message' => 'Payment required', 'created_at' => now(), 'updated_at' => now()]);
        $private = DB::table('activity_notifications')->insertGetId(['user_id' => $other->id, 'message' => 'Private notice', 'created_at' => now(), 'updated_at' => now()]);
        $staffNotice = DB::table('activity_notifications')->insertGetId(['user_id' => $staff->id, 'message' => 'Staff notice', 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($user)->patchJson(route('notifications.update', $first))->assertOk()->assertJson(['success' => true]);
        $this->assertDatabaseHas('activity_notifications', ['id' => $first])->assertDatabaseMissing('activity_notifications', ['id' => $first, 'read_at' => null]);
        $this->assertDatabaseHas('activity_notifications', ['id' => $second, 'read_at' => null]);
        $this->assertDatabaseHas('activity_notifications', ['id' => $private, 'read_at' => null]);
        $this->getJson(route('notifications.count'))->assertJsonPath('unread', 1)->assertJsonPath('notifications.0.read', false);

        $this->actingAs($staff)->patchJson(route('notifications.update', $second))->assertNotFound();
        $this->patchJson(route('notifications.read-all'))->assertOk();
        $this->assertDatabaseMissing('activity_notifications', ['id' => $staffNotice, 'read_at' => null]);
        $this->assertDatabaseHas('activity_notifications', ['id' => $second, 'read_at' => null]);

        $this->actingAs($user)->patchJson(route('notifications.read-all'))->assertOk()->assertJson(['success' => true]);
        $this->assertDatabaseMissing('activity_notifications', ['id' => $first, 'read_at' => null]);
        $this->assertDatabaseMissing('activity_notifications', ['id' => $second, 'read_at' => null]);
        $this->assertDatabaseHas('activity_notifications', ['id' => $private, 'read_at' => null]);
        $this->assertDatabaseMissing('activity_notifications', ['id' => $staffNotice, 'read_at' => null]);
        $this->getJson(route('notifications.count'))->assertJsonPath('unread', 0);
    }

    public function test_account_links_are_in_sidebar_for_all_roles_without_topbar_account_dropdown(): void
    {
        foreach ([['admin', 'admin.categories'], ['staff', 'staff.dashboard'], ['agent', 'agent.dashboard']] as [$role, $page]) {
            $user = User::factory()->create(['role' => $role]);
            $response = $this->actingAs($user)->get(route($page))->assertOk();
            $html = $response->getContent();
            $sidebarStart = strpos($html, '<aside class="sidebar');
            $sidebar = substr($html, $sidebarStart, strpos($html, '</aside>', $sidebarStart) - $sidebarStart);
            $this->assertStringContainsString('class="sidebar-footer"', $sidebar);
            $this->assertStringContainsString('action="'.route('logout').'"', $sidebar);
            $this->assertSame(1, substr_count($html, 'action="'.route('logout').'"'));
            $headerStart = strpos($html, '<header class="topbar">');
            $topbar = substr($html, $headerStart, strpos($html, '</header>', $headerStart) - $headerStart);
            $this->assertStringNotContainsString('Logout', $topbar);

            $this->assertStringContainsString('<div class="nav-section">Account</div>', $sidebar);
            $this->assertStringContainsString('href="'.route('profile').'"', $sidebar);
            $this->assertStringContainsString('href="'.route('settings').'"', $sidebar);
            $this->assertStringNotContainsString('accountMenuButton', $topbar);
            $this->assertStringNotContainsString('My Profile', $topbar);
            $this->assertStringNotContainsString('Settings', $topbar);
            $this->assertStringContainsString('notificationMenuButton', $topbar);
            $this->assertStringContainsString('themeToggle', $topbar);

            if ($role === 'agent') {
                $this->assertStringContainsString('agent-workspace-page', $html);
            } else {
                $this->assertStringNotContainsString('agent-workspace-page', $html);
            }
        }
    }

    public function test_accent_color_is_saved_per_account_and_rejects_unknown_palettes(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'accent_color' => 'ais-blue']);
        $other = User::factory()->create(['role' => 'agent', 'accent_color' => 'teal']);

        $this->actingAs($admin)->postJson(route('settings.update'), ['accent_color' => 'violet'])
            ->assertOk()->assertJson(['success' => true, 'accent_color' => 'violet']);
        $this->assertDatabaseHas('users', ['id' => $admin->id, 'accent_color' => 'violet']);
        $this->assertDatabaseHas('users', ['id' => $other->id, 'accent_color' => 'teal']);

        $this->postJson(route('settings.update'), ['accent_color' => 'not-a-preset'])
            ->assertUnprocessable()->assertJsonValidationErrors('accent_color');
        $this->assertDatabaseHas('users', ['id' => $admin->id, 'accent_color' => 'violet']);

        $this->post(route('settings.update'), ['theme' => 'dark'])->assertRedirect();
        $this->assertSame('dark', session('theme'));
        $this->assertDatabaseHas('users', ['id' => $admin->id, 'accent_color' => 'violet']);
    }

    public function test_each_role_receives_its_own_saved_accent_in_appearance_settings(): void
    {
        foreach ([['admin', 'violet'], ['staff', 'emerald'], ['agent', 'rose']] as [$role, $accent]) {
            $user = User::factory()->create(['role' => $role, 'accent_color' => $accent]);
            $label = ucfirst($accent);
            $this->actingAs($user)->get(route('settings'))->assertOk()
                ->assertSee('data-accent-choice="'.$accent.'" aria-label="'.$label.' accent color" aria-pressed="true"', false);
        }
    }

    public function test_login_uses_safe_browser_accent_preload_with_ais_blue_default(): void
    {
        $this->get(route('login'))->assertOk()
            ->assertSee('aisAccentColor')
            ->assertSee('ais-blue')
            ->assertSee('indigo')
            ->assertSee('rose');
    }

    private function onePixelPng(): string
    {
        $chunk = static fn (string $type, string $data): string => pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));

        return "\x89PNG\r\n\x1a\n".$chunk('IHDR', pack('NNCCCCC', 1, 1, 8, 6, 0, 0, 0)).$chunk('IDAT', gzcompress("\x00\xff\x00\x00\xff")).$chunk('IEND', '');
    }
}
