@extends('layouts.app')

@push('styles')
<style>
    .product-detail{display:grid;grid-template-columns:minmax(0,1fr) minmax(340px,.9fr);gap:26px;padding:22px}
    .product-detail-image{min-height:430px;overflow:hidden;border:1px solid var(--glass-border);border-radius:16px;background:rgba(255,255,255,.025)}
    .product-detail-image .product-image{width:100%;height:100%;min-height:430px;object-fit:contain}
    .product-detail-copy{display:flex;flex-direction:column;justify-content:center;min-width:0}
    .product-detail-price{font-size:30px;font-weight:800;letter-spacing:-.04em}
    .product-detail-description{color:var(--text-muted);line-height:1.75;white-space:pre-line}
    .product-detail-actions{display:flex;gap:9px;align-items:center;margin-top:20px}
    .product-detail-actions input{max-width:100px}
    .product-info{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
    .product-info-item{padding:14px;border:1px solid var(--glass-border);border-radius:12px;background:var(--surface-hover)}
    .product-info-item small{display:block;margin-bottom:5px;color:var(--text-muted);font-size:10px;text-transform:uppercase;letter-spacing:.08em}
    @media(max-width:767.98px){.product-detail{grid-template-columns:1fr;gap:18px;padding:14px}.product-detail-image,.product-detail-image .product-image{min-height:280px;height:280px}.product-detail-price{font-size:25px}}
</style>
@endpush

@section('content')
<div class="reveal">
    <div class="page-header"><div><a href="{{ route('agent.catalogue') }}" class="btn btn-sm btn-outline-light mb-3"><i class="bi bi-arrow-left me-1"></i>Back to catalogue</a><div class="muted small">Product details</div></div><a class="btn btn-outline-light" href="{{ route('agent.cart') }}"><i class="bi bi-cart3 me-1"></i>View Cart</a></div>
    <section class="glass product-detail mb-3" aria-labelledby="product-name">
        <div class="product-detail-image"><x-product-image :image-path="$product->image_path" :alt="$product->name" /></div>
        <div class="product-detail-copy">
            @if($product->category)<span class="badge-soft rounded-pill px-3 py-2 align-self-start mb-3">{{ $product->category }}</span>@endif
            <h2 class="page-title mb-2" id="product-name">{{ $product->name }}</h2>
            <div class="product-detail-price mb-2">RM {{ number_format($product->price, 2) }}</div>
            <div class="{{ $product->stock > 5 ? 'text-success' : ($product->stock > 0 ? 'text-warning' : 'text-danger') }} small mb-3"><i class="bi bi-box-seam me-1"></i>{{ $product->stock > 0 ? $product->stock.' in stock' : 'Out of stock' }}</div>
            @if($product->description)<p class="product-detail-description">{{ $product->description }}</p>@endif
            @if($product->stock > 0)
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <form method="POST" action="{{ route('agent.cart.store') }}" class="product-detail-actions mt-0">@csrf<input type="hidden" name="product_id" value="{{ $product->id }}"><label class="visually-hidden" for="productQuantity">Quantity</label><input class="form-control" id="productQuantity" type="number" name="quantity" min="1" max="{{ $product->stock }}" value="1" required><button class="btn btn-primary" type="submit"><i class="bi bi-cart-plus me-1"></i>Add to Cart</button></form>
                </div>
            @else
                <button class="btn btn-outline-light" type="button" disabled><i class="bi bi-box-seam me-1"></i>Out of Stock</button>
            @endif
            <form method="POST" action="{{ route('agent.favourites.update', $product->id) }}" class="mt-2">@csrf<input type="hidden" name="favourite" value="{{ $isFavourite ? 0 : 1 }}"><button class="btn btn-outline-light" type="submit" aria-label="{{ $isFavourite ? 'Remove from favourites' : 'Add to favourites' }}"><i class="bi bi-heart{{ $isFavourite ? '-fill text-danger' : '' }} me-1"></i>{{ $isFavourite ? 'Favourited' : 'Favourite' }}</button></form>
        </div>
    </section>
    <section class="glass page-card" aria-labelledby="product-information-title">
        <h3 class="section-title mb-3" id="product-information-title">Product Information</h3>
        <div class="product-info">
            @if($product->sku)<div class="product-info-item"><small>SKU</small><strong>{{ $product->sku }}</strong></div>@endif
            @if($product->category)<div class="product-info-item"><small>Category</small><strong>{{ $product->category }}</strong></div>@endif
            <div class="product-info-item"><small>Availability</small><strong>{{ $product->stock > 0 ? 'In stock' : 'Out of stock' }}</strong></div>
        </div>
        @if(!$product->description)<p class="muted mb-0">No additional product description is available.</p>@endif
    </section>
</div>
@endsection
