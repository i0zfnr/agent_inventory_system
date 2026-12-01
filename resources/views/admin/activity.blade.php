@extends('layouts.app')

@section('content')
<div class="reveal">
    <a href="{{ route('admin.agents') }}" class="btn btn-sm btn-outline-light mb-3"><i class="bi bi-arrow-left me-1"></i> Back to Agents</a>
    <div class="page-header"><div><h2 class="page-title">{{ $agent->name }}: Activity</h2><p class="page-subtitle">Current cart, favourites and order history for this agent.</p></div><a class="btn btn-outline-primary" href="{{ route('profiles.show',$agent->id) }}"><i class="bi bi-person-vcard me-1"></i> Manage Profile</a></div>

    <div class="row g-3 mb-3">
        <div class="col-md-6"><div class="glass page-card h-100"><h3 class="section-title mb-3"><i class="bi bi-cart3 me-2"></i>Current Cart</h3>@forelse($cart as $item)<div class="d-flex justify-content-between gap-3 py-2 border-bottom border-secondary border-opacity-25"><span>{{ $item->name }} × {{ $item->quantity }}</span><span class="muted small">{{ \Carbon\Carbon::parse($item->updated_at)->format('d M H:i') }}</span></div>@empty<div class="muted small">Cart is empty.</div>@endforelse</div></div>
        <div class="col-md-6"><div class="glass page-card h-100"><h3 class="section-title mb-3"><i class="bi bi-heart me-2"></i>Favourites</h3>@forelse($favourites as $item)<div class="d-flex justify-content-between gap-3 py-2 border-bottom border-secondary border-opacity-25"><span>{{ $item->name }}</span><span class="muted small">{{ \Carbon\Carbon::parse($item->created_at)->format('d M H:i') }}</span></div>@empty<div class="muted small">No favourites.</div>@endforelse</div></div>
    </div>

    <div class="glass page-card"><h3 class="section-title mb-3">Order History</h3><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Order</th><th>Total</th><th>Delivery</th><th>Payment</th><th>Date</th></tr></thead><tbody>@forelse($orders as $order)<tr><td><strong>#{{ $order->id }}</strong></td><td>RM {{ number_format($order->total_amount,2) }}</td><td><span class="status-pill status-{{ $order->status }}">{{ str_replace('_',' ',$order->status) }}</span></td><td><span class="status-pill status-{{ $order->payment_status }}">{{ $order->payment_status }}</span></td><td><span class="muted small">{{ \Carbon\Carbon::parse($order->created_at)->format('d M Y') }}</span></td></tr>@empty<tr><td colspan="5"><div class="empty-state"><i class="bi bi-bag"></i>No orders.</div></td></tr>@endforelse</tbody></table></div>@if($orders->hasPages())<div class="mt-3">{{ $orders->links() }}</div>@endif</div>
</div>
@endsection
