@extends('layouts.app')

@section('content')
<div class="reveal">
    <div class="page-header"><div><h2 class="page-title">Receipts</h2><p class="page-subtitle">Receipts are generated only after payment confirmation.</p></div></div>
    <div class="glass page-card">
        <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Receipt</th><th>Order</th><th>Agent</th><th>Paid</th><th>Date</th><th class="text-end">Actions</th></tr></thead><tbody>
            @forelse($receipts as $receipt)
                <tr><td><strong>{{ $receipt->number }}</strong></td><td>#{{ $receipt->order_id }}</td><td>{{ $receipt->agent_name }}</td><td>RM {{ number_format($receipt->amount, 2) }}</td><td><span class="muted small">{{ \Carbon\Carbon::parse($receipt->created_at)->format('d M Y H:i') }}</span></td><td class="text-end"><div class="d-flex justify-content-end flex-wrap gap-2"><a class="btn btn-sm btn-outline-primary" href="{{ route('receipts.show', $receipt->id) }}"><i class="bi bi-eye me-1"></i> View / Print</a><a class="btn btn-sm btn-outline-light" href="{{ route('receipts.show', ['id'=>$receipt->id,'download'=>1]) }}"><i class="bi bi-download me-1"></i> Download</a></div></td></tr>
            @empty<tr><td colspan="6"><div class="empty-state"><i class="bi bi-receipt"></i>No confirmed payment receipts yet.</div></td></tr>@endforelse
        </tbody></table></div>
        @if($receipts->hasPages())<div class="mt-3">{{ $receipts->links() }}</div>@endif
    </div>
</div>
@endsection
