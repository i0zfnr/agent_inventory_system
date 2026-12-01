<?php

namespace App;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Services\PayLaterService;

class OrderCheckout
{
    /** @param array<int, int> $quantities */
    public function place(int $userId, array $quantities, string $method, array $delivery = []): int
    {
        return DB::transaction(function () use ($userId, $quantities, $method, $delivery): int {
            if ($quantities === []) {
                throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
            }
            ksort($quantities);
            $items = [];
            $totalCents = 0;
            foreach ($quantities as $productId => $quantity) {
                $product = DB::table('products')->lockForUpdate()->find($productId);
                if (! $product || $product->status !== 'active' || $quantity < 1 || $product->stock < $quantity) {
                    throw ValidationException::withMessages(['quantity' => 'A product is unavailable or has insufficient stock. Update your cart and try again.']);
                }
                $subtotal = (int) round($product->price * 100) * $quantity;
                $totalCents += $subtotal;
                $items[] = ['product_id' => $productId, 'product_name' => $product->name, 'quantity' => $quantity, 'unit_price' => $product->price, 'subtotal' => $subtotal / 100, 'created_at' => now(), 'updated_at' => now()];
                $changed = DB::table('products')->where('id', $productId)->where('stock', '>=', $quantity)->decrement('stock', $quantity);
                if (! $changed) {
                    throw ValidationException::withMessages(['quantity' => 'Stock changed. Please try again.']);
                }
            }
            $grandTotalCents = $totalCents + (int) round(($delivery['delivery_fee'] ?? 0) * 100);
            if ($method === 'paylater') {
                DB::table('users')->where('id', $userId)->lockForUpdate()->first();
                app(PayLaterService::class)->assertEligible($userId, $grandTotalCents);
            }
            $orderId = DB::table('orders')->insertGetId($delivery + [
                'user_id' => $userId, 'total_amount' => $grandTotalCents / 100,
                'status' => 'pending', 'payment_status' => 'unpaid', 'payment_method' => $method,
                'paylater_status' => $method === 'paylater' ? 'pending' : null,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            foreach ($items as $item) {
                DB::table('order_items')->insert(['order_id' => $orderId] + $item);
            }
            DB::table('order_tracking_updates')->insert([
                'order_id' => $orderId, 'previous_status' => null, 'status' => 'pending', 'note' => 'Order placed.',
                'created_by' => $userId, 'actor_role' => 'agent', 'created_at' => now(), 'updated_at' => now(),
            ]);
            ActivityAlerts::send("Order #{$orderId} placed".($method === 'paylater' ? ' with a PayLater request.' : '.'), $userId, $orderId);

            return $orderId;
        });
    }
}
