@props(['imagePath' => null, 'alt' => 'Product image'])

@if ($imagePath)
    <img {{ $attributes->merge(['class' => 'product-image']) }} src="{{ asset('storage/'.$imagePath) }}" alt="{{ $alt }}">
@else
    <div {{ $attributes->merge(['class' => 'product-image product-image-placeholder']) }} role="img" aria-label="No image uploaded for {{ $alt }}">
        <i class="bi bi-image"></i>
        <span>Product image required</span>
    </div>
@endif
