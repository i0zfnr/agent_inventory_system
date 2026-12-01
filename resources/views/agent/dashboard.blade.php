@extends('layouts.app')

@section('workspace-header')
    <div class="workspace-eyebrow">Agent Workspace</div>
    <h1 class="workspace-greeting">Good to see you, {{ auth()->user()->name }}.</h1>
    <p class="workspace-subtitle">Browse products, manage orders and track your progress.</p>
@endsection

@section('content')
@php
    $currentLevel = $categoryProgress['current']->name ?? 'Regular Agent';
    $nextLevel = $categoryProgress['next'] ?? $categoryProgress['manual_next'];
    // Display-only average of attainment; promotion still uses the existing service rules.
    $progressModules = collect($categoryProgress['requirements'])->map(function ($requirement) {
        $boolean = !empty($requirement['boolean']);
        $achieved = $boolean ? $requirement['value'] === $requirement['target']
            : ($requirement['lower'] ? $requirement['value'] <= $requirement['target'] : $requirement['value'] >= $requirement['target']);
        $percent = $boolean ? ($achieved ? 100 : 0)
            : ($requirement['lower'] ? ($achieved ? 100 : max(0, $requirement['target'] / max(.01, $requirement['value']) * 100))
                : min(100, max(0, $requirement['value'] / max(.01, $requirement['target']) * 100)));
        $icons = ['Completed orders' => 'bi-bag-check', 'Purchase amount' => 'bi-wallet2', 'Account age' => 'bi-calendar2-check', 'Cancellation rate' => 'bi-arrow-counterclockwise', 'PayLater standing' => 'bi-shield-check'];
        $money = $requirement['label'] === 'Purchase amount';
        $age = $requirement['label'] === 'Account age';
        $rate = $requirement['label'] === 'Cancellation rate';
        return $requirement + [
            'percent' => round($percent, 1), 'achieved' => $achieved,
            'tone' => $achieved ? 'success' : (($boolean || $requirement['lower']) ? 'warning' : 'accent'),
            'icon' => $icons[$requirement['label']] ?? 'bi-bar-chart',
            'display' => $boolean ? $requirement['value'] : ($money ? 'RM '.number_format($requirement['value'], 2) : number_format($requirement['value'], $rate ? 1 : 0).($rate ? '%' : ($age ? ' days' : ''))),
            'goal' => $boolean ? 'Target: '.$requirement['target'] : ($rate ? 'Max ' : 'Target ').($money ? 'RM '.number_format($requirement['target'], 2) : number_format($requirement['target'], $rate ? 1 : 0).($rate ? '%' : ($age ? ' days' : ''))),
        ];
    });
    $overallProgress = $progressModules->isNotEmpty() ? (int) round($progressModules->avg('percent')) : null;
