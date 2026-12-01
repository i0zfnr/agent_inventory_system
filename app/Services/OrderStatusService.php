<?php

namespace App\Services;

use App\ActivityAlerts;
use App\OrderAccess;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderStatusService
{
    private const TRANSITIONS = [
        'pending' => ['processing'],
        'processing' => ['shipped'],
        'shipped' => ['out_for_delivery'],
        'out_for_delivery' => ['completed'],
        'completed' => [],
        'cancelled' => [],
    ];

    public function transition(int $orderId, string $newStatus, ?string $note, ?string $courier = null, ?string $trackingNumber = null): void
    {
        DB::transaction(function () use ($orderId, $newStatus, $note, $courier, $trackingNumber): void {
            $order = OrderAccess::scope(DB::table('orders'))->where('orders.id', $orderId)->lockForUpdate()->first();
            abort_unless($order, 404);
            if (! in_array($newStatus, self::TRANSITIONS[$order->status] ?? [], true)) {
                throw ValidationException::withMessages(['status' => 'That order status change is not allowed.']);
            }

            $changes = ['status' => $newStatus, 'updated_at' => now()];
            if ($newStatus === 'shipped') {
                $supported = array_keys(config('checkout.couriers', []));
                $courier ??= $order->courier;
                if (! $courier || ! in_array($courier, $supported, true)) {
                    throw ValidationException::withMessages(['courier' => 'Choose J&T Express or Ninja Van before shipping.']);
                }
                if (! is_string($trackingNumber) || trim($trackingNumber) === '') {
                    throw ValidationException::withMessages(['tracking_number' => 'Enter the courier tracking number before shipping.']);
                }
                $changes += ['courier' => $courier, 'tracking_number' => trim($trackingNumber), 'shipped_at' => now(), 'latest_courier_status' => 'shipped'];
            } elseif ($newStatus === 'completed') {
                $changes += ['delivered_at' => now(), 'latest_courier_status' => 'delivered'];
            } else {
                $changes['latest_courier_status'] = $newStatus;
            }

            DB::table('orders')->where('id', $orderId)->update($changes);
            DB::table('order_tracking_updates')->insert([
                'order_id' => $orderId, 'previous_status' => $order->status, 'status' => $newStatus,
                'note' => $note, 'created_by' => auth()->id(), 'actor_role' => auth()->user()->role,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            ActivityAlerts::send("Order #{$orderId} status: {$newStatus}.", $order->user_id, $orderId);
            if ($newStatus === 'completed') app(AgentCategoryService::class)->evaluate((int) $order->user_id);
        }, 3);
    }
}
