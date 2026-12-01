@extends('layouts.app')

@section('content')
<div class="reveal">
    <div class="page-header">
        <div><h2 class="page-title">Agents</h2><p class="page-subtitle">View agent contact information for orders assigned to you.</p></div>
    </div>

    <div class="glass page-card">
        <form class="d-flex flex-column flex-md-row gap-2 mb-3" method="GET">
            <div class="flex-grow-1"><input class="form-control" name="search" value="{{ request('search') }}" placeholder="Search agent name" aria-label="Search agents"></div>
            <button class="btn btn-primary" type="submit"><i class="bi bi-search me-1"></i> Search</button>
            @if(request('search'))<a class="btn btn-outline-light" href="{{ route('profiles') }}">Clear</a>@endif
        </form>

        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th>Agent</th><th>Phone</th><th>Status</th><th class="text-end">Profile</th></tr></thead>
                <tbody>
                    @forelse($agents as $agent)
                        <tr>
                            <td><div class="fw-semibold">{{ $agent->name }}</div><div class="muted small">{{ $agent->email }}</div></td>
                            <td>{{ $agent->phone ?: '-' }}</td>
                            <td><span class="status-pill status-{{ $agent->status ?? 'active' }}">{{ $agent->status ?? 'active' }}</span></td>
                            <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('profiles.show', $agent->id) }}"><i class="bi bi-person-vcard me-1"></i> View Profile</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><div class="empty-state"><i class="bi bi-people"></i>No accessible agents found.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($agents->hasPages())<div class="mt-3">{{ $agents->withQueryString()->links() }}</div>@endif
    </div>
</div>
@endsection
