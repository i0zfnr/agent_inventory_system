<?php

namespace App\Http\Controllers;

use App\ActivityAlerts;
use App\OrderAccess;
use App\OrderCancellation;
use App\Services\PayLaterService;
use App\Services\AgentCategoryService;
use App\Services\PaymentService;
use App\Services\RefundService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $query = OrderAccess::scope(DB::table('payments')->join('orders', 'orders.id', '=', 'payments.order_id'))
            ->join('users', 'users.id', '=', 'orders.user_id')
            ->leftJoin('receipts', 'receipts.payment_id', '=', 'payments.id')
            ->select('payments.*', 'orders.total_amount', 'orders.payment_status', 'orders.status as order_status', 'users.name as agent_name', 'receipts.id as generated_receipt_id');
        $orders = OrderAccess::scope(DB::table('orders'))->join('users', 'users.id', '=', 'orders.user_id')
            ->select('orders.*', 'users.name as agent_name')
            ->selectSub(DB::table('payments')->whereColumn('payments.order_id', 'orders.id')->where('payments.status', 'confirmed')->selectRaw('COALESCE(SUM(amount), 0)'), 'paid_amount')
            ->selectSub(DB::table('payments')->whereColumn('payments.order_id', 'orders.id')->where('payments.status', 'pending')->selectRaw('COALESCE(SUM(amount), 0)'), 'pending_amount')
            ->orderByDesc('orders.id')->paginate(15, ['*'], 'orders_page');
        foreach ($orders as $order) {
            $order->outstanding_amount = $order->status === 'cancelled' ? 0 : max(0, $order->total_amount - $order->paid_amount);
            $order->available_amount = max(0, $order->outstanding_amount - $order->pending_amount);
        }

        $selectedOrder = null;
        if (auth()->user()->role === 'agent' && $request->filled('order_id')) {
            $selectedOrder = OrderAccess::scope(DB::table('orders'))
                ->where('orders.id', $request->integer('order_id'))
                ->where('orders.status', '!=', 'cancelled')
                ->first(['orders.id', 'orders.total_amount', 'orders.payment_method']);
            if ($selectedOrder) {
                $confirmedCents = (int) round(DB::table('payments')->where('order_id', $selectedOrder->id)->where('status', 'confirmed')->sum('amount') * 100);
                $pendingCents = (int) round(DB::table('payments')->where('order_id', $selectedOrder->id)->where('status', 'pending')->sum('amount') * 100);
                $selectedOrder->available_amount = max(0, ((int) round($selectedOrder->total_amount * 100) - $confirmedCents - $pendingCents) / 100);
                $selectedOrder->form_method = in_array($selectedOrder->payment_method, ['bank_transfer', 'cash', 'online'], true)
                    ? $selectedOrder->payment_method
                    : 'bank_transfer';
            }
        }

        return view('payments.index', [
            'payments' => $query->orderByDesc('payments.id')->paginate(15),
            'outstandingOrders' => $orders,
            'selectedOrder' => $selectedOrder,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->role === 'agent', 403);
        $data = $request->validate([
            'order_id' => 'required|integer', 'amount' => 'required|numeric|min:0.01|decimal:0,2|max:9999999999.99',
            'method' => 'required|in:bank_transfer,cash,online',
            'receipt' => 'required_unless:method,cash|nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);
        $path = null;
        try {
            DB::transaction(function () use ($request, $data, &$path): void {
                $order = OrderAccess::scope(DB::table('orders'))->where('orders.id', $data['order_id'])->lockForUpdate()->first();
                abort_unless($order, 404);
                if ($order->status === 'cancelled') {
                    throw ValidationException::withMessages(['order_id' => 'Cancelled orders cannot accept payments.']);
                }
                app(PaymentService::class)->assertSubmissionFits($order, (int) round((float) $data['amount'] * 100));
                if ($request->hasFile('receipt')) {
                    $path = $request->file('receipt')->store('payment-proofs', 'local');
                    if (! $path) {
                        throw ValidationException::withMessages(['receipt' => 'The proof could not be stored. Please try again.']);
                    }
                }
                DB::table('payments')->insert([
                    'order_id' => $order->id, 'amount' => $data['amount'], 'method' => $data['method'],
                    'status' => 'pending', 'receipt_path' => $path, 'proof_disk' => 'local',
                    'receipt_uploaded_at' => $path ? now() : null, 'created_at' => now(), 'updated_at' => now(),
                ]);
                ActivityAlerts::send("Payment for order #{$order->id} awaits confirmation.", $order->user_id, $order->id);
            });
        } catch (\Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }

        return redirect()->route('agent.orders')->with('success', 'Payment submitted for review. Your balance changes only after confirmation.');
    }

    public function review(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'status' => 'required|in:confirmed,rejected',
            'review_note' => 'required_if:status,rejected|nullable|string|max:255',
        ]);
        DB::transaction(function () use ($data, $id): void {
            $payment = DB::table('payments')->find($id);
            abort_unless($payment, 404);
            $order = OrderAccess::scope(DB::table('orders'))->where('orders.id', $payment->order_id)->lockForUpdate()->first();
            abort_unless($order, 404);
            $payment = DB::table('payments')->lockForUpdate()->find($id);
            if ($payment->status === $data['status']) {
                return;
            }
            abort_unless($payment->status === 'pending', 422, 'This payment has already been reviewed.');
            abort_if($payment->provider === 'stripe', 422, 'Stripe payments can only be confirmed by Stripe.');
            $paymentService = app(PaymentService::class);
            $paid = $paymentService->confirmedNetCents($order->id) / 100;
            if ($data['status'] === 'confirmed' && ((int) round(($paid + $payment->amount - $payment->refunded_amount) * 100) > (int) round($order->total_amount * 100))) {
                throw ValidationException::withMessages(['status' => 'This payment cannot be confirmed: the amount exceeds its balance.']);
            }
            DB::table('payments')->where('id', $id)->update([
                'status' => $data['status'], 'review_note' => $data['review_note'] ?? null,
                'reviewed_by' => auth()->id(), 'reviewed_at' => now(), 'updated_at' => now(),
            ]);
            if ($data['status'] === 'confirmed') {
                $paidCents = (int) round(($paid + $payment->amount - $payment->refunded_amount) * 100);
                $totalCents = (int) round($order->total_amount * 100);
                DB::table('orders')->where('id', $order->id)->update(['payment_status' => $paidCents === $totalCents ? 'paid' : 'partial', 'updated_at' => now()]);
                if ($order->status === 'cancelled') {
                    app(RefundService::class)->requestForPayment($payment, auth()->id());
                }
                $agent = DB::table('users')->find($order->user_id);
                $items = DB::table('order_items')->join('products', 'products.id', '=', 'order_items.product_id')
                    ->where('order_id', $order->id)->select('products.name', 'order_items.quantity', 'order_items.unit_price', 'order_items.subtotal')->get();
                DB::table('receipts')->insert([
                    'payment_id' => $id, 'number' => 'RCPT-'.str_pad((string) $id, 8, '0', STR_PAD_LEFT),
                    'snapshot' => json_encode([
                        'agent_name' => $agent->name, 'agent_email' => $agent->email, 'address' => $order->delivery_address ?? $agent->address,
                        'order_id' => $order->id, 'amount' => $payment->amount, 'method' => $payment->method,
                        'order_total' => $order->total_amount, 'paid_total' => $paidCents / 100,
                        'outstanding' => $order->status === 'cancelled' ? 0 : ($totalCents - $paidCents) / 100, 'confirmed_at' => now()->toDateTimeString(),
                        'confirmed_by' => auth()->user()->name, 'items' => $items->all(),
                    ], JSON_THROW_ON_ERROR),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                app(AgentCategoryService::class)->evaluate((int) $order->user_id);
            }
            ActivityAlerts::send("Payment for order #{$order->id} {$data['status']}.", $order->user_id, $order->id);
        });

        return back()->with('success', 'Payment review saved.');
    }

    public function paylater(Request $request, int $id): RedirectResponse
    {
        $agent = auth()->user()->role === 'agent';
        $data = $request->validate($agent ? [] : [
            'paylater_status' => 'required|in:approved,rejected',
            'payment_due_date' => 'required_if:paylater_status,approved|nullable|date|after_or_equal:today',
        ]);
        DB::transaction(function () use ($agent, $data, $id): void {
            $order = OrderAccess::scope(DB::table('orders'))->where('orders.id', $id)->lockForUpdate()->first();
            abort_unless($order, 404);
            abort_if($order->status === 'cancelled' || $order->payment_status === 'paid', 422, 'This order cannot use PayLater.');
            if ($agent) {
                app(PayLaterService::class)->requestForOrder((int) auth()->id(), $id);
                $changes = ['paylater_status' => 'pending'];
            } else {
                abort_unless($order->paylater_status === 'pending', 422, 'No pending PayLater request.');
                if ($data['paylater_status'] === 'approved') {
                    app(PayLaterService::class)->assertOrderStillEligible($order);
                }
                $changes = [
                    'paylater_status' => $data['paylater_status'],
                    'payment_due_date' => $data['paylater_status'] === 'approved' ? $data['payment_due_date'] : null,
                ];
            }
            if (! $agent) {
                DB::table('orders')->where('id', $id)->update($changes + ['updated_at' => now()]);
                app(AgentCategoryService::class)->evaluate((int) $order->user_id);
            }
            ActivityAlerts::send("PayLater for order #{$id}: {$changes['paylater_status']}.", $order->user_id, $id);
        });

        return back()->with('success', 'PayLater updated. Outstanding payments remain due.');
    }

    public function proof(int $id): StreamedResponse
    {
        $payment = OrderAccess::scope(DB::table('payments')->join('orders', 'orders.id', '=', 'payments.order_id'))
            ->where('payments.id', $id)->select('payments.*')->first();
        abort_unless($payment && $payment->receipt_path, 404);
        abort_unless(Storage::disk($payment->proof_disk)->exists($payment->receipt_path), 404);

        return Storage::disk($payment->proof_disk)->download($payment->receipt_path);
    }
}
