<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PayLaterService
{
    public function creditLimitCents(): int
    {
        return max(0, (int) round((float) config('checkout.paylater_credit_limit', 500) * 100));
    }

    public function outstandingCents(int $userId): int
    {
        $orders = DB::table('orders')->where('user_id', $userId)
            ->whereIn('paylater_status', ['pending', 'approved'])
            ->where('status', '!=', 'cancelled')
            ->get(['id', 'total_amount']);

        $outstanding = 0;
        foreach ($orders as $order) {
            $netPaid = DB::table('payments')->where('order_id', $order->id)->where('status', 'confirmed')
                ->sum(DB::raw('amount - refunded_amount'));
            $outstanding += max(0, (int) round($order->total_amount * 100) - (int) round((float) $netPaid * 100));
        }

        return $outstanding;
    }

    public function availableCreditCents(int $userId): int
    {
        return max(0, $this->creditLimitCents() - $this->outstandingCents($userId));
    }

    public function assertEligible(int $userId, int $amountCents): void
    {
        $user = DB::table('users')->where('id', $userId)->first(['role', 'status']);
        if (! $user || $user->role !== 'agent' || $user->status !== 'active' || $this->creditLimitCents() <= 0) {
            throw ValidationException::withMessages(['payment_method' => 'PayLater is not available for this account.']);
        }
        if ($amountCents > $this->availableCreditCents($userId)) {
            throw ValidationException::withMessages(['payment_method' => 'This order exceeds your available PayLater credit. Choose another payment method.']);
        }
    }

    public function assertOrderStillEligible(object $order): void
    {
        $user = DB::table('users')->where('id', $order->user_id)->lockForUpdate()->first(['role', 'status']);
        if (! $user || $user->role !== 'agent' || $user->status !== 'active' || $this->creditLimitCents() <= 0) {
            throw ValidationException::withMessages(['paylater_status' => 'PayLater is not available for this account.']);
        }
        $otherOutstanding = 0;
        $orders = DB::table('orders')->where('user_id', $order->user_id)->where('id', '!=', $order->id)
            ->whereIn('paylater_status', ['pending', 'approved'])->where('status', '!=', 'cancelled')->get(['id', 'total_amount']);
        foreach ($orders as $existing) {
            $netPaid = DB::table('payments')->where('order_id', $existing->id)->where('status', 'confirmed')->sum(DB::raw('amount - refunded_amount'));
            $otherOutstanding += max(0, (int) round($existing->total_amount * 100) - (int) round((float) $netPaid * 100));
        }
        $orderPaid = DB::table('payments')->where('order_id', $order->id)->where('status', 'confirmed')->sum(DB::raw('amount - refunded_amount'));
        $requested = max(0, (int) round($order->total_amount * 100) - (int) round((float) $orderPaid * 100));
        if ($requested <= 0 || $requested > max(0, $this->creditLimitCents() - $otherOutstanding)) {
            throw ValidationException::withMessages(['paylater_status' => 'The order no longer fits within the Agent\'s available PayLater credit.']);
        }
    }

    public function requestForOrder(int $userId, int $orderId): void
    {
        DB::transaction(function () use ($userId, $orderId): void {
            DB::table('users')->where('id', $userId)->lockForUpdate()->first();
            $order = DB::table('orders')->where('id', $orderId)->where('user_id', $userId)->lockForUpdate()->first();
            abort_unless($order, 404);
            if ($order->status === 'cancelled' || $order->payment_status === 'paid' || $order->paylater_status !== null
                || DB::table('payments')->where('order_id', $orderId)->where('status', 'pending')->exists()) {
                throw ValidationException::withMessages(['payment_method' => 'This order is not eligible for a PayLater request.']);
            }
            $confirmedNetCents = (int) round(DB::table('payments')->where('order_id', $orderId)->where('status', 'confirmed')
                ->sum(DB::raw('amount - refunded_amount')) * 100);
            $amountCents = max(0, (int) round($order->total_amount * 100) - $confirmedNetCents);
            if ($amountCents <= 0) {
                throw ValidationException::withMessages(['payment_method' => 'This order has no outstanding balance for PayLater.']);
            }
            $this->assertEligible($userId, $amountCents);
            DB::table('orders')->where('id', $orderId)->update([
                'payment_method' => 'paylater', 'paylater_status' => 'pending', 'updated_at' => now(),
            ]);
        }, 3);
    }
}
