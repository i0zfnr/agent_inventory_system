@extends('layouts.app')

@push('styles')
<style>
    .cart-item-row { border-bottom: 1px solid var(--input-border); }
    .cart-product-thumb { width: 76px; height: 88px; flex: 0 0 76px; overflow: hidden; border-radius: 12px; background: var(--input-bg); }
    .cart-product-thumb .product-image { width: 100%; height: 100%; object-fit: cover; }
    .cart-select-control { width: 18px; height: 18px; }
    .cart-summary-card { position: sticky; top: 1rem; }
    .cart-item-controls { min-width: 190px; }
    @media(max-width: 767.98px) {
        .cart-item-row { display: grid !important; grid-template-columns: 18px minmax(0, 1fr); align-items: start !important; gap: 12px; padding: 16px 0 !important; }
        .cart-item-row > .cart-item-select { grid-column: 1; grid-row: 1; margin-top: 4px; }
        .cart-item-main { grid-column: 2; grid-row: 1; width: 100%; min-width: 0; flex: 0 1 auto !important; gap: 12px !important; }
        .cart-item-main .text-break { overflow-wrap: normal !important; word-break: normal !important; }
        .cart-item-controls { display: grid !important; grid-column: 2; grid-row: 2; grid-template-columns: minmax(0, 1fr) auto; align-items: center; justify-content: stretch !important; width: 100%; min-width: 0; }
        .cart-item-controls > form:first-child { grid-column: 1; grid-row: 1; width: max-content; max-width: 100%; }
        .cart-item-controls > strong { grid-column: 1; grid-row: 2; justify-self: end; margin-top: 4px; }
        .cart-item-controls > form:last-child { grid-column: 2; grid-row: 1; justify-self: end; }
        .cart-summary-card { position: static; }
    }
    @media(max-width: 359.98px) { .cart-item-controls > form:first-child input { width: 68px !important; } }
</style>
@endpush

@section('content')
@php
    $cartSubtotalCents = $items->sum(fn ($item) => (int) round($item->price * 100) * $item->quantity);
    $cartQuantity = $items->sum('quantity');
