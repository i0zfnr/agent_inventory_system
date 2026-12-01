<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ResetTransactionsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_requires_confirmation_without_force(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);
        $orderId = DB::table('orders')->insertGetId([
            'user_id' => $agent->id, 'total_amount' => 10, 'status' => 'pending',
            'payment_status' => 'unpaid', 'payment_method' => 'cash',
        ]);

        $this->artisan('ais:reset-transactions')
            ->expectsConfirmation('Reset transaction data in this local database?', 'no')
            ->assertExitCode(0);

        $this->assertDatabaseHas('orders', ['id' => $orderId]);
    }

    public function test_reset_clears_transactions_restores_only_active_order_stock_and_preserves_master_data_and_is_repeatable(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $agent = User::factory()->create(['role' => 'agent']);
        $productId = DB::table('products')->insertGetId([
            'sku' => 'RESET-001', 'name' => 'Reset test product', 'category' => 'Test',
            'description' => 'Keep product catalogue data', 'price' => 25, 'stock' => 7, 'status' => 'active',
        ]);
        DB::table('agent_categories')->insert(['name' => 'Reset test category']);
        DB::table('consultants')->insert([
            'name' => 'Reset test consultant', 'email' => 'reset-consultant@example.test',
            'phone' => '0123456789', 'status' => 'active',
        ]);
        DB::table('cart_items')->insert(['user_id' => $agent->id, 'product_id' => $productId, 'quantity' => 2]);
        DB::table('favourites')->insert(['user_id' => $agent->id, 'product_id' => $productId]);
        DB::table('user_payment_methods')->insert([
            'user_id' => $agent->id, 'stripe_payment_method_id' => 'pm_test_saved', 'card_brand' => 'visa',
            'card_last_four' => '4242', 'card_exp_month' => 12, 'card_exp_year' => 2030,
        ]);

        $activeOrder = DB::table('orders')->insertGetId([
            'user_id' => $agent->id, 'total_amount' => 50, 'status' => 'pending',
            'payment_status' => 'unpaid', 'payment_method' => 'paylater', 'paylater_status' => 'pending',
        ]);
        DB::table('order_items')->insert([
            'order_id' => $activeOrder, 'product_id' => $productId, 'quantity' => 2,
            'unit_price' => 25, 'subtotal' => 50,
        ]);
        DB::table('order_tracking_updates')->insert(['order_id' => $activeOrder, 'status' => 'pending', 'created_by' => $agent->id]);
        DB::table('activity_notifications')->insert([
            'user_id' => $agent->id, 'message' => "Order #{$activeOrder} placed.", 'order_id' => $activeOrder,
        ]);
        DB::table('activity_notifications')->insert(['user_id' => $admin->id, 'message' => 'Product updated.']);

        $cancelledOrder = DB::table('orders')->insertGetId([
            'user_id' => $agent->id, 'total_amount' => 25, 'status' => 'cancelled',
            'payment_status' => 'unpaid', 'payment_method' => 'cash',
        ]);
        DB::table('order_items')->insert([
            'order_id' => $cancelledOrder, 'product_id' => $productId, 'quantity' => 1,
            'unit_price' => 25, 'subtotal' => 25,
        ]);

        $paymentId = DB::table('payments')->insertGetId([
            'order_id' => $activeOrder, 'amount' => 50, 'method' => 'bank_transfer', 'status' => 'pending',
            'receipt_path' => 'payment-proofs/reset-test.pdf', 'proof_disk' => 'local',
        ]);
        Storage::disk('local')->put('payment-proofs/reset-test.pdf', 'test proof');
        DB::table('receipts')->insert([
            'payment_id' => $paymentId, 'number' => 'RESET-RECEIPT', 'snapshot' => '{}',
        ]);
        $refundId = DB::table('refund_requests')->insertGetId([
            'order_id' => $activeOrder, 'payment_id' => $paymentId, 'amount' => 50, 'method' => 'bank_transfer',
            'status' => 'pending',
        ]);
        DB::table('refund_events')->insert([
            'refund_request_id' => $refundId, 'status' => 'pending', 'created_at' => now(),
        ]);

        $this->artisan('ais:reset-transactions', ['--force' => true])->assertExitCode(0);

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('order_tracking_updates', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('receipts', 0);
        $this->assertDatabaseCount('refund_requests', 0);
        $this->assertDatabaseCount('refund_events', 0);
        $this->assertDatabaseHas('products', ['id' => $productId, 'stock' => 9, 'description' => 'Keep product catalogue data']);
        $this->assertDatabaseCount('activity_notifications', 1);
        $this->assertDatabaseHas('activity_notifications', ['message' => 'Product updated.']);
        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseHas('agent_categories', ['name' => 'Reset test category']);
        $this->assertDatabaseCount('consultants', 1);
        $this->assertDatabaseCount('cart_items', 1);
        $this->assertDatabaseCount('favourites', 1);
        $this->assertDatabaseCount('user_payment_methods', 1);
        $this->assertFalse(Storage::disk('local')->exists('payment-proofs/reset-test.pdf'));

        $this->artisan('ais:reset-transactions', ['--force' => true])->assertExitCode(0);
        $this->assertDatabaseHas('products', ['id' => $productId, 'stock' => 9]);
    }
}
