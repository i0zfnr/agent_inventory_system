@extends('layouts.app')

@section('content')
@php
    $defaultCategory = $categories->getCollection()->firstWhere('is_default', 1);
@endphp
<div class="reveal">
    <div class="page-header"><div><h2 class="page-title">Agent Categories</h2><p class="page-subtitle">Manage Agent levels and optional automatic promotion requirements.</p></div></div>
    <div class="glass page-card mb-3">
        <h3 class="section-title mb-3">Add Category</h3>
        <form class="row g-3" method="POST" action="{{ route('admin.categories.store') }}">@csrf
            <div class="col-md-4"><label class="form-label">Category name</label><input class="form-control" name="name" maxlength="100" value="{{ old('name') }}" required></div>
            <div class="col-md-2"><label class="form-label">Level</label><input class="form-control" type="number" name="level" min="2" value="{{ old('level', 2) }}" required></div>
            <div class="col-md-6"><label class="form-label">Description</label><input class="form-control" name="description" maxlength="255" value="{{ old('description') }}"></div>
            <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="automatic_promotion_enabled" value="1" id="auto-new"><label class="form-check-label" for="auto-new">Enable automatic promotion</label></div></div>
            <div class="col-md-3"><label class="form-label">Min completed orders</label><input class="form-control" type="number" name="minimum_completed_orders" min="0"></div>
            <div class="col-md-3"><label class="form-label">Min purchase amount (RM)</label><input class="form-control" type="number" name="minimum_purchase_amount" min="0" step="0.01"></div>
            <div class="col-md-3"><label class="form-label">Min account age (days)</label><input class="form-control" type="number" name="minimum_account_age_days" min="0"></div>
            <div class="col-md-3"><label class="form-label">Max cancellation rate (%)</label><input class="form-control" type="number" name="maximum_cancellation_rate" min="0" max="100" step="0.01"></div>
            <div class="col-md-6"><div class="form-check"><input class="form-check-input" type="checkbox" name="require_good_paylater_standing" value="1" id="paylater-new"><label class="form-check-label" for="paylater-new">Require good PayLater standing</label></div></div>
            <div class="col-12 text-end"><button class="btn btn-primary" type="submit"><i class="bi bi-plus-lg me-1"></i>Add Category</button></div>
        </form>
    </div>
    <div class="glass page-card">
        <div class="d-flex justify-content-between align-items-center mb-3"><h3 class="section-title mb-0">Category levels</h3><span class="muted small">{{ $categories->total() }} categories</span></div>
        <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Category / description</th><th>Level</th><th>Agents</th><th>Promotion</th><th>Requirements</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody>
        @foreach($categories as $category)
            @php $formId = 'category-update-'.$category->id; @endphp
            <tr>
                <td><strong>{{ $category->name }}</strong><div class="muted small">{{ $category->description ?: 'No description' }}</div></td>
                <td><span class="category-pill">Level {{ $category->level }}</span></td><td>{{ $category->agents_count }}</td>
                <td>{{ $category->automatic_promotion_enabled ? 'Automatic' : 'Manual' }}</td>
                <td class="small">@php($req = collect([$category->minimum_completed_orders !== null ? $category->minimum_completed_orders.' completed orders' : null, $category->minimum_purchase_amount !== null ? 'RM '.number_format($category->minimum_purchase_amount,2).' purchases' : null, $category->minimum_account_age_days !== null ? $category->minimum_account_age_days.' days account age' : null, $category->maximum_cancellation_rate !== null ? '≤ '.$category->maximum_cancellation_rate.'% cancellations' : null, $category->require_good_paylater_standing ? 'Good PayLater standing' : null])->filter()){{ $req->isEmpty() ? 'No requirements' : $req->join(' · ') }}</td>
                <td>@if($category->is_default)<span class="status-pill status-active">System default</span>@else<span class="muted small">Active</span>@endif</td>
                <td class="text-end"><button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#editCategory{{ $category->id }}"><i class="bi bi-pencil"></i></button>
                    @unless($category->is_default)<form class="d-inline-flex align-items-center gap-1" method="POST" action="{{ route('admin.categories.destroy', $category->id) }}" onsubmit="return confirm('Delete {{ addslashes($category->name) }}? Assigned Agents will be reassigned.')">@csrf @method('DELETE')@if($category->agents_count > 0)<select class="form-select form-select-sm" name="replacement_category_id" aria-label="Replacement category for {{ $category->name }}">@foreach($categories as $replacement)@if($replacement->id !== $category->id)<option value="{{ $replacement->id }}" @selected((int)$replacement->id === (int)$defaultCategory->id)>{{ $replacement->name }}</option>@endif @endforeach</select>@endif<button class="btn btn-sm btn-outline-danger" aria-label="Delete {{ $category->name }}"><i class="bi bi-trash"></i></button></form>@endunless
                </td>
            </tr>
        @endforeach
        </tbody></table></div>
        @if($categories->hasPages())<div class="mt-3">{{ $categories->links() }}</div>@endif
    </div>
</div>
{{-- Bootstrap modals must be outside .reveal, whose retained transform creates a lower stacking context than the backdrop. --}}
@foreach($categories as $category)
    <div class="modal fade" id="editCategory{{ $category->id }}" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content"><form method="POST" action="{{ route('admin.categories.update', $category->id) }}">@csrf @method('PUT')<div class="modal-header"><h5 class="modal-title">Edit {{ $category->name }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="row g-3">
        <div class="col-md-8"><label class="form-label">Category name</label><input class="form-control" name="name" value="{{ $category->name }}" @readonly($category->is_default) required></div><div class="col-md-4"><label class="form-label">Level</label><input class="form-control" type="number" min="{{ $category->is_default ? 1 : 2 }}" name="level" value="{{ $category->level }}" required @readonly($category->is_default)></div>
        <div class="col-12"><label class="form-label">Description</label><input class="form-control" name="description" value="{{ $category->description }}"></div>
        <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="automatic_promotion_enabled" value="1" id="auto-{{ $category->id }}" @checked($category->automatic_promotion_enabled) @disabled($category->is_default)><label class="form-check-label" for="auto-{{ $category->id }}">Enable automatic promotion</label></div>@if($category->is_default)<input type="hidden" name="automatic_promotion_enabled" value="0">@endif</div>
        <div class="col-md-6"><label class="form-label">Min completed orders</label><input class="form-control" type="number" min="0" name="minimum_completed_orders" value="{{ $category->minimum_completed_orders }}"></div><div class="col-md-6"><label class="form-label">Min purchase amount (RM)</label><input class="form-control" type="number" min="0" step=".01" name="minimum_purchase_amount" value="{{ $category->minimum_purchase_amount }}"></div><div class="col-md-6"><label class="form-label">Min account age (days)</label><input class="form-control" type="number" min="0" name="minimum_account_age_days" value="{{ $category->minimum_account_age_days }}"></div><div class="col-md-6"><label class="form-label">Max cancellation rate (%)</label><input class="form-control" type="number" min="0" max="100" step=".01" name="maximum_cancellation_rate" value="{{ $category->maximum_cancellation_rate }}"></div>
        <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="require_good_paylater_standing" value="1" id="paylater-{{ $category->id }}" @checked($category->require_good_paylater_standing)><label class="form-check-label" for="paylater-{{ $category->id }}">Require good PayLater standing</label></div></div>
    </div></div><div class="modal-footer"><button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save changes</button></div></form></div></div></div>
@endforeach
@endsection
