@extends('layouts.app')

@push('styles')
<style>
    details summary { cursor: pointer; color: #aac2de; font-size: 11px; font-weight: 650; }
    details[open] summary { color: #d9e6f5; }
    .order-detail-panel { margin-top: 9px; padding: 11px 13px; border-radius: 11px; background: rgba(255,255,255,.025); border: 1px solid rgba(255,255,255,.06); }
    .order-action-cell { min-width: 240px; }
</style>
@endpush

@section('content')
@php
    $isAgent = auth()->user()->role === 'agent';
    $trackingLabels = [
        'pending' => 'Order placed',
        'processing' => 'Processing',
        'shipped' => 'Shipped',
        'out_for_delivery' => 'Out for delivery',
        'completed' => 'Delivered',
        'cancelled' => 'Cancelled',
    ];
@endphp

<div class="reveal">
    <div class="page-header">
        <div><h2 class="page-title">{{ $isAgent ? 'My Orders' : 'Order Tracking' }}</h2><p class="page-subtitle">{{ $isAgent ? 'Track every order, delivery update and payment status.' : 'Manage order assignments and delivery progress for agents.' }}</p></div>
        @if ($isAgent)<a class="btn btn-primary" href="{{ route('agent.orders.create') }}"><i class="bi bi-plus-circle me-1"></i> New Order</a>@endif
    </div>

    <div class="glass page-card mb-3">
        <form method="GET" class="row g-2">
            <div class="col-lg-5"><input class="form-control" type="search" name="search" value="{{ request('search') }}" placeholder="Search agent name or order number" aria-label="Search orders"></div>
            <div class="col-sm-5 col-lg-3"><select class="form-select" name="status"><option value="">All delivery statuses</option>@foreach($trackingLabels as $value=>$label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach</select></div>
            <div class="col-sm-4 col-lg-2"><select class="form-select" name="payment_status"><option value="">All payments</option><option value="unpaid" @selected(request('payment_status')==='unpaid')>Unpaid</option><option value="partial" @selected(request('payment_status')==='partial')>Partial</option><option value="paid" @selected(request('payment_status')==='paid')>Paid</option></select></div>
            <div class="col-sm-3 col-lg-2 d-flex gap-2"><button class="btn btn-primary flex-grow-1" type="submit">Filter</button>@if(request()->hasAny(['search','status','payment_status']))<a class="btn btn-outline-light" href="{{ $isAgent ? route('agent.orders') : route('staff.orders') }}" title="Clear filters"><i class="bi bi-x-lg"></i></a>@endif</div>
        </form>
    </div>

    <div class="glass page-card">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th>Order</th><th>Agent</th><th>Total</th><th>Delivery</th><th>Payment</th><th>Date</th>@if(!$isAgent)<th>Manage</th>@endif</tr></thead>
                <tbody>
                    @forelse ($orders as $order)
                        @php $updates = $trackingUpdates->get($order->id, collect()); @endphp
                        <tr>
                            <td><strong>#{{ $order->id }}</strong></td>
                            <td>{{ $order->agent_name }}</td>
                            <td>RM {{ number_format($order->total_amount, 2) }}</td>
                            <td><span class="status-pill status-{{ $order->status }}">{{ $trackingLabels[$order->status] ?? ucfirst(str_replace('_', ' ', $order->status)) }}</span></td>
                            <td><span class="status-pill status-{{ $order->payment_status }}">{{ $order->payment_status }}</span></td>
                            <td><span class="muted small">{{ \Carbon\Carbon::parse($order->created_at)->format('d M Y') }}</span></td>
                            @if(!$isAgent)
                                <td class="order-action-cell">
                                    <form method="POST" action="{{ route('orders.assign', $order->id) }}" class="d-flex gap-2 mb-2">@csrf @method('PATCH')
                                        @if(auth()->user()->role === 'admin')
                                            <select class="form-select form-select-sm" name="assigned_to" aria-label="Assigned staff"><option value="">Unassigned queue</option>@foreach($staff as $member)<option value="{{ $member->id }}" @selected((int)$order->assigned_to === (int)$member->id)>{{ $member->name }}</option>@endforeach</select>
                                            <button class="btn btn-sm btn-outline-primary" type="submit">Assign</button>
                                        @elseif(!$order->assigned_to)
                                            <button class="btn btn-sm btn-outline-primary" type="submit">Assign to me</button>
                                        @else
                                            <span class="muted small align-self-center">Assigned to you</span>
                                        @endif
                                    </form>
                                    @php
                                        $nextStatuses = ['pending' => ['processing', 'cancelled'], 'processing' => ['shipped', 'cancelled'], 'shipped' => ['out_for_delivery'], 'out_for_delivery' => ['completed'], 'completed' => [], 'cancelled' => []];
                                        $nextLabels = ['processing' => 'Processing', 'shipped' => 'Shipped', 'out_for_delivery' => 'Out for delivery', 'completed' => 'Delivered', 'cancelled' => 'Cancelled'];
                                    @endphp
                                    @if($nextStatuses[$order->status])
                                        <form method="POST" action="{{ route('staff.orders.update', $order->id) }}" class="d-flex flex-column gap-2" data-order-status-form data-once-submit>
                                            @csrf @method('PATCH')
                                            <select class="form-select form-select-sm" name="status" aria-label="Delivery status for order {{ $order->id }}" required><option value="" selected disabled>Select next status</option>@foreach($nextStatuses[$order->status] as $value)<option value="{{ $value }}">{{ $nextLabels[$value] }}</option>@endforeach</select>
                                            @if($order->status === 'processing')
                                                <select class="form-select form-select-sm" name="courier" aria-label="Courier for order {{ $order->id }}" required>@foreach(config('checkout.couriers') as $key=>$provider)<option value="{{ $key }}" @selected($order->courier === $key)>{{ $provider['name'] }}</option>@endforeach</select>
                                                <input class="form-control form-control-sm" name="tracking_number" maxlength="100" pattern="[A-Za-z0-9-]+" placeholder="Tracking number" required>
                                            @endif
                                            <input class="form-control form-control-sm" name="note" maxlength="255" placeholder="Tracking note (optional)">
                                            <button class="btn btn-sm btn-primary" type="submit">Save Update</button>
                                        </form>
                                    @else<span class="muted small">No further status updates</span>@endif
                                </td>
                            @endif
                        </tr>
                        <tr>
                            <td></td>
                            <td colspan="{{ $isAgent ? 5 : 6 }}">
                                <div class="d-flex flex-wrap gap-3">
                                    @include('orders.checkout-details')
                                    <details>
                                        <summary>Order items ({{ $orderItems->get($order->id, collect())->count() }})</summary>
                                        <div class="order-detail-panel"><ul class="mb-2 ps-3">@foreach($orderItems->get($order->id, collect()) as $item)<li>{{ $item->product_name ?? $item->name }} × {{ $item->quantity }} · RM {{ number_format($item->subtotal, 2) }}</li>@endforeach</ul><div class="muted small">Payment choice: {{ ucfirst(str_replace('_', ' ', $order->payment_method)) }}@if($order->paylater_status) · PayLater {{ $order->paylater_status }}@if($order->paylater_months) · {{ $order->paylater_months }} months @endif @endif</div></div>
                                    </details>
                                    <details>
                                        <summary>Tracking history ({{ $updates->count() ?: 1 }})</summary>
                                        <div class="order-detail-panel"><ol class="mb-0 ps-3">@forelse($updates as $update)<li class="mb-1"><strong>{{ $trackingLabels[$update->status] ?? ucfirst(str_replace('_',' ',$update->status)) }}</strong> <span class="muted">{{ $update->note ?: 'Status updated.' }} · {{ \Carbon\Carbon::parse($update->created_at)->format('d M Y H:i') }}{{ $update->updated_by_name ? ' by '.$update->updated_by_name : '' }}{{ $update->actor_role ? ' ('.ucfirst($update->actor_role).')' : '' }}</span></li>@empty<li><strong>Order placed</strong> <span class="muted">{{ $order->created_at }}</span></li>@endforelse</ol></div>
                                    </details>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $isAgent ? 6 : 7 }}"><div class="empty-state"><i class="bi bi-bag"></i><strong>No orders found</strong><div class="small mt-1">Try changing the current filters.</div></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($orders->hasPages())<div class="mt-3">{{ $orders->links() }}</div>@endif
    </div>
</div>
@push('scripts')
<script>
document.addEventListener('submit', event => {
    const form = event.target;
    if (event.defaultPrevented || !form.matches('[data-once-submit]')) return;
    const button = event.submitter || form.querySelector('button[type="submit"]');
    if (button) { button.disabled = true; button.textContent = 'Saving…'; }
});
</script>
@endpush
@endsection
