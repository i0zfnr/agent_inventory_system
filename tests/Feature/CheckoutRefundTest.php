<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CheckoutRefundTest extends TestCase
{
    use RefreshDatabase;

    private function cart(): array
    {
        $agent = User::factory()->create(['role' => 'agent', 'name' => 'Delivery Agent', 'phone' => '0123456789', 'address' => '12 Jalan Test']);
        $product = DB::table('products')->insertGetId(['sku' => 'TEST', 'name' => 'Test Product', 'price' => 12.35, 'stock' => 5, 'status' => 'active']);
        $this->actingAs($agent)->post(route('agent.cart.store'), ['product_id' => $product, 'quantity' => 2])->assertRedirect();
        $this->get(route('agent.checkout.show'))->assertOk()->assertSee('Delivery Agent')->assertSee('12 Jalan Test')->assertSee('Order summary');

        return [$agent, $product, [
            'full_name' => 'Recipient', 'phone' => '0198765432', 'delivery_address' => '99 Delivery Street',
            'delivery_city' => 'Kuala Lumpur', 'delivery_postcode' => '50000', 'delivery_state' => 'Kuala Lumpur',
            'delivery_latitude' => '3.1390000', 'delivery_longitude' => '101.6869000',
            'courier' => 'jtexpress', 'payment_method' => 'cash', 'checkout_token' => session('checkout_token'),
        ]];
    }

    private function placed(): array
    {
        [$agent, $product, $data] = $this->cart();
        $this->post(route('agent.checkout'), $data)->assertRedirect();

        return [$agent, $product, DB::table('orders')->value('id')];
    }

    private function pay(int $order, User $agent, User $staff, float $amount = 24.70): int
    {
        $this->actingAs($agent)->post(route('agent.payments.store'), ['order_id' => $order, 'amount' => $amount, 'method' => 'cash'])->assertRedirect();
        $payment = DB::table('payments')->latest('id')->value('id');
        $this->actingAs($staff)->patch(route('payments.review', $payment), ['status' => 'confirmed'])->assertRedirect();

        return $payment;
    }

    public function test_checkout_is_read_only_validates_details_and_uses_server_prices_and_fees(): void
    {
        config(['checkout.couriers.jtexpress.fee' => 7.50]);
        [$agent, $product, $data] = $this->cart();
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('products', ['id' => $product, 'stock' => 5]);
        $this->get(route('agent.cart'))->assertSee(route('agent.checkout.show'));
        $this->post(route('agent.checkout'), ['payment_method' => 'cash'])->assertSessionHasErrors(['full_name', 'phone', 'delivery_address', 'courier', 'checkout_token']);
        $this->post(route('agent.checkout'), array_replace($data, ['courier' => 'unknown']))->assertSessionHasErrors('courier');
        $this->post(route('agent.checkout'), array_replace($data, ['checkout_token' => fake()->uuid()]))->assertSessionHasErrors('checkout_token');
        $this->post(route('agent.checkout'), $data + ['total_amount' => 1, 'delivery_fee' => 0])->assertRedirect(route('agent.orders', ['search' => 1]));
        $this->assertDatabaseHas('orders', ['delivery_name' => 'Recipient', 'delivery_phone' => '0198765432', 'delivery_address' => '99 Delivery Street', 'courier' => 'jtexpress', 'delivery_fee' => 7.50, 'total_amount' => 32.20]);
        $this->assertDatabaseHas('order_items', ['product_name' => 'Test Product', 'quantity' => 2, 'unit_price' => 12.35]);
        $this->post(route('agent.cart.store'), ['product_id' => $product, 'quantity' => 1]);
        $this->post(route('agent.checkout'), $data)->assertRedirect(route('agent.orders', ['search' => 1]));
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('cart_items', 1);
        $this->assertDatabaseHas('products', ['id' => $product, 'stock' => 3]);
    }

    public function test_unpaid_cancel_requires_confirmation_preserves_history_and_restores_stock_once(): void
    {
        [$agent, $product, $order] = $this->placed();
        $this->patch(route('agent.orders.cancel', $order))->assertSessionHasErrors('confirmation');
        $this->patch(route('agent.orders.cancel', $order), ['confirmation' => 1, 'reason' => 'Wrong address'])->assertRedirect();
        $this->patch(route('agent.orders.cancel', $order), ['confirmation' => 1, 'reason' => 'Changed reason'])->assertRedirect();
        $this->assertDatabaseHas('orders', ['id' => $order, 'status' => 'cancelled', 'cancellation_reason' => 'Wrong address', 'cancelled_by' => $agent->id]);
        $this->assertDatabaseHas('products', ['id' => $product, 'stock' => 5]);
        $this->assertDatabaseCount('refund_requests', 0);
        $this->assertSame(1, DB::table('order_tracking_updates')->where('status', 'cancelled')->count());
        $this->post(route('agent.paylater', $order))->assertUnprocessable();
        $this->post(route('agent.payments.store'), ['order_id' => $order, 'amount' => 1, 'method' => 'cash'])->assertSessionHasErrors('order_id');
        $this->get(route('agent.orders'))->assertSee('Wrong address');
    }

    public function test_shipped_completed_and_previously_shipped_orders_cannot_be_cancelled(): void
    {
        [$agent, $product, $order] = $this->placed();
        foreach (['shipped', 'out_for_delivery', 'completed'] as $status) {
            DB::table('orders')->where('id', $order)->update(['status' => $status]);
            $this->patch(route('agent.orders.cancel', $order), ['confirmation' => 1])->assertUnprocessable();
            $this->get(route('agent.orders'))->assertSee('Cancellation unavailable after shipping');
        }
        DB::table('orders')->where('id', $order)->update(['status' => 'processing']);
        DB::table('order_tracking_updates')->insert(['order_id' => $order, 'status' => 'shipped']);
        $this->patch(route('agent.orders.cancel', $order), ['confirmation' => 1])->assertUnprocessable();
        $this->assertDatabaseHas('products', ['id' => $product, 'stock' => 3]);
    }

    public function test_paid_cancellation_refund_approval_processing_and_audit_are_idempotent(): void
    {
        [$agent, $product, $order] = $this->placed();
        $staff = User::factory()->create(['role' => 'staff']);
        $payment = $this->pay($order, $agent, $staff);
        $snapshot = DB::table('receipts')->value('snapshot');
        $this->actingAs($agent)->patch(route('agent.orders.cancel', $order), ['confirmation' => 1, 'reason' => 'No longer needed'])->assertRedirect();
        $this->patch(route('agent.orders.cancel', $order), ['confirmation' => 1])->assertRedirect();
        $this->assertDatabaseCount('refund_requests', 1);
        $refund = DB::table('refund_requests')->value('id');
        $this->get(route('agent.orders'))->assertSee('Refund Pending')->assertSee('24.70')->assertDontSee('Approve Refund');
        $this->patch(route('refunds.update', $refund), ['status' => 'approved'])->assertForbidden();
        $this->actingAs($staff)->get(route('staff.orders'))->assertSee('No longer needed')->assertSee('Approve Refund');
        $this->patch(route('refunds.update', $refund), ['status' => 'refunded', 'processing_reference' => 'TX-1'])->assertUnprocessable();
        $this->patch(route('refunds.update', $refund), ['status' => 'approved'])->assertRedirect();
        $this->patch(route('refunds.update', $refund), ['status' => 'approved'])->assertRedirect();
        $this->assertDatabaseHas('payments', ['id' => $payment, 'refunded_amount' => 0]);
        $this->patch(route('refunds.update', $refund), ['status' => 'refunded'])->assertSessionHasErrors('processing_reference');
        $this->patch(route('refunds.update', $refund), ['status' => 'refunded', 'processing_reference' => 'TX-1'])->assertRedirect();
        $this->patch(route('refunds.update', $refund), ['status' => 'refunded', 'processing_reference' => 'TX-2'])->assertRedirect();
        $this->assertDatabaseHas('refund_requests', ['id' => $refund, 'status' => 'refunded', 'processing_reference' => 'TX-1']);
        $this->assertDatabaseHas('payments', ['id' => $payment, 'status' => 'confirmed', 'refunded_amount' => 24.70]);
        $this->assertSame($snapshot, DB::table('receipts')->value('snapshot'));
        $this->assertDatabaseCount('refund_events', 3);
        $this->actingAs($agent)->get(route('agent.orders'))->assertSee('Refunded')->assertSee('TX-1');
        $this->get(route('agent.payments'))->assertSee('Refunded RM 24.70');
        $this->actingAs($staff)->get(route('reports'))->assertViewHas('confirmed', 0);
    }

    public function test_partial_payments_refund_only_received_amount_and_rejection_is_audited(): void
    {
        [$agent, $product, $order] = $this->placed();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->pay($order, $agent, $admin, 6);
        $this->pay($order, $agent, $admin, 4);
        $this->patch(route('staff.orders.update', $order), ['status' => 'cancelled', 'note' => 'Agent requested'])->assertRedirect();
        $this->assertDatabaseCount('refund_requests', 2);
        $this->assertEquals(10, DB::table('refund_requests')->sum('amount'));
        $refund = DB::table('refund_requests')->value('id');
        $this->patch(route('refunds.update', $refund), ['status' => 'rejected'])->assertSessionHasErrors('review_note');
        $this->patch(route('refunds.update', $refund), ['status' => 'rejected', 'review_note' => 'Investigate duplicate transfer'])->assertRedirect();
        $this->patch(route('refunds.update', $refund), ['status' => 'approved'])->assertUnprocessable();
        $this->actingAs($agent)->get(route('agent.orders'))->assertSee('Refund Rejected')->assertSee('Investigate duplicate transfer');
        $this->assertEquals(0, DB::table('payments')->sum('refunded_amount'));
    }

    public function test_pending_proof_can_be_reviewed_after_cancel_and_confirmation_requests_refund(): void
    {
        [$agent, $product, $order] = $this->placed();
        $this->post(route('agent.payments.store'), ['order_id' => $order, 'amount' => 10, 'method' => 'cash'])->assertRedirect();
        $payment = DB::table('payments')->value('id');
        $this->patch(route('agent.orders.cancel', $order), ['confirmation' => 1])->assertRedirect();
        $this->assertDatabaseCount('refund_requests', 0);
        $staff = User::factory()->create(['role' => 'staff']);
        $this->actingAs($staff)->patch(route('payments.review', $payment), ['status' => 'confirmed'])->assertRedirect();
        $this->patch(route('payments.review', $payment), ['status' => 'confirmed'])->assertRedirect();
        $this->assertDatabaseHas('refund_requests', ['payment_id' => $payment, 'amount' => 10, 'status' => 'pending']);
        $this->assertDatabaseCount('refund_requests', 1);
        $this->assertDatabaseCount('receipts', 1);
    }

    public function test_other_agents_and_unassigned_staff_cannot_access_refund_actions(): void
    {
        [$agent, $product, $order] = $this->placed();
        $staff = User::factory()->create(['role' => 'staff']);
        $otherStaff = User::factory()->create(['role' => 'staff']);
        $other = User::factory()->create(['role' => 'agent']);
        DB::table('orders')->where('id', $order)->update(['assigned_to' => $staff->id]);
        $this->pay($order, $agent, $staff);
        $this->actingAs($other)->patch(route('agent.orders.cancel', $order), ['confirmation' => 1])->assertNotFound();
        $this->actingAs($agent)->patch(route('agent.orders.cancel', $order), ['confirmation' => 1, 'reason' => 'Private reason'])->assertRedirect();
        $refund = DB::table('refund_requests')->value('id');
        $this->actingAs($other)->get(route('agent.orders'))->assertDontSee('Private reason');
        $this->actingAs($otherStaff)->patch(route('refunds.update', $refund), ['status' => 'approved'])->assertNotFound();
        $this->get(route('staff.orders'))->assertDontSee('Private reason');
        $this->get(route('agent.checkout.show'))->assertForbidden();
        $this->actingAs($staff)->patch(route('refunds.update', $refund), ['status' => 'approved'])->assertRedirect();
    }

    public function test_cancelled_payments_do_not_reduce_other_orders_outstanding_balances(): void
    {
        [$agent, $product, $order] = $this->placed();
        $staff = User::factory()->create(['role' => 'staff']);
        $this->pay($order, $agent, $staff);
        $this->actingAs($agent)->patch(route('agent.orders.cancel', $order), ['confirmation' => 1]);
        DB::table('orders')->insert(['user_id' => $agent->id, 'total_amount' => 50, 'status' => 'pending', 'payment_status' => 'unpaid']);
        $this->get(route('agent.dashboard'))->assertViewHas('stats', fn ($stats) => $stats['unpaid'] == 50);
        $this->actingAs($staff)->get(route('reports'))->assertViewHas('activePaid', 0)->assertViewHas('total', 50)->assertSee('50.00');
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertViewHas('stats', fn ($stats) => $stats['outstanding'] == 50);
    }
}
