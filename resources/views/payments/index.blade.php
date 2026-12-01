@extends('layouts.app')

@push('styles')
<style>
    .amount-strong { font-size: 14px; font-weight: 760; }
    .payment-action-cell { min-width: 190px; }
    .payment-proof-links a { display: inline-flex; align-items: center; gap: 4px; margin-right: 8px; font-size: 11px; }
</style>
@endpush

@section('content')
@php $isAgent = auth()->user()->role === 'agent'; @endphp
<div class="reveal">
    <div class="page-header">
        <div><h2 class="page-title">{{ $isAgent ? 'My Payments & PayLater' : 'Payment & PayLater Review' }}</h2><p class="page-subtitle">Only confirmed payments reduce outstanding balances. Pending submissions reserve their amount until review.</p></div>
    </div>

    <div class="mb-3"><a class="btn btn-outline-primary" href="{{ route($isAgent ? 'agent.orders' : 'staff.orders', ['status' => 'cancelled']) }}">{{ $isAgent ? 'View my refunds' : 'Review cancellation refunds' }}</a></div>
    <div class="glass page-card mb-3">
        <div class="d-flex justify-content-between align-items-start gap-3 mb-3"><div><h3 class="section-title mb-1">Order Balances</h3><div class="muted small">Outstanding balance and PayLater status by order.</div></div><i class="bi bi-wallet2 fs-4 muted"></i></div>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th>Order / Agent</th><th>Total</th><th>Confirmed</th><th>Pending Review</th><th>Outstanding</th><th>PayLater</th><th>Actions</th></tr></thead>
                <tbody>
                @forelse($outstandingOrders as $order)
                    <tr>
                        <td><strong>#{{ $order->id }}</strong><div class="muted small">{{ $order->agent_name }}</div><span class="status-pill status-{{ $order->status }} mt-1">{{ str_replace('_',' ',$order->status) }}</span></td>
                        <td>RM {{ number_format($order->total_amount, 2) }}</td>
                        <td>RM {{ number_format($order->paid_amount, 2) }}</td>
                        <td>RM {{ number_format($order->pending_amount, 2) }}</td>
                        <td><span class="amount-strong">RM {{ number_format($order->outstanding_amount, 2) }}</span></td>
                        <td>
                            @if($order->paylater_status)<span class="status-pill status-{{ $order->paylater_status }}">{{ $order->paylater_status }}</span>@else<span class="muted small">Not requested</span>@endif
                            @if($order->payment_due_date)<div class="muted small mt-1">Due {{ \Carbon\Carbon::parse($order->payment_due_date)->format('d M Y') }}</div>@if($order->payment_due_date < now()->toDateString() && $order->outstanding_amount > 0)<span class="status-pill status-rejected mt-1">Overdue</span>@endif @endif
                        </td>
                        <td class="payment-action-cell">
                            @if($order->status !== 'cancelled' && $order->outstanding_amount > 0)
                                @if($isAgent)
                                    <div class="d-flex flex-wrap gap-2">
                                        @if($order->available_amount > 0)<button class="btn btn-sm btn-primary" type="button" data-order="{{ $order->id }}" data-amount="{{ number_format($order->available_amount, 2, '.', '') }}" data-method="{{ $order->payment_method }}"><i class="bi bi-credit-card me-1"></i> Pay</button>@endif
                                        @if(!$order->paylater_status)<form method="POST" action="{{ route('agent.paylater', $order->id) }}" data-once-submit>@csrf<button class="btn btn-sm btn-outline-primary" type="submit">Request PayLater</button></form>@endif
                                    </div>
                                @elseif($order->paylater_status === 'pending')
                                    <form method="POST" action="{{ route('paylater.review', $order->id) }}" class="d-flex flex-column gap-2" data-once-submit>@csrf @method('PATCH')
                                        <input class="form-control form-control-sm" type="date" name="payment_due_date" min="{{ now()->toDateString() }}" aria-label="Due date for order {{ $order->id }}">
                                        <div class="d-flex gap-2"><button class="btn btn-sm btn-primary flex-grow-1" name="paylater_status" value="approved">Approve</button><button class="btn btn-sm btn-outline-danger flex-grow-1" name="paylater_status" value="rejected">Reject</button></div>
                                    </form>
                                @endif
                            @else<span class="muted small">No action required</span>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="empty-state"><i class="bi bi-wallet2"></i>No orders found.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($outstandingOrders->hasPages())<div class="mt-3">{{ $outstandingOrders->links() }}</div>@endif
    </div>

    @if($isAgent)
    <div class="glass page-card mb-3" id="payment-form">
        <div class="mb-3"><h3 class="section-title mb-1">{{ $selectedOrder ? 'Continue payment for Order #'.$selectedOrder->id : 'Submit Payment' }}</h3><p class="page-subtitle">Bank transfer and online payments require proof. Cash submissions are confirmed by staff after collection.</p></div>
        @if($selectedOrder)
            <div class="alert alert-primary d-flex justify-content-between align-items-center flex-wrap gap-2"><span>Outstanding amount for Order #{{ $selectedOrder->id }}</span><strong>RM {{ number_format($selectedOrder->available_amount, 2) }}</strong></div>
        @endif
        <form method="POST" action="{{ route('agent.payments.store') }}" enctype="multipart/form-data" class="row g-3">@csrf
            @if($selectedOrder)
                <input id="order_id" name="order_id" type="hidden" value="{{ old('order_id', $selectedOrder->id) }}">
                <div class="col-md-4"><label class="form-label" for="order_id_display">Order Number</label><input id="order_id_display" class="form-control" type="text" value="#{{ $selectedOrder->id }}" readonly></div>
            @else
                <div class="col-md-4"><label class="form-label" for="order_id">Order Number</label><input id="order_id" class="form-control" name="order_id" type="number" min="1" value="{{ old('order_id', request('order_id')) }}" required></div>
            @endif
            <div class="col-md-4"><label class="form-label" for="amount">Amount (RM)</label><input id="amount" class="form-control" type="number" name="amount" min="0.01" step="0.01" max="{{ $selectedOrder ? number_format($selectedOrder->available_amount, 2, '.', '') : '' }}" value="{{ old('amount', $selectedOrder?->available_amount ?? session('payment_amount')) }}" required></div>
            <div class="col-md-4"><label class="form-label" for="method">Payment Method</label><select id="method" class="form-select" name="method" required>@foreach(['bank_transfer'=>'Bank transfer','cash'=>'Cash','online'=>'Online payment'] as $value=>$label)<option value="{{ $value }}" @selected(old('method', $selectedOrder?->form_method) === $value)>{{ $label }}</option>@endforeach</select></div>
            <div class="col-lg-8"><label class="form-label" for="receipt">Payment Proof</label><input id="receipt" class="form-control" type="file" name="receipt" accept=".jpg,.jpeg,.png,.pdf"><div class="form-text">JPG, PNG or PDF, up to 5 MB. Proof files are stored privately for review.</div></div>
            <div class="col-lg-4 d-flex align-items-end"><button class="btn btn-primary w-100" type="submit"><i class="bi bi-send me-1"></i> Submit for Confirmation</button></div>
        </form>
    </div>
    @endif

    <div class="glass page-card">
        <div class="d-flex justify-content-between align-items-start gap-3 mb-3"><div><h3 class="section-title mb-1">Payment History</h3><div class="muted small">Submission, review and receipt history.</div></div><i class="bi bi-clock-history fs-4 muted"></i></div>
        <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Order / Agent</th><th>Amount</th><th>Method</th><th>Status</th><th>Documents</th><th>Submitted</th>@if(!$isAgent)<th>Review</th>@endif</tr></thead><tbody>
            @forelse($payments as $payment)
                <tr>
                    <td><strong>#{{ $payment->order_id }}</strong><div class="muted small">{{ $payment->agent_name }}</div></td>
                    <td>RM {{ number_format($payment->amount, 2) }}</td>
                    <td>{{ $payment->provider === 'stripe' ? 'Card (Stripe)' : ucfirst(str_replace('_',' ',$payment->method)) }}</td>
                    <td><span class="status-pill status-{{ $payment->status }}">{{ $payment->status }}</span>@if($payment->refunded_amount > 0)<div class="mt-1">Refunded RM {{ number_format($payment->refunded_amount, 2) }}</div>@endif @if($payment->review_note)<div class="muted small mt-1">{{ $payment->review_note }}</div>@endif</td>
                    <td class="payment-proof-links">@if($payment->receipt_path)<a href="{{ route('payments.proof', $payment->id) }}"><i class="bi bi-file-earmark-arrow-down"></i> Proof</a>@endif @if($payment->generated_receipt_id)<a href="{{ route('receipts.show', $payment->generated_receipt_id) }}"><i class="bi bi-receipt"></i> Receipt</a>@endif @if(!$payment->receipt_path && !$payment->generated_receipt_id)<span class="muted small">-</span>@endif</td>
                    <td><span class="muted small">{{ \Carbon\Carbon::parse($payment->created_at)->format('d M Y H:i') }}</span></td>
                    @if(!$isAgent)<td class="payment-action-cell">@if($payment->status === 'pending')
