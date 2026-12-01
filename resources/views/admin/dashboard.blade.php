@extends('layouts.app')

@push('styles')
<style>
    .analytics-workspace { padding:22px 24px 20px; margin-bottom:31px; border-radius:16px; }
    .analytics-heading { display:flex; align-items:flex-end; justify-content:space-between; gap:20px; padding-bottom:17px; border-bottom:1px solid color-mix(in srgb,var(--ais-border) 65%,transparent); }
    .analytics-heading h3,.dashboard-section-heading h3 { margin:0; font-size:17px; font-weight:680; letter-spacing:-.025em; }
    .analytics-content { display:grid; grid-template-columns:minmax(0,1.65fr) minmax(260px,.85fr); gap:25px; padding-top:19px; }
    .analytics-panel { min-width:0; }
    .analytics-panel + .analytics-panel { padding-left:24px; border-left:1px solid color-mix(in srgb,var(--ais-border-strong) 45%,transparent); }
    .analytics-panel-heading { display:flex; align-items:flex-start; justify-content:space-between; gap:12px; margin-bottom:13px; }
    .analytics-panel-heading h4 { margin:0 0 4px; font-size:13px; font-weight:650; }
    .analytics-panel-heading p { margin:0; color:var(--ais-text-muted); font-size:10px; }
    .dashboard-chart-canvas { position:relative; height:264px; }
    .analytics-order-chart { height:264px; }
    .dashboard-section-heading { display:flex; align-items:flex-end; justify-content:space-between; gap:18px; padding-bottom:13px; margin-bottom:15px; border-bottom:1px solid color-mix(in srgb,var(--ais-border) 68%,transparent); }
    .dashboard-section-heading p { margin:5px 0 0; color:var(--ais-text-muted); font-size:11px; }
    .dashboard-open-section { margin:0 0 31px; }
    .dashboard-empty-inline { display:flex; align-items:center; gap:10px; min-height:42px; color:var(--ais-text-muted); font-size:12px; }
    .dashboard-empty-inline i { color:var(--ais-text-muted); }
    .dashboard-leaderboards { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:18px; margin:0 0 31px; align-items:stretch; }
    .dashboard-leaderboard { min-width:0; padding:19px 21px 12px; border-radius:16px; }
    .dashboard-leaderboard-heading { display:flex; align-items:flex-start; justify-content:space-between; gap:12px; padding-bottom:13px; border-bottom:1px solid color-mix(in srgb,var(--glass-border) 80%,transparent); }
    .dashboard-leaderboard-heading h3 { margin:0; font-size:15px; font-weight:680; letter-spacing:-.02em; }
    .dashboard-leaderboard-heading p { margin:4px 0 0; color:var(--text-muted); font-size:10px; }
    .dashboard-leaderboard-icon { flex:0 0 auto; color:var(--accent); font-size:15px; }
    .dashboard-leaderboard-list { margin:0; padding:0; list-style:none; }
    .dashboard-leaderboard-row { display:grid; grid-template-columns:31px minmax(0,1fr) auto; align-items:center; gap:10px; min-height:53px; padding:7px 0; border-bottom:1px solid color-mix(in srgb,var(--glass-border) 67%,transparent); }
    .dashboard-leaderboard-row:last-child { border-bottom:0; }
    .dashboard-leaderboard-rank { display:grid; place-items:center; width:27px; height:27px; border:1px solid color-mix(in srgb,var(--accent) 15%,var(--glass-border)); border-radius:9px; color:var(--text-muted); background:color-mix(in srgb,var(--accent) 5%,transparent); font-size:10px; font-weight:700; font-variant-numeric:tabular-nums; }
    .dashboard-leaderboard-row:nth-child(1) .dashboard-leaderboard-rank { color:var(--accent); border-color:color-mix(in srgb,var(--accent) 38%,var(--glass-border)); background:color-mix(in srgb,var(--accent) 13%,transparent); }
    .dashboard-leaderboard-row:nth-child(2) .dashboard-leaderboard-rank { color:color-mix(in srgb,var(--accent) 77%,var(--text-main)); }
    .dashboard-leaderboard-row:hover { background:color-mix(in srgb,var(--accent) 4%,transparent); }
    .dashboard-leaderboard-main { min-width:0; }
    .dashboard-leaderboard-name { overflow:hidden; color:var(--text-main); font-size:11px; font-weight:650; line-height:1.35; text-overflow:ellipsis; white-space:nowrap; }
    .dashboard-leaderboard-meta { overflow:hidden; margin-top:3px; color:var(--text-muted); font-size:9px; line-height:1.3; text-overflow:ellipsis; white-space:nowrap; }
    .dashboard-leaderboard-values { display:grid; gap:3px; justify-items:end; text-align:right; white-space:nowrap; }
    .dashboard-leaderboard-primary { color:var(--text-main); font-size:10px; font-weight:650; font-variant-numeric:tabular-nums; }
    .dashboard-leaderboard-secondary { color:var(--text-muted); font-size:9px; font-variant-numeric:tabular-nums; }
    .dashboard-leaderboard-empty { display:flex; align-items:center; min-height:64px; color:var(--text-muted); font-size:11px; }
    .insight-list { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); margin:0 0 32px; padding:10px 0; border-top:1px solid color-mix(in srgb,var(--ais-border) 65%,transparent); border-bottom:1px solid color-mix(in srgb,var(--ais-border) 65%,transparent); }
    .insight-link { display:flex; align-items:center; gap:12px; min-width:0; padding:8px 17px; color:inherit; text-decoration:none; transition:color .16s ease; }
    .insight-link + .insight-link { border-left:1px solid color-mix(in srgb,var(--ais-border-strong) 48%,transparent); }
    .insight-link:hover { color:var(--ais-primary); }
    .insight-icon { flex:0 0 auto; color:var(--ais-accent); font-size:16px; }
    .insight-label { color:var(--ais-text-muted); font-size:10px; }
    .insight-value { color:var(--ais-text); font-size:15px; font-weight:700; }
    .dashboard-recent-grid { display:grid; grid-template-columns:minmax(0,1.6fr) minmax(250px,.8fr); gap:30px; align-items:start; }
    .dashboard-recent-grid > section + section { padding-left:25px; border-left:1px solid color-mix(in srgb,var(--ais-border-strong) 45%,transparent); }
    .dashboard-recent-activity { list-style:none; margin:0; padding:0; }
    .dashboard-recent-activity li { padding:11px 0; border-bottom:1px solid color-mix(in srgb,var(--ais-border) 55%,transparent); font-size:11px; line-height:1.5; }
    .dashboard-recent-activity li:last-child { border-bottom:0; }
    .dashboard-activity-time { display:block; margin-top:4px; color:var(--ais-text-muted); font-size:10px; }
    @media(max-width:1100px){.analytics-content{grid-template-columns:minmax(0,1.4fr) minmax(220px,.8fr)}}
    @media(max-width:767.98px){.analytics-workspace{padding:17px 16px;margin-bottom:25px}.analytics-heading{align-items:flex-start}.analytics-content{grid-template-columns:1fr;gap:20px}.analytics-panel + .analytics-panel{padding:18px 0 0;border-left:0;border-top:1px solid color-mix(in srgb,var(--ais-border-strong) 45%,transparent)}.dashboard-chart-canvas,.analytics-order-chart{height:240px}.dashboard-leaderboards{grid-template-columns:1fr;gap:14px;margin-bottom:25px}.dashboard-leaderboard{padding:17px 16px 10px}.dashboard-leaderboard-row{grid-template-columns:29px minmax(0,1fr) auto;gap:8px}.insight-list{grid-template-columns:1fr;padding:4px 0}.insight-link{padding:10px 12px}.insight-link + .insight-link{border-left:0;border-top:1px solid color-mix(in srgb,var(--ais-border-strong) 45%,transparent)}.dashboard-recent-grid{grid-template-columns:1fr;gap:23px}.dashboard-recent-grid > section + section{padding:22px 0 0;border-left:0;border-top:1px solid color-mix(in srgb,var(--ais-border-strong) 45%,transparent)}}
    @media(max-width:767.98px){.dashboard-recent-grid{grid-template-columns:minmax(0,1fr)}.dashboard-recent-grid>section{min-width:0}}
