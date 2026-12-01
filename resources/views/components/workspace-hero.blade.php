@props([
    'eyebrow',
    'description',
    'headingId',
    'primaryHref',
    'primaryLabel',
    'primaryIcon',
    'secondaryHref',
    'secondaryLabel',
    'secondaryIcon' => 'bi-arrow-right',
])

<section class="workspace-hero workspace-enter" aria-labelledby="{{ $headingId }}">
    <div class="workspace-hero-copy">
        <div class="workspace-eyebrow">{{ $eyebrow }}</div>
        <h2 id="{{ $headingId }}">{{ $slot }}</h2>
        <p>{{ $description }}</p>
    </div>

    <div class="workspace-hero-actions">
        <a class="btn btn-primary" href="{{ $primaryHref }}"><i class="bi {{ $primaryIcon }}" aria-hidden="true"></i> {{ $primaryLabel }}</a>
        <a class="workspace-text-link" href="{{ $secondaryHref }}">{{ $secondaryLabel }} <i class="bi {{ $secondaryIcon }}" aria-hidden="true"></i></a>
    </div>
</section>