@if($payment->order_status === 'cancelled')<p class="muted small">Cancelled order: confirming received funds creates a Refund Request.</p>@endif
<form method="POST" action="{{ route('payments.review', $payment->id) }}" class="d-flex flex-column gap-2">@csrf @method('PATCH')<input class="form-control form-control-sm" name="review_note" maxlength="255" placeholder="Reason required to reject"><div class="d-flex gap-2"><button class="btn btn-sm btn-primary flex-grow-1" name="status" value="confirmed" onclick="return confirm('Confirm that this payment has been received?')">Confirm</button><button class="btn btn-sm btn-outline-danger flex-grow-1" name="status" value="rejected">Reject</button></div></form>@else<span class="muted small">Reviewed {{ $payment->reviewed_at ? \Carbon\Carbon::parse($payment->reviewed_at)->format('d M Y H:i') : '' }}</span>@endif</td>@endif
                </tr>
            @empty<tr><td colspan="{{ $isAgent ? 6 : 7 }}"><div class="empty-state"><i class="bi bi-credit-card"></i>No payment submissions yet.</div></td></tr>@endforelse
        </tbody></table></div>
        @if($payments->hasPages())<div class="mt-3">{{ $payments->links() }}</div>@endif
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('submit', event => {
    const form = event.target;
    if (event.defaultPrevented) return;
    const button = event.submitter || form.querySelector('button[type="submit"]');
    if (button) { button.disabled = true; button.textContent = 'Submitting…'; }
});
</script>
@endpush

@if(auth()->user()->role === 'agent')
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const method = document.getElementById('method');
    const proof = document.getElementById('receipt');
    const updateProof = () => { if (proof && method) proof.required = method.value !== 'cash'; };
    method?.addEventListener('change', updateProof);
    updateProof();
    document.querySelectorAll('[data-order]').forEach(button => button.addEventListener('click', () => {
        document.getElementById('order_id').value = button.dataset.order;
        document.getElementById('amount').value = button.dataset.amount;
        method.value = button.dataset.method === 'paylater' ? 'bank_transfer' : button.dataset.method;
        updateProof();
        document.getElementById('payment-form').scrollIntoView({behavior: 'smooth', block: 'start'});
    }));
    @if($selectedOrder)
    document.getElementById('payment-form')?.scrollIntoView({behavior: 'smooth', block: 'start'});
    @endif
});
</script>
@endpush
@endif