</style>
@endpush

@section('content')
<x-workspace-hero
    eyebrow="Admin Control Center"
    description="Manage agents, inventory, orders and business performance across AIS."
    heading-id="admin-dashboard-heading"
    :primary-href="route('admin.agents')"
    primary-label="Manage Agents"
    primary-icon="bi-people"
    :secondary-href="route('reports')"
    secondary-label="View Reports"
    secondary-icon="bi-arrow-right"
>Manage the business.<br><span>See the bigger picture.</span></x-workspace-hero>

<div class="dashboard-metrics-strip glass reveal" aria-label="Overview metrics">
    @foreach([
        ['Agents', $stats['agents'], 'bi-people'],
        ['Staff', $stats['staff'], 'bi-person-badge'],
        ['Products', $stats['products'], 'bi-boxes'],
        ['Orders', $stats['orders'], 'bi-bag-check'],
        ['Sales', 'RM '.number_format($stats['sales'], 2), 'bi-graph-up-arrow'],
        ['Outstanding', 'RM '.number_format($stats['outstanding'], 2), 'bi-wallet2']
    ] as $s)
        <div class="dashboard-metric">
            <div class="dashboard-metric-label"><i class="bi {{ $s[2] }}" aria-hidden="true"></i>{{ $s[0] }}</div>
            <div class="dashboard-metric-value">{{ $s[1] }}</div>
        </div>
    @endforeach