@endphp
<div class="reveal">
    <div class="page-header">
        <div><div class="text-uppercase small fw-bold text-primary mb-1">Shopping Cart</div><h2 class="page-title">My Cart</h2><p class="page-subtitle">Review your selected products before checkout.</p></div>
        <a class="btn btn-outline-primary" href="{{ route('agent.catalogue') }}"><i class="bi bi-arrow-left me-1"></i> Continue Shopping</a>
    </div>

    @if($items->isNotEmpty())
        <form id="cart-checkout-selection" method="GET" action="{{ route('agent.checkout.show') }}">
            <input type="hidden" name="selection_submitted" value="1">
        </form>
        <div class="row g-4 align-items-start">
            <div class="col-xl-8">
                <div class="glass page-card">
                    <div class="d-flex justify-content-between align-items-center gap-3 mb-3">
                        <label class="d-flex align-items-center gap-2 mb-0 fw-semibold"><input class="form-check-input cart-select-control" type="checkbox" id="cart-select-all" checked><span>Select all</span></label>
                        <span class="muted small">Stock and prices are checked again at checkout.</span>
                    </div>
                    <div class="cart-items-list">
                        @foreach($items as $item)
                            @php
                                $itemSubtotalCents = (int) round($item->price * 100) * $item->quantity;
                                $itemAvailable = $item->status === 'active' && $item->quantity <= $item->stock;
                            @endphp
                            <article class="cart-item-row d-flex align-items-center gap-3 py-3" data-subtotal-cents="{{ $itemSubtotalCents }}">
                                <input class="form-check-input cart-select-control cart-item-select" type="checkbox" name="selected_products[]" value="{{ $item->product_id }}" form="cart-checkout-selection" aria-label="Select {{ $item->name }}" checked>
                                <div class="cart-item-main d-flex align-items-center gap-3 flex-grow-1">
                                    <div class="cart-product-thumb"><x-product-image :image-path="$item->image_path" :alt="$item->name" /></div>
                                    <div class="min-w-0">
                                        <strong class="d-block text-break">{{ $item->name }}</strong>
                                        <span class="muted small">RM {{ number_format($item->price, 2) }} each</span>
                                        <div class="small {{ $itemAvailable ? 'text-success' : 'text-danger' }}">{{ $itemAvailable ? $item->stock.' available' : ($item->status === 'active' ? 'Only '.$item->stock.' available. Update quantity.' : 'Currently unavailable') }}</div>
                                    </div>
                                </div>
                                <div class="cart-item-controls d-flex flex-wrap align-items-center justify-content-end gap-2">
                                    <form class="d-flex align-items-center gap-2" method="POST" action="{{ route('agent.cart.update', $item->product_id) }}">
                                        @csrf @method('PATCH')
                                        <label class="visually-hidden" for="quantity-{{ $item->product_id }}">Quantity for {{ $item->name }}</label>
                                        <input class="form-control form-control-sm" style="width:78px" id="quantity-{{ $item->product_id }}" type="number" name="quantity" min="1" max="{{ max(1, $item->stock) }}" value="{{ $item->quantity }}" required>
                                        <button class="btn btn-sm btn-outline-primary" type="submit">Update</button>
                                    </form>
                                    <strong class="text-nowrap">RM {{ number_format($itemSubtotalCents / 100, 2) }}</strong>
                                    <form method="POST" action="{{ route('agent.cart.destroy', $item->product_id) }}">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Remove {{ $item->name }}"><i class="bi bi-trash"></i><span class="visually-hidden">Remove</span></button>
                                    </form>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="col-xl-4">
                <aside class="glass page-card cart-summary-card">
                    <h3 class="section-title mb-3">Order Summary</h3>
                    <div class="d-flex justify-content-between mb-2"><span>Selected items</span><span id="selected-item-count">{{ $cartQuantity }}</span></div>
                    <div class="d-flex justify-content-between border-top pt-3 mb-3 fw-bold"><span>Subtotal</span><span id="selected-cart-total">RM {{ number_format($cartSubtotalCents / 100, 2) }}</span></div>
                    <p class="muted small">Delivery options and the final total are shown at checkout.</p>
                    <button class="btn btn-primary w-100" id="checkout-selected" type="submit" form="cart-checkout-selection">Checkout selected items <i class="bi bi-arrow-right ms-1"></i></button>
                    <a class="btn btn-link w-100 mt-2" href="{{ route('agent.catalogue') }}">Add more products</a>
                </aside>
            </div>
        </div>
    @else
        <div class="glass empty-state py-5">
            <i class="bi bi-cart3 fs-1"></i><strong>Your cart is empty.</strong>
            <div class="small mt-1">Browse products and add items to start an order.</div>
            <a class="btn btn-primary mt-3" href="{{ route('agent.catalogue') }}">Browse products</a>
        </div>
    @endif
</div>
@endsection

@if($items->isNotEmpty())
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const selectAll = document.getElementById('cart-select-all');
    const items = [...document.querySelectorAll('.cart-item-select')];
    const count = document.getElementById('selected-item-count');
    const total = document.getElementById('selected-cart-total');
    const checkout = document.getElementById('checkout-selected');
    const money = cents => 'RM ' + (cents / 100).toLocaleString('en-MY', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    const refresh = () => {
        const selected = items.filter(item => item.checked);
        const selectedCents = selected.reduce((sum, item) => sum + Number(item.closest('.cart-item-row')?.dataset.subtotalCents || 0), 0);
        count.textContent = selected.reduce((sum, item) => sum + Number(item.closest('.cart-item-row')?.querySelector('input[name="quantity"]')?.value || 0), 0);
        total.textContent = money(selectedCents);
        checkout.disabled = selected.length === 0;
        selectAll.checked = selected.length === items.length;
        selectAll.indeterminate = selected.length > 0 && selected.length < items.length;
    };
    selectAll.addEventListener('change', () => { items.forEach(item => item.checked = selectAll.checked); refresh(); });
    items.forEach(item => item.addEventListener('change', refresh));
    refresh();
});
</script>
@endpush
@endif
