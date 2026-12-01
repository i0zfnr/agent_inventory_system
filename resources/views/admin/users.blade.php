@extends('layouts.app')

@php
    $isAgentPage = ($role ?? 'agent') === 'agent';
    $pageLabel = $isAgentPage ? 'Agents' : 'Staff';
    $singular = $isAgentPage ? 'Agent' : 'Staff Member';
    $listRoute = $isAgentPage ? route('admin.agents') : route('admin.staff');
@endphp

@push('styles')
<style>
    .user-summary-card { padding: 15px 17px; min-height: 92px; }
    .user-summary-card.category-summary { display:block; color:var(--ais-text); text-decoration:none; transition:border-color .15s ease, transform .15s ease; }
    .user-summary-card.category-summary:hover, .user-summary-card.category-summary.active { border-color:var(--ais-primary); transform:translateY(-1px); }
    .user-summary-card .summary-icon { width: 36px; height: 36px; display: grid; place-items: center; border-radius: var(--ais-radius-md); background: var(--ais-primary-soft); color: var(--ais-primary); border: 1px solid var(--ais-border); }
    .user-summary-card .summary-value { margin-top: 7px; font-size: 21px; font-weight: 770; }
    .user-toolbar { display: grid; grid-template-columns: minmax(220px, 1.5fr) minmax(150px, .6fr) minmax(170px, .7fr) auto; gap: 10px; }
    .user-toolbar.no-category { grid-template-columns: minmax(220px, 1.5fr) minmax(150px, .6fr) auto; }
    .search-field { position: relative; }
    .search-field i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--ais-text-muted); pointer-events: none; }
    .search-field .form-control { padding-left: 40px; }
    .user-avatar { width: 39px; height: 39px; flex: 0 0 39px; display: grid; place-items: center; border-radius: var(--ais-radius-md); font-size: 13px; font-weight: 800; background: var(--ais-surface-secondary); border: 1px solid var(--ais-border); color: var(--ais-primary); }
    .user-name { font-weight: 680; color: var(--ais-text); }
    .user-email { max-width: 260px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: var(--ais-text-muted); font-size: 11px; }
    .category-pill { display: inline-flex; padding: 5px 9px; border-radius: 999px; color: var(--ais-text-secondary); background: var(--ais-surface-secondary); border: 1px solid var(--ais-border); font-size: 10px; font-weight: 650; }
    .action-menu .dropdown-menu { min-width: 190px; padding: 7px; color: var(--ais-text); background: var(--ais-surface-elevated); border: 1px solid var(--ais-border); border-radius: var(--ais-radius-md); box-shadow: var(--ais-shadow); }
    .action-menu .dropdown-item { display: flex; gap: 9px; align-items: center; padding: 9px 10px; color: var(--ais-text-secondary); border-radius: var(--ais-radius-sm); font-size: 12px; }
    .action-menu .dropdown-item:hover { color: var(--ais-text); background: var(--ais-primary-soft); }
    .action-menu .dropdown-item.text-danger { color: var(--ais-danger) !important; }
    @media (min-width: 901px) { .table-responsive:has(.action-menu .dropdown-menu.show) { overflow: visible; } }
    .dropdown-menu.ais-action-menu-portal { position: fixed !important; inset: auto !important; transform: none !important; z-index: 1090 !important; }
    .import-panel { padding: 14px; margin-top: 14px; }
    .import-panel form { display: flex; align-items: center; gap: 10px; }
    .import-panel .form-control { flex: 1; }
    .modal-section-label { margin-bottom: 9px; color: var(--text-muted); font-size: 10px; font-weight: 800; letter-spacing: .09em; text-transform: uppercase; }
    @media (max-width: 900px) { .user-toolbar, .user-toolbar.no-category { grid-template-columns: 1fr 1fr; } .user-toolbar .search-field { grid-column: 1 / -1; } }
    @media (max-width: 575.98px) { .user-toolbar, .user-toolbar.no-category { grid-template-columns: 1fr; } .user-toolbar .search-field { grid-column: auto; } .page-header .d-flex { width: 100%; } .page-header .btn { flex: 1; } .import-panel form { flex-direction: column; align-items: stretch; } }
