@extends('layouts.app')

@section('content')
    <style>
        .order-product-option { cursor: pointer; }
        .order-product-option input { position: absolute; opacity: 0; pointer-events: none; }
        .order-product-card { height: 100%; overflow: hidden; transition: border-color .2s ease, transform .2s ease; }
        .order-product-option input:checked + .order-product-card { border-color: var(--accent); box-shadow: 0 0 0 2px rgba(100,157,255,.28); transform: translateY(-3px); }
        .order-product-image { display: block; width: 100%; aspect-ratio: 4 / 3; object-fit: cover; background: #0b1728; }
        .order-product-image.product-image-placeholder { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: .5rem; color: var(--text-muted); }
    </style>

    <div class="glass p-4">
        <div class="mb-4"><h4 class="mb-1">Choose a Product</h4><p class="muted mb-0">Select a product card, then set the quantity to order.</p></div>

        <form method="POST" action="{{ route('agent.orders.store') }}">
            @csrf
            <div class="row g-4">
                @forelse ($products as $product)
                    <div class="col-sm-6 col-lg-4">
                        <label class="order-product-option d-block">
                            <input type="radio" name="product_id" value="{{ $product->id }}" @checked(old('product_id') == $product->id) required>
                            <article class="glass order-product-card">
                                <x-product-image :image-path="$product->image_path" :alt="$product->name" class="order-product-image" />
                                <div class="p-3">
                                    <h5 class="mb-1">{{ $product->name }}</h5>
                                    <p class="muted small mb-3">{{ $product->description ?: 'No description added yet.' }}</p>
                                    <div class="d-flex justify-content-between align-items-center"><strong>RM {{ number_format($product->price, 2) }}</strong><span class="muted small">{{ $product->stock }} in stock</span></div>
                                </div>
                            </article>
                        </label>
                    </div>
                @empty
                    <div class="col-12"><p class="text-center muted py-5 mb-0">No active products are available right now.</p></div>
                @endforelse
            </div>

            @error('product_id')<div class="text-danger small mt-3">{{ $message }}</div>@enderror
            @if ($products->isNotEmpty())
                <div class="row align-items-end g-3 mt-2">
                    <div class="col-sm-4"><label class="form-label" for="quantity">Quantity</label><input id="quantity" class="form-control" name="quantity" type="number" min="1" value="{{ old('quantity', 1) }}" required></div>
                    <div class="col-sm-4"><label class="form-label" for="payment_method">Payment choice</label><select class="form-select" id="payment_method" name="payment_method"><option value="bank_transfer">Bank transfer</option><option value="cash">Cash</option><option value="online">Online payment</option><option value="paylater">PayLater</option></select></div>
                    <div class="col-sm-4"><button class="btn btn-primary">Continue to Checkout</button> <a href="{{ route('agent.catalogue') }}">Shop with cart</a></div>
                </div>
            @endif
        </form>
    </div>
@endsection