</div>

<section class="analytics-workspace glass reveal" aria-labelledby="analytics-heading">
    <div class="analytics-heading">
        <div><h3 id="analytics-heading">Business analytics</h3><div class="muted small mt-1">Sales performance and order distribution at a glance.</div></div>
        <span class="muted small">Last 12 months</span>
    </div>
    <div class="analytics-content">
        <div class="analytics-panel">
            <div class="analytics-panel-heading"><div><h4>Sales Trend</h4><p>Monthly confirmed payments · last 12 months</p></div><i class="bi bi-graph-up-arrow muted" aria-hidden="true"></i></div>
            <div class="dashboard-chart-canvas"><canvas id="salesTrend" aria-label="Monthly sales trend"></canvas></div>
        </div>
        <div class="analytics-panel">
            <div class="analytics-panel-heading"><div><h4>Order Status</h4><p>Distribution of all orders</p></div><i class="bi bi-pie-chart muted" aria-hidden="true"></i></div>
            <div class="dashboard-chart-canvas analytics-order-chart"><canvas id="orderStatus" aria-label="Order status distribution"></canvas></div>
        </div>
    </div>
</section>

@php $maxDaily = max(1, (int) $stats['daily']->max('total')); @endphp
<section class="dashboard-panel reveal" aria-labelledby="admin-volume-heading" style="margin-bottom:16px">
    <div class="dashboard-panel-head">
        <div><h3 id="admin-volume-heading">Order volume</h3><p>Orders created per day, last 14 days.</p></div>
        <span class="dashboard-panel-meta">{{ $stats['daily']->sum('total') }} total</span>
    </div>
    @if($stats['daily']->sum('total') === 0)
        <p class="dashboard-list-empty"><i class="bi bi-bar-chart" aria-hidden="true"></i>No orders created in the last 14 days.</p>
    @else
    <div class="trend-bars" role="img" aria-label="Order volume for the last 14 days">
        @foreach($stats['daily'] as $day)
            <div class="trend-bar" title="{{ $day->label }}: {{ $day->total }} order{{ $day->total === 1 ? '' : 's' }}">
                <span class="trend-bar-track"><span class="trend-bar-fill" style="--bar:{{ round($day->total / $maxDaily * 100, 1) }}%"></span></span>
                <span class="trend-bar-label">{{ $day->label }}</span>
            </div>
        @endforeach
    </div>
    @endif
</section>