</style>
@endpush

@section('content')
<div class="reveal">
    <div class="page-header">
        <div>
            <h2 class="page-title">{{ $pageLabel }} Management</h2>
            <p class="page-subtitle">{{ $isAgentPage ? 'Manage agent accounts, profiles, categories, activity and access status from one place.' : 'Manage activated staff accounts. New staff must activate their account using a Staff ID.' }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if ($isAgentPage)
                <button class="btn btn-outline-light" type="button" data-bs-toggle="collapse" data-bs-target="#agentImport"><i class="bi bi-file-earmark-arrow-down me-1"></i> Import</button>
                <a class="btn btn-outline-light" href="{{ route('admin.agents.export') }}"><i class="bi bi-file-earmark-arrow-up me-1"></i> Export</a>
            @endif
            @if ($isAgentPage)
                <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#addUserModal"><i class="bi bi-person-plus me-1"></i> Add Agent</button>
            @else
                <a class="btn btn-primary" href="{{ route('admin.staff-ids') }}"><i class="bi bi-key me-1"></i> Issue Staff ID</a>
            @endif
        </div>
    </div>

    <div class="dashboard-metrics-strip metrics-3" aria-label="{{ $pageLabel }} overview">
        @foreach ([
            ['Total', $summary['total'] ?? 0, 'bi-people'],
            ['Active', $summary['active'] ?? 0, 'bi-check-circle'],
            ['Inactive', $summary['inactive'] ?? 0, 'bi-pause-circle'],
        ] as $item)
            <a class="dashboard-metric dashboard-metric-link" href="{{ $isAgentPage ? route('admin.agents', request()->except('category','page')) : $listRoute }}">
                <div class="dashboard-metric-label"><i class="bi {{ $item[2] }}" aria-hidden="true"></i>{{ $item[0] }}</div>
                <div class="dashboard-metric-value">{{ $item[1] }}</div>
            </a>
        @endforeach
    </div>

    @if($isAgentPage && $categoryCounts->isNotEmpty())
        <nav class="category-filter-list" aria-label="Filter agents by category">
            @foreach($categoryCounts as $category)
                <a class="category-filter-link {{ (string)request('category') === (string)$category->id ? 'active' : '' }}" href="{{ route('admin.agents', array_merge(request()->except('category','page'), ['category' => $category->id])) }}">
                    <span>{{ $category->name }}</span><strong>{{ $category->agents_count }}</strong>
                </a>
            @endforeach
        </nav>
    @endif

    @if ($isAgentPage)
        <div class="collapse" id="agentImport">
            <div class="glass import-panel mb-3">
                <form method="POST" action="{{ route('admin.agents.import') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="flex-grow-1">
                        <label class="form-label mb-1" for="agentCsv">Import agent CSV</label>
                        <input id="agentCsv" type="file" name="file" class="form-control" accept=".csv,.txt" required>
                        <div class="form-text">Required columns: <strong>name</strong>, <strong>email</strong>. Optional: phone, status, category, address. A unique temporary password file is downloaded after import.</div>
                    </div>
                    <button class="btn btn-primary align-self-end" type="submit"><i class="bi bi-upload me-1"></i> Import Agents</button>
                </form>
            </div>
        </div>
    @endif

    <div class="glass page-card">
        <form method="GET" action="{{ $listRoute }}" class="user-toolbar {{ $isAgentPage ? '' : 'no-category' }} mb-3">
            <div class="search-field">
                <i class="bi bi-search"></i>
                <input type="search" name="search" class="form-control" value="{{ request('search') }}" placeholder="Search name, email or phone" aria-label="Search {{ strtolower($pageLabel) }}">
            </div>
            <select name="status" class="form-select" aria-label="Filter by status">
                <option value="">All statuses</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
            </select>
            @if ($isAgentPage)
                <select name="category" class="form-select" aria-label="Filter by category">
                    <option value="">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) request('category') === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            @endif
            <div class="d-flex gap-2">
                <button class="btn btn-primary flex-grow-1" type="submit">Filter</button>
                @if (request()->hasAny(['search', 'status', 'category']))
                    <a class="btn btn-outline-light" href="{{ $listRoute }}" title="Clear filters"><i class="bi bi-x-lg"></i></a>
                @endif
            </div>
        </form>

        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>{{ $singular }}</th>
                        <th>Phone</th>
                        @if ($isAgentPage)<th>Category</th><th>Consultant</th>@endif
                        <th>Status</th>
                        <th>Joined</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        @php
                            $initials = collect(preg_split('/\s+/', trim($user->name)))->filter()->take(2)->map(fn ($word) => strtoupper(substr($word, 0, 1)))->implode('');
                        @endphp
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <div class="user-avatar"><span>{{ $initials ?: 'U' }}</span>@if($user->profile_picture_path)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($user->profile_picture_path) }}" alt="" aria-hidden="true" onerror="this.remove()">@endif</div>
                                    <div class="min-w-0">
                                        <div class="user-name">{{ $user->name }}</div>
                                        <div class="user-email" title="{{ $user->email }}">{{ $user->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $user->phone ?: '-' }}</td>
                            @if ($isAgentPage)<td><span class="category-pill">{{ $user->category_name ?: 'Regular Agent' }}</span></td><td><span class="category-pill">{{ $user->consultant_name ?: 'Not assigned' }}</span></td>@endif
                            <td><span class="status-pill status-{{ $user->status ?? 'active' }}">{{ $user->status ?? 'active' }}</span></td>
                            <td><span class="muted small">{{ \Carbon\Carbon::parse($user->created_at)->format('d M Y') }}</span></td>
                            <td class="text-end">
                                <div class="dropdown action-menu">
                                    <button class="btn btn-sm btn-outline-light" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Actions for {{ $user->name }}"><i class="bi bi-three-dots"></i></button>
                                    <div class="dropdown-menu dropdown-menu-end">
                                        @if ($isAgentPage)
                                            <a class="dropdown-item" href="{{ route('profiles.show', $user->id) }}"><i class="bi bi-person-vcard"></i> Manage Profile</a>
                                            <a class="dropdown-item" href="{{ route('admin.activity', $user->id) }}"><i class="bi bi-activity"></i> View Activity</a>
                                        @endif
                                        <button class="dropdown-item" type="button" data-bs-toggle="modal" data-bs-target="#editUser{{ $user->id }}"><i class="bi bi-pencil-square"></i> Edit Account</button>
                                        <div class="dropdown-divider border-secondary opacity-25"></div>
                                        <form method="POST" action="{{ route('admin.users.delete', $user->id) }}" onsubmit="return confirm('Delete {{ addslashes($user->name) }}? This action cannot be undone.')">
                                            @csrf @method('DELETE')
                                            <button class="dropdown-item text-danger" type="submit"><i class="bi bi-trash"></i> Delete</button>
                                        </form>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $isAgentPage ? 7 : 5 }}"><div class="empty-state"><i class="bi bi-people"></i><strong>No {{ strtolower($pageLabel) }} found</strong><div class="small mt-1">Try changing the filters or add a new account.</div></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="mt-3">{{ $users->links() }}</div>
        @endif
    </div>
