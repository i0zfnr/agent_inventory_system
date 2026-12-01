<?php

namespace App;

use Illuminate\Support\Facades\DB;
use App\Services\RefundService;

class OrderCancellation
{
    public function cancel(int $id, ?string $reason): void
    {
        DB::transaction(function () use ($id, $reason): void {
            $order = OrderAccess::scope(DB::table('orders'))->where('orders.id', $id)->lockForUpdate()->first();
            abort_unless($order, 404);
            if ($order->status === 'cancelled') {
                return;
            }
            $shippedBefore = DB::table('order_tracking_updates')->where('order_id', $id)
                ->whereIn('status', ['shipped', 'out_for_delivery', 'completed'])->exists();
            abort_unless(in_array($order->status, ['pending', 'processing'], true) && ! $shippedBefore, 422, 'Orders that have shipped or completed cannot be cancelled.');
            foreach (DB::table('order_items')->where('order_id', $id)->orderBy('product_id')->get() as $item) {
                DB::table('products')->where('id', $item->product_id)->increment('stock', $item->quantity);
            }
            DB::table('orders')->where('id', $id)->update([
                'status' => 'cancelled', 'cancelled_at' => now(), 'cancelled_by' => auth()->id(),
                'cancellation_reason' => $reason, 'updated_at' => now(),
            ]);
            DB::table('order_tracking_updates')->insert([
                'order_id' => $id, 'previous_status' => $order->status, 'status' => 'cancelled', 'note' => $reason ? mb_substr($reason, 0, 255) : 'Order cancelled.',
                'created_by' => auth()->id(), 'actor_role' => auth()->user()->role, 'created_at' => now(), 'updated_at' => now(),
            ]);
            foreach (DB::table('payments')->where('order_id', $id)->where('status', 'confirmed')->lockForUpdate()->get() as $payment) {
                app(RefundService::class)->requestForPayment($payment, auth()->id());
            }
            ActivityAlerts::send("Order #{$id} cancelled. Any confirmed payments require refund review.", $order->user_id, $id);
        }, 3);
    }

}