<div class="dashboard-split is-even reveal">
    <section class="dashboard-panel" aria-labelledby="admin-stock-heading">
        <div class="dashboard-panel-head">
            <div><h3 id="admin-stock-heading">Low stock</h3><p>Active products at 5 units or fewer.</p></div>
            <a class="btn btn-sm btn-outline-primary" href="{{ route('inventory', ['stock' => 'low']) }}">Open</a>
        </div>
        @if($stats['low_stock_products']->isEmpty())
            <p class="dashboard-list-empty"><i class="bi bi-check2-circle" aria-hidden="true"></i>No low-stock products right now.</p>
        @else
            <ul class="dashboard-list">
                @foreach($stats['low_stock_products'] as $product)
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

    <section class="dashboard-panel" aria-labelledby="admin-payments-heading">
        <div class="dashboard-panel-head">
            <div><h3 id="admin-payments-heading">Payments awaiting review</h3><p>Oldest pending proofs first.</p></div>
            <a class="btn btn-sm btn-outline-primary" href="{{ route('staff.payments') }}">Review</a>
        </div>
        @if($stats['pending_payment_rows']->isEmpty())
            <p class="dashboard-list-empty"><i class="bi bi-check2-circle" aria-hidden="true"></i>No payments waiting for review.</p>
        @else
            <ul class="dashboard-list">
                @foreach($stats['pending_payment_rows'] as $payment)
                    <li class="dashboard-list-row">
                        <span class="dashboard-list-main">
                            <span class="dashboard-list-title">#{{ $payment->order_id }} · {{ $payment->agent_name }}</span>
                            <span class="dashboard-list-meta">{{ ucfirst(str_replace('_', ' ', (string) $payment->method)) }}</span>
                        </span>
                        <span class="dashboard-list-value">RM {{ number_format($payment->amount, 2) }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>

<section class="dashboard-leaderboards reveal" aria-label="Sales leaderboards">
    <article class="dashboard-leaderboard glass" aria-labelledby="top-products-heading">
        <div class="dashboard-leaderboard-heading"><div><h3 id="top-products-heading">Top Selling Products</h3><p>Completed and paid orders only.</p></div><i class="bi bi-box-seam dashboard-leaderboard-icon" aria-hidden="true"></i></div>
        @if($stats['top_products']->isEmpty())
            <div class="dashboard-leaderboard-empty">No product sales ranked yet.</div>
        @else
            <ol class="dashboard-leaderboard-list">
                @foreach($stats['top_products'] as $index => $product)
                    <li class="dashboard-leaderboard-row">
                        <span class="dashboard-leaderboard-rank">#{{ $index + 1 }}</span>
                        <span class="dashboard-leaderboard-main"><span class="dashboard-leaderboard-name d-block">{{ $product->name }}</span><span class="dashboard-leaderboard-meta d-block">{{ $product->sku }}</span></span>
                        <span class="dashboard-leaderboard-values"><span class="dashboard-leaderboard-primary">{{ number_format($product->quantity_sold) }} sold</span><span class="dashboard-leaderboard-secondary">RM {{ number_format($product->sales_value, 2) }}</span></span>
                    </li>
                @endforeach
            </ol>
        @endif
    </article>
    <article class="dashboard-leaderboard glass" aria-labelledby="top-agents-heading">
        <div class="dashboard-leaderboard-heading"><div><h3 id="top-agents-heading">Top Agents</h3><p>Highest-performing agents from completed paid orders.</p></div><i class="bi bi-person-check dashboard-leaderboard-icon" aria-hidden="true"></i></div>
        @if($stats['top_agents']->isEmpty())
            <div class="dashboard-leaderboard-empty">No agent rankings yet.</div>
        @else
            <ol class="dashboard-leaderboard-list">
                @foreach($stats['top_agents'] as $index => $agent)
                    <li class="dashboard-leaderboard-row">
                        <span class="dashboard-leaderboard-rank">#{{ $index + 1 }}</span>
                        <span class="dashboard-leaderboard-main"><span class="dashboard-leaderboard-name d-block">{{ $agent->name }}</span><span class="dashboard-leaderboard-meta d-block">{{ $agent->category_name ?: 'Unassigned' }}</span></span>
                        <span class="dashboard-leaderboard-values"><span class="dashboard-leaderboard-primary">{{ number_format($agent->completed_orders) }} {{ (int) $agent->completed_orders === 1 ? 'order' : 'orders' }}</span><span class="dashboard-leaderboard-secondary">RM {{ number_format($agent->sales_value, 2) }}</span></span>
                    </li>
                @endforeach
            </ol>
        @endif
    </article>
</section>

<nav class="insight-list reveal" aria-label="Operational shortcuts">
    <a class="insight-link" href="{{ route('staff.orders', ['status' => 'pending']) }}"><i class="bi bi-hourglass-split insight-icon" aria-hidden="true"></i><span><span class="insight-label d-block">Pending Orders</span><span class="insight-value">{{ $stats['pending'] }}</span></span><i class="bi bi-arrow-up-right ms-auto muted" aria-hidden="true"></i></a>
    <a class="insight-link" href="{{ route('staff.payments') }}"><i class="bi bi-credit-card insight-icon" aria-hidden="true"></i><span><span class="insight-label d-block">Payments Awaiting Review</span><span class="insight-value">{{ $stats['pending_payments'] }}</span></span><i class="bi bi-arrow-up-right ms-auto muted" aria-hidden="true"></i></a>
    <a class="insight-link" href="{{ route('inventory', ['stock' => 'low']) }}"><i class="bi bi-exclamation-diamond insight-icon" aria-hidden="true"></i><span><span class="insight-label d-block">Low Stock Products</span><span class="insight-value">{{ $stats['low_stock'] }}</span></span><i class="bi bi-arrow-up-right ms-auto muted" aria-hidden="true"></i></a>
</nav>

<div class="dashboard-recent-grid reveal">
    <section class="dashboard-open-section" aria-labelledby="recent-orders-heading">
        <div class="dashboard-section-heading"><div><h3 id="recent-orders-heading">Recent Orders</h3><p>Latest activity across all Agents.</p></div><a class="btn btn-sm btn-outline-primary" href="{{ route('staff.orders') }}">View all</a></div>
        <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Order</th><th>Agent</th><th>Total</th><th>Status</th><th>Payment</th><th>Date</th></tr></thead><tbody>
            @forelse($recentOrders as $order)
                <tr><td class="fw-semibold">#{{ $order->id }}</td><td>{{ $order->agent_name }}</td><td>RM {{ number_format($order->total_amount,2) }}</td><td><span class="status-pill status-{{ $order->status }}">{{ str_replace('_',' ',$order->status) }}</span></td><td><span class="status-pill status-{{ $order->payment_status }}">{{ $order->payment_status }}</span></td><td class="muted small">{{ \Carbon\Carbon::parse($order->created_at)->format('d M Y') }}</td></tr>
            @empty<tr><td colspan="6"><div class="empty-state"><i class="bi bi-bag"></i>No orders yet.</div></td></tr>@endforelse
            </tbody></table></div>
    </section>
    <section class="dashboard-open-section" aria-labelledby="recent-activity-heading">
        <div class="dashboard-section-heading"><div><h3 id="recent-activity-heading">Recent Activity</h3><p>Latest admin alerts.</p></div></div>
        <ul class="dashboard-recent-activity">
            @forelse($recentActivity as $activity)
                <li>{{ $activity->message }}<span class="dashboard-activity-time">{{ \Carbon\Carbon::parse($activity->created_at)->diffForHumans() }}</span></li>
            @empty<li class="empty-state"><i class="bi bi-bell"></i>No recent activity.</li>@endforelse
        </ul>
    </section>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const salesCanvas = document.getElementById('salesTrend');
    const statusCanvas = document.getElementById('orderStatus');
    if (!salesCanvas || !statusCanvas || typeof Chart === 'undefined') return;

    const theme = getComputedStyle(document.documentElement);
    const textColor = theme.getPropertyValue('--text-muted').trim() || '#91a4bb';
    const gridColor = theme.getPropertyValue('--glass-border').trim() || 'rgba(255,255,255,.08)';
    const accentColors = () => {
        const styles = getComputedStyle(document.documentElement);
        const accent = styles.getPropertyValue('--ais-accent-strong').trim() || '#2f6bea';
        const rgb = accent.match(/^#([\da-f]{2})([\da-f]{2})([\da-f]{2})$/i);
        return {line: accent, point: styles.getPropertyValue('--ais-accent').trim() || accent, soft: styles.getPropertyValue('--ais-accent-soft').trim() || 'rgba(47,107,234,.12)', bar: rgb ? `rgba(${parseInt(rgb[1],16)},${parseInt(rgb[2],16)},${parseInt(rgb[3],16)},.68)` : accent};
    };
    const initialAccent = accentColors();

    const monthlySales = @json($stats['monthly']->pluck('total')->values());
    const hasSalesData = monthlySales.some(value => Number(value) > 0);

    if (!Chart.getChart(salesCanvas)) new Chart(salesCanvas, {
        type: 'line',
        data: {
            labels: @json($stats['monthly']->pluck('m')->values()),
            datasets: [{
                label: 'Confirmed sales',
                data: monthlySales,
                tension: .38,
                fill: true,
                borderColor: initialAccent.line,
                backgroundColor: initialAccent.soft,
                pointBackgroundColor: initialAccent.point,
                pointBorderColor: 'transparent',
                pointRadius: 3,
                pointHoverRadius: 5,
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { intersect: false, mode: 'index' },
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: context => ' RM ' + Number(context.raw).toLocaleString('en-MY', {minimumFractionDigits: 2, maximumFractionDigits: 2}) } }
            },
            scales: {
                x: { ticks: { color: textColor, maxRotation: 0 }, grid: { display: false } },
                y: {
                    beginAtZero: true,
                    suggestedMax: hasSalesData ? undefined : 100,
                    ticks: {
                        color: textColor,
                        precision: 0,
                        callback: value => 'RM ' + Number(value).toLocaleString('en-MY')
                    },
                    grid: { color: gridColor }
                }
            }
        }
    });

    const statusLabels = {
        pending: 'Pending',
        processing: 'Processing',
        shipped: 'Shipped',
        out_for_delivery: 'Out for Delivery',
        completed: 'Completed',
        cancelled: 'Cancelled'
    };
    const statusCounts = @json($stats['order_statuses']->pluck('total', 'status'));
    const values = Object.keys(statusLabels).map(status => Number(statusCounts[status] ?? 0));
    const totalOrders = values.reduce((sum, value) => sum + value, 0);

    const statusPalette = () => {
        const styles = getComputedStyle(document.documentElement);
        const read = (name, fallback) => styles.getPropertyValue(name).trim() || fallback;
        const accent = read('--ais-accent-strong', '#2f6bea');
        const muted = read('--ais-text-muted', '#656e7a');
        return [
            read('--ais-warning', '#b07b12'),
            accent,
            `color-mix(in srgb, ${accent} 62%, ${muted})`,
            `color-mix(in srgb, ${accent} 34%, ${muted})`,
            read('--ais-success', '#1c7d52'),
            read('--ais-danger', '#b23a49')
        ];
    };
    const initialStatusColors = statusPalette();

    const centerText = {
        id: 'centerText',
        afterDraw(chart) {
            const meta = chart.getDatasetMeta(0);
            if (!meta.data.length) return;
            const {ctx} = chart;
            const x = meta.data[0].x;
            const y = meta.data[0].y;
            ctx.save();
            ctx.textAlign = 'center';
            ctx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--text-main').trim() || '#eef5ff';
            ctx.font = '700 24px system-ui';
            ctx.fillText(String(totalOrders), x, y - 1);
            ctx.fillStyle = textColor;
            ctx.font = '500 10px system-ui';
            ctx.fillText('Total Orders', x, y + 16);
            ctx.restore();
        }
    };

    if (!Chart.getChart(statusCanvas)) new Chart(statusCanvas, {
        type: 'doughnut',
        data: {
            labels: Object.values(statusLabels),
            datasets: [{
                data: values,
                backgroundColor: initialStatusColors,
                borderColor: 'transparent',
                borderWidth: 0,
                hoverOffset: 5
            }]
        },
        plugins: [centerText],
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '68%',
            plugins: {
                legend: { position: 'bottom', labels: { color: textColor, boxWidth: 9, boxHeight: 9, usePointStyle: true, pointStyle: 'circle', padding: 13, font: {size: 10} } },
                tooltip: { callbacks: { label: context => ' ' + context.label + ': ' + context.raw } }
            }
        }
    });

    document.addEventListener('ais:theme-changed', function () {
        const styles = getComputedStyle(document.documentElement);
        const updatedText = styles.getPropertyValue('--text-muted').trim() || '#747c87';
        const updatedGrid = styles.getPropertyValue('--glass-border').trim() || '#22272e';
        const sales = Chart.getChart(salesCanvas);
        const statuses = Chart.getChart(statusCanvas);
        [sales].filter(Boolean).forEach(chart => {
            chart.options.scales.x.ticks.color = updatedText;
            chart.options.scales.y.ticks.color = updatedText;
            chart.options.scales.y.grid.color = updatedGrid;
            chart.update('none');
        });
        if (statuses) {
            statuses.data.datasets[0].backgroundColor = statusPalette();
            statuses.options.plugins.legend.labels.color = updatedText;
            statuses.update('none');
        }
    });
    document.addEventListener('ais:accent-changed', function () {
        const accent = accentColors();
        const sales = Chart.getChart(salesCanvas);
        if (sales) {
            sales.data.datasets[0].borderColor = accent.line;
            sales.data.datasets[0].backgroundColor = accent.soft;
            sales.data.datasets[0].pointBackgroundColor = accent.point;
            sales.update('none');
        }
        const statuses = Chart.getChart(statusCanvas);
        if (statuses) {
            statuses.data.datasets[0].backgroundColor = statusPalette();
            statuses.update('none');
        }
    });
});
</script>
@endpush
