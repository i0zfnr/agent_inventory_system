@extends('layouts.app')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<style>
    .checkout-steps { display:flex; align-items:center; gap:10px; margin-bottom:22px; }
    .checkout-step { display:flex; align-items:center; gap:8px; color:var(--text-muted); font-size:12px; font-weight:700; }
    .checkout-step-number { display:grid; place-items:center; width:27px; height:27px; border-radius:50%; border:1px solid var(--input-border); background:var(--input-bg); }
    .checkout-step.is-complete, .checkout-step.is-active { color:var(--text-main); }
    .checkout-step.is-complete .checkout-step-number, .checkout-step.is-active .checkout-step-number { color:#fff; background:var(--accent); border-color:var(--accent); }
    .checkout-step-line { height:1px; flex:1; background:var(--input-border); }
    .checkout-section-heading { display:flex; align-items:center; gap:10px; margin-bottom:16px; }
    .checkout-section-icon { display:grid; place-items:center; width:38px; height:38px; border-radius:12px; background:rgba(86,132,255,.12); color:var(--accent); }
    .checkout-section-heading h3 { margin:0; font-size:16px; font-weight:750; }
    .checkout-section-heading p { margin:3px 0 0; color:var(--text-muted); font-size:11px; }
    .checkout-item-thumb { width:52px; height:60px; flex:0 0 52px; overflow:hidden; border-radius:9px; background:var(--input-bg); }
    .checkout-item-thumb .product-image { width:100%; height:100%; object-fit:cover; }
    .checkout-payment-group { overflow:hidden; border:1px solid var(--input-border); border-radius:13px; }
    .checkout-payment-group-title { padding:10px 13px; background:var(--input-bg); font-size:12px; font-weight:750; }
    .checkout-payment-option { display:flex; align-items:center; gap:12px; min-height:54px; padding:10px 13px; border-top:1px solid var(--input-border); cursor:pointer; transition:background .15s ease; }
    .checkout-payment-option:has(input:checked) { background:rgba(86,132,255,.08); }
    .checkout-payment-option input { margin-left:auto; order:2; }
    .checkout-payment-option strong { display:block; font-size:12px; }
    .checkout-payment-option small { display:block; margin-top:2px; color:var(--text-muted); font-size:10px; line-height:1.45; }
    .checkout-payment-icon { display:grid; place-items:center; width:28px; height:28px; flex:0 0 28px; color:var(--accent); }
    .add-card-action { display:flex; align-items:center; gap:9px; width:100%; min-height:48px; padding:10px 16px; border:0; border-top:1px solid var(--input-border); background:transparent; color:var(--accent); font-size:12px; font-weight:700; text-align:left; }
    .add-card-action:hover { background:rgba(86,132,255,.06); }
    .saved-card-empty { display:flex; align-items:center; gap:7px; padding:3px 14px 12px; color:var(--text-muted); font-size:11px; line-height:1.4; }
    .add-card-dialog { width:min(440px, calc(100vw - 28px)); padding:0; border:1px solid var(--input-border); border-radius:15px; color:var(--text-main); background:var(--input-bg); box-shadow:0 24px 80px rgba(0,0,0,.32); }
    .add-card-dialog::backdrop { background:rgba(10,13,17,.56); }
    .add-card-dialog-header { display:flex; justify-content:space-between; align-items:center; padding:16px 18px; border-bottom:1px solid var(--input-border); }
    .add-card-dialog-body { padding:18px; }
    .stripe-card-element { min-height:42px; padding:12px; border:1px solid var(--input-border); border-radius:9px; background:var(--input-bg); }
    .saved-card-brand { display:inline-grid; place-items:center; min-width:35px; color:var(--accent); font-size:10px; font-weight:800; text-transform:uppercase; }
    .checkout-payment-footer { position:sticky; bottom:0; padding-top:12px; background:var(--card-bg, #fff); }
    .paylater-details { padding:12px; border-top:1px solid var(--input-border); background:rgba(86,132,255,.045); }
    .paylater-plan { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:10px 12px; border:1px solid var(--input-border); border-radius:10px; cursor:pointer; }
    .paylater-plan:has(input:checked) { border-color:var(--accent); background:rgba(86,132,255,.08); }
    #delivery-map { height:260px; border:1px solid var(--input-border); border-radius:12px; z-index:0; }
    .checkout-summary { position:sticky; top:1rem; }
    @media(max-width: 991.98px) { .checkout-summary { position:static; } }
    @media(max-width:575.98px) { .checkout-steps { gap:6px; } .checkout-step { gap:5px; font-size:10px; } .checkout-step-number { width:24px; height:24px; } }
    @media(max-width:380px) {
        .paylater-plan { gap:6px; padding:9px 10px; }
        .paylater-plan > span:first-child { min-width:0; }
        .paylater-plan > span:last-child { display:flex; flex:0 0 auto; align-items:center; gap:6px; white-space:nowrap; }
        .paylater-plan > span:last-child strong { white-space:nowrap; font-size:11px; }
        .paylater-plan > span:last-child input { margin-left:0 !important; }
    }
</style>
@endpush

@section('content')
@php
    $defaultCourier = array_key_first($couriers);
    $initialFee = max(0, round((float) ($couriers[$defaultCourier]['fee'] ?? 0), 2));
@endphp
<div class="reveal">
    <div class="page-header">
        <div><div class="text-uppercase small fw-bold text-primary mb-1">Secure Checkout</div><h2 class="page-title">Delivery and payment</h2><p class="page-subtitle">Check your delivery information and order total before placing your order.</p></div>
        <a class="btn btn-outline-primary" href="{{ route('agent.cart') }}"><i class="bi bi-arrow-left me-1"></i> Back to Cart</a>
    </div>

    <nav class="checkout-steps" aria-label="Checkout progress">
        <div class="checkout-step is-complete"><span class="checkout-step-number"><i class="bi bi-check2"></i></span><span>Cart</span></div>
        <span class="checkout-step-line"></span>
        <div class="checkout-step is-active" aria-current="step"><span class="checkout-step-number">2</span><span>Checkout</span></div>
        <span class="checkout-step-line"></span>
        <div class="checkout-step"><span class="checkout-step-number">3</span><span>Payment</span></div>
    </nav>

    <form method="POST" action="{{ route('agent.checkout') }}" id="checkout-form">
        @csrf
        <input type="hidden" name="checkout_token" value="{{ $token }}">
        <input type="hidden" name="courier" id="courier" value="{{ $defaultCourier }}" data-fee="{{ (int) round($initialFee * 100) }}">
        @foreach($selectedProductIds as $productId)<input type="hidden" name="selected_products[]" value="{{ $productId }}">@endforeach
        <div class="row g-4 align-items-start">
            <div class="col-lg-7">
                <section class="glass page-card mb-4">
                    <div class="checkout-section-heading"><span class="checkout-section-icon"><i class="bi bi-geo-alt"></i></span><div><h3>Delivery address</h3><p>Where should we send this order?</p></div></div>
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label" for="full_name">Recipient name</label><input class="form-control" id="full_name" name="full_name" autocomplete="name" maxlength="255" value="{{ old('full_name', auth()->user()->name) }}" required></div>
                        <div class="col-md-6"><label class="form-label" for="phone">Phone number</label><input class="form-control" id="phone" name="phone" type="tel" autocomplete="tel" maxlength="30" value="{{ old('phone', auth()->user()->phone) }}" required></div>
                        <div class="col-12">
                            <div class="d-flex justify-content-between align-items-center gap-2 mb-2"><label class="form-label mb-0" for="delivery-map">Pin your delivery location</label><button class="btn btn-sm btn-outline-primary" type="button" id="use-my-location"><i class="bi bi-crosshair me-1"></i>Use my location</button></div>
                            <div id="delivery-map" aria-label="Map to pin delivery location"></div>
                            <div class="form-text">Click the map or drag the pin to the delivery entrance. Map tiles © OpenStreetMap contributors.</div>
                            <div class="small text-danger mt-1" id="map-pin-error" role="alert" hidden>Please pin your delivery location on the map.</div>
                            <input type="hidden" name="delivery_latitude" id="delivery_latitude" value="{{ old('delivery_latitude') }}">
                            <input type="hidden" name="delivery_longitude" id="delivery_longitude" value="{{ old('delivery_longitude') }}">
                        </div>
                        <div class="col-12"><label class="form-label" for="delivery_address">Full address</label><textarea class="form-control" id="delivery_address" name="delivery_address" autocomplete="street-address" rows="3" maxlength="2000" required>{{ old('delivery_address', auth()->user()->address) }}</textarea></div>
                        <div class="col-md-6"><label class="form-label" for="delivery_city">City</label><input class="form-control" id="delivery_city" name="delivery_city" autocomplete="address-level2" maxlength="100" value="{{ old('delivery_city') }}" required></div>
                        <div class="col-md-6"><label class="form-label" for="delivery_postcode">Postcode</label><input class="form-control" id="delivery_postcode" name="delivery_postcode" inputmode="numeric" autocomplete="postal-code" pattern="[0-9]{5}" maxlength="5" value="{{ old('delivery_postcode') }}" placeholder="e.g. 50000" required></div>
                        <div class="col-12"><label class="form-label" for="delivery_state">State / Federal Territory</label><select class="form-select" id="delivery_state" name="delivery_state" autocomplete="address-level1" required><option value="">Select a state</option>@foreach(['Johor', 'Kedah', 'Kelantan', 'Melaka', 'Negeri Sembilan', 'Pahang', 'Pulau Pinang', 'Perak', 'Perlis', 'Sabah', 'Sarawak', 'Selangor', 'Terengganu', 'Kuala Lumpur', 'Labuan', 'Putrajaya'] as $state)<option value="{{ $state }}" @selected(old('delivery_state') === $state)>{{ $state }}</option>@endforeach</select></div>
                    </div>
                </section>

                <section class="glass page-card">
                    <div class="checkout-section-heading"><span class="checkout-section-icon"><i class="bi bi-credit-card"></i></span><div><h3>Payment method</h3><p>Choose how you want to pay for this order.</p></div></div>
                    <div class="d-grid gap-2">
                        <div class="checkout-payment-group">
                            <div class="checkout-payment-group-title"><i class="bi bi-wallet2 me-2"></i>Digital wallet</div>
                            <label class="checkout-payment-option" for="payment-online"><span class="checkout-payment-icon"><i class="bi bi-qr-code fs-5"></i></span><span><strong>DuitNow QR / Online payment</strong><small>Pay securely with your banking or wallet app</small></span><input class="form-check-input" type="radio" id="payment-online" name="payment_method" value="online" @checked(old('payment_method', 'online') === 'online') required></label>
                        </div>
                        <div class="checkout-payment-group">
                            <div class="checkout-payment-group-title"><i class="bi bi-credit-card me-2"></i>Credit / debit card</div>
                            <label class="checkout-payment-option" for="payment-card"><span class="checkout-payment-icon"><i class="bi bi-credit-card-2-front fs-5"></i></span><span><strong>Visa / Mastercard</strong><small>Secure card payment powered by Stripe</small></span><input class="form-check-input" type="radio" id="payment-card" name="payment_method" value="card" @checked(old('payment_method') === 'card') required></label>
                            @foreach($savedCards as $savedCard)
                                <label class="checkout-payment-option" for="saved-card-{{ $savedCard->id }}"><span class="saved-card-brand">{{ $savedCard->card_brand }}</span><span><strong>{{ ucfirst($savedCard->card_brand) }} ending {{ $savedCard->card_last_four }} @if($savedCard->is_default)<span class="badge text-bg-primary">Default</span>@endif</strong><small>Expires {{ sprintf('%02d', $savedCard->card_exp_month) }}/{{ $savedCard->card_exp_year }}</small></span><input class="form-check-input saved-payment-method" type="radio" id="saved-card-{{ $savedCard->id }}" name="saved_payment_method_id" value="{{ $savedCard->id }}" data-stripe-method="{{ $savedCard->stripe_payment_method_id }}" @checked((int) old('saved_payment_method_id', $savedCards->firstWhere('is_default', true)?->id) === $savedCard->id)></label>
                            @endforeach
                            <button class="add-card-action" type="button" id="add-card"><i class="bi bi-plus-square"></i> Add card</button>
                            @if($savedCards->isEmpty())<p class="saved-card-empty mb-0"><i class="bi bi-info-circle"></i><span>No saved cards yet.</span></p>@endif
                        </div>
                        <div class="checkout-payment-group">
                            <div class="checkout-payment-group-title">Other payment methods</div>
                            <label class="checkout-payment-option" for="payment-bank"><span class="checkout-payment-icon"><i class="bi bi-bank fs-5"></i></span><span><strong>Online banking / bank transfer</strong><small>Bank transfer proof is reviewed by Staff</small></span><input class="form-check-input" type="radio" id="payment-bank" name="payment_method" value="bank_transfer" @checked(old('payment_method') === 'bank_transfer') required></label>
                            <label class="checkout-payment-option" for="payment-cash"><span class="checkout-payment-icon"><i class="bi bi-box-seam fs-5"></i></span><span><strong>Cash on delivery</strong><small>Pay when your order is delivered</small></span><input class="form-check-input" type="radio" id="payment-cash" name="payment_method" value="cash" @checked(old('payment_method') === 'cash') required></label>
                            <label class="checkout-payment-option" for="payment-paylater"><span class="checkout-payment-icon"><i class="bi bi-calendar2-check fs-5"></i></span><span><strong>PayLater</strong><small>Choose an instalment period</small></span><input class="form-check-input" type="radio" id="payment-paylater" name="payment_method" value="paylater" @checked(old('payment_method') === 'paylater') required></label>
                            <div class="paylater-details" id="paylater-details" hidden data-limit-cents="{{ $paylaterLimitCents }}">
                                <div class="d-flex justify-content-between gap-2 mb-2"><strong>Remaining limit</strong><strong id="paylater-limit">RM {{ number_format($paylaterLimitCents / 100, 2) }}</strong></div>
                                <div id="paylater-over-limit" class="small text-danger mb-2" hidden>This order is above your remaining PayLater limit. Choose another payment method.</div>
                                <div class="d-grid gap-2">
                                    @foreach([3, 6] as $months)
                                        <label class="paylater-plan" for="paylater-{{ $months }}">
                                            <span><strong>{{ $months }} months</strong><small class="d-block muted">Estimated instalment</small></span>
                                            <span class="text-end"><strong id="paylater-estimate-{{ $months }}">RM 0.00 / month</strong><input class="form-check-input ms-2" type="radio" id="paylater-{{ $months }}" name="paylater_months" value="{{ $months }}" @checked((int) old('paylater_months', 3) === $months) disabled required></span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="alert alert-info small mt-3 mb-0"><i class="bi bi-info-circle me-1"></i>Card payments are securely processed by Stripe. DuitNow QR and online banking still need a separate payment provider before they can be collected automatically.</div>
                </section>
            </div>

            <div class="col-lg-5">
                <aside class="glass page-card checkout-summary">
                    <div class="d-flex align-items-center justify-content-between mb-3"><h3 class="section-title mb-0">Order summary</h3><span class="badge text-bg-light">{{ $items->sum('quantity') }} items</span></div>
                    <div class="checkout-items mb-3">
                        @foreach($items as $item)
                            <div class="d-flex align-items-center gap-3 py-2 border-bottom">
                                <div class="checkout-item-thumb"><x-product-image :image-path="$item->image_path" :alt="$item->name" /></div>
                                <div class="flex-grow-1 min-w-0"><strong class="d-block small text-break">{{ $item->name }}</strong><span class="muted small">Qty {{ $item->quantity }} × RM {{ number_format($item->price, 2) }}</span>@if($item->status !== 'active' || $item->stock < $item->quantity)<span class="d-block text-danger small">Stock unavailable. Return to cart to update.</span>@endif</div>
                                <span class="text-nowrap small fw-bold">RM {{ number_format((int) round($item->price * 100) * $item->quantity / 100, 2) }}</span>
                            </div>
                        @endforeach
                    </div>
                    <div class="d-flex justify-content-between mb-2"><span>Items subtotal</span><span>RM {{ number_format($subtotal, 2) }}</span></div>
                    <div class="d-flex justify-content-between mb-3"><span>Delivery fee</span><span id="delivery-fee" aria-live="polite">RM {{ number_format($initialFee, 2) }}</span></div>
                    <div class="d-flex justify-content-between border-top pt-3 mb-4 fs-5 fw-bold"><span>Total</span><span id="checkout-total" aria-live="polite">RM {{ number_format($subtotal + $initialFee, 2) }}</span></div>
                    <button class="btn btn-primary btn-lg w-100" id="place-order" type="submit"><i class="bi bi-check2-circle me-1"></i> Confirm order &amp; payment method</button>
                    <p class="muted small mt-3 mb-0"><i class="bi bi-shield-check me-1"></i>Current prices and stock are validated again when you place the order.</p>
                </aside>
            </div>
        </div>
        <section class="glass page-card mt-3" id="stripe-payment-panel" hidden>
            <div class="checkout-section-heading"><span class="checkout-section-icon"><i class="bi bi-shield-lock"></i></span><div><h3>Pay securely by card</h3><p>Your card details are sent directly to Stripe.</p></div></div>
            <div id="stripe-checkout-card" class="stripe-card-element" hidden></div>
            <div class="small text-danger mt-2" id="stripe-checkout-error" role="alert" hidden></div>
            <div class="d-flex align-items-center justify-content-between gap-3 mt-3 flex-wrap"><span class="muted small">Order total <strong id="stripe-order-total">RM 0.00</strong></span><button class="btn btn-primary" id="stripe-pay-button" type="button">Pay securely</button></div>
        </section>
    </form>
</div>

@if($savedCards->isNotEmpty())
<section class="glass page-card mt-3" aria-labelledby="saved-cards-heading">
    <div class="checkout-section-heading"><span class="checkout-section-icon"><i class="bi bi-credit-card-2-front"></i></span><div><h3 id="saved-cards-heading">Saved cards</h3><p>Card details are managed securely by Stripe.</p></div></div>
    @foreach($savedCards as $savedCard)
        <div class="d-flex align-items-center justify-content-between gap-2 py-2 border-bottom flex-wrap">
            <span><strong>{{ ucfirst($savedCard->card_brand) }} •••• {{ $savedCard->card_last_four }}</strong> <span class="muted small">Expires {{ sprintf('%02d', $savedCard->card_exp_month) }}/{{ $savedCard->card_exp_year }}</span>@if($savedCard->is_default)<span class="badge text-bg-primary ms-1">Default</span>@endif</span>
            <span class="d-flex gap-2">
                @unless($savedCard->is_default)<form method="POST" action="{{ route('agent.payment-methods.default', $savedCard->id) }}" data-once-submit>@csrf @method('PATCH')<button class="btn btn-sm btn-outline-primary" type="submit">Set default</button></form>@endunless
                <form method="POST" action="{{ route('agent.payment-methods.destroy', $savedCard->id) }}" data-once-submit onsubmit="return confirm('Remove this saved card from your account?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit">Remove</button></form>
            </span>
        </div>
    @endforeach
</section>
@endif

<dialog class="add-card-dialog" id="add-card-dialog" aria-labelledby="add-card-title">
    <div class="add-card-dialog-header"><strong id="add-card-title">Add credit or debit card</strong><button class="btn-close" type="button" id="close-add-card" aria-label="Close"></button></div>
    <div class="add-card-dialog-body">
        <div id="stripe-setup-message" class="alert alert-info small" role="status" hidden></div>
        <div id="stripe-setup-form" hidden>
            <p class="small muted">The card is securely saved by Stripe and will only be charged when you choose it for a future order.</p>
            <label class="form-label" for="cardholder-name">Cardholder name</label><input class="form-control mb-3" id="cardholder-name" autocomplete="cc-name" maxlength="100" value="{{ auth()->user()->name }}">
            <label class="form-label" for="stripe-setup-card">Card number, expiry and security code</label><div class="stripe-card-element" id="stripe-setup-card"></div>
            <div class="row g-2 mt-1">
                <div class="col-md-6"><label class="form-label" for="billing-country">Country / region</label><select id="billing-country" class="form-select"><option value="MY" selected>Malaysia</option><option value="SG">Singapore</option><option value="US">United States</option></select></div>
                <div class="col-md-6"><label class="form-label" for="billing-postal">Postal code</label><input id="billing-postal" class="form-control" autocomplete="postal-code" inputmode="numeric" maxlength="12"></div>
                <div class="col-12"><label class="form-label" for="billing-line1">Street address</label><input id="billing-line1" class="form-control" autocomplete="address-line1" maxlength="200"></div>
                <div class="col-12"><label class="form-label" for="billing-line2">Apartment, suite, etc. <span class="muted">Optional</span></label><input id="billing-line2" class="form-control" autocomplete="address-line2" maxlength="200"></div>
                <div class="col-md-6"><label class="form-label" for="billing-city">City</label><input id="billing-city" class="form-control" autocomplete="address-level2" maxlength="100"></div>
                <div class="col-md-6"><label class="form-label" for="billing-state">State</label><input id="billing-state" class="form-control" autocomplete="address-level1" maxlength="100"></div>
            </div>
        </div>
        <div class="d-flex justify-content-end gap-2 mt-3"><button class="btn btn-outline-secondary" type="button" id="cancel-add-card">Back</button><button class="btn btn-primary" type="button" id="save-card" disabled>Save card</button></div>
    </div>
</dialog>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
@if($stripePublishableKey)<script src="https://js.stripe.com/v3/"></script>@endif
<script>
(() => {
    const form = document.getElementById('checkout-form');
    const courier = document.getElementById('courier');
    const button = document.getElementById('place-order');
    const paylater = document.getElementById('payment-paylater');
    const paylaterDetails = document.getElementById('paylater-details');
    const planInputs = [...document.querySelectorAll('input[name="paylater_months"]')];
    const paylaterLimitCents = Number(paylaterDetails.dataset.limitCents || 0);
    const subtotalCents = {{ (int) round($subtotal * 100) }};
    const latitudeField = document.getElementById('delivery_latitude');
    const longitudeField = document.getElementById('delivery_longitude');
    const mapError = document.getElementById('map-pin-error');
    const stripePublishableKey = @json($stripePublishableKey);
    const stripe = stripePublishableKey && window.Stripe ? window.Stripe(stripePublishableKey) : null;
    const csrfToken = form.querySelector('input[name="_token"]').value;
    const stripePanel = document.getElementById('stripe-payment-panel');
    const stripeCardSlot = document.getElementById('stripe-checkout-card');
    const stripePaymentError = document.getElementById('stripe-checkout-error');
    const stripePayButton = document.getElementById('stripe-pay-button');
    const setupMessage = document.getElementById('stripe-setup-message');
    const setupForm = document.getElementById('stripe-setup-form');
    const saveCardButton = document.getElementById('save-card');
    let setupClientSecret = null;
    let setupCardElement = null;
    let checkoutCardElement = null;
    let paymentClientSecret = null;
    let stripeOrderId = null;
    let totalCents = subtotalCents;
    const money = cents => 'RM ' + (cents / 100).toLocaleString('en-MY', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    const requestJson = async (url, options) => {
        const response = await fetch(url, options);
        const data = await response.json();
        if (!response.ok) throw new Error(data.message || Object.values(data.errors || {}).flat().join(' ') || 'Stripe request failed.');
        return data;
    };
    const update = () => {
        const fee = Number(courier.dataset.fee || 0);
        const total = subtotalCents + fee;
        totalCents = total;
        document.getElementById('delivery-fee').textContent = money(fee);
        document.getElementById('checkout-total').textContent = money(total);
        paylater.dataset.overLimit = total > paylaterLimitCents ? '1' : '0';
        document.getElementById('paylater-over-limit').hidden = total <= paylaterLimitCents;
        [3, 6].forEach(months => { document.getElementById(`paylater-estimate-${months}`).textContent = money(Math.ceil(total / months)) + ' / month'; });
    };
    const updatePaylaterDetails = () => {
        const enabled = paylater.checked && paylater.dataset.overLimit !== '1';
        paylaterDetails.hidden = !paylater.checked;
        planInputs.forEach(input => { input.disabled = !enabled; input.required = enabled; });
    };
    document.querySelectorAll('input[name="payment_method"]').forEach(input => input.addEventListener('change', updatePaylaterDetails));
    document.getElementById('add-card').addEventListener('click', () => {
        const cardOption = document.getElementById('payment-card');
        cardOption.checked = true;
        cardOption.dispatchEvent(new Event('change', {bubbles: true}));
        const dialog = document.getElementById('add-card-dialog');
        dialog.showModal();
        if (!stripe) {
            setupMessage.textContent = 'Stripe is not configured. Add your Stripe test keys to .env before adding a card.';
            setupMessage.hidden = false;
            setupForm.hidden = true;
            saveCardButton.disabled = true;
            return;
        }
        if (setupClientSecret) return;
        setupMessage.textContent = 'Connecting securely to Stripe…';
        setupMessage.hidden = false;
        fetch(@json(route('agent.payment-methods.setup-intent')), {
            method: 'POST', headers: {'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken},
        }).then(async response => {
            const data = await response.json();
            if (!response.ok) throw new Error(data.message || 'Could not start secure card setup.');
            setupClientSecret = data.client_secret;
            setupMessage.hidden = true;
            setupForm.hidden = false;
            setupCardElement = stripe.elements().create('card', {hidePostalCode: true});
            setupCardElement.mount('#stripe-setup-card');
            saveCardButton.disabled = false;
        }).catch(error => {
            setupMessage.textContent = error.message;
            setupMessage.hidden = false;
        });
    });
    const addCardDialog = document.getElementById('add-card-dialog');
    document.getElementById('close-add-card').addEventListener('click', () => addCardDialog.close());
    document.getElementById('cancel-add-card').addEventListener('click', () => addCardDialog.close());
    addCardDialog.addEventListener('click', event => { if (event.target === addCardDialog) addCardDialog.close(); });
    document.querySelectorAll('.saved-payment-method').forEach(input => input.addEventListener('change', () => {
        const cardOption = document.getElementById('payment-card');
        cardOption.checked = true;
        updatePaylaterDetails();
    }));
    saveCardButton.addEventListener('click', async () => {
        if (!stripe || !setupClientSecret || !setupCardElement) return;
        saveCardButton.disabled = true;
        setupMessage.textContent = 'Saving card securely…';
        setupMessage.hidden = false;
        const billingDetails = {
            name: document.getElementById('cardholder-name').value,
            email: @json(auth()->user()->email),
            address: {
                country: document.getElementById('billing-country').value,
                postal_code: document.getElementById('billing-postal').value,
                line1: document.getElementById('billing-line1').value,
                line2: document.getElementById('billing-line2').value || undefined,
                city: document.getElementById('billing-city').value,
                state: document.getElementById('billing-state').value,
            },
        };
        try {
            const result = await stripe.confirmCardSetup(setupClientSecret, {payment_method: {card: setupCardElement, billing_details: billingDetails}});
            if (result.error) throw new Error(result.error.message || 'Stripe could not save this card.');
            await requestJson(@json(route('agent.payment-methods.store')), {
                method: 'POST', headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken},
                body: JSON.stringify({setup_intent_id: result.setupIntent.id}),
            });
            window.location.reload();
        } catch (error) {
            setupMessage.textContent = error.message;
            setupMessage.hidden = false;
            saveCardButton.disabled = false;
        }
    });
    update();
    updatePaylaterDetails();
    form.addEventListener('submit', async event => {
        const selectedMethod = form.querySelector('input[name="payment_method"]:checked')?.value;
        if (selectedMethod !== 'card') {
            button.disabled = true;
            button.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Placing order…';
            return;
        }
        event.preventDefault();
        if (!stripe) {
            stripePaymentError.textContent = 'Stripe is not configured. Add your Stripe test keys to .env to accept card payments.';
            stripePaymentError.hidden = false;
            stripePanel.hidden = false;
            return;
        }
        button.disabled = true;
        button.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Preparing secure payment…';
        stripePaymentError.hidden = true;
        try {
            const response = await fetch(form.action, {
                method: 'POST', headers: {'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken}, body: new FormData(form),
            });
            const data = await response.json();
            if (!response.ok) throw new Error(data.message || Object.values(data.errors || {}).flat().join(' ') || 'Could not prepare card payment.');
            paymentClientSecret = data.client_secret;
            stripeOrderId = data.order_id;
            document.querySelector('#checkout-form > .row.g-4').hidden = true;
            stripePanel.hidden = false;
            document.getElementById('stripe-order-total').textContent = money(totalCents);
            const savedCard = form.querySelector('input[name="saved_payment_method_id"]:checked');
            if (!savedCard) {
                stripeCardSlot.hidden = false;
                checkoutCardElement = stripe.elements().create('card');
                checkoutCardElement.mount('#stripe-checkout-card');
            }
            button.hidden = true;
        } catch (error) {
            stripePaymentError.textContent = error.message;
            stripePaymentError.hidden = false;
            button.disabled = false;
            button.innerHTML = '<i class="bi bi-check2-circle me-1"></i> Confirm order & payment method';
        }
    });
    stripePayButton.addEventListener('click', async () => {
        if (!stripe || !paymentClientSecret) return;
        stripePayButton.disabled = true;
        stripePayButton.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Processing…';
        stripePaymentError.hidden = true;
        const savedCard = form.querySelector('input[name="saved_payment_method_id"]:checked');
        const paymentMethod = savedCard ? savedCard.dataset.stripeMethod : {
            card: checkoutCardElement,
            billing_details: {name: document.getElementById('full_name').value, email: @json(auth()->user()->email)},
        };
        let result;
        try {
            result = await stripe.confirmCardPayment(paymentClientSecret, {payment_method: paymentMethod});
        } catch (error) {
            stripePaymentError.textContent = error.message || 'Stripe could not complete the payment request.';
            stripePaymentError.hidden = false;
            stripePayButton.disabled = false;
            stripePayButton.textContent = 'Pay securely';
            return;
        }
        if (result.error) {
            stripePaymentError.textContent = result.error.message || 'Card payment could not be completed.';
            stripePaymentError.hidden = false;
            stripePayButton.disabled = false;
            stripePayButton.textContent = 'Pay securely';
            return;
        }
        try {
            const response = await fetch(@json(route('agent.payments.stripe.confirm')), {
                method: 'POST', headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken},
                body: JSON.stringify({payment_intent_id: result.paymentIntent.id}),
            });
            const data = await response.json();
            if (!response.ok) throw new Error(data.message || 'Payment was received but the order status is still syncing.');
            window.location.href = @json(route('agent.orders')) + '?search=' + encodeURIComponent(stripeOrderId);
        } catch (error) {
            stripePaymentError.textContent = error.message;
            stripePaymentError.hidden = false;
            stripePayButton.disabled = false;
            stripePayButton.textContent = 'Check payment status';
        }
    });
    window.addEventListener('pageshow', () => { button.disabled = false; button.innerHTML = '<i class="bi bi-check2-circle me-1"></i> Confirm order & payment method'; });

    if (window.L) {
        const defaultCenter = [4.2105, 101.9758];
        const savedPosition = latitudeField.value && longitudeField.value
            ? [Number(latitudeField.value), Number(longitudeField.value)]
            : null;
        const map = L.map('delivery-map').setView(savedPosition || defaultCenter, savedPosition ? 16 : 6);
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors',
        }).addTo(map);
        let marker = savedPosition ? L.marker(savedPosition, {draggable: true}).addTo(map) : null;
        const savePin = position => {
            latitudeField.value = position.lat.toFixed(7);
            longitudeField.value = position.lng.toFixed(7);
            mapError.hidden = true;
        };
        if (marker) savePin(marker.getLatLng());
        const attachMarkerDrag = () => {
            marker?.off('dragend');
            marker?.on('dragend', () => savePin(marker.getLatLng()));
        };
        map.on('click', event => {
            if (!marker) marker = L.marker(event.latlng, {draggable: true}).addTo(map);
            else marker.setLatLng(event.latlng);
            savePin(marker.getLatLng());
            attachMarkerDrag();
        });
        map.on('moveend', () => map.invalidateSize());
        map.whenReady(() => map.invalidateSize());
        map.on('locationerror', () => { mapError.textContent = 'Unable to access your location. Click the map to place a pin.'; mapError.hidden = false; });
        document.getElementById('use-my-location').addEventListener('click', () => {
        if (!navigator.geolocation) {
            mapError.textContent = 'This browser does not support location. Click the map to place a pin.';
            mapError.hidden = false;
            return;
        }
            map.once('locationfound', event => {
                if (!marker) marker = L.marker(event.latlng, {draggable: true}).addTo(map);
                else marker.setLatLng(event.latlng);
                savePin(marker.getLatLng());
                attachMarkerDrag();
            });
            map.locate({setView: true, maxZoom: 17, enableHighAccuracy: true});
        });
        attachMarkerDrag();
        form.addEventListener('submit', event => {
            if (!latitudeField.value || !longitudeField.value) {
                event.preventDefault();
                event.stopImmediatePropagation();
                button.disabled = false;
                button.innerHTML = '<i class="bi bi-check2-circle me-1"></i> Confirm order & payment method';
                mapError.textContent = 'Please pin your delivery location on the map.';
                mapError.hidden = false;
                document.getElementById('delivery-map').scrollIntoView({behavior: 'smooth', block: 'center'});
            }
        }, {capture: true});
    } else {
        mapError.textContent = 'Map could not load. Refresh the page or try again later.';
        mapError.hidden = false;
    }
})();
</script>
@endpush

