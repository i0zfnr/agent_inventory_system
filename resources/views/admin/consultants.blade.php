@extends('layouts.app')

@section('content')
<div class="reveal">
    <div class="page-header">
        <div>
            <h2 class="page-title">Consultants</h2>
            <p class="page-subtitle">Manage consultant contacts and assign them to Agent profiles.</p>
        </div>
        <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#addConsultant"><i class="bi bi-person-plus me-1"></i> Add Consultant</button>
    </div>

    <div class="dashboard-metrics-strip metrics-3" aria-label="Consultant overview">
        @foreach([['Total Consultants',$summary['total'],'bi-people'],['Active',$summary['active'],'bi-person-check'],['Assigned Agents',$summary['assigned'],'bi-link-45deg']] as $item)
            <div class="dashboard-metric"><div class="dashboard-metric-label"><i class="bi {{ $item[2] }}" aria-hidden="true"></i>{{ $item[0] }}</div><div class="dashboard-metric-value">{{ $item[1] }}</div></div>
        @endforeach
    </div>

    <div class="glass page-card">
        <form class="row g-2 mb-3" method="GET">
            <div class="col-lg-8"><input class="form-control" name="search" value="{{ request('search') }}" placeholder="Search consultant, email, phone or specialty"></div>
            <div class="col-lg-2"><select class="form-select" name="status"><option value="">All statuses</option><option value="active" @selected(request('status')==='active')>Active</option><option value="inactive" @selected(request('status')==='inactive')>Inactive</option></select></div>
            <div class="col-lg-2 d-flex gap-2"><button class="btn btn-primary flex-grow-1" type="submit"><i class="bi bi-search"></i></button>@if(request()->hasAny(['search','status']))<a class="btn btn-outline-light" href="{{ route('admin.consultants') }}"><i class="bi bi-x-lg"></i></a>@endif</div>
        </form>

        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th>Consultant</th><th>Contact</th><th>Specialty</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                @forelse($consultants as $consultant)
                    <tr>
                        <td><div class="fw-semibold">{{ $consultant->name }}</div><div class="muted small">{{ $consultant->email ?: 'No email' }}</div></td>
                        <td><div>{{ $consultant->phone }}</div>@if($consultant->whatsapp)<a class="small text-decoration-none" target="_blank" rel="noopener" href="https://wa.me/{{ preg_replace('/\D+/', '', $consultant->whatsapp) }}"><i class="bi bi-whatsapp me-1"></i>WhatsApp</a>@endif</td>
                        <td>{{ $consultant->specialty ?: 'Not set' }}</td>
                        <td><span class="status-pill status-{{ $consultant->status }}">{{ $consultant->status }}</span></td>
                        <td class="text-end"><button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editConsultant{{ $consultant->id }}">Edit</button> <form class="d-inline" method="POST" action="{{ route('admin.consultants.destroy', $consultant->id) }}" onsubmit="return confirm('Delete this consultant? Assigned agents will become unassigned.')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash"></i></button></form></td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="empty-state"><i class="bi bi-people"></i>No consultants found.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($consultants->hasPages())<div class="mt-3">{{ $consultants->links() }}</div>@endif
    </div>
</div>

<div class="modal fade" id="addConsultant" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form method="POST" action="{{ route('admin.consultants.store') }}">@csrf<div class="modal-header"><div><h5 class="modal-title">Add Consultant</h5><div class="muted small">Contact details can be used by assigned Agents.</div></div><button class="btn-close" type="button" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="row g-3"><div class="col-12"><label class="form-label">Name</label><input class="form-control" name="name" maxlength="120" required></div><div class="col-md-6"><label class="form-label">Email</label><input class="form-control" type="email" name="email"></div><div class="col-md-6"><label class="form-label">Phone</label><input class="form-control" name="phone" maxlength="30" required></div><div class="col-md-6"><label class="form-label">WhatsApp</label><input class="form-control" name="whatsapp" maxlength="30" placeholder="60123456789"></div><div class="col-md-6"><label class="form-label">Specialty</label><input class="form-control" name="specialty" maxlength="120"></div><div class="col-12"><label class="form-label">Status</label><select class="form-select" name="status"><option value="active">Active</option><option value="inactive">Inactive</option></select></div><div class="col-12"><label class="form-label">Notes</label><textarea class="form-control" name="notes" maxlength="2000" rows="3"></textarea></div></div></div><div class="modal-footer"><button class="btn btn-outline-light" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit">Create Consultant</button></div></form></div></div></div>

@foreach($consultants as $consultant)
<div class="modal fade" id="editConsultant{{ $consultant->id }}" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form method="POST" action="{{ route('admin.consultants.update', $consultant->id) }}">@csrf @method('PUT')<div class="modal-header"><h5 class="modal-title">Edit {{ $consultant->name }}</h5><button class="btn-close" type="button" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="row g-3"><div class="col-12"><label class="form-label">Name</label><input class="form-control" name="name" value="{{ $consultant->name }}" maxlength="120" required></div><div class="col-md-6"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="{{ $consultant->email }}"></div><div class="col-md-6"><label class="form-label">Phone</label><input class="form-control" name="phone" value="{{ $consultant->phone }}" maxlength="30" required></div><div class="col-md-6"><label class="form-label">WhatsApp</label><input class="form-control" name="whatsapp" value="{{ $consultant->whatsapp }}" maxlength="30"></div><div class="col-md-6"><label class="form-label">Specialty</label><input class="form-control" name="specialty" value="{{ $consultant->specialty }}" maxlength="120"></div><div class="col-12"><label class="form-label">Status</label><select class="form-select" name="status"><option value="active" @selected($consultant->status==='active')>Active</option><option value="inactive" @selected($consultant->status==='inactive')>Inactive</option></select></div><div class="col-12"><label class="form-label">Notes</label><textarea class="form-control" name="notes" maxlength="2000" rows="3">{{ $consultant->notes }}</textarea></div></div></div><div class="modal-footer"><button class="btn btn-outline-light" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit">Save Changes</button></div></form></div></div></div>
@endforeach
@endsection
