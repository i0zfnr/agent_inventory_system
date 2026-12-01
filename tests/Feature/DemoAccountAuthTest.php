<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoAccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DemoAccountAuthTest extends TestCase
{
    use RefreshDatabase;

    public static function accounts(): array
    {
        return [
            ['admin@demo.local', 'Admin123!', 'admin'],
            ['staff@demo.com', 'Staff123!', 'staff'],
            ['agent@demo.com', 'Agent123!', 'agent'],
        ];
    }

    #[DataProvider('accounts')]
    public function test_demo_login_and_subsequent_password_change(string $email, string $password, string $role): void
    {
        $this->seed(DemoAccountSeeder::class);
        $user = User::where('email', $email)->firstOrFail();
        // Existing accounts with the legacy flag must also have unrestricted access.
        $user->forceFill(['must_change_password' => true])->save();
        $this->assertTrue(Hash::check($password, $user->password));
        $this->assertSame($role, $user->role);
        $this->post('/login', ['email' => $email, 'password' => $password, 'role' => $role])->assertRedirect(route($role.'.dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->get(route($role.'.dashboard'))->assertOk();
        $this->get('/profile')->assertOk()->assertDontSee('This account is using a temporary password');
        $this->put('/profile', ['name' => $user->name, 'email' => $email])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check($password, $user->fresh()->password));

        $data = ['name' => $user->name, 'email' => $email, 'password' => 'Changed123!', 'password_confirmation' => 'Changed123!'];
        $this->put('/profile', $data + ['current_password' => 'incorrect'])->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check($password, $user->fresh()->password));
        $this->put('/profile', $data + ['current_password' => $password])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('Changed123!', $user->fresh()->password));
        $this->assertFalse($user->fresh()->must_change_password);
        $this->post('/logout')->assertRedirect(route('login'));
        Auth::forgetGuards();
        $this->post('/login', ['email' => $email, 'password' => $password, 'role' => $role])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login', ['email' => $email, 'password' => 'Changed123!', 'role' => $role])->assertRedirect(route($role.'.dashboard'));
        $this->get(route($role.'.dashboard'))->assertOk();
    }

    public function test_reset_preserves_existing_profiles_and_unrelated_data(): void
    {
        $existing = User::factory()->create(['email' => 'staff@demo.com', 'name' => 'Existing Staff', 'phone' => '0123456789', 'role' => 'agent']);
        DB::table('users')->where('id', $existing->id)->update(['status' => 'inactive', 'password' => 'invalid-old-hash']);
        $unrelated = User::factory()->create();
        $before = $unrelated->fresh()->getAttributes();
        $this->seed(DemoAccountSeeder::class);
        $this->seed(DemoAccountSeeder::class);
        $this->assertDatabaseCount('users', 4);
        $this->assertSame($before, $unrelated->fresh()->getAttributes());
        $this->assertDatabaseHas('users', ['id' => $existing->id, 'name' => 'Existing Staff', 'phone' => '0123456789', 'role' => 'staff', 'status' => 'active', 'must_change_password' => false]);
        $this->assertTrue(Hash::check('Staff123!', $existing->fresh()->password));
    }
}