@endphp
<div class="agent-workspace">
    <x-workspace-hero
        eyebrow="Agent Inventory System"
        description="Everything you need for your next move."
        heading-id="workspace-hero-title"
        :primary-href="route('agent.catalogue')"
        primary-label="Browse Products"
        primary-icon="bi-shop"
        :secondary-href="route('agent.orders')"
        secondary-label="View Orders"
    >Your orders. Your progress.<br><span>Your workspace.</span></x-workspace-hero>

    <nav class="workspace-actions workspace-enter" aria-label="Quick Actions">
        @foreach([
            ['Browse Products', 'bi-shop', route('agent.catalogue')],
            ['My Cart', 'bi-cart3', route('agent.cart')],
            ['My Orders', 'bi-bag', route('agent.orders')],
            ['Favourites', 'bi-heart', route('agent.catalogue', ['favourites' => 1])],
            ['Receipts', 'bi-receipt', route('receipts')],
        ] as [$label, $icon, $url])
            <a class="workspace-action" href="{{ $url }}"><i class="bi {{ $icon }}" aria-hidden="true"></i><span>{{ $label }}</span><i class="bi bi-arrow-up-right workspace-action-arrow" aria-hidden="true"></i></a>
        @endforeach
    </nav>

    @php
        $maxSpend = max(1, (float) $dailySpend->max('total'));
        $agentStatusLabels = ['pending' => 'Pending', 'processing' => 'Processing', 'shipped' => 'Shipped', 'out_for_delivery' => 'Out for delivery', 'completed' => 'Completed', 'cancelled' => 'Cancelled'];
        $agentStatusTotal = max(1, (int) $statusCounts->sum());
        $spendTotal = (float) $dailySpend->sum('total');
    @endphp
    <div class="dashboard-split workspace-enter">
        <section class="dashboard-panel" aria-labelledby="agent-spend-heading">
            <div class="dashboard-panel-head">
                <div><h2 id="agent-spend-heading">Order value</h2><p>Order value placed per day, last 14 days. Cancelled orders excluded.</p></div>
                <span class="dashboard-panel-meta">RM {{ number_format($spendTotal, 2) }}</span>
            </div>
            @if($spendTotal <= 0)
                <p class="dashboard-list-empty"><i class="bi bi-bar-chart" aria-hidden="true"></i>No order value placed in the last 14 days.</p>
            @else
            <div class="trend-bars" role="img" aria-label="Order value for the last 14 days">
                @foreach($dailySpend as $day)
                    <div class="trend-bar" title="{{ $day->label }}: RM {{ number_format($day->total, 2) }}">
                        <span class="trend-bar-track"><span class="trend-bar-fill" style="--bar:{{ round($day->total / $maxSpend * 100, 1) }}%"></span></span>
                        <span class="trend-bar-label">{{ $day->label }}</span>
                    </div>
                @endforeach
            </div>
            @endif
        </section>

        <section class="dashboard-panel" aria-labelledby="agent-status-heading">
            <div class="dashboard-panel-head">
                <div><h3 id="agent-status-heading">Order status</h3><p>Distribution across your orders.</p></div>
                <span class="dashboard-panel-meta">{{ $stats['orders'] }} orders</span>
            </div>
            <ul class="status-bars">
                @foreach($agentStatusLabels as $key => $label)
                    @php $count = (int) ($statusCounts[$key] ?? 0); @endphp
                    <li>
                        <span class="status-bars-label">{{ $label }}</span>
                        <span class="status-bars-track"><span class="status-bars-fill" style="--bar:{{ round($count / $agentStatusTotal * 100, 1) }}%"></span></span>
                        <span class="status-bars-count">{{ $count }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>

    <div class="workspace-grid workspace-enter">
        <div class="workspace-main">
            <section class="workspace-surface agent-progress-panel" aria-labelledby="workspace-progress-title">
                <header class="agent-progress-header">
                    <div class="workspace-panel-heading"><h2 id="workspace-progress-title"><i class="bi bi-sliders2" aria-hidden="true"></i>Agent Progress</h2><span class="workspace-caption">Level requirements</span></div>
                    <div class="workspace-level-summary">
                        <div><small>Current Level</small><strong class="workspace-level-badge"><i class="bi bi-layers" aria-hidden="true"></i>{{ $currentLevel }}</strong></div>
                        <div><small>Next Level</small><strong>{{ $nextLevel?->name ?? 'Highest level' }}</strong></div>
                        <div class="workspace-overall"><small>Overall Progress</small><strong>{{ $overallProgress !== null ? $overallProgress.'%' : 'N/A' }}</strong>@if($overallProgress !== null)<span>Average target attainment</span>@endif</div>
                    </div>
                </header>
                @if($categoryProgress['next'])
                    @if($categoryProgress['qualified'])<p class="workspace-qualified"><i class="bi bi-check2-circle" aria-hidden="true"></i>You meet the requirements for {{ $nextLevel->name }}.</p>@endif
                    <div class="agent-progress-metrics">
                        @forelse($progressModules as $module)
                            <div class="agent-progress-requirement tone-{{ $module['tone'] }}" style="--metric-delay:{{ 280 + $loop->index * 60 }}ms">
                                <div class="workspace-module-label"><i class="bi {{ $module['icon'] }}" aria-hidden="true"></i><span>{{ $module['label'] }}</span>@if($module['achieved'])<i class="bi bi-check2 workspace-module-check" aria-label="Requirement achieved"></i>@endif</div>
                                <div class="agent-progress-metric-value"><strong>{{ $module['display'] }}</strong><small>{{ $module['goal'] }}</small></div>
                                @if(!empty($module['boolean']))
                                    <div class="agent-progress-standing"><i class="bi {{ $module['achieved'] ? 'bi-check2-circle' : 'bi-exclamation-triangle' }}" aria-hidden="true"></i><span>{{ $module['achieved'] ? 'Requirement met' : 'Review standing' }}</span></div>
                                @else
                                    <div class="workspace-meter" role="progressbar" aria-label="{{ $module['label'] }} target attainment" aria-valuenow="{{ $module['percent'] }}" aria-valuemin="0" aria-valuemax="100"><span style="--attainment:{{ $module['percent'] }}%"></span></div>
                                @endif
                            </div>
                        @empty
                            <p class="workspace-empty">Automatic promotion has no requirements configured yet.</p>
                        @endforelse
                    </div>
                @elseif($categoryProgress['manual_next'])
                    <p class="workspace-empty">This higher category is assigned manually by an Admin.</p>
                @else
                    <p class="workspace-empty"><i class="bi bi-check2-circle" aria-hidden="true"></i>You are at the highest available Agent level.</p>
                @endif
            </section>

            <section class="workspace-surface recent-orders-panel" aria-labelledby="workspace-orders-title">
                <div class="workspace-panel-heading"><div><h2 id="workspace-orders-title"><i class="bi bi-clock-history" aria-hidden="true"></i>Recent Orders</h2><p class="workspace-orders-subtitle">Your latest order activity.</p></div><a class="workspace-text-link" href="{{ route('agent.orders') }}">View all <i class="bi bi-arrow-right" aria-hidden="true"></i></a></div>
                <ul class="workspace-order-list">
                    @forelse($recentOrders as $order)
                        @php
                            $orderTone = $order->status === 'completed' ? 'success' : ($order->status === 'cancelled' ? 'danger' : 'accent');
                            $orderIcon = $order->status === 'cancelled' ? 'bi-x-circle' : ($order->status === 'completed' ? 'bi-check2-circle' : 'bi-bag');
                        @endphp
                        <li class="workspace-order-row tone-{{ $orderTone }}">
                            <span class="workspace-order-icon"><i class="bi {{ $orderIcon }}" aria-hidden="true"></i></span>
                            <div class="workspace-order-id"><strong>#{{ $order->id }}</strong><small>{{ ucfirst($order->payment_status) }}</small></div>
                            <strong class="workspace-order-amount">RM {{ number_format($order->total_amount, 2) }}</strong>
                            <span class="workspace-order-status">{{ ucfirst(str_replace('_', ' ', $order->status)) }}</span>
                            <time datetime="{{ \Carbon\Carbon::parse($order->created_at)->toIso8601String() }}" title="{{ \Carbon\Carbon::parse($order->created_at)->format('d M Y') }}">{{ \Carbon\Carbon::parse($order->created_at)->format('d M') }}</time>
                        </li>
                    @empty
                        <li class="workspace-empty"><i class="bi bi-bag" aria-hidden="true"></i>No orders yet. Start from the product catalogue.</li>
                    @endforelse
                </ul>
            </section>
        </div>

        <aside class="workspace-rail" aria-label="Account and support">
            <section class="workspace-surface workspace-account" aria-labelledby="workspace-account-title">
                <div class="workspace-panel-heading"><h2 id="workspace-account-title"><i class="bi bi-bar-chart" aria-hidden="true"></i>Account Overview</h2></div>
                <div class="workspace-account-stats">
                    @foreach([['My Orders', $stats['orders'], 'bi-bag'], ['Paid Orders', $stats['paid'], 'bi-check2-circle'], ['Order Value', 'RM '.number_format($stats['total'], 2), 'bi-wallet2'], ['Outstanding', 'RM '.number_format($stats['unpaid'], 2), 'bi-exclamation-circle']] as [$label, $value, $icon])
                        <div class="workspace-account-stat {{ $label === 'Outstanding' && $stats['unpaid'] > 0 ? 'tone-warning' : '' }}"><small><i class="bi {{ $icon }}" aria-hidden="true"></i>{{ $label }}</small><strong>{{ $value }}</strong></div>
                    @endforeach
                </div>
                <a class="workspace-text-link" href="{{ route('agent.orders') }}">Manage orders <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
            </section>
            <section class="workspace-surface workspace-consultant" aria-labelledby="workspace-consultant-title">
                <div class="workspace-panel-heading"><h2 id="workspace-consultant-title"><i class="bi bi-headset" aria-hidden="true"></i>My Consultant</h2></div>
                @if($consultant && $consultant->id)
                    <div class="workspace-contact"><span class="workspace-contact-avatar" aria-hidden="true">{{ strtoupper(substr($consultant->name, 0, 1)) }}</span><div><strong>{{ $consultant->name }}</strong>@if($consultant->specialty)<small>{{ $consultant->specialty }}</small>@endif</div></div>
                    @php $whatsapp = preg_replace('/\D+/', '', $consultant->whatsapp ?: $consultant->phone); @endphp
                    <div class="workspace-contact-actions">
                        @if($whatsapp)<a class="btn btn-primary btn-sm" target="_blank" rel="noopener" href="https://wa.me/{{ $whatsapp }}"><i class="bi bi-whatsapp" aria-hidden="true"></i>WhatsApp</a>@endif
                        @if($consultant->email)<a class="workspace-text-link" href="mailto:{{ $consultant->email }}"><i class="bi bi-envelope" aria-hidden="true"></i>Email</a>@endif
                    </div>
                @else
                    <div class="workspace-contact"><span class="workspace-contact-avatar" aria-hidden="true"><i class="bi bi-person-plus"></i></span><div><strong>Not assigned yet</strong><small>Contact an administrator for a support assignment.</small></div></div>
                @endif
            </section>
        </aside>
    </div>
</div>
@endsection
