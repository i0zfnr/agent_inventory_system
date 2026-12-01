@extends('layouts.app')

@push('styles')
<style>
    .product-editor { padding: 22px; }
    .editor-eyebrow { display:inline-flex; align-items:center; gap:9px; color:#8eb9ff; font-size:10px; font-weight:850; letter-spacing:.15em; text-transform:uppercase; margin-bottom:8px; }
    .editor-eyebrow::before { content:""; width:24px; height:2px; border-radius:999px; background: var(--ais-surface-secondary); box-shadow:0 0 14px rgba(93,156,255,.35); }
    .preview-card { position:sticky; top:24px; overflow:hidden; border-radius:22px; }
    .preview-poster { position:relative; height:390px; overflow:hidden; background: var(--ais-surface-secondary); border-bottom:1px solid rgba(255,255,255,.065); }
    .preview-poster .product-image { width:100%; height:100%; display:flex; object-fit:cover; object-position:center top; align-items:center; justify-content:center; }
    .product-image-placeholder { flex-direction:column; gap:.6rem; color:var(--text-muted); }
    .product-image-placeholder i { font-size:2.2rem; }
    .preview-tag { position:absolute; left:13px; top:13px; z-index:2; display:inline-flex; align-items:center; min-height:27px; padding:5px 9px; border-radius:999px; color:#dbe9ff; background:rgba(7,18,32,.76); border:1px solid rgba(124,167,235,.18); font-size:9px; font-weight:850; letter-spacing:.10em; text-transform:uppercase; }
    .preview-body { padding:17px; }
    .preview-name { margin:0; font-size:18px; font-weight:780; line-height:1.2; }
    .preview-sku { margin-top:5px; color:#6f859f; font-size:10px; font-weight:700; letter-spacing:.08em; text-transform:uppercase; }
    .preview-price { margin-top:14px; font-size:21px; font-weight:790; }
    .preview-stock { color:var(--text-muted); font-size:11px; }
    .editor-panel { padding:20px; border-radius:18px; background:rgba(255,255,255,.018); border:1px solid rgba(255,255,255,.055); }
    .editor-panel + .editor-panel { margin-top:14px; }
    .editor-panel-title { display:flex; align-items:center; gap:9px; margin-bottom:16px; font-size:13px; font-weight:760; }
    .editor-panel-title span { width:30px; height:30px; display:grid; place-items:center; border-radius:9px; color:#8bb8ff; background:rgba(93,156,255,.10); border:1px solid rgba(93,156,255,.15); }
    @media(max-width:991.98px){.preview-card{position:static}.preview-poster{height:360px}}
</style>
@endpush

@section('content')
<div class="reveal">
    <div class="page-header">
        <div>
            <div class="editor-eyebrow">Product Management</div>
            <h2 class="page-title">{{ $product ? 'Edit Product' : 'Add Product' }}</h2>
            <p class="page-subtitle">Maintain the catalogue presentation and the live AIS inventory record in one place.</p>
        </div>
        <a class="btn btn-outline-light" href="{{ route('products.index') }}"><i class="bi bi-arrow-left me-1"></i> Back to Products</a>
    </div>

    <form method="POST" action="{{ $product ? route('products.update', $product->id) : route('products.store') }}" enctype="multipart/form-data">
        @csrf
        @if ($product) @method('PUT') @endif

        <div class="row g-4 align-items-start">
            <div class="col-lg-4">
                <article class="glass preview-card">
                    <div class="preview-poster" id="previewPoster">
                        <x-product-image :image-path="$product->image_path ?? null" :alt="$product->name ?? 'New product'" id="productPreviewImage" />
                        <span class="preview-tag" id="previewCategory">{{ old('category', $product->category ?? '') ?: 'Product Category' }}</span>
                    </div>
                    <div class="preview-body">
                        <h3 class="preview-name" id="previewName">{{ old('name', $product->name ?? '') ?: 'Product Name' }}</h3>
                        <div class="preview-sku" id="previewSku">{{ old('sku', $product->sku ?? '') ?: 'SKU-000' }}</div>
                        <div class="d-flex align-items-end justify-content-between gap-3">
                            <div class="preview-price" id="previewPrice">RM {{ number_format((float) old('price', $product->price ?? 0), 2) }}</div>
                            <div class="preview-stock"><span id="previewStock">{{ old('stock', $product->stock ?? 0) }}</span> units</div>
                        </div>
                    </div>
                </article>
            </div>

            <div class="col-lg-8">
                <div class="glass product-editor">
                    <div class="editor-panel">
                        <div class="editor-panel-title"><span><i class="bi bi-card-heading"></i></span> Catalogue Information</div>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label" for="sku">SKU</label>
                                <input id="sku" name="sku" class="form-control" value="{{ old('sku', $product->sku ?? '') }}" maxlength="50" required>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label" for="name">Product name</label>
                                <input id="name" name="name" class="form-control" value="{{ old('name', $product->name ?? '') }}" maxlength="150" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="category">Category</label>
                                <input id="category" name="category" class="form-control" value="{{ old('category', $product->category ?? '') }}" maxlength="100" placeholder="e.g. Health & Beauty">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="status">Status</label>
                                <select id="status" name="status" class="form-select" required>
                                    <option value="active" @selected(old('status', $product->status ?? 'active') === 'active')>Active</option>
                                    <option value="inactive" @selected(old('status', $product->status ?? '') === 'inactive')>Inactive</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="description">Description</label>
                                <textarea id="description" name="description" class="form-control" rows="6" placeholder="Describe the product, pack size, key information or approved catalogue copy.">{{ old('description', $product->description ?? '') }}</textarea>
                            </div>
                        </div>
                    </div>

                    <div class="editor-panel">
                        <div class="editor-panel-title"><span style="color:#72ddb3;background:rgba(71,215,161,.10);border-color:rgba(71,215,161,.16)"><i class="bi bi-box-seam"></i></span> Inventory & Pricing</div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="price">Selling price (RM)</label>
                                <input id="price" name="price" type="number" step="0.01" min="0" class="form-control" value="{{ old('price', $product->price ?? 0) }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="stock">Stock quantity</label>
                                <input id="stock" name="stock" type="number" min="0" class="form-control" value="{{ old('stock', $product->stock ?? 0) }}" required>
                            </div>
                        </div>
                    </div>

                    <div class="editor-panel">
                        <div class="editor-panel-title"><span style="color:#ac95ff;background:rgba(149,119,255,.10);border-color:rgba(149,119,255,.16)"><i class="bi bi-image"></i></span> Product Poster / Image</div>
                        <label class="form-label" for="image">Product image @if (! $product)<span class="text-danger">*</span>@endif</label>
                        <input id="image" name="image" class="form-control" type="file" accept=".jpg,.jpeg,.png,.webp" {{ ! $product ? 'required' : '' }}>
                        <div class="form-text">JPG, PNG or WebP, maximum 5 MB. Portrait or poster-style product artwork works best with the catalogue layout.</div>
                        @error('image')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>

                    <div class="d-flex flex-wrap gap-2 mt-4">
                        <button class="btn btn-primary" type="submit"><i class="bi bi-check2-circle me-1"></i> Save Product</button>
                        <a class="btn btn-outline-light" href="{{ route('products.index') }}">Cancel</a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const byId = id => document.getElementById(id);
        const name = byId('name');
        const sku = byId('sku');
        const category = byId('category');
        const price = byId('price');
        const stock = byId('stock');
        const image = byId('image');

        const sync = () => {
            byId('previewName').textContent = name.value.trim() || 'Product Name';
            byId('previewSku').textContent = sku.value.trim() || 'SKU-000';
            byId('previewCategory').textContent = category.value.trim() || 'Product Category';
            const numericPrice = Number.parseFloat(price.value || '0');
            byId('previewPrice').textContent = `RM ${(Number.isFinite(numericPrice) ? numericPrice : 0).toFixed(2)}`;
            byId('previewStock').textContent = stock.value || '0';
        };

        [name, sku, category, price, stock].forEach(input => input?.addEventListener('input', sync));

        image?.addEventListener('change', function () {
            const file = this.files?.[0];
            if (!file) return;
            const poster = byId('previewPoster');
            const current = byId('productPreviewImage');
            const preview = document.createElement('img');
            preview.id = 'productPreviewImage';
            preview.className = 'product-image';
            preview.alt = 'Selected product preview';
            preview.src = URL.createObjectURL(file);
            preview.onload = () => URL.revokeObjectURL(preview.src);
            current?.replaceWith(preview);
        });
    })();
</script>
@endpush
