@extends('layouts.app')

@section('content')
<div class="reveal">
    <div class="page-header">
        <div>
            <h2 class="page-title">Inventory</h2>
            <p class="page-subtitle">Monitor stock levels and update quantities without changing product details.</p>
        </div>
        <a class="btn btn-primary" href="{{ route('products.index') }}"><i class="bi bi-boxes me-1"></i> Products</a>
    </div>

    <div class="dashboard-metrics-strip metrics-4 mb-4" aria-label="Inventory metrics">
        @foreach([
            ['Total Units', number_format($summary['units']), 'bi-box-seam', 'blue'],
            ['Low Stock', $summary['low_stock'], 'bi-exclamation-triangle', 'amber'],
            ['Out of Stock', $summary['out_of_stock'], 'bi-x-circle', 'red'],
            ['Inventory Value', 'RM '.number_format($summary['value'], 2), 'bi-cash-stack', 'green'],
        ] as $item)
            <div class="dashboard-metric">
                <div class="dashboard-metric-label"><i class="bi {{ $item[2] }}" aria-hidden="true"></i> {{ $item[0] }}</div>
                <div class="dashboard-metric-value">{{ $item[1] }}</div>
            </div>
        @endforeach
    </div>

    <div class="glass page-card">
        <form class="row g-2 mb-3" method="GET">
            <div class="col-lg-7"><input class="form-control" name="search" value="{{ request('search') }}" placeholder="Search product, SKU or category"></div>
            <div class="col-lg-3">
                <select class="form-select" name="stock">
                    <option value="">All stock levels</option>
                    <option value="low" @selected(request('stock') === 'low')>Low stock (≤ 5)</option>
                    <option value="out" @selected(request('stock') === 'out')>Out of stock</option>
                </select>
            </div>
            <div class="col-lg-2 d-flex gap-2"><button class="btn btn-primary flex-grow-1" type="submit"><i class="bi bi-search"></i></button>@if(request()->hasAny(['search','stock']))<a class="btn btn-outline-light" href="{{ route('inventory') }}"><i class="bi bi-x-lg"></i></a>@endif</div>
        </form>

        <div class="table-responsive">
            <table class="table align-middle inventory-table">
                <thead><tr><th>Product</th><th>SKU</th><th>Category</th><th>Current Stock</th><th>Status</th><th style="min-width:360px">Quick Stock Update</th></tr></thead>
                <tbody>
                @forelse($products as $product)
                    <tr>
                        <td><div class="fw-semibold"><x-product-details-trigger :product="$product" class="ais-product-name-trigger" aria-label="View details for {{ $product->name }}">{{ $product->name }}</x-product-details-trigger></div><div class="muted small">RM {{ number_format($product->price,2) }}</div></td>
                        <td><span class="badge-soft rounded-pill px-2 py-1">{{ $product->sku }}</span></td>
                        <td>{{ $product->category ?: 'Uncategorised' }}</td>
                        <td><span class="fw-bold {{ $product->stock <= 5 ? 'text-warning' : '' }}">{{ number_format($product->stock) }}</span></td>
                        <td><span class="status-pill status-{{ $product->status }}">{{ $product->status }}</span></td>
                        <td>
                            <form class="inventory-stock-update d-flex gap-2" method="POST" action="{{ route('inventory.stock', $product->id) }}">
                                @csrf @method('PATCH')
                                <input class="form-control" type="number" min="0" max="100000000" name="stock" value="{{ $product->stock }}" aria-label="New stock for {{ $product->name }}" style="max-width:105px" required>
                                <input class="form-control inventory-stock-reason" name="reason" maxlength="180" placeholder="Optional reason">
                                <button class="btn btn-outline-primary" type="submit">Save</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty-state"><i class="bi bi-box-seam"></i>No inventory items found.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($products->hasPages())<div class="mt-3">{{ $products->links() }}</div>@endif
    </div>
</div>

<x-product-details-modal
    :role="auth()->user()->role"
    :update-url-template="route('products.update', ['product' => '__PRODUCT_ID__'])"
    :inventory-url="route('inventory')"
/>
@endsection