</div>

@if ($isAgentPage)
<div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content">
            <form method="POST" action="{{ route('admin.users.store') }}">
                @csrf
                <input type="hidden" name="role" value="{{ $role }}">
                <input type="hidden" name="form_context" value="add">
                <div class="modal-header">
                    <div><h5 class="modal-title">Add {{ $singular }}</h5><div class="muted small mt-1">Create a secure system account.</div></div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="modal-section-label">Account details</div>
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label" for="add-name">Name</label><input id="add-name" class="form-control" name="name" value="{{ old('form_context') === 'add' ? old('name') : '' }}" maxlength="100" required></div>
                        <div class="col-md-6"><label class="form-label" for="add-email">Email</label><input id="add-email" class="form-control" type="email" name="email" value="{{ old('form_context') === 'add' ? old('email') : '' }}" required></div>
                        <div class="col-md-6"><label class="form-label" for="add-phone">Phone</label><input id="add-phone" class="form-control" name="phone" value="{{ old('form_context') === 'add' ? old('phone') : '' }}" maxlength="30"></div>
                        @if ($isAgentPage)
                            <div class="col-md-6"><label class="form-label" for="add-category">Agent Category</label><select id="add-category" class="form-select" name="agent_category_id"><option value="">Regular Agent (default)</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('form_context') === 'add' && (string) old('agent_category_id') === (string) $category->id)>{{ $category->name }}</option>@endforeach</select></div>
                            <div class="col-md-6"><label class="form-label" for="add-consultant">Consultant</label><select id="add-consultant" class="form-select" name="consultant_id"><option value="">Not assigned</option>@foreach($consultants as $consultant)<option value="{{ $consultant->id }}" @selected(old('form_context') === 'add' && (string) old('consultant_id') === (string) $consultant->id)>{{ $consultant->name }}</option>@endforeach</select></div>
                            <div class="col-12"><label class="form-label" for="add-address">Address</label><textarea id="add-address" class="form-control" name="address" maxlength="1000" rows="2">{{ old('form_context') === 'add' ? old('address') : '' }}</textarea></div>
                        @endif
                    </div>
                    <div class="modal-section-label mt-4">Login password</div>
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label" for="add-password">Password</label><input id="add-password" class="form-control" type="password" name="password" minlength="8" autocomplete="new-password" required><div class="form-text">Minimum 8 characters.</div></div>
                        <div class="col-md-6"><label class="form-label" for="add-password-confirmation">Confirm Password</label><input id="add-password-confirmation" class="form-control" type="password" name="password_confirmation" minlength="8" autocomplete="new-password" required></div>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit"><i class="bi bi-person-plus me-1"></i> Create Account</button></div>
            </form>
        </div>
    </div>
