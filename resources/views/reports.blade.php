@extends('layouts.app')

@section('content')
@push('styles')
<style>
    .reports-overview { padding:20px; }
    .reports-overview-grid { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); }
    .reports-overview-section { min-width:0; padding:2px 18px; }
    .reports-overview-section + .reports-overview-section { border-left:1px solid color-mix(in srgb,var(--ais-border-strong) 45%,transparent); }
    .reports-overview-section h3 { margin:0 0 12px; font-size:13px; font-weight:650; }
    .reports-overview-row { display:flex; justify-content:space-between; gap:12px; padding:7px 0; border-bottom:1px solid color-mix(in srgb,var(--ais-border) 55%,transparent); font-size:11px; }
    .reports-overview-row:last-child { border-bottom:0; }
    @media(max-width:767.98px){.reports-overview-grid{grid-template-columns:1fr}.reports-overview-section{padding:14px 2px}.reports-overview-section + .reports-overview-section{border-left:0;border-top:1px solid color-mix(in srgb,var(--ais-border-strong) 45%,transparent)}}
</style>
@endpush
<div class="reveal">
    <div class="page-header"><div><h2 class="page-title">Reports</h2><p class="page-subtitle">Operational order, payment, refund and sales overview.</p></div><a class="btn btn-outline-primary" href="{{ route('reports.export', request()->query()) }}"><i class="bi bi-download me-1"></i> Export CSV</a></div>

    <div class="glass page-card mb-3"><form method="GET" action="{{ route('reports') }}" class="row g-2 align-items-end">
        <div class="col-sm-6 col-lg-2"><label class="form-label" for="preset">Period</label><select class="form-select" id="preset" name="preset"><option value="">Any time</option>@foreach(['7d'=>'Last 7 days','30d'=>'Last 30 days','month'=>'This month','year'=>'This year'] as $key=>$label)<option value="{{ $key }}" @selected(($filters['preset'] ?? '') === $key)>{{ $label }}</option>@endforeach</select></div>
        <div class="col-sm-6 col-lg-2"><label class="form-label" for="start_date">Start date</label><input class="form-control" type="date" id="start_date" name="start_date" value="{{ $filters['start_date'] ?? '' }}"></div>
        <div class="col-sm-6 col-lg-2"><label class="form-label" for="end_date">End date</label><input class="form-control" type="date" id="end_date" name="end_date" value="{{ $filters['end_date'] ?? '' }}"></div>
        <div class="col-sm-6 col-lg-2"><label class="form-label" for="order_status">Order status</label><select class="form-select" id="order_status" name="order_status"><option value="">All</option>@foreach(['pending','processing','shipped','out_for_delivery','completed','cancelled'] as $value)<option value="{{ $value }}" @selected(($filters['order_status'] ?? '') === $value)>{{ ucfirst(str_replace('_',' ',$value)) }}</option>@endforeach</select></div>
        <div class="col-sm-6 col-lg-2"><label class="form-label" for="payment_status">Payment status</label><select class="form-select" id="payment_status" name="payment_status"><option value="">All</option>@foreach(['unpaid','partial','paid'] as $value)<option value="{{ $value }}" @selected(($filters['payment_status'] ?? '') === $value)>{{ ucfirst($value) }}</option>@endforeach</select></div>
        @if(auth()->user()->role === 'admin')<div class="col-sm-6 col-lg-2"><label class="form-label" for="agent_id">Agent</label><select class="form-select" id="agent_id" name="agent_id"><option value="">All Agents</option>@foreach($agents as $agent)<option value="{{ $agent->id }}" @selected((string)($filters['agent_id'] ?? '') === (string)$agent->id)>{{ $agent->name }}</option>@endforeach</select></div>@endif
        <div class="col-sm-6 col-lg-3"><label class="form-label" for="product_id">Product</label><select class="form-select" id="product_id" name="product_id"><option value="">All products</option>@foreach($products as $product)<option value="{{ $product->id }}" @selected((string)($filters['product_id'] ?? '') === (string)$product->id)>{{ $product->name }}</option>@endforeach</select></div>
        <div class="col-sm-6 col-lg-3"><label class="form-label" for="category">Category</label><select class="form-select" id="category" name="category"><option value="">All categories</option>@foreach($categories as $category)<option value="{{ $category }}" @selected(($filters['category'] ?? '') === $category)>{{ $category }}</option>@endforeach</select></div>
        <div class="col-sm-6 col-lg-2"><button class="btn btn-primary w-100" type="submit">Apply filters</button></div>
    </form></div>

    <div class="dashboard-metrics-strip mb-4" aria-label="Report metrics">
        @foreach([['Gross orders','RM '.number_format($total,2),'bi-receipt'],['Confirmed payments','RM '.number_format($activePaid,2),'bi-check2-circle'],['Refunds','RM '.number_format($refunds,2),'bi-arrow-counterclockwise'],['Net sales','RM '.number_format(max(0,$activePaid),2),'bi-graph-up-arrow'],['Outstanding','RM '.number_format($outstanding,2),'bi-wallet2'],['PayLater outstanding','RM '.number_format($paylaterOutstanding,2),'bi-calendar2-check']] as $s)
            <div class="dashboard-metric"><div class="dashboard-metric-label"><i class="bi {{ $s[2] }}" aria-hidden="true"></i>{{ $s[0] }}</div><div class="dashboard-metric-value">{{ $s[1] }}</div></div>
        @endforeach
    </div>

    <section class="glass reports-overview mb-4" aria-label="Sales and order breakdown">
        <div class="reports-overview-grid">
            <div class="reports-overview-section"><h3>Orders by status</h3>@forelse($ordersByStatus as $row)<div class="reports-overview-row"><span>{{ ucfirst(str_replace('_',' ',$row->status)) }}</span><strong>{{ $row->total }}</strong></div>@empty<div class="empty-state py-3">No matching orders.</div>@endforelse</div>
            <div class="reports-overview-section"><h3>Sales by Agent</h3>@forelse($salesByAgent as $row)<div class="reports-overview-row"><span>{{ $row->name }}</span><strong class="text-nowrap">RM {{ number_format($row->net_sales,2) }}</strong></div>@empty<div class="empty-state py-3">No confirmed sales.</div>@endforelse</div>
            <div class="reports-overview-section"><h3>Sales by category</h3>@forelse($salesByCategory as $row)<div class="reports-overview-row"><span>{{ $row->category }} <small class="muted">({{ $row->quantity }})</small></span><strong class="text-nowrap">RM {{ number_format($row->sales,2) }}</strong></div>@empty<div class="empty-state py-3">No matching product sales.</div>@endforelse</div>
        </div>
    </section>
    <div class="glass page-card mb-3"><h3 class="section-title">Top-selling products</h3><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Product</th><th>Quantity</th><th>Sales value</th></tr></thead><tbody>@forelse($topProducts as $product)<tr><td>{{ $product->name }}</td><td>{{ $product->quantity }}</td><td>RM {{ number_format($product->sales,2) }}</td></tr>@empty<tr><td colspan="3"><div class="empty-state py-3">No matching sales.</div></td></tr>@endforelse</tbody></table></div></div>

    @if(auth()->user()->role === 'admin')
        <div class="glass page-card">
            <div class="mb-3"><h3 class="section-title mb-1">Agent Activity</h3><div class="muted small">Current shopping activity and order volume by agent.</div></div>
            <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Agent</th><th>Favourites</th><th>Cart Quantity</th><th>Orders</th><th class="text-end">Details</th></tr></thead><tbody>
                @forelse($activity as $agent)<tr><td><strong>{{ $agent->name }}</strong></td><td>{{ $agent->favourites_count }}</td><td>{{ $agent->cart_quantity }}</td><td>{{ $agent->orders_count }}</td><td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.activity',$agent->id) }}"><i class="bi bi-activity me-1"></i> View Activity</a></td></tr>@empty<tr><td colspan="5"><div class="empty-state"><i class="bi bi-bar-chart"></i>No agent activity yet.</div></td></tr>@endforelse
            </tbody></table></div>
            @if($activity->hasPages())<div class="mt-3">{{ $activity->links() }}</div>@endif
        </div>
    @else
        <div class="glass page-card"><div class="empty-state"><i class="bi bi-shield-check"></i><strong>Operational summary</strong><div class="small mt-1">Detailed agent activity is available to administrators.</div></div></div>
    @endif
</div>
@endsection
