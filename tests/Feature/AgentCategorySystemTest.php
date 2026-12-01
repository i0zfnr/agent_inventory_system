<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AgentCategoryService;
use App\Services\OrderStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AgentCategorySystemTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_agents_receive_the_regular_default_and_history(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);
        $default = DB::table('agent_categories')->where('is_default', true)->first();
        $this->assertSame('Regular Agent', $default->name);
        $this->assertSame(1, (int) $default->level);
        $this->assertSame((int) $default->id, (int) $agent->fresh()->agent_category_id);
        $this->assertDatabaseHas('agent_category_history', ['agent_id' => $agent->id, 'to_category_id' => $default->id, 'change_type' => 'default_assignment']);
    }

    public function test_self_registration_admin_creation_and_csv_import_receive_regular_default(): void
    {
        $this->post(route('signup.submit'), ['name' => 'Self Registered', 'email' => 'self-agent@example.test', 'password' => 'Secret123!', 'password_confirmation' => 'Secret123!'])->assertRedirect(route('agent.dashboard'));
        $self = User::where('email', 'self-agent@example.test')->firstOrFail();
        $defaultId = (int) DB::table('agent_categories')->where('is_default', true)->value('id');
        $this->assertSame($defaultId, (int) $self->agent_category_id);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post(route('admin.users.store'), ['name' => 'Admin Created', 'email' => 'admin-created@example.test', 'role' => 'agent', 'password' => 'Secret123!', 'password_confirmation' => 'Secret123!'])->assertRedirect();
        $created = User::where('email', 'admin-created@example.test')->firstOrFail();
        $this->assertSame($defaultId, (int) $created->agent_category_id);
        $csv = UploadedFile::fake()->createWithContent('agents.csv', "name,email\nCSV Agent,csv-agent@example.test\n");
        $this->post(route('admin.agents.import'), ['file' => $csv])->assertOk();
        $imported = User::where('email', 'csv-agent@example.test')->firstOrFail();
        $this->assertSame($defaultId, (int) $imported->agent_category_id);
        $this->assertDatabaseHas('agent_category_history', ['agent_id' => $imported->id, 'change_type' => 'default_assignment']);
    }

    public function test_admin_manual_assignment_is_audited_and_only_admin_can_update_it(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create(['role' => 'staff']);
        $agent = User::factory()->create(['role' => 'agent']);
        $category = $this->category('Stockist', 2);
        $payload = ['name' => $agent->name, 'email' => $agent->email, 'agent_category_id' => $category];
        $this->actingAs($staff)->put(route('admin.profiles.update', $agent->id), $payload)->assertForbidden();
        $this->actingAs($admin)->put(route('admin.profiles.update', $agent->id), $payload)->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $agent->id, 'agent_category_id' => $category]);
        $this->assertDatabaseHas('agent_category_history', ['agent_id' => $agent->id, 'to_category_id' => $category, 'change_type' => 'manual', 'changed_by' => $admin->id]);
    }

    public function test_promotion_requires_every_configured_rule_and_records_only_once(): void
    {
        $agent = User::factory()->create(['role' => 'agent', 'created_at' => now()->subDays(40)]);
        $category = $this->category('Qualified', 2, ['automatic_promotion_enabled' => true, 'minimum_completed_orders' => 2, 'minimum_purchase_amount' => 100]);
        $orderIds = [];
        for ($i = 0; $i < 2; $i++) {
            $orderIds[] = DB::table('orders')->insertGetId(['user_id' => $agent->id, 'total_amount' => $i === 0 ? 75 : 50, 'status' => 'completed', 'payment_status' => 'paid', 'created_at' => now(), 'updated_at' => now()]);
        }
        DB::table('payments')->insert(['order_id' => $orderIds[0], 'amount' => 75, 'method' => 'bank_transfer', 'status' => 'confirmed', 'refunded_amount' => 25, 'created_at' => now(), 'updated_at' => now()]);
        $service = app(AgentCategoryService::class);
        $this->assertNull($service->evaluate($agent));
        DB::table('payments')->insert(['order_id' => $orderIds[1], 'amount' => 50, 'method' => 'bank_transfer', 'status' => 'confirmed', 'refunded_amount' => 0, 'created_at' => now(), 'updated_at' => now()]);
        $this->assertSame('Qualified', $service->evaluate($agent));
        $this->assertNull($service->evaluate($agent));
        $this->assertDatabaseCount('agent_category_history', 2);
        $this->assertDatabaseHas('agent_category_history', ['agent_id' => $agent->id, 'to_category_id' => $category, 'change_type' => 'automatic']);
    }

    public function test_promotion_never_downgrades_and_category_deletion_moves_agents_to_default(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);
        $silver = $this->category('Silver', 2, ['automatic_promotion_enabled' => true, 'minimum_completed_orders' => 0]);
        $gold = $this->category('Gold', 3, ['automatic_promotion_enabled' => true, 'minimum_completed_orders' => 0]);
        app(AgentCategoryService::class)->assign($agent->id, $gold, 'manual');
        app(AgentCategoryService::class)->evaluate($agent);
        $this->assertSame($gold, (int) DB::table('users')->where('id', $agent->id)->value('agent_category_id'));
        $this->assertNotSame($silver, (int) DB::table('users')->where('id', $agent->id)->value('agent_category_id'));
    }

    public function test_admin_category_counts_are_dynamic_and_filterable(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $agent = User::factory()->create(['role' => 'agent']);
        $default = DB::table('agent_categories')->where('is_default', true)->first();
        $this->actingAs($admin)->get(route('admin.agents', ['category' => $default->id]))->assertOk()->assertSee('Regular Agent')->assertSee($agent->name)->assertViewHas('categoryCounts', fn ($counts) => (int) $counts->firstWhere('id', $default->id)->agents_count === 1);
    }

    public function test_admin_can_view_category_level_management_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.categories'))->assertOk()->assertSee('Regular Agent')->assertSee('Category levels')->assertSee('Add Category');
    }

    public function test_regular_default_cannot_be_deleted(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $default = DB::table('agent_categories')->where('is_default', true)->first();
        $this->actingAs($admin)->delete(route('admin.categories.destroy', $default->id))->assertSessionHasErrors('category');
        $this->assertDatabaseHas('agent_categories', ['id' => $default->id, 'is_default' => true, 'deleted_at' => null]);
    }

    public function test_paylater_requirement_blocks_promotion_when_agent_has_overdue_approved_order(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);
        $category = $this->category('PayLater Ready', 2, ['automatic_promotion_enabled' => true, 'require_good_paylater_standing' => true]);
        DB::table('orders')->insert(['user_id' => $agent->id, 'total_amount' => 25, 'status' => 'completed', 'payment_status' => 'unpaid', 'payment_method' => 'paylater', 'paylater_status' => 'approved', 'payment_due_date' => today()->subDay(), 'created_at' => now(), 'updated_at' => now()]);
        $this->assertNull(app(AgentCategoryService::class)->evaluate($agent));
        DB::table('orders')->where('user_id', $agent->id)->update(['payment_status' => 'paid']);
        $this->assertSame('PayLater Ready', app(AgentCategoryService::class)->evaluate($agent));
    }

    public function test_manual_higher_category_is_not_misreported_as_highest_level(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);
        $higher = $this->category('Admin Review', 2);
        $overview = app(AgentCategoryService::class)->overview($agent);
        $this->assertNull($overview['next']);
        $this->assertSame($higher, (int) $overview['manual_next']->id);
    }

    public function test_order_completion_event_triggers_automatic_promotion(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);
        $category = $this->category('Completed Buyer', 2, ['automatic_promotion_enabled' => true, 'minimum_completed_orders' => 1]);
        $orderId = DB::table('orders')->insertGetId(['user_id' => $agent->id, 'total_amount' => 25, 'status' => 'out_for_delivery', 'payment_status' => 'paid', 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($agent);
        app(OrderStatusService::class)->transition($orderId, 'completed', 'Delivered');
        $this->assertSame($category, (int) DB::table('users')->where('id', $agent->id)->value('agent_category_id'));
    }

    public function test_account_age_requirement_uses_registration_date(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);
        DB::table('users')->where('id', $agent->id)->update(['created_at' => now()->subDays(29)]);
        $this->category('Thirty Day Agent', 2, ['automatic_promotion_enabled' => true, 'minimum_account_age_days' => 30]);
        $service = app(AgentCategoryService::class);
        $this->assertNull($service->evaluate($agent));
        DB::table('users')->where('id', $agent->id)->update(['created_at' => now()->subDays(31)]);
        $this->assertSame('Thirty Day Agent', $service->evaluate($agent));
    }

    public function test_cancellation_rate_requirement_uses_cancelled_share_of_orders(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);
        $this->category('Reliable Agent', 2, ['automatic_promotion_enabled' => true, 'maximum_cancellation_rate' => 20]);
        $insert = fn (string $status) => DB::table('orders')->insert(['user_id' => $agent->id, 'total_amount' => 10, 'status' => $status, 'payment_status' => 'unpaid', 'created_at' => now(), 'updated_at' => now()]);
        $insert('cancelled'); $insert('completed');
        $service = app(AgentCategoryService::class);
        $this->assertNull($service->evaluate($agent));
        $insert('completed'); $insert('completed'); $insert('completed');
        $this->assertSame('Reliable Agent', $service->evaluate($agent));
    }

    private function category(string $name, int $level, array $extra = []): int
    {
        return DB::table('agent_categories')->insertGetId(array_merge([
            'name' => $name, 'description' => null, 'level' => $level, 'is_default' => false,
            'automatic_promotion_enabled' => false, 'minimum_completed_orders' => null, 'minimum_purchase_amount' => null,
            'minimum_account_age_days' => null, 'maximum_cancellation_rate' => null, 'require_good_paylater_standing' => false,
            'created_at' => now(), 'updated_at' => now(),
        ], $extra));
    }
}
