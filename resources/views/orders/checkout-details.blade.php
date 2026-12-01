<details @if(request('search') == $order->id) open @endif>
    <summary>Delivery &amp; cancellation</summary>
    <div class="order-detail-panel">
        @if($order->delivery_name)
            <strong>{{ $order->delivery_name }}</strong><div>{{ $order->delivery_phone }}</div>
            <div style="white-space:pre-line;overflow-wrap:anywhere">{{ $order->delivery_address }}</div>
            <div>{{ $order->delivery_city }}, {{ $order->delivery_state }} {{ $order->delivery_postcode }}</div>
            @if($order->delivery_latitude && $order->delivery_longitude)<a href="https://www.openstreetmap.org/?mlat={{ $order->delivery_latitude }}&amp;mlon={{ $order->delivery_longitude }}#map=17/{{ $order->delivery_latitude }}/{{ $order->delivery_longitude }}" target="_blank" rel="noopener" class="d-inline-block mt-1">View pinned delivery location <i class="bi bi-box-arrow-up-right"></i></a>@endif
            <div class="mt-2">Courier: {{ config('checkout.couriers.'.$order->courier.'.name', $order->courier) }}</div>
            @if($order->tracking_number)<div>Tracking number: <strong>{{ $order->tracking_number }}</strong></div>@endif
            @if($order->shipped_at)<div class="muted small">Shipped: {{ \Carbon\Carbon::parse($order->shipped_at)->format('d M Y H:i') }}</div>@endif
            @if($order->delivered_at)<div class="muted small">Delivered: {{ \Carbon\Carbon::parse($order->delivered_at)->format('d M Y H:i') }}</div>@endif
            @if($order->courier && isset($trackingAvailability[$order->courier]))<div class="muted small">{{ $trackingAvailability[$order->courier]['message'] }}</div>@endif
        @else<div class="muted">Delivery details were not recorded for this order.</div>@endif
        <div>Subtotal: RM {{ number_format($order->total_amount - $order->delivery_fee, 2) }} · Delivery: RM {{ number_format($order->delivery_fee, 2) }}</div>
        @if($order->status === 'cancelled')
            <div class="mt-2"><strong>Cancelled {{ $order->cancelled_at }}</strong><div>Reason: {{ $order->cancellation_reason ?: 'No reason provided.' }}</div></div>
        @elseif($isAgent)
            @if(in_array($order->status, ['pending', 'processing']) && !$updates->contains(fn($update) => in_array($update->status, ['shipped', 'out_for_delivery', 'completed'])))
                <form method="POST" action="{{ route('agent.orders.cancel', $order->id) }}" class="mt-3" data-once-submit onsubmit="return confirm('Cancel order #{{ $order->id }}? Confirmed payments will be submitted for refund review.')">@csrf @method('PATCH')
                    <input type="hidden" name="confirmation" value="1">
                    <label class="form-label" for="cancel-reason-{{ $order->id }}">Cancellation reason (optional)</label>
                    <textarea class="form-control mb-2" id="cancel-reason-{{ $order->id }}" name="reason" maxlength="500" rows="2"></textarea>
                    <button class="btn btn-sm btn-outline-danger">Cancel Order</button>
                </form>
            @else<button class="btn btn-sm btn-outline-secondary mt-2" disabled>Cancellation unavailable after shipping</button>@endif
        @endif
    </div>
</details>
@foreach($refunds->get($order->id, collect()) as $refund)
    <details open>
        <summary>{{ $refund->status === 'refunded' ? 'Refunded' : 'Refund '.ucfirst($refund->status) }}: RM {{ number_format($refund->amount, 2) }}</summary>
        <div class="order-detail-panel">
            <div>Payment #{{ $refund->payment_id }} · {{ ucfirst(str_replace('_', ' ', $refund->method)) }}</div>
            <div>Requested: {{ $refund->created_at }}</div>
            @if($refund->review_note)<div>Review: {{ $refund->review_note }}</div>@endif
            @if($refund->processed_at)<div>Refunded: {{ $refund->processed_at }} · Reference: {{ $refund->processing_reference }}</div>@endif
            <ul class="small mt-2 ps-3">@foreach($refundEvents->get($refund->id, collect()) as $event)<li>{{ ucfirst($event->status) }} · {{ $event->created_at }} · {{ $event->actor }}@if($event->note): {{ $event->note }}@endif</li>@endforeach</ul>
            @if(!$isAgent && $refund->status === 'pending')
                <form method="POST" action="{{ route('refunds.update', $refund->id) }}" class="mt-2" data-once-submit>@csrf @method('PATCH')
                    <label class="form-label" for="refund-note-{{ $refund->id }}">Review note (required to reject)</label><input class="form-control mb-2" id="refund-note-{{ $refund->id }}" name="review_note" maxlength="500">
                    <button class="btn btn-sm btn-primary" name="status" value="approved">Approve Refund</button>
                    <button class="btn btn-sm btn-outline-danger" name="status" value="rejected">Reject Refund</button>
                </form>
            @elseif(!$isAgent && $refund->status === 'approved')
                <form method="POST" action="{{ route('refunds.update', $refund->id) }}" class="mt-2" data-once-submit onsubmit="return confirm('Confirm that RM {{ number_format($refund->amount, 2) }} has actually been returned to the Agent?')">@csrf @method('PATCH')
                    <input type="hidden" name="status" value="refunded">
                    <label class="form-label" for="refund-reference-{{ $refund->id }}">Refund transaction / cash voucher reference</label><input class="form-control mb-2" id="refund-reference-{{ $refund->id }}" name="processing_reference" maxlength="255" required>
                    <p class="muted small">Return the funds through the payment method, then record the reference here.</p>
                    <button class="btn btn-sm btn-primary">Mark Refunded</button>
                </form>
            @endif
        </div>
    </details>
@endforeach
