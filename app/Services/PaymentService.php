<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function confirmedNetCents(int $orderId): int
    {
        $amount = DB::table('payments')->where('order_id', $orderId)->where('status', 'confirmed')->sum(DB::raw('amount - refunded_amount'));
        return max(0, (int) round((float) $amount * 100));
    }

    public function availableForSubmissionCents(object $order): int
    {
        $reserved = DB::table('payments')->where('order_id', $order->id)->whereIn('status', ['pending', 'confirmed'])
            ->sum(DB::raw('CASE WHEN status = \'confirmed\' THEN amount - refunded_amount ELSE amount END'));
        return max(0, (int) round(((float) $order->total_amount - (float) $reserved) * 100));
    }

    public function assertSubmissionFits(object $order, int $amountCents): void
    {
        if ($amountCents <= 0 || $amountCents > $this->availableForSubmissionCents($order)) {
            throw ValidationException::withMessages(['amount' => 'Amount exceeds the remaining balance, including payments awaiting review.']);
        }
    }
}
