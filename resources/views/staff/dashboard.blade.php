@extends('layouts.app')

@section('content')
<div class="reveal">
    <x-workspace-hero
        eyebrow="Operations Workspace"
        description="Monitor products, stock, orders and payment reviews from one place."
        heading-id="staff-dashboard-heading"
        :primary-href="route('staff.orders')"
        primary-label="Manage Orders"
        primary-icon="bi-bag-check"
        :secondary-href="route('inventory')"
        secondary-label="Inventory"
        secondary-icon="bi-arrow-up-right"
    >Manage operations.<br><span>Keep everything moving.</span></x-workspace-hero>

    <div class="dashboard-metrics-strip metrics-5" aria-label="Operations metrics">
        @foreach([
            ['Products',$stats['products'],'bi-boxes'],
            ['Accessible Orders',$stats['orders'],'bi-receipt'],
            ['Pending Orders',$stats['pending'],'bi-hourglass-split'],
            ['Payments to Review',$stats['pending_payments'],'bi-credit-card'],
            ['Confirmed Sales','RM '.number_format($stats['sales'],2),'bi-graph-up-arrow']
        ] as $s)
            <div class="dashboard-metric"><div class="dashboard-metric-label"><i class="bi {{ $s[2] }}" aria-hidden="true"></i>{{ $s[0] }}</div><div class="dashboard-metric-value">{{ $s[1] }}</div></div>
        @endforeach
    </div>

    @php
        $maxDaily = max(1, (int) $daily->max('total'));
        $statusLabels = ['pending' => 'Pending', 'processing' => 'Processing', 'shipped' => 'Shipped', 'out_for_delivery' => 'Out for delivery', 'completed' => 'Completed', 'cancelled' => 'Cancelled'];
        $statusTotal = max(1, (int) $statuses->sum());
    @endphp

    <div class="dashboard-split">
        <section class="dashboard-panel" aria-labelledby="staff-volume-heading">
            <div class="dashboard-panel-head">
                <div><h2 id="staff-volume-heading">Order volume</h2><p>Orders created per day, last 14 days.</p></div>
                <span class="dashboard-panel-meta">{{ $daily->sum('total') }} total</span>
            </div>
            @if($daily->sum('total') === 0)
                <p class="dashboard-list-empty"><i class="bi bi-bar-chart" aria-hidden="true"></i>No orders created in the last 14 days.</p>
            @else
            <div class="trend-bars" role="img" aria-label="Order volume for the last 14 days">
                @foreach($daily as $day)
                    <div class="trend-bar" title="{{ $day->label }}: {{ $day->total }} order{{ $day->total === 1 ? '' : 's' }}">
                        <span class="trend-bar-track"><span class="trend-bar-fill" style="--bar:{{ round($day->total / $maxDaily * 100, 1) }}%"></span></span>
                        <span class="trend-bar-label">{{ $day->label }}</span>
                    </div>
                @endforeach
            </div>
            @endif
        </section>

        <section class="dashboard-panel" aria-labelledby="staff-status-heading">
            <div class="dashboard-panel-head">
                <div><h3 id="staff-status-heading">Order status</h3><p>Where accessible orders currently sit.</p></div>
                <span class="dashboard-panel-meta">{{ $stats['orders'] }} orders</span>
            </div>
            <ul class="status-bars">
                @foreach($statusLabels as $key => $label)
                    @php $count = (int) ($statuses[$key] ?? 0); @endphp
                    <li>
                        <span class="status-bars-label">{{ $label }}</span>
                        <span class="status-bars-track"><span class="status-bars-fill" style="--bar:{{ round($count / $statusTotal * 100, 1) }}%"></span></span>
                        <span class="status-bars-count">{{ $count }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>

    <div class="dashboard-split">
        <section class="dashboard-panel" aria-labelledby="staff-recent-heading">
            <div class="dashboard-panel-head">
                <div><h2 id="staff-recent-heading">Recent orders</h2><p>Latest accessible order activity.</p></div>
                <a class="btn btn-sm btn-outline-primary" href="{{ route('staff.orders') }}">View all</a>
            </div>
            <div class="table-responsive">
                <table class="table align-middle dashboard-table">
                    <thead><tr><th>Order</th><th>Total</th><th>Status</th><th>Date</th></tr></thead>
                    <tbody>
                    @forelse($recentOrders as $order)
                        <tr>
                            <td class="fw-semibold">#{{ $order->id }}</td>
                            <td>RM {{ number_format($order->total_amount, 2) }}</td>
                            <td><span class="status-pill status-{{ $order->status }}">{{ str_replace('_', ' ', $order->status) }}</span></td>
                            <td class="muted small">{{ \Carbon\Carbon::parse($order->created_at)->format('d M Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><div class="empty-state"><i class="bi bi-bag"></i>No orders yet.</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="dashboard-panel" aria-labelledby="staff-stock-heading">
            <div class="dashboard-panel-head">
                <div><h3 id="staff-stock-heading">Low stock</h3><p>Active products at 5 units or fewer.</p></div>
                <a class="btn btn-sm btn-outline-primary" href="{{ route('inventory', ['stock' => 'low']) }}">Open</a>
            </div>
            @if($lowStockProducts->isEmpty())
                <p class="dashboard-list-empty"><i class="bi bi-check2-circle" aria-hidden="true"></i>No low-stock products right now.</p>
            @else
                <ul class="dashboard-list">
                    @foreach($lowStockProducts as $product)
                        <li class="dashboard-list-row">
                            <span class="dashboard-list-main">
                                <span class="dashboard-list-title">{{ $product->name }}</span>
                                <span class="dashboard-list-meta">{{ $product->sku }}</span>
                            </span>
                            <span class="dashboard-list-value is-low">{{ $product->stock }} left</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <nav class="shortcut-list" aria-label="Operations shortcuts">
        @foreach([
            [route('inventory'),'bi-box-seam','Inventory','Check low stock and update quantities.'],
            [route('staff.orders'),'bi-bag-check','Orders','Process assigned orders and delivery tracking.'],
            [route('staff.payments'),'bi-credit-card','Payments / PayLater','Review payment proofs and PayLater requests.'],
            [route('profiles'),'bi-people','Agents','View profiles linked to accessible orders.'],
            [route('reports'),'bi-bar-chart-line','Reports','Review operational and sales reporting.'],
            [route('receipts'),'bi-receipt-cutoff','Receipts','Access confirmed payment receipts.']
        ] as $item)
            <a class="shortcut-link" href="{{ $item[0] }}"><i class="bi {{ $item[1] }}" aria-hidden="true"></i><span><strong class="d-block">{{ $item[2] }}</strong><small>{{ $item[3] }}</small></span><i class="bi bi-arrow-up-right ms-auto" aria-hidden="true"></i></a>
        @endforeach
    </nav>
</div>
@endsection
