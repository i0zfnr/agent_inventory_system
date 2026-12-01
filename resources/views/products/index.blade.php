@extends('layouts.app')

@push('styles')
<style>
    .catalogue-shell { position: relative; }
    .catalogue-eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 9px;
        color: var(--ais-text-muted);
        font-size: 10px;
        font-weight: 850;
        letter-spacing: .15em;
        text-transform: uppercase;
        margin-bottom: 8px;
    }
    .catalogue-eyebrow::before {
        content: "";
        width: 24px;
        height: 2px;
        border-radius: 999px;
        background: var(--ais-surface-secondary);
        box-shadow: none;
    }

    .catalogue-filter {
        padding: 15px;
        background: var(--ais-surface-secondary);
    }

    .product-grid { --bs-gutter-y: 1.15rem; }
    .inventory-product-card {
        display: flex;
        flex-direction: column;
        height: 100%;
        overflow: hidden;
        border-radius: 22px;
        transform: translateZ(0);
        transition: transform .30s cubic-bezier(.2,.8,.2,1), border-color .30s ease, box-shadow .30s ease;
    }
    .inventory-product-card::after { display: none; }
    .inventory-product-card:hover {
        transform: translateY(-6px);
        border-color: var(--ais-border-strong);
        box-shadow: none;
    }
    .inventory-product-card:hover::after { transform: translateX(130%); }

    .product-poster-wrap {
        position: relative;
        height: 345px;
        overflow: hidden;
        background: var(--ais-surface-secondary);
        border-bottom: 1px solid var(--ais-border);
    }
    .product-poster-wrap .product-image,
    .product-poster-wrap .product-card-image {
        width: 100%;
        height: 100%;
        display: block;
        object-fit: cover;
        object-position: center top;
        transition: transform .38s ease, filter .38s ease;
    }
    .inventory-product-card:hover .product-poster-wrap .product-image,
    .inventory-product-card:hover .product-poster-wrap .product-card-image { transform: scale(1.025); }

    .product-image-placeholder {
        display: flex !important;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: .6rem;
        color: var(--text-muted);
        background: var(--ais-surface-secondary);
    }
    .product-image-placeholder i { font-size: 2.2rem; }

    .product-card-overlay {
        position: absolute;
        top: 13px;
        left: 13px;
        right: 13px;
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 8px;
        z-index: 2;
    }
    .product-category-tag {
        display: inline-flex;
        align-items: center;
        min-height: 27px;
        padding: 5px 9px;
        border-radius: 999px;
        color: var(--ais-text-secondary);
        background: var(--ais-surface);
        border: 1px solid var(--ais-border);
        font-size: 9px;
        font-weight: 850;
        letter-spacing: .10em;
        text-transform: uppercase;
        box-shadow: none;
    }
    .product-card-overlay .status-pill { box-shadow: none; }

    .inventory-product-body { display: flex; flex: 1 1 auto; flex-direction: column; padding: 17px 17px 16px; }
    .product-title { margin: 0; font-size: 17px; font-weight: 780; line-height: 1.2; }
    .product-sku { margin-top: 5px; color: var(--ais-text-muted); font-size: 10px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; }
    .product-facts {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px;
        margin-bottom: 14px;
    }
    .product-fact {
        padding: 10px 11px;
        border-radius: 12px;
        background: var(--ais-surface-secondary);
        border: 1px solid var(--ais-border);
    }
    .product-fact .label { display: block; color: var(--ais-text-muted); font-size: 9px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; }
    .product-fact .value { display: block; margin-top: 4px; font-size: 13px; font-weight: 730; }
    .product-fact.low .value { color: #f3c66b; }

    .product-actions {
        display: flex;
        gap: 8px;
        margin-top: auto;
        padding-top: 14px;
        border-top: 1px solid rgba(255,255,255,.065);
    }

    .light .product-category-tag { color: #273b57; background: rgba(255,255,255,.82); }
    .light .product-fact { background: rgba(76,101,138,.045); border-color: rgba(76,101,138,.09); }

    @media (max-width: 1400px) { .product-poster-wrap { height: 315px; } }
    @media (max-width: 767.98px) { .product-poster-wrap { height: 360px; } }
    @media (max-width: 575.98px) { .product-poster-wrap { height: 335px; } }
</style>
@endpush

@section('content')
<div class="catalogue-shell reveal">
    <div class="page-header">
        <div>
            <div class="catalogue-eyebrow">Product Range</div>
            <h2 class="page-title">Products</h2>
            <p class="page-subtitle">Company catalogue presentation combined with live inventory, pricing, stock and management controls.</p>
        </div>
        <a class="btn btn-primary" href="{{ route('products.create') }}"><i class="bi bi-plus-lg me-1"></i> Add Product</a>
    </div>

    <div class="dashboard-metrics-strip metrics-4 mb-4" aria-label="Product metrics">
        <div class="dashboard-metric">
            <div class="dashboard-metric-label"><i class="bi bi-boxes" aria-hidden="true"></i> Total Products</div>
            <div class="dashboard-metric-value">{{ number_format($summary['total']) }}</div>
        </div>
        <div class="dashboard-metric">
            <div class="dashboard-metric-label"><i class="bi bi-check2-circle" aria-hidden="true"></i> Active</div>
            <div class="dashboard-metric-value">{{ number_format($summary['active']) }}</div>
        </div>
        <div class="dashboard-metric">
            <div class="dashboard-metric-label"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i> Low Stock</div>
            <div class="dashboard-metric-value">{{ number_format($summary['low_stock']) }}</div>
        </div>
        <div class="dashboard-metric">
            <div class="dashboard-metric-label"><i class="bi bi-cash-stack" aria-hidden="true"></i> Inventory Value</div>
            <div class="dashboard-metric-value">RM {{ number_format($summary['inventory_value'], 2) }}</div>
        </div>
    </div>

    <div class="glass catalogue-filter mb-4">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-lg-5">
                <div class="input-group">
                    <span class="input-group-text border-end-0" style="background:var(--input-bg);border-color:var(--input-border);color:var(--text-muted)"><i class="bi bi-search"></i></span>
                    <input class="form-control border-start-0" type="search" name="search" value="{{ request('search') }}" placeholder="Search product name, SKU or category" aria-label="Search products">
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <select class="form-select" name="category">
                    <option value="">All categories</option>
                    @foreach($categories as $category)
                        <option value="{{ $category }}" @selected(request('category') === $category)>{{ $category }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-6 col-lg-2">
                <select class="form-select" name="status">
                    <option value="">All statuses</option>
                    <option value="active" @selected(request('status') === 'active')>Active</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                </select>
            </div>
            <div class="col-lg-2 d-flex gap-2">
                <button class="btn btn-primary flex-grow-1" type="submit">Filter</button>
                @if(request()->hasAny(['search','status','category']))
                    <a class="btn btn-outline-light" href="{{ route('products.index') }}" title="Clear filters" aria-label="Clear product filters"><i class="bi bi-x-lg"></i></a>
                @endif
            </div>
        </form>
    </div>

    <div class="row g-3 product-grid">
        @forelse ($products as $product)
            <div class="col-sm-6 col-xl-4 col-xxl-3">
                <x-product-details-trigger :product="$product" as-card class="glass inventory-product-card">
                    <div class="product-poster-wrap">
                        <x-product-image :image-path="$product->image_path" :alt="$product->name" class="product-card-image" />
                        <div class="product-card-overlay">
                            <span class="product-category-tag">{{ $product->category ?: 'Uncategorised' }}</span>
                            <span class="status-pill status-{{ $product->status }}">{{ $product->status }}</span>
                        </div>
                    </div>

                    <div class="inventory-product-body">
                        <h3 class="product-title" title="{{ $product->name }}">{{ $product->name }}</h3>
                        <div class="product-sku">{{ $product->sku }}</div>

                        <div class="product-facts">
                            <div class="product-fact">
                                <span class="label">Price</span>
                                <span class="value">RM {{ number_format($product->price, 2) }}</span>
                            </div>
                            <div class="product-fact {{ $product->stock <= 5 ? 'low' : '' }}">
                                <span class="label">Stock</span>
                                <span class="value">{{ number_format($product->stock) }} units</span>
                            </div>
                        </div>

                        <div class="product-actions">
                            <form method="POST" action="{{ route('products.destroy', $product->id) }}" onsubmit="return confirm('Delete this product? Products with order history cannot be deleted.')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Delete {{ $product->name }}"><i class="bi bi-trash"></i></button>
                            </form>
                        </div>
                    </div>
                </x-product-details-trigger>
            </div>
        @empty
            <div class="col-12">
                <div class="glass empty-state">
                    <i class="bi bi-boxes"></i>
                    <strong>No products found</strong>
                    <div class="small mt-1">Add a product or change the current filters.</div>
                </div>
            </div>
        @endforelse
    </div>

    @if($products->hasPages())
        <div class="mt-4">{{ $products->links() }}</div>
    @endif
</div>

<x-product-details-modal
    :role="auth()->user()->role"
    :update-url-template="route('products.update', ['product' => '__PRODUCT_ID__'])"
    :inventory-url="route('inventory')"
/>
@endsection
