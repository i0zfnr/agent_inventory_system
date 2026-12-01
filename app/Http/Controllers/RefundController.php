<?php

namespace App\Http\Controllers;

use App\ActivityAlerts;
use App\OrderAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RefundController extends Controller
{
    public function update(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'status' => 'required|in:approved,rejected,refunded',
            'review_note' => 'required_if:status,rejected|nullable|string|max:500',
            'processing_reference' => 'required_if:status,refunded|nullable|string|max:255',
        ]);
        DB::transaction(function () use ($data, $id): void {
            $refund = DB::table('refund_requests')->find($id);
            abort_unless($refund, 404);
            $order = OrderAccess::scope(DB::table('orders'))->where('orders.id', $refund->order_id)->lockForUpdate()->first();
            abort_unless($order, 404);
            $refund = DB::table('refund_requests')->where('id', $id)->lockForUpdate()->first();
            if ($refund->status === $data['status']) {
                return;
            }
            abort_unless($order->status === 'cancelled', 422);
            $processing = $data['status'] === 'refunded';
            abort_unless($refund->status === ($processing ? 'approved' : 'pending'), 422, 'Invalid refund transition.');
            $changes = ['status' => $data['status'], 'updated_at' => now()];
            if ($processing) {
                $payment = DB::table('payments')->where('id', $refund->payment_id)->lockForUpdate()->first();
                abort_unless($payment->status === 'confirmed' && (int) round($payment->amount * 100) === (int) round($refund->amount * 100), 422);
                DB::table('payments')->where('id', $payment->id)->update(['refunded_amount' => $refund->amount, 'updated_at' => now()]);
                $changes += ['processed_by' => auth()->id(), 'processed_at' => now(), 'processing_reference' => $data['processing_reference']];
            } else {
                $changes += ['reviewed_by' => auth()->id(), 'reviewed_at' => now(), 'review_note' => $data['review_note'] ?? null];
            }
            DB::table('refund_requests')->where('id', $id)->update($changes);
            DB::table('refund_events')->insert([
                'refund_request_id' => $id, 'status' => $data['status'],
                'note' => $processing ? $data['processing_reference'] : ($data['review_note'] ?? null),
                'created_by' => auth()->id(), 'created_at' => now(),
            ]);
            ActivityAlerts::send("Refund for order #{$order->id}: {$data['status']}.", $order->user_id, $order->id);
        }, 3);

        return back()->with('success', 'Refund status updated.');
    }
}
