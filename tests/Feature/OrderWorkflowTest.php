<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class OrderWorkflowTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('deliveryStatuses')]
    public function test_staff_can_save_each_valid_delivery_transition(string $status): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $agent = User::factory()->create(['role' => 'agent']);
        $orderId = $this->createOrder($agent->id);
        $previous = ['processing' => 'pending', 'shipped' => 'processing', 'out_for_delivery' => 'shipped', 'completed' => 'out_for_delivery', 'cancelled' => 'pending'][$status];
        DB::table('orders')->where('id', $orderId)->update(['status' => $previous]);
        $payload = ['status' => $status, 'note' => 'Tracking status updated.'];
        if ($status === 'shipped') $payload += ['courier' => 'jtexpress', 'tracking_number' => 'JT123456'];

        $this->actingAs($staff)
            ->patch(route('staff.orders.update', $orderId), $payload)
            ->assertRedirect();

        $this->assertDatabaseHas('orders', ['id' => $orderId, 'status' => $status]);
        $this->assertDatabaseHas('order_tracking_updates', [
            'order_id' => $orderId,
            'previous_status' => $previous,
            'status' => $status,
            'note' => 'Tracking status updated.',
            'created_by' => $staff->id,
            'actor_role' => 'staff',
        ]);
        if ($status === 'shipped') {
            $this->assertDatabaseHas('orders', ['id' => $orderId, 'courier' => 'jtexpress', 'tracking_number' => 'JT123456']);
            $this->assertNotNull(DB::table('orders')->where('id', $orderId)->value('shipped_at'));
        }
    }

    public function test_payment_receipt_is_required(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);
        $orderId = $this->createOrder($agent->id);

        $this->actingAs($agent)
            ->from(route('agent.payments'))
            ->post(route('agent.payments.store'), [
                'order_id' => $orderId,
                'amount' => '18.00',
                'method' => 'online',
            ])
            ->assertRedirect(route('agent.payments'))
            ->assertSessionHasErrors(['receipt']);
    }

    public function test_server_rejects_skipped_statuses_and_requires_tracking_before_shipping(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $agent = User::factory()->create(['role' => 'agent']);
        $orderId = $this->createOrder($agent->id);

        $this->actingAs($staff)->patch(route('staff.orders.update', $orderId), ['status' => 'shipped'])
            ->assertSessionHasErrors(['courier', 'tracking_number']);
        $this->patch(route('staff.orders.update', $orderId), ['status' => 'completed'])
            ->assertSessionHasErrors('status');
        $this->patch(route('staff.orders.update', $orderId), ['status' => 'processing'])->assertRedirect();
        $this->patch(route('staff.orders.update', $orderId), ['status' => 'out_for_delivery'])->assertSessionHasErrors('status');
        $this->patch(route('staff.orders.update', $orderId), ['status' => 'shipped', 'courier' => 'ninjavan', 'tracking_number' => 'NV-12345'])
            ->assertRedirect();
        $this->assertDatabaseHas('orders', ['id' => $orderId, 'status' => 'shipped', 'courier' => 'ninjavan', 'tracking_number' => 'NV-12345']);
        $this->patch(route('staff.orders.update', $orderId), ['status' => 'pending'])->assertSessionHasErrors('status');
        $this->assertDatabaseHas('order_tracking_updates', ['order_id' => $orderId, 'previous_status' => 'processing', 'status' => 'shipped', 'actor_role' => 'staff']);
    }

    public function test_payment_is_only_marked_paid_when_total_matches_amount_due(): void
    {
        Storage::fake('local');
        $agent = User::factory()->create(['role' => 'agent']);
        $staff = User::factory()->create(['role' => 'staff']);
        $orderId = $this->createOrder($agent->id);

        $this->actingAs($agent)
            ->post(route('agent.payments.store'), [
                'order_id' => $orderId,
                'amount' => '12.00',
                'method' => 'online',
                'receipt' => UploadedFile::fake()->create('receipt.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect(route('agent.orders'));

        $this->assertDatabaseHas('orders', ['id' => $orderId, 'payment_status' => 'unpaid']);
        $this->actingAs($staff)->patch(route('payments.review', DB::table('payments')->where('order_id', $orderId)->value('id')), ['status' => 'confirmed'])->assertRedirect();
        $this->assertDatabaseHas('orders', ['id' => $orderId, 'payment_status' => 'partial']);

        $this->actingAs($agent)
            ->post(route('agent.payments.store'), [
                'order_id' => $orderId,
                'amount' => '6.00',
                'method' => 'online',
                'receipt' => UploadedFile::fake()->create('receipt.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect(route('agent.orders'));

        $this->assertDatabaseHas('orders', ['id' => $orderId, 'payment_status' => 'partial']);
        $this->actingAs($staff)->patch(route('payments.review', DB::table('payments')->where('order_id', $orderId)->orderByDesc('id')->value('id')), ['status' => 'confirmed'])->assertRedirect();
        $this->assertDatabaseHas('orders', ['id' => $orderId, 'payment_status' => 'paid']);
    }

    private function createOrder(int $agentId): int
    {
        return DB::table('orders')->insertGetId([
            'user_id' => $agentId,
            'total_amount' => '18.00',
            'status' => 'pending',
            'payment_status' => 'unpaid',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function deliveryStatuses(): array
    {
        return [
            'processing' => ['processing'],
            'shipped' => ['shipped'],
            'out for delivery' => ['out_for_delivery'],
            'completed' => ['completed'],
            'cancelled' => ['cancelled'],
        ];
    }
}
