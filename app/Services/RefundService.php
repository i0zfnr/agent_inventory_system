<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class RefundService
{
    public function requestForPayment(object $payment, ?int $actorId, string $note = 'Confirmed payment for a cancelled order.'): void
    {
        if (DB::table('refund_requests')->where('payment_id', $payment->id)->exists()) return;
        $id = DB::table('refund_requests')->insertGetId([
            'order_id' => $payment->order_id, 'payment_id' => $payment->id, 'amount' => $payment->amount - $payment->refunded_amount,
            'method' => $payment->method, 'status' => 'pending', 'requested_by' => $actorId,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('refund_events')->insert([
            'refund_request_id' => $id, 'status' => 'pending', 'note' => $note,
            'created_by' => $actorId, 'created_at' => now(),
        ]);
    }
}
