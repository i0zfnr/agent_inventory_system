<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_reset_is_neutral_for_unknown_addresses(): void
    {
        $this->from(route('password.request'))->post(route('password.email'), ['email' => 'unknown@example.test'])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status', 'If that email address is registered, a password reset link will be sent shortly.');
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_password_reset_token_changes_only_the_password_and_preserves_role_flags(): void
    {
        Notification::fake();
        $agent = User::factory()->create(['role' => 'agent', 'must_change_password' => false]);
        $this->post(route('password.email'), ['email' => $agent->email])->assertRedirect();
        Notification::assertSentTo($agent, ResetPassword::class);

        $notice = Notification::sent($agent, ResetPassword::class)->first();
        $token = $notice->token;
        $this->from(route('password.reset', ['token' => $token, 'email' => $agent->email]))
            ->post(route('password.update'), [
                'token' => $token, 'email' => $agent->email,
                'password' => 'new-password-456', 'password_confirmation' => 'new-password-456',
            ])->assertRedirect(route('login'));

        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $agent->email]);
        $this->assertFalse(password_verify('old-password', $agent->fresh()->password));
        $this->assertTrue(password_verify('new-password-456', $agent->fresh()->password));
        $this->assertSame('agent', $agent->fresh()->role);
        $this->assertFalse((bool) $agent->fresh()->must_change_password);

        $this->post(route('password.update'), [
            'token' => $token, 'email' => $agent->email,
            'password' => 'new-password-789', 'password_confirmation' => 'new-password-789',
        ])->assertSessionHasErrors('email');
    }
}