</div>
@endif

@foreach ($users as $user)
<div class="modal fade" id="editUser{{ $user->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <form method="POST" action="{{ route('admin.users.update', $user->id) }}">
                @csrf @method('PUT')
                <input type="hidden" name="form_context" value="edit-{{ $user->id }}">
                <div class="modal-header"><div><h5 class="modal-title">Edit {{ $user->name }}</h5><div class="muted small mt-1">Update account details and access status.</div></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12"><label class="form-label" for="edit-name-{{ $user->id }}">Name</label><input id="edit-name-{{ $user->id }}" class="form-control" name="name" value="{{ old('form_context') === 'edit-'.$user->id ? old('name') : $user->name }}" maxlength="100" required></div>
                        <div class="col-12"><label class="form-label" for="edit-email-{{ $user->id }}">Email</label><input id="edit-email-{{ $user->id }}" class="form-control" type="email" name="email" value="{{ old('form_context') === 'edit-'.$user->id ? old('email') : $user->email }}" required></div>
                        <div class="col-12"><label class="form-label" for="edit-phone-{{ $user->id }}">Phone</label><input id="edit-phone-{{ $user->id }}" class="form-control" name="phone" value="{{ old('form_context') === 'edit-'.$user->id ? old('phone') : $user->phone }}" maxlength="30"></div>
                        @if ($isAgentPage)
                            <div class="col-12"><label class="form-label" for="edit-category-{{ $user->id }}">Agent Category</label><select id="edit-category-{{ $user->id }}" class="form-select" name="agent_category_id" required>@foreach($categories as $category)<option value="{{ $category->id }}" @selected((string)(old('form_context') === 'edit-'.$user->id ? old('agent_category_id') : $user->agent_category_id) === (string)$category->id)>{{ $category->name }}</option>@endforeach</select></div>
                            <div class="col-12"><label class="form-label" for="edit-consultant-{{ $user->id }}">Consultant</label><select id="edit-consultant-{{ $user->id }}" class="form-select" name="consultant_id"><option value="">Not assigned</option>@foreach($consultants as $consultant)<option value="{{ $consultant->id }}" @selected((string)(old('form_context') === 'edit-'.$user->id ? old('consultant_id') : $user->consultant_id) === (string)$consultant->id)>{{ $consultant->name }}</option>@endforeach</select></div>
                        @endif
                        <div class="col-12"><label class="form-label" for="edit-status-{{ $user->id }}">Status</label><select id="edit-status-{{ $user->id }}" class="form-select" name="status" required><option value="active" @selected((old('form_context') === 'edit-'.$user->id ? old('status') : $user->status) === 'active')>Active</option><option value="inactive" @selected((old('form_context') === 'edit-'.$user->id ? old('status') : $user->status) === 'inactive')>Inactive</option></select><div class="form-text">Inactive accounts cannot access the system.</div></div>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit"><i class="bi bi-check2 me-1"></i> Save Changes</button></div>
            </form>
        </div>
    </div>
