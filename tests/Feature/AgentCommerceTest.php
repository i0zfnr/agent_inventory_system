<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AgentCommerceTest extends TestCase
{
    use RefreshDatabase;

    public function test_cart_checkout_creates_one_order_and_paylater_leaves_balance_unpaid(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);
        $admin = User::factory()->create(['role' => 'admin']);
        $first = $this->product('First', 5, '12.35');
        $second = $this->product('Second', 3, '2.10');
        $this->actingAs($agent)->post(route('agent.cart.store'), ['product_id' => $first, 'quantity' => 2])->assertRedirect();
        $this->post(route('agent.cart.store'), ['product_id' => $second, 'quantity' => 3])->assertRedirect();

        $this->post(route('agent.checkout'), $this->checkoutData('paylater'))->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('orders', ['user_id' => $agent->id, 'total_amount' => 31, 'payment_status' => 'unpaid', 'payment_method' => 'paylater', 'paylater_status' => 'pending']);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_items', 2);
        $this->assertDatabaseCount('cart_items', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('receipts', 0);
        $this->assertDatabaseHas('products', ['id' => $first, 'stock' => 3]);
        $this->assertDatabaseHas('products', ['id' => $second, 'stock' => 0]);
        $this->assertDatabaseHas('activity_notifications', ['user_id' => $admin->id]);
        $this->assertDatabaseHas('activity_notifications', ['user_id' => $agent->id]);
        $this->post(route('agent.checkout'), $this->checkoutData('cash', false))->assertRedirect();
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_checkout_rolls_back_all_items_when_stock_changes(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);
        $first = $this->product('Available', 5);
        $second = $this->product('Changed', 2);
        $this->actingAs($agent)->post(route('agent.cart.store'), ['product_id' => $first, 'quantity' => 2]);
        $this->post(route('agent.cart.store'), ['product_id' => $second, 'quantity' => 2]);
        DB::table('products')->where('id', $second)->update(['stock' => 1]);

        $this->post(route('agent.checkout'), $this->checkoutData('cash'))->assertSessionHasErrors('quantity');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('cart_items', 2);
        $this->assertDatabaseHas('products', ['id' => $first, 'stock' => 5]);
        $this->assertDatabaseCount('activity_notifications', 0);
    }

    public function test_cart_and_favourites_are_owned_and_quantities_are_stock_checked(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);
        $other = User::factory()->create(['role' => 'agent']);
        $product = $this->product('Private favourite', 3);
        $this->actingAs($agent)->post(route('agent.favourites.update', $product), ['favourite' => 1])->assertRedirect();
        $this->post(route('agent.favourites.update', $product), ['favourite' => 1])->assertRedirect();
        $this->post(route('agent.cart.store'), ['product_id' => $product, 'quantity' => 2])->assertRedirect();
        $this->post(route('agent.cart.store'), ['product_id' => $product, 'quantity' => 2])->assertSessionHasErrors('quantity');

        $this->actingAs($other)->get(route('agent.catalogue', ['favourites' => 1]))->assertDontSee('Private favourite');
        $this->get(route('agent.cart'))->assertDontSee('Private favourite');
        $this->patch(route('agent.cart.update', $product), ['quantity' => 1])->assertNotFound();
        $this->delete(route('agent.cart.destroy', $product))->assertRedirect();

        $this->assertDatabaseCount('favourites', 1);
        $this->assertDatabaseHas('cart_items', ['user_id' => $agent->id, 'quantity' => 2]);
        $this->actingAs($agent)->patch(route('agent.cart.update', $product), ['quantity' => 3])->assertRedirect();
        $this->post(route('agent.favourites.update', $product), ['favourite' => 0])->assertRedirect();
        $this->delete(route('agent.cart.destroy', $product))->assertRedirect();
        $this->assertDatabaseCount('cart_items', 0);
        $this->assertDatabaseCount('favourites', 0);
    }

    public function test_agent_cart_header_uses_live_quantity_and_replaces_only_the_agent_sidebar_link(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);
        $first = $this->product('Header Cart First', 10);
        $second = $this->product('Header Cart Second', 10);

        $response = $this->actingAs($agent)->get(route('agent.dashboard'))->assertOk();
        $html = $response->getContent();
        $sidebarStart = strpos($html, '<aside class="sidebar');
        $sidebar = substr($html, $sidebarStart, strpos($html, '</aside>', $sidebarStart) - $sidebarStart);
        $this->assertStringNotContainsString('title="My Cart"', $sidebar);
        $topbarStart = strpos($html, '<header class="topbar">');
        $topbar = substr($html, $topbarStart, strpos($html, '</header>', $topbarStart) - $topbarStart);
        $this->assertStringContainsString('id="agentCartButton"', $topbar);
        $this->assertStringContainsString('href="'.route('agent.cart').'"', $topbar);
        $this->assertStringNotContainsString('id="agentCartCount"', $html);

        $this->post(route('agent.cart.store'), ['product_id' => $first, 'quantity' => 3])->assertRedirect();
        $this->get(route('agent.dashboard'))->assertSee('id="agentCartCount"', false)->assertSee('>3</span>', false);

        $this->post(route('agent.cart.store'), ['product_id' => $second, 'quantity' => 2])->assertRedirect();
        $this->get(route('agent.dashboard'))->assertSee('>5</span>', false);

        $this->patch(route('agent.cart.update', $first), ['quantity' => 4])->assertRedirect();
        $this->get(route('agent.dashboard'))->assertSee('>6</span>', false);

        $this->delete(route('agent.cart.destroy', $second))->assertRedirect();
        $this->get(route('agent.dashboard'))->assertSee('>4</span>', false);

        $this->delete(route('agent.cart.destroy', $first))->assertRedirect();
        $this->get(route('agent.dashboard'))->assertDontSee('id="agentCartCount"', false);

        foreach ([['admin', 'admin.dashboard'], ['staff', 'staff.dashboard']] as [$role, $route]) {
            $user = User::factory()->create(['role' => $role]);
            $response = $this->actingAs($user)->get(route($route))->assertOk();
            $this->assertStringNotContainsString('id="agentCartButton"', $response->getContent());
            $this->assertStringNotContainsString('href="'.route('agent.cart').'"', $response->getContent());
        }
    }

    public function test_agent_catalogue_uses_shared_product_details_modal_and_legacy_details_route_opens_it(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);
        $product = $this->product('Modal Product', 7, '18.50');
        DB::table('products')->where('id', $product)->update([
            'sku' => 'MODAL-001',
            'category' => 'Wellness',
            'description' => "Volume: 400ml\nTarget consumer: Adults",
            'image_path' => 'products/modal-product.png',
        ]);
        $this->actingAs($agent)->post(route('agent.favourites.update', $product), ['favourite' => 1])->assertRedirect();

        $this->actingAs($agent)
            ->get(route('agent.catalogue', ['favourites' => 1]))
            ->assertOk()
            ->assertSee('id="aisProductDetailsModal"', false)
            ->assertSee('data-product-details-card', false)
            ->assertSee('data-product-details-trigger', false)
            ->assertSee('data-product-favourite-form', false)
            ->assertSee('data-product-cart-form', false)
            ->assertDontSee('data-product-edit-form', false)
            ->assertDontSee('data-product-enter-edit', false)
            ->assertDontSee('data-product-edit-image', false)
            ->assertDontSee('data-product-crop-dialog', false)
            ->assertSee('class="shop-sku"', false)
            ->assertSee('status-pill status-active', false)
            ->assertDontSee('class="product-description"', false)
            ->assertSee('data-product-favourite-form', false)
            ->assertSee('data-product-cart-form', false)
            ->assertSee('action="'.route('agent.cart.store').'"', false)
            ->assertSee('MODAL-001')
            ->assertSee('Volume: 400ml');

        $this->get(route('agent.products.show', $product))
            ->assertRedirect(route('agent.catalogue', ['product' => $product]));

        $this->get(route('agent.catalogue', ['product' => $product]))
            ->assertOk()
            ->assertSee('data-product-details-modal', false);
    }

    public function test_agent_legacy_product_details_route_rejects_inactive_and_deleted_products(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);
        $product = $this->product('Unavailable product', 4);
        DB::table('products')->where('id', $product)->update(['status' => 'inactive']);

        $this->actingAs($agent)->get(route('agent.products.show', $product))->assertNotFound();

        DB::table('products')->where('id', $product)->delete();
        $this->get(route('agent.products.show', $product))->assertNotFound();
    }

    public function test_agent_cannot_open_staff_product_management_pages(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);

        $this->actingAs($agent)->get(route('products.index'))->assertForbidden();
        $this->get(route('inventory'))->assertForbidden();
    }

    public function test_confirmed_payment_creates_private_immutable_receipt_only_once(): void
    {
        Storage::fake('local');
        $agent = User::factory()->create(['role' => 'agent', 'name' => 'Original Agent']);
        $other = User::factory()->create(['role' => 'agent']);
        $staff = User::factory()->create(['role' => 'staff']);
        $order = $this->order($agent->id, $staff->id);
        $this->actingAs($agent)->post(route('agent.payments.store'), [
            'order_id' => $order, 'amount' => '18.00', 'method' => 'bank_transfer',
            'receipt' => UploadedFile::fake()->create('proof.pdf', 20, 'application/pdf'),
        ])->assertRedirect();
        $payment = DB::table('payments')->first();
        Storage::disk('local')->assertExists($payment->receipt_path);
        $this->assertDatabaseHas('orders', ['id' => $order, 'payment_status' => 'unpaid']);
        $this->assertDatabaseCount('receipts', 0);
        $this->get(route('receipts.show', 1))->assertNotFound();
        $this->actingAs($other)->get(route('payments.proof', $payment->id))->assertNotFound();

        $this->actingAs($staff)->patch(route('payments.review', $payment->id), ['status' => 'confirmed'])->assertRedirect();

        $this->assertDatabaseHas('orders', ['id' => $order, 'payment_status' => 'paid']);
        $this->assertDatabaseHas('payments', ['id' => $payment->id, 'status' => 'confirmed', 'reviewed_by' => $staff->id]);
        $this->assertDatabaseCount('receipts', 1);
        $receipt = DB::table('receipts')->first();
        $this->patch(route('payments.review', $payment->id), ['status' => 'confirmed'])->assertRedirect();
        $this->assertDatabaseCount('receipts', 1);
        DB::table('users')->where('id', $agent->id)->update(['name' => 'Changed Agent']);
        $this->actingAs($agent)->get(route('receipts.show', $receipt->id))->assertSee('Original Agent')->assertSee('18.00')->assertDontSee('Changed Agent');
        $this->get(route('receipts.show', ['id' => $receipt->id, 'download' => 1]))->assertHeader('Content-Disposition', 'attachment; filename="'.$receipt->number.'.html"');
        $this->actingAs($other)->get(route('receipts.show', $receipt->id))->assertNotFound();
        $this->get(route('receipts'))->assertDontSee($receipt->number);
    }

    public function test_pending_payments_reserve_balance_and_rejection_allows_resubmission(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);
        $staff = User::factory()->create(['role' => 'staff']);
        $order = $this->order($agent->id);
        $this->actingAs($agent)->post(route('agent.payments.store'), ['order_id' => $order, 'amount' => 19, 'method' => 'cash'])->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('payments', 0);
        $this->post(route('agent.payments.store'), ['order_id' => $order, 'amount' => 18, 'method' => 'cash'])->assertRedirect();
        $this->post(route('agent.payments.store'), ['order_id' => $order, 'amount' => 1, 'method' => 'cash'])->assertSessionHasErrors('amount');
        $payment = DB::table('payments')->value('id');

        $this->actingAs($staff)->patch(route('payments.review', $payment), ['status' => 'rejected', 'review_note' => 'Cash not received.'])->assertRedirect();

        $this->assertDatabaseHas('orders', ['id' => $order, 'payment_status' => 'unpaid']);
        $this->assertDatabaseCount('receipts', 0);
        $this->actingAs($agent)->post(route('agent.payments.store'), ['order_id' => $order, 'amount' => 18, 'method' => 'cash'])->assertRedirect();
        $this->assertDatabaseCount('payments', 2);
    }

    public function test_staff_assignment_limits_orders_payments_profiles_and_alerts(): void
    {
        $agent = User::factory()->create(['role' => 'agent', 'name' => 'Assigned Agent']);
        $staff = User::factory()->create(['role' => 'staff']);
        $otherStaff = User::factory()->create(['role' => 'staff']);
        $admin = User::factory()->create(['role' => 'admin']);
        $order = $this->order($agent->id, $staff->id);
        $this->actingAs($agent)->post(route('agent.payments.store'), ['order_id' => $order, 'amount' => 18, 'method' => 'cash'])->assertRedirect();
        $payment = DB::table('payments')->value('id');
        $this->assertDatabaseHas('activity_notifications', ['user_id' => $staff->id, 'order_id' => $order]);
        $this->assertDatabaseMissing('activity_notifications', ['user_id' => $otherStaff->id, 'order_id' => $order]);

        $this->actingAs($otherStaff)->get(route('staff.orders'))->assertDontSee('Assigned Agent');
        $this->get(route('staff.payments'))->assertDontSee('Assigned Agent');
        $this->get(route('profiles.show', $agent->id))->assertNotFound();
        $this->patch(route('payments.review', $payment), ['status' => 'confirmed'])->assertNotFound();
        $this->patch(route('staff.orders.update', $order), ['status' => 'processing'])->assertNotFound();
        $this->patch(route('orders.assign', $order))->assertNotFound();
        $this->actingAs($staff)->get(route('profiles.show', $agent->id))->assertSee('Assigned Agent');
        $this->actingAs($admin)->get(route('staff.payments'))->assertSee('Assigned Agent');
    }

    public function test_paylater_review_keeps_unpaid_balance_and_sets_due_date(): void
    {
        $this->freezeTime();
        $agent = User::factory()->create(['role' => 'agent']);
        $staff = User::factory()->create(['role' => 'staff']);
        $order = $this->order($agent->id);
        $this->actingAs($agent)->post(route('agent.paylater', $order))->assertRedirect();
        $due = now()->addDays(14)->toDateString();

        $this->actingAs($staff)->patch(route('paylater.review', $order), ['paylater_status' => 'approved', 'payment_due_date' => $due])->assertRedirect();

        $this->assertDatabaseHas('orders', ['id' => $order, 'payment_status' => 'unpaid', 'paylater_status' => 'approved', 'payment_due_date' => $due]);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('receipts', 0);
        $this->actingAs($agent)->get(route('agent.payments'))->assertSee('18.00')->assertSee(Carbon::parse($due)->format('d M Y'));
        $this->post(route('agent.paylater', $order))->assertSessionHasErrors('payment_method');
    }

    public function test_paylater_limit_is_enforced_at_checkout_and_counts_outstanding_balance(): void
    {
        config(['checkout.paylater_credit_limit' => 500]);
        $agent = User::factory()->create(['role' => 'agent']);
        $exact = $this->product('At credit limit', 1, '500.00');
        $this->actingAs($agent)->post(route('agent.cart.store'), ['product_id' => $exact, 'quantity' => 1])->assertRedirect();
        $this->post(route('agent.checkout'), $this->checkoutData('paylater'))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('orders', ['user_id' => $agent->id, 'total_amount' => 500, 'paylater_status' => 'pending']);

        $anotherOrder = $this->order($agent->id);
        $this->post(route('agent.paylater', $anotherOrder))->assertSessionHasErrors('payment_method');
        $this->assertDatabaseHas('orders', ['id' => $anotherOrder, 'paylater_status' => null, 'payment_method' => 'bank_transfer']);
    }

    public function test_paylater_request_accepts_exact_remaining_limit_and_rejects_one_cent_over(): void
    {
        config(['checkout.paylater_credit_limit' => 500]);
        $agent = User::factory()->create(['role' => 'agent']);
        DB::table('orders')->insert(['user_id' => $agent->id, 'total_amount' => 490, 'status' => 'pending', 'payment_status' => 'unpaid', 'payment_method' => 'paylater', 'paylater_status' => 'approved', 'created_at' => now(), 'updated_at' => now()]);
        $exact = $this->order($agent->id);
        DB::table('orders')->where('id', $exact)->update(['total_amount' => 10]);
        $this->actingAs($agent)->post(route('agent.paylater', $exact))->assertRedirect()->assertSessionHasNoErrors();

        $over = $this->order($agent->id);
        DB::table('orders')->where('id', $over)->update(['total_amount' => 0.01]);
        $this->post(route('agent.paylater', $over))->assertSessionHasErrors('payment_method');
        $this->assertDatabaseHas('orders', ['id' => $over, 'paylater_status' => null]);
    }

    public function test_checkout_geolocation_policy_allows_only_same_origin(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);
        $product = $this->product('Map item');
        $this->actingAs($agent)->post(route('agent.cart.store'), ['product_id' => $product, 'quantity' => 1]);
        $this->get(route('agent.checkout.show'))->assertOk()
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(self)');
    }

    public function test_agents_cannot_escalate_role_or_category_through_profile(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);
        $category = DB::table('agent_categories')->insertGetId(['name' => 'Gold', 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($agent)->put(route('profile.update'), [
            'name' => 'New name', 'email' => $agent->email, 'phone' => '123', 'address' => 'New address',
            'role' => 'admin', 'agent_category_id' => $category, 'status' => 'active',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', ['id' => $agent->id, 'name' => 'New name', 'address' => 'New address', 'role' => 'agent', 'agent_category_id' => DB::table('agent_categories')->where('is_default', true)->value('id')]);
        $this->get(route('profile'))->assertDontSee('New address')->assertDontSee('Agent Categories');
    }

    public function test_admin_manages_categories_and_assigned_agents_fall_back_when_category_is_deleted(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $agent = User::factory()->create(['role' => 'agent']);
        $this->actingAs($admin)->post(route('admin.categories.store'), ['name' => 'Gold', 'level' => 2])->assertRedirect();
        $category = DB::table('agent_categories')->where('name', 'Gold')->value('id');
        $this->put(route('admin.categories.update', $category), ['name' => 'Platinum', 'level' => 2])->assertRedirect();

        $this->put(route('admin.profiles.update', $agent->id), ['name' => $agent->name, 'email' => $agent->email, 'agent_category_id' => $category])->assertRedirect();

        $this->assertDatabaseHas('users', ['id' => $agent->id, 'agent_category_id' => $category]);
        $this->delete(route('admin.categories.destroy', $category))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['id' => $agent->id, 'agent_category_id' => DB::table('agent_categories')->where('is_default', true)->value('id')]);
        $this->assertDatabaseHas('agent_category_history', ['agent_id' => $agent->id, 'change_type' => 'fallback']);
        $this->actingAs($agent)->get(route('profile'))->assertSee('Regular Agent');
    }

    public function test_notifications_are_personal_and_read_updates_are_scoped(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);
        $other = User::factory()->create(['role' => 'agent']);
        $id = DB::table('activity_notifications')->insertGetId(['user_id' => $agent->id, 'message' => 'Private alert', 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($other)->get('/notifications')->assertNotFound();
        $this->patch(route('notifications.update', $id))->assertNotFound();
        $this->actingAs($other)->getJson(route('notifications.count'))->assertJson(['unread' => 0])
            ->assertJsonPath('has_notifications', false)->assertJsonCount(0, 'notifications');
        $this->actingAs($agent)->getJson(route('notifications.count'))->assertJson(['unread' => 1]);

        $this->patch(route('notifications.update', $id))->assertRedirect();

        $this->get(route('notifications.count'))->assertJson(['unread' => 0]);
    }

    #[DataProvider('restrictedRoutes')]
    public function test_role_boundaries_reject_unauthorized_requests(string $role, string $method, string $route): void
    {
        $user = User::factory()->create(['role' => $role]);

        $this->actingAs($user)->{$method}(route($route))->assertForbidden();
    }

    public static function restrictedRoutes(): array
    {
        return [
            ['agent', 'get', 'admin.categories'], ['staff', 'post', 'admin.categories.store'],
            ['staff', 'get', 'admin.agents'], ['agent', 'get', 'staff.payments'],
            ['agent', 'get', 'reports'], ['staff', 'post', 'agent.checkout'],
            ['admin', 'get', 'agent.cart'], ['agent', 'get', 'profiles'],
        ];
    }

    public function test_staff_setup_requires_a_valid_one_time_staff_id_and_public_signup_cannot_create_staff(): void
    {
        DB::table('staff_registration_codes')->insert([
            'code' => 'STAFF-REVOKED-001', 'status' => 'revoked', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->post(route('staff.setup.submit'), [
            'name' => 'Intruder', 'email' => 'intruder@example.test',
            'password' => 'password123', 'password_confirmation' => 'password123',
            'staff_id' => 'STAFF-REVOKED-001',
        ])->assertSessionHasErrors('staff_id');
        $this->assertDatabaseCount('users', 0);

        DB::table('staff_registration_codes')->insert([
            'code' => 'STAFF-VALID-001', 'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->post(route('staff.setup.submit'), [
            'name' => 'Valid Staff', 'email' => 'staff.signup@example.test',
            'password' => 'password123', 'password_confirmation' => 'password123',
            'staff_id' => 'staff-valid-001',
        ])->assertRedirect(route('staff.dashboard'));

        $staff = User::where('email', 'staff.signup@example.test')->firstOrFail();
        $this->assertSame('staff', $staff->role);
        $this->assertDatabaseHas('staff_registration_codes', [
            'code' => 'STAFF-VALID-001', 'status' => 'used', 'used_by' => $staff->id,
        ]);

        $this->post(route('logout'));
        $this->post(route('staff.setup.submit'), [
            'name' => 'Second Staff', 'email' => 'second.staff@example.test',
            'password' => 'password123', 'password_confirmation' => 'password123',
            'staff_id' => 'STAFF-VALID-001',
        ])->assertSessionHasErrors('staff_id');

        $this->post(route('signup.submit'), [
            'name' => 'Public User', 'email' => 'public@example.test',
            'password' => 'password123', 'password_confirmation' => 'password123',
            'role' => 'staff',
        ])->assertRedirect(route('agent.dashboard'));

        $this->assertDatabaseHas('users', ['email' => 'public@example.test', 'role' => 'agent']);
    }

    public function test_admin_can_open_staff_setup_but_authenticated_guest_routes_redirect_by_role(): void
    {
        foreach ([
            ['admin', 'admin.dashboard'],
            ['staff', 'staff.dashboard'],
            ['agent', 'agent.dashboard'],
        ] as [$role, $dashboard]) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user)->get(route('login'))->assertRedirect(route($dashboard));
        }

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('staff.setup'))
            ->assertOk()
            ->assertSee('Staff account setup')
            ->assertSee('name="staff_id"', false);

        $this->from(route('admin.staff-ids'))->post(route('admin.staff-ids.store'), [
            'label' => 'Onboarding verification',
        ])->assertRedirect(route('admin.staff-ids'));
        $this->assertDatabaseHas('staff_registration_codes', [
            'label' => 'Onboarding verification',
            'status' => 'active',
            'created_by' => $admin->id,
        ]);

        $this->post(route('staff.setup.submit'), [
            'staff_id' => 'STAFF-VALID-001',
            'name' => 'Unauthorized Admin Signup',
            'email' => 'unauthorized-admin-signup@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertDatabaseMissing('users', ['email' => 'unauthorized-admin-signup@example.test']);
    }

    public function test_all_role_pages_render(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);
        $staff = User::factory()->create(['role' => 'staff']);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->product('Visible product');
        $this->order($agent->id);
        foreach (['profile', 'receipts', 'agent.catalogue', 'agent.cart', 'agent.orders', 'agent.payments', 'agent.dashboard'] as $route) {
            $this->actingAs($agent)->get(route($route))->assertOk();
        }
        foreach (['staff.orders', 'staff.payments', 'staff.dashboard', 'profiles', 'reports', 'inventory'] as $route) {
            $this->actingAs($staff)->get(route($route))->assertOk();
        }
        foreach (['admin.categories', 'admin.agents', 'admin.staff', 'admin.dashboard', 'admin.consultants', 'admin.staff-ids', 'reports', 'inventory'] as $route) {
            $this->actingAs($admin)->get(route($route))->assertOk();
        }
        $this->get(route('admin.activity', $agent->id))->assertOk();
    }

    public function test_staff_id_management_remains_linked_from_staff_management_without_admin_sidebar_entry(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $staffPage = $this->actingAs($admin)->get(route('admin.staff'))->assertOk()->getContent();
        $sidebarStart = strpos($staffPage, '<aside class="sidebar');
        $sidebar = substr($staffPage, $sidebarStart, strpos($staffPage, '</aside>', $sidebarStart) - $sidebarStart);

        $this->assertStringContainsString('title="Staff"', $sidebar);
        $this->assertStringNotContainsString('Staff IDs', $sidebar);
        $this->assertStringContainsString('href="'.route('admin.staff-ids').'"', $staffPage);
        $this->get(route('admin.staff-ids'))->assertOk();
    }

    private function product(string $name, int $stock = 5, string $price = '18.00'): int
    {
        return DB::table('products')->insertGetId([
            'sku' => fake()->unique()->bothify('SKU-#####'), 'name' => $name, 'price' => $price,
            'stock' => $stock, 'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_legacy_proofs_are_moved_to_private_storage_without_changing_contents(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $agent = User::factory()->create(['role' => 'agent']);
        $order = $this->order($agent->id);
        Storage::disk('public')->put('receipts/legacy.pdf', 'original proof content');
        DB::table('payments')->insert(['order_id' => $order, 'amount' => 18, 'method' => 'bank_transfer', 'receipt_path' => 'receipts/legacy.pdf', 'proof_disk' => 'public']);

        $this->artisan('payments:protect-proofs')->assertSuccessful();

        Storage::disk('public')->assertMissing('receipts/legacy.pdf');
        $this->assertSame('original proof content', Storage::disk('local')->get('receipts/legacy.pdf'));
        $this->assertDatabaseHas('payments', ['order_id' => $order, 'proof_disk' => 'local']);
        $this->artisan('payments:protect-proofs')->assertSuccessful();
    }

    public function test_cancelling_an_unpaid_order_restores_stock_only_once(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);
        $staff = User::factory()->create(['role' => 'staff']);
        $product = $this->product('Restorable', 5);
        $this->actingAs($agent)->post(route('agent.orders.store'), ['product_id' => $product, 'quantity' => 2])->assertRedirect();
        $this->post(route('agent.checkout'), $this->checkoutData('cash'))->assertRedirect();
        $order = DB::table('orders')->value('id');
        $this->assertDatabaseHas('products', ['id' => $product, 'stock' => 3]);

        $this->actingAs($staff)->patch(route('staff.orders.update', $order), ['status' => 'cancelled'])->assertRedirect();

        $this->assertDatabaseHas('products', ['id' => $product, 'stock' => 5]);
        $this->patch(route('staff.orders.update', $order), ['status' => 'cancelled'])->assertRedirect();
        $this->assertDatabaseHas('products', ['id' => $product, 'stock' => 5]);
        $this->patch(route('staff.orders.update', $order), ['status' => 'pending'])->assertSessionHasErrors('status');
        $this->actingAs($agent)->post(route('agent.payments.store'), ['order_id' => $order, 'amount' => 18, 'method' => 'cash'])->assertSessionHasErrors('order_id');
    }

    public function test_an_agent_cannot_pay_request_paylater_or_review_another_agents_order(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);
        $other = User::factory()->create(['role' => 'agent']);
        $order = $this->order($other->id);

        $this->actingAs($agent)->post(route('agent.payments.store'), ['order_id' => $order, 'amount' => 18, 'method' => 'cash'])->assertNotFound();
        $this->post(route('agent.paylater', $order))->assertNotFound();
        $this->patch(route('payments.review', 1), ['status' => 'confirmed'])->assertForbidden();
        $this->patch(route('paylater.review', $order), ['paylater_status' => 'approved'])->assertForbidden();

        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseHas('orders', ['id' => $order, 'paylater_status' => null]);
    }

    public function test_staff_can_claim_unassigned_orders_but_cannot_assign_them_to_other_staff(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);
        $staff = User::factory()->create(['role' => 'staff']);
        $other = User::factory()->create(['role' => 'staff']);
        $order = $this->order($agent->id);

        $this->actingAs($staff)->patch(route('orders.assign', $order), ['assigned_to' => $other->id])->assertRedirect();

        $this->assertDatabaseHas('orders', ['id' => $order, 'assigned_to' => $staff->id]);
        $this->assertDatabaseHas('activity_notifications', ['user_id' => $staff->id, 'order_id' => $order]);
    }

    public function test_agent_signup_succeeds_and_inactive_accounts_are_blocked(): void
    {
        $this->post(route('signup.submit'), [
            'name' => 'New Agent', 'email' => 'new@example.test',
            'password' => 'password123', 'password_confirmation' => 'password123', 'role' => 'agent',
        ])->assertRedirect(route('agent.dashboard'));
        $this->assertDatabaseHas('users', ['email' => 'new@example.test', 'role' => 'agent']);
        $inactive = User::factory()->create(['role' => 'agent', 'status' => 'inactive']);

        $this->actingAs($inactive)->get(route('profile'))->assertForbidden();
        $this->get(route('agent.cart'))->assertForbidden();
    }

    public function test_paylater_rejection_does_not_clear_the_outstanding_balance(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);
        $staff = User::factory()->create(['role' => 'staff']);
        $order = $this->order($agent->id);
        $this->actingAs($agent)->post(route('agent.paylater', $order))->assertRedirect();

        $this->actingAs($staff)->patch(route('paylater.review', $order), ['paylater_status' => 'rejected'])->assertRedirect();

        $this->assertDatabaseHas('orders', ['id' => $order, 'paylater_status' => 'rejected', 'payment_status' => 'unpaid', 'payment_due_date' => null]);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_reports_use_confirmed_payments_to_calculate_outstanding_balance(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);
        $admin = User::factory()->create(['role' => 'admin']);
        $order = $this->order($agent->id);
        $this->actingAs($agent)->post(route('agent.payments.store'), ['order_id' => $order, 'amount' => 6, 'method' => 'cash'])->assertRedirect();
        $payment = DB::table('payments')->value('id');
        $this->actingAs($admin)->patch(route('payments.review', $payment), ['status' => 'confirmed'])->assertRedirect();

        $this->get(route('reports'))->assertViewHas('confirmed', 6)->assertViewHas('total', 18)->assertSee('12.00');
        $this->actingAs($agent)->get(route('agent.dashboard'))->assertViewHas('stats', fn (array $stats): bool => $stats['unpaid'] == 12);
    }

    private function checkoutData(string $method, bool $open = true): array
    {
        if ($open) {
            $this->get(route('agent.checkout.show'))->assertOk();
        }

        return ['full_name' => 'Agent', 'phone' => '0123456789', 'delivery_address' => '12 Jalan Test',
            'delivery_city' => 'Kuala Lumpur', 'delivery_postcode' => '50000', 'delivery_state' => 'Kuala Lumpur',
            'delivery_latitude' => '3.1390000', 'delivery_longitude' => '101.6869000',
            'courier' => 'jtexpress', 'payment_method' => $method, 'paylater_months' => $method === 'paylater' ? 3 : null, 'checkout_token' => session('checkout_token')];
    }

    private function order(int $agentId, ?int $staffId = null): int
    {
        return DB::table('orders')->insertGetId([
            'user_id' => $agentId, 'assigned_to' => $staffId, 'total_amount' => '18.00',
            'status' => 'pending', 'payment_status' => 'unpaid', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
