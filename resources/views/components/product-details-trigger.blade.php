@props(['product', 'isFavourite' => false, 'asCard' => false])

@php
    $productDetails = [
        'id' => (int) $product->id,
        'sku' => $product->sku ?? null,
        'name' => (string) ($product->name ?? ''),
        'category' => $product->category ?? null,
        'description' => $product->description ?? null,
        'price' => (string) ($product->price ?? '0.00'),
        'stock' => (int) ($product->stock ?? 0),
        'status' => (string) ($product->status ?? 'active'),
        'image_url' => ! empty($product->image_path) ? asset('storage/'.$product->image_path) : null,
        'is_favourite' => (bool) $isFavourite,
    ];
@endphp

@if($asCard)
    <article
        {{ $attributes->merge([
            'class' => 'ais-product-details-card',
            'tabindex' => '0',
            'role' => 'group',
            'aria-label' => 'Product card for '.$productDetails['name'].'. Press Enter or Space to view details.',
            'aria-haspopup' => 'dialog',
            'aria-controls' => 'aisProductDetailsModal',
        ]) }}
        data-product-details-trigger
        data-product-details-card
        data-product-id="{{ $productDetails['id'] }}"
        data-product-details='@json($productDetails)'
    >
        {{ $slot }}
    </article>
@else
    <button
        type="button"
        {{ $attributes->merge(['class' => 'ais-product-details-trigger']) }}
        data-product-details-trigger
        data-product-id="{{ $productDetails['id'] }}"
        data-product-details='@json($productDetails)'
        aria-haspopup="dialog"
        aria-controls="aisProductDetailsModal"
    >
        {{ $slot }}
    </button>
@endif