</div>
@endforeach
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const context = @json(old('form_context'));
        if (context === 'add' && document.getElementById('addUserModal')) {
            bootstrap.Modal.getOrCreateInstance(document.getElementById('addUserModal')).show();
        } else if (context && context.startsWith('edit-')) {
            const modal = document.getElementById('editUser' + context.replace('edit-', ''));
            if (modal) bootstrap.Modal.getOrCreateInstance(modal).show();
        }
    });

    document.addEventListener('shown.bs.dropdown', function (event) {
        const dropdown = event.target.closest('.action-menu');
        if (!dropdown || window.innerWidth > 900) return;

        const toggle = dropdown.querySelector('[data-bs-toggle="dropdown"]');
        const menu = dropdown.querySelector('.dropdown-menu');
        if (!toggle || !menu || menu.dataset.aisPortaled === 'true') return;

        const marker = document.createComment('action-menu-position');
        menu.parentNode.insertBefore(marker, menu);
        menu.dataset.aisPortaled = 'true';
        menu.classList.add('ais-action-menu-portal');
        document.body.appendChild(menu);

        const positionMenu = function () {
            const anchor = toggle.getBoundingClientRect();
            const bounds = menu.getBoundingClientRect();
            const maxHeight = Math.max(120, window.innerHeight - 16);
            menu.style.maxHeight = maxHeight + 'px';
            menu.style.overflowY = 'auto';
            const height = Math.min(bounds.height, maxHeight);
            const width = bounds.width;
            const left = Math.max(8, Math.min(window.innerWidth - width - 8, anchor.right - width));
            const top = anchor.bottom + height + 8 <= window.innerHeight
                ? anchor.bottom + 4
                : Math.max(8, anchor.top - height - 4);
            menu.style.setProperty('left', left + 'px', 'important');
            menu.style.setProperty('top', top + 'px', 'important');
        };
        menu._aisPositionMenu = positionMenu;
        menu._aisPositionDropdown = dropdown;
        menu._aisPositionMarker = marker;
        positionMenu();
        requestAnimationFrame(function () { requestAnimationFrame(positionMenu); });
        window.addEventListener('resize', positionMenu);
        window.addEventListener('scroll', positionMenu, true);
    });

    document.addEventListener('hidden.bs.dropdown', function (event) {
        const dropdown = event.target.closest('.action-menu');
        const menu = document.querySelector('.dropdown-menu.ais-action-menu-portal');
        if (!dropdown || !menu || menu._aisPositionDropdown !== dropdown) return;

        window.removeEventListener('resize', menu._aisPositionMenu);
        window.removeEventListener('scroll', menu._aisPositionMenu, true);
        const marker = menu._aisPositionMarker;
        if (marker && marker.parentNode) marker.parentNode.insertBefore(menu, marker.nextSibling);
        marker?.remove();
        menu.classList.remove('ais-action-menu-portal');
        menu.removeAttribute('style');
        delete menu.dataset.aisPortaled;
        delete menu._aisPositionMenu;
        delete menu._aisPositionDropdown;
        delete menu._aisPositionMarker;
    });
</script>
@endpush
