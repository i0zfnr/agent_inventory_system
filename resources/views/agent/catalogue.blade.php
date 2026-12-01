@extends('layouts.app')

@push('styles')
<style>
    .agent-catalogue-eyebrow {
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
    .agent-catalogue-eyebrow::before { content:""; width:24px; height:2px; border-radius:999px; background: var(--ais-surface-secondary); box-shadow:0 0 14px rgba(93,156,255,.35); }
    .agent-catalogue-actions { display:flex; align-items:center; gap:9px; flex-shrink:0; }
    .agent-workspace-page .btn.agent-catalogue-favourites-action { color:var(--ais-text-secondary)!important; background: var(--ais-surface-secondary); border-color:var(--workspace-border)!important; box-shadow:inset 0 1px 0 var(--workspace-highlight),var(--workspace-shadow)!important; -webkit- transition:transform 180ms var(--ais-motion-ease),color 180ms var(--ais-motion-ease),background-color 180ms var(--ais-motion-ease),border-color 180ms var(--ais-motion-ease),box-shadow 180ms var(--ais-motion-ease)!important; }
    .agent-workspace-page .btn-outline-light.agent-catalogue-favourites-action:hover,
    .agent-workspace-page .btn-outline-light.agent-catalogue-favourites-action:focus-visible { color:var(--ais-accent-strong)!important; background:var(--ais-accent-soft)!important; border-color:var(--ais-accent-border)!important; box-shadow:0 0 0 3px var(--ais-accent-ring)!important; transform:translateY(-1px)!important; }
    .shop-filter { padding: 15px; }
    .shop-card { display:flex; flex-direction:column; height:100%; overflow:hidden; border-radius:20px; transition:transform .3s cubic-bezier(.2,.8,.2,1), border-color .3s ease, box-shadow .3s ease; }
    .shop-card::after { display: none; }
    .shop-card:hover { transform:translateY(-6px); border-color:rgba(113,159,255,.22); box-shadow:0 28px 68px rgba(0,0,0,.34),0 0 32px rgba(83,128,255,.045); }
    .shop-card:hover::after { transform:translateX(130%); }
    .shop-poster { position:relative; height:238px; overflow:hidden; background: var(--ais-surface-secondary); border-bottom:1px solid rgba(255,255,255,.065); }
    .shop-poster .product-image { width:100%; height:100%; display:block; object-fit:cover; object-position:center top; transition:transform .38s ease; }
    .shop-card:hover .shop-poster .product-image { transform:scale(1.025); }
    .product-image-placeholder { display:flex!important; flex-direction:column; align-items:center; justify-content:center; gap:.6rem; color:var(--text-muted); background: var(--ais-surface-secondary); }
    .product-image-placeholder i { font-size:2.2rem; }
    .shop-overlay { position:absolute; top:13px; left:13px; right:13px; z-index:2; display:flex; justify-content:space-between; align-items:flex-start; gap:8px; }
    .shop-tag { display:inline-flex; align-items:center; min-height:27px; padding:5px 9px; border-radius:999px; color:#dbe9ff; background:rgba(7,18,32,.76); border:1px solid rgba(124,167,235,.18); font-size:9px; font-weight:850; letter-spacing:.10em; text-transform:uppercase; box-shadow: none; }
    .shop-overlay .status-pill { box-shadow: none; text-transform:capitalize; }
    .favourite-button { width:34px; height:34px; display:grid; place-items:center; padding:0; border-radius:11px; }
    .shop-body { display:flex; flex:1 1 auto; flex-direction:column; padding:15px; }
    .shop-title { min-height:40px; margin:0; font-size:16px; font-weight:780; line-height:1.25; }
    .shop-sku { margin-top:5px; color:var(--text-muted); font-size:10px; font-weight:700; letter-spacing:.08em; text-transform:uppercase; }
    .shop-title a { color:var(--text-main); text-decoration:none; }
    .shop-title a:hover { color:var(--accent); }
    .shop-facts { display:flex; align-items:end; justify-content:space-between; gap:12px; margin-bottom:14px; }
    .shop-price { font-size:20px; font-weight:790; letter-spacing:-.035em; }
    .shop-stock { font-size:10px; color:var(--text-muted); }
    .shop-stock.low { color:#f3c66b; }
    .shop-buy { display:flex; gap:8px; margin-top:auto; padding-top:14px; border-top:1px solid rgba(255,255,255,.065); }
    .shop-buy .form-control { max-width:82px; }
    .light .shop-tag { color:#273b57; background:rgba(255,255,255,.82); }
    @media(max-width:1400px){.shop-poster{height:220px}}
    @media(max-width:767.98px){.shop-poster{height:225px}}
</style>
@endpush

@section('content')
<div class="reveal">
    <div class="page-header">
        <div>
            <div class="agent-catalogue-eyebrow">Product Range</div>
            <h2 class="page-title">{{ request()->boolean('favourites') ? 'My Favourites' : 'Browse Products' }}</h2>
            <p class="page-subtitle">Browse the Imperia-style product catalogue with live price and stock availability from AIS.</p>
        </div>
        <div class="agent-catalogue-actions">
            @unless(request()->boolean('favourites'))
                <a class="btn btn-outline-light agent-catalogue-favourites-action" href="{{ route('agent.catalogue', ['favourites' => 1]) }}"><i class="bi bi-heart me-1" aria-hidden="true"></i> Favourites</a>
            @endunless
            <a class="btn btn-primary" href="{{ route('agent.cart') }}"><i class="bi bi-cart3 me-1" aria-hidden="true"></i> View Cart</a>
        </div>
    </div>

    <div class="glass shop-filter mb-4">
        <form method="GET" class="row g-2">
            @if(request()->boolean('favourites'))<input type="hidden" name="favourites" value="1">@endif
            <div class="col-md-9">
                <div class="input-group">
                    <span class="input-group-text border-end-0" style="background:var(--input-bg);border-color:var(--input-border);color:var(--text-muted)"><i class="bi bi-search"></i></span>
                    <input class="form-control border-start-0" name="search" value="{{ request('search') }}" placeholder="Search products" aria-label="Search products">
                </div>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-primary flex-grow-1">Search</button>
                @if(request('search'))<a class="btn btn-outline-light" href="{{ route('agent.catalogue', request()->boolean('favourites') ? ['favourites'=>1] : []) }}" title="Clear search"><i class="bi bi-x-lg"></i></a>@endif
            </div>
        </form>
    </div>

    <div class="row g-3">
        @forelse($products as $product)
            <div class="col-sm-6 col-xl-4 col-xxl-3">
                <x-product-details-trigger :product="$product" :is-favourite="in_array($product->id, $favourites)" as-card class="workspace-surface shop-card">
                    <div class="shop-poster">
                        <x-product-image :image-path="$product->image_path" :alt="$product->name" />
                        <div class="shop-overlay">
                            <div class="d-flex align-items-start gap-2">
                                <span class="shop-tag">{{ $product->category ?: 'Product' }}</span>
                                <span class="status-pill status-{{ $product->status }}">{{ $product->status }}</span>
                            </div>
                            <form method="POST" action="{{ route('agent.favourites.update', $product->id) }}">
                                @csrf
                                <input type="hidden" name="favourite" value="{{ in_array($product->id, $favourites) ? 0 : 1 }}">
                                <button class="btn btn-outline-light favourite-button" type="submit" title="{{ in_array($product->id, $favourites) ? 'Remove favourite' : 'Add favourite' }}" aria-label="{{ in_array($product->id, $favourites) ? 'Remove from favourites' : 'Add to favourites' }}">
                                    <i class="bi bi-heart{{ in_array($product->id, $favourites) ? '-fill' : '' }}"></i>
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="shop-body">
                        <h3 class="shop-title">{{ $product->name }}</h3>
                        <div class="shop-sku">{{ $product->sku }}</div>

                        <div class="shop-facts">
                            <div>
                                <div class="muted small">Price</div>
                                <div class="shop-price">RM {{ number_format($product->price, 2) }}</div>
                            </div>
                            <div class="shop-stock {{ $product->stock <= 5 ? 'low' : '' }}"><i class="bi bi-box-seam me-1"></i>{{ $product->stock }} in stock</div>
                        </div>

                        @if($product->stock > 0)
                            <form method="POST" action="{{ route('agent.cart.store') }}" class="shop-buy">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $product->id }}">
                                <input class="form-control" type="number" name="quantity" min="1" max="{{ $product->stock }}" value="1" aria-label="Quantity for {{ $product->name }}" required>
                                <button class="btn btn-primary flex-grow-1"><i class="bi bi-cart-plus me-1"></i> Add to Cart</button>
                            </form>
                        @else
                            <div class="shop-buy"><button class="btn btn-outline-light w-100" disabled><i class="bi bi-box-seam me-1"></i> Out of Stock</button></div>
                        @endif
                    </div>
                </x-product-details-trigger>
            </div>
        @empty
            <div class="col-12"><div class="glass empty-state"><i class="bi bi-boxes"></i><strong>No products found</strong><div class="small mt-1">Try another search or return to the full catalogue.</div></div></div>
        @endforelse
    </div>

    @if($products->hasPages())<div class="mt-4">{{ $products->links() }}</div>@endif
</div>

<x-product-details-modal
    role="agent"
    :cart-url="route('agent.cart.store')"
    :favourite-url-template="route('agent.favourites.update', ['id' => '__PRODUCT_ID__'])"
/>
@endsection
