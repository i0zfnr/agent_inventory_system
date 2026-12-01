<?php

namespace App\Http\Controllers;

use App\ActivityAlerts;
use App\OrderAccess;
use App\OrderCancellation;
use App\Services\OrderStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $query = DB::table('orders')
            ->join('users', 'users.id', '=', 'orders.user_id')
            ->select('orders.*', 'users.name as agent_name');

        OrderAccess::scope($query);

        $statuses = ['pending', 'processing', 'shipped', 'out_for_delivery', 'completed', 'cancelled'];
        if (in_array($request->input('status'), $statuses, true)) {
            $query->where('orders.status', $request->input('status'));
        }
        if (in_array($request->input('payment_status'), ['unpaid', 'partial', 'paid'], true)) {
            $query->where('orders.payment_status', $request->input('payment_status'));
        }
        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($builder) use ($search): void {
                $builder->where('users.name', 'like', '%'.$search.'%');
                if (ctype_digit($search)) {
                    $builder->orWhere('orders.id', (int) $search);
                }
            });
        }

        $orders = $query->latest('orders.created_at')->paginate(15)->withQueryString();
        $trackingUpdates = DB::table('order_tracking_updates')
            ->leftJoin('users', 'users.id', '=', 'order_tracking_updates.created_by')
            ->whereIn('order_tracking_updates.order_id', $orders->pluck('id'))
            ->select('order_tracking_updates.*', 'users.name as updated_by_name')
            ->orderBy('order_tracking_updates.created_at')
            ->get()
            ->groupBy('order_id');

        $staff = auth()->user()->role === 'admin' ? DB::table('users')->where('role', 'staff')->where('status', 'active')->get(['id', 'name']) : collect();
        $orderItems = DB::table('order_items')->join('products', 'products.id', '=', 'order_items.product_id')
            ->whereIn('order_id', $orders->pluck('id'))->select('order_items.*', 'products.name')->get()->groupBy('order_id');

        $refunds = DB::table('refund_requests')->whereIn('order_id', $orders->pluck('id'))->get()->groupBy('order_id');
        $refundEvents = DB::table('refund_events')->leftJoin('users', 'users.id', '=', 'refund_events.created_by')
            ->whereIn('refund_request_id', $refunds->flatten()->pluck('id'))
            ->select('refund_events.*', 'users.name as actor')->orderBy('refund_events.id')->get()->groupBy('refund_request_id');
        $trackingAvailability = collect(array_keys(config('checkout.couriers', [])))
            ->mapWithKeys(fn ($courier) => [$courier => app(\App\Services\CourierTrackingService::class)->synchronizationAvailability($courier)])->all();

        return view('orders.index', compact('orders', 'trackingUpdates', 'staff', 'orderItems', 'refunds', 'refundEvents', 'trackingAvailability'));
    }

    public function create(): View
    {
        abort_unless(auth()->user()->role === 'agent', 403);

        return view('orders.create', ['products' => DB::table('products')->where('status', 'active')->where('stock', '>', 0)->orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->role === 'agent', 403);
        $validated = $request->validate(['product_id' => 'required|integer', 'quantity' => 'required|integer|min:1|max:100000', 'payment_method' => 'sometimes|in:bank_transfer,cash,online,paylater']);
        // Preserve the quick-order entry point, but collect delivery details before creating an order.
        app(CartController::class)->store($request);

        return redirect()->route('agent.checkout.show')->withInput(['payment_method' => $validated['payment_method'] ?? 'bank_transfer']);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        abort_unless(in_array(auth()->user()->role, ['admin', 'staff']), 403);
        $validated = $request->validate([
            'status' => ['required', 'in:pending,processing,shipped,out_for_delivery,completed,cancelled'],
            'note' => ['nullable', 'string', 'max:255'],
            'courier' => ['required_if:status,shipped', Rule::in(array_keys(config('checkout.couriers', [])))],
            'tracking_number' => ['required_if:status,shipped', 'nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9-]+$/'],
        ]);
        if ($validated['status'] === 'cancelled') {
            app(OrderCancellation::class)->cancel($id, $validated['note'] ?? null);
        } else {
            app(OrderStatusService::class)->transition($id, $validated['status'], $validated['note'] ?? null, $validated['courier'] ?? null, $validated['tracking_number'] ?? null);
        }

        return back()->with('success', 'Tracking update saved.');
    }

    public function cancel(Request $request, int $id, OrderCancellation $cancellation): RedirectResponse
    {
        $data = $request->validate(['confirmation' => 'required|accepted', 'reason' => 'nullable|string|max:500']);
        $cancellation->cancel($id, $data['reason'] ?? null);

        return back()->with('success', 'Order cancelled. Confirmed payments have been submitted for refund review.');
    }

    public function assign(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate(['assigned_to' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'staff')->where('status', 'active')]]);
        DB::transaction(function () use ($data, $id): void {
            $order = OrderAccess::scope(DB::table('orders'))->where('orders.id', $id)->lockForUpdate()->first();
            abort_unless($order, 404);
            if (auth()->user()->role === 'staff') {
                abort_unless($order->assigned_to === null || $order->assigned_to === auth()->id(), 403);
                $assigned = auth()->id();
            } else {
                $assigned = $data['assigned_to'] ?? null;
            }
            DB::table('orders')->where('id', $id)->update(['assigned_to' => $assigned, 'updated_at' => now()]);
            ActivityAlerts::send("Order #{$id} assignment updated.", $order->user_id, $id);
        });

        return back()->with('success', 'Order assignment updated.');
    }
}
