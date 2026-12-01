@extends('layouts.app')

@section('content')
<div class="reveal">
    <div class="page-header">
        <div>
            <h2 class="page-title">Staff IDs</h2>
            <p class="page-subtitle">Issue one-time Staff IDs for secure onboarding. Staff complete their own email, password and profile details in the Staff Account Setup form.</p>
        </div>
        <a class="btn btn-outline-light" href="{{ route('admin.staff') }}"><i class="bi bi-person-badge me-1"></i> Staff Accounts</a>
    </div>

    <div class="row g-3">
        <div class="col-xl-4">
            <div class="glass page-card h-100">
                <h3 class="section-title mb-1">Create Staff ID</h3>
                <p class="page-subtitle mb-3">Leave the code empty to generate a secure one-time ID automatically. Give this ID to the intended staff member.</p>
                <form method="POST" action="{{ route('admin.staff-ids.store') }}" class="d-grid gap-3">
                    @csrf
                    <div><label class="form-label" for="label">Label</label><input class="form-control" id="label" name="label" maxlength="120" value="{{ old('label') }}" placeholder="e.g. Warehouse Team"></div>
                    <div><label class="form-label" for="code">Custom Staff ID (optional)</label><input class="form-control text-uppercase" id="code" name="code" maxlength="64" value="{{ old('code') }}" placeholder="STAFF-ABC123"><div class="form-text">Letters, numbers, dash and underscore only.</div></div>
                    <button class="btn btn-primary" type="submit"><i class="bi bi-key me-1"></i> Create Staff ID</button>
                    <a class="btn btn-outline-light" href="{{ route('staff.setup') }}" target="_blank"><i class="bi bi-box-arrow-up-right me-1"></i> Open Staff Setup Form</a>
                </form>
            </div>
        </div>

        <div class="col-xl-8">
            <div class="glass page-card h-100">
                <div class="d-flex align-items-center justify-content-between gap-3 mb-3"><div><h3 class="section-title mb-1">Staff Onboarding IDs</h3><div class="muted small">Each active ID can be used once in Staff Account Setup.</div></div><span class="badge-soft rounded-pill px-3 py-2">{{ $codes->total() }} total</span></div>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead><tr><th>Staff ID</th><th>Label</th><th>Status</th><th>Used By</th><th>Created</th><th class="text-end">Action</th></tr></thead>
                        <tbody>
                        @forelse($codes as $code)
                            <tr>
                                <td><code class="fw-semibold">{{ $code->code }}</code></td>
                                <td>{{ $code->label ?: '-' }}</td>
                                <td><span class="status-pill status-{{ $code->status === 'active' ? 'active' : ($code->status === 'used' ? 'completed' : 'inactive') }}">{{ $code->status }}</span></td>
                                <td>{{ $code->used_by_name ?: '-' }}</td>
                                <td class="muted small">{{ \Carbon\Carbon::parse($code->created_at)->format('d M Y') }}</td>
                                <td class="text-end">
                                    @if($code->status === 'active')
                                        <form method="POST" action="{{ route('admin.staff-ids.revoke', $code->id) }}" class="d-inline" onsubmit="return confirm('Revoke this Staff ID?')">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-danger" type="submit">Revoke</button></form>
                                    @else
                                        <span class="muted small">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6"><div class="empty-state"><i class="bi bi-key"></i>No Staff IDs created yet.</div></td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                @if($codes->hasPages())<div class="mt-3">{{ $codes->links() }}</div>@endif
            </div>
        </div>
    </div>
</div>
@endsection
