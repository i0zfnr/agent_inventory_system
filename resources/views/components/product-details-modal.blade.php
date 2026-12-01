@props([
    'role',
    'cartUrl' => null,
    'favouriteUrlTemplate' => null,
    'updateUrlTemplate' => null,
    'inventoryUrl' => null,
])

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/ais-product-details.css') }}?v={{ filemtime(public_path('css/ais-product-details.css')) }}">
@endpush

<div
    class="modal fade ais-product-details-modal"
    id="aisProductDetailsModal"
    data-product-details-modal
    tabindex="-1"
    aria-labelledby="aisProductDetailsName"
    aria-hidden="true"
    data-role="{{ $role }}"
    @if($cartUrl) data-cart-url="{{ $cartUrl }}" @endif
    @if($favouriteUrlTemplate) data-favourite-url-template="{{ $favouriteUrlTemplate }}" @endif
    @if($updateUrlTemplate) data-update-url-template="{{ $updateUrlTemplate }}" @endif
    @if($inventoryUrl) data-inventory-url="{{ $inventoryUrl }}" @endif
>
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable ais-product-details-dialog">
        <div class="modal-content">
            <div class="modal-header ais-product-details-header">
                <span class="ais-product-details-eyebrow">Product details</span>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close product details"></button>
            </div>

            <div class="modal-body p-0">
                @if(in_array($role, ['admin', 'staff'], true))
                    <form method="POST" action="#" enctype="multipart/form-data" data-product-edit-form>
                        @csrf
                        <input type="hidden" name="_method" value="PUT">
                @endif
                <div class="row g-0 ais-product-details-layout">
                    <div class="col-md-5">
                        <div class="ais-product-details-visual" data-product-image-container>
                            <div class="ais-product-image-fallback" data-product-image-fallback role="img" aria-label="Product image unavailable" hidden>
                                <i class="bi bi-image" aria-hidden="true"></i>
                                <span>Product image unavailable</span>
                            </div>
                            @if(in_array($role, ['admin', 'staff'], true))
                                <div class="ais-product-image-actions" data-product-image-actions hidden>
                                    <button type="button" class="ais-product-image-action" data-product-change-image><i class="bi bi-camera me-1" aria-hidden="true"></i> Change image</button>
                                    <button type="button" class="ais-product-image-action" data-product-edit-image><i class="bi bi-crop me-1" aria-hidden="true"></i> Edit image</button>
                                </div>
                                <input class="ais-product-image-input" type="file" name="image" accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp" data-product-image-input>
                            @endif
                        </div>
                    </div>
                    <div class="col-md-7">
                        <div class="ais-product-details-copy ais-product-details-mode" data-product-view-mode>
                            <span class="ais-product-details-category" data-product-category hidden></span>
                            <h2 class="ais-product-details-name" id="aisProductDetailsName" data-product-name tabindex="-1">Product</h2>
                            <div class="ais-product-details-price" data-product-price></div>
                            <div class="ais-product-details-availability" data-product-availability></div>
                            <div class="ais-product-details-sku" data-product-sku-row hidden><span>SKU</span><strong data-product-sku></strong></div>
                            <section class="ais-product-details-description" data-product-description-section hidden aria-labelledby="aisProductDescriptionHeading">
                                <hr><h3 id="aisProductDescriptionHeading">Product information</h3><p data-product-description></p>
                            </section>
                        </div>
                        @if(in_array($role, ['admin', 'staff'], true))
                            <div class="ais-product-details-copy ais-product-details-mode ais-product-edit-copy" data-product-edit-mode hidden>
                                <div class="ais-product-edit-heading"><span>Product management</span><h2 id="aisProductEditHeading">Edit product</h2></div>
                                <div class="ais-product-edit-global-error" data-product-edit-global-error role="alert" hidden></div>
                                <div class="ais-product-edit-fields">
                                    <div class="ais-product-edit-field"><label for="aisProductEditSku">SKU</label><input id="aisProductEditSku" class="form-control" name="sku" maxlength="50" required data-product-edit-field="sku"><div class="ais-product-edit-error" data-product-edit-error="sku" hidden></div></div>
                                    <div class="ais-product-edit-field"><label for="aisProductEditName">Product name</label><input id="aisProductEditName" class="form-control" name="name" maxlength="150" required data-product-edit-field="name"><div class="ais-product-edit-error" data-product-edit-error="name" hidden></div></div>
                                    <div class="ais-product-edit-fields-pair">
                                        <div class="ais-product-edit-field"><label for="aisProductEditCategory">Category</label><input id="aisProductEditCategory" class="form-control" name="category" maxlength="100" data-product-edit-field="category"><div class="ais-product-edit-error" data-product-edit-error="category" hidden></div></div>
                                        <div class="ais-product-edit-field"><label for="aisProductEditStatus">Status</label><select id="aisProductEditStatus" class="form-select" name="status" required data-product-edit-field="status"><option value="active">Active</option><option value="inactive">Inactive</option></select><div class="ais-product-edit-error" data-product-edit-error="status" hidden></div></div>
                                    </div>
                                    <div class="ais-product-edit-field"><label for="aisProductEditDescription">Description</label><textarea id="aisProductEditDescription" class="form-control" name="description" rows="4" data-product-edit-field="description"></textarea><div class="ais-product-edit-error" data-product-edit-error="description" hidden></div></div>
                                    <div class="ais-product-edit-fields-pair">
                                        <div class="ais-product-edit-field"><label for="aisProductEditPrice">Selling price (RM)</label><input id="aisProductEditPrice" class="form-control" name="price" type="number" min="0" step="0.01" required data-product-edit-field="price"><div class="ais-product-edit-error" data-product-edit-error="price" hidden></div></div>
                                        <div class="ais-product-edit-field"><label for="aisProductEditStock">Stock quantity</label><input id="aisProductEditStock" class="form-control" name="stock" type="number" min="0" required data-product-edit-field="stock"><div class="ais-product-edit-error" data-product-edit-error="stock" hidden></div></div>
                                    </div>
                                    <p class="ais-product-edit-file-note">Product image: JPG, PNG or WebP, maximum 5 MB.</p>
                                    <div class="ais-product-edit-error" data-product-edit-error="image" hidden></div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
                @if(in_array($role, ['admin', 'staff'], true))
                    </form>
                @endif
            </div>

            @if($role === 'agent')
                <div class="modal-footer ais-product-details-footer ais-product-details-agent-actions">
                    <form method="POST" action="{{ $favouriteUrlTemplate }}" data-product-favourite-form>
                        @csrf
                        <input type="hidden" name="favourite" value="0" data-product-favourite-value>
                        <button type="submit" class="btn btn-outline-light" data-product-favourite-button>
                            <i class="bi bi-heart me-1" data-product-favourite-icon aria-hidden="true"></i>
                            <span data-product-favourite-label>Favourite</span>
                        </button>
                    </form>
                    <form method="POST" action="{{ $cartUrl }}" class="ais-product-details-cart-form" data-product-cart-form>
                        @csrf
                        <input type="hidden" name="product_id" value="" data-product-cart-id>
                        <label for="aisProductDetailsQuantity">Quantity</label>
                        <input id="aisProductDetailsQuantity" class="form-control" type="number" name="quantity" min="1" value="1" required data-product-quantity>
                        <button type="submit" class="btn btn-primary" data-product-add-to-cart>
                            <i class="bi bi-cart-plus me-1" aria-hidden="true"></i> Add to Cart
                        </button>
                    </form>
                </div>
            @elseif(in_array($role, ['admin', 'staff'], true))
                <div class="modal-footer ais-product-details-footer ais-product-details-management-actions">
                    <button class="btn btn-primary" type="button" data-product-enter-edit><i class="bi bi-pencil-square me-1" aria-hidden="true"></i> Edit Product</button>
                    <a class="btn btn-outline-light" href="#" data-product-inventory-link><i class="bi bi-box-seam me-1" aria-hidden="true"></i> Inventory &amp; Stock</a>
                </div>
                <div class="modal-footer ais-product-details-footer ais-product-details-edit-actions" data-product-edit-actions hidden>
                    <button class="btn btn-outline-light" type="button" data-product-cancel-edit>Cancel Edit</button>
                    <button class="btn btn-primary" type="button" data-product-save-edit><i class="bi bi-check2-circle me-1" aria-hidden="true"></i> Save Changes</button>
                </div>
            @endif
        </div>
    </div>
</div>

@if(in_array($role, ['admin', 'staff'], true))
    <dialog class="ais-product-crop-dialog" data-product-crop-dialog aria-labelledby="aisProductCropTitle">
        <div class="ais-product-crop-panel">
            <header class="ais-product-crop-header">
                <div><span class="ais-product-crop-eyebrow">Product image</span><h2 id="aisProductCropTitle">Edit image crop</h2></div>
                <button type="button" class="ais-product-crop-close" data-product-crop-close aria-label="Close image crop editor"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
            </header>
            <div class="ais-product-crop-content">
                <div class="ais-product-crop-stage" data-product-crop-stage>
                    <canvas data-product-crop-canvas tabindex="0" role="img" aria-label="Product image crop preview. Drag to reposition."></canvas>
                    <div class="ais-product-crop-grid" aria-hidden="true"><i></i><i></i></div>
                </div>
                <aside class="ais-product-crop-controls">
                    <span class="ais-product-crop-control-title">Crop frame</span>
                    <span class="ais-product-crop-ratio">Portrait · 4:5</span>
                    <p>Drag the image to reposition it inside the frame.</p>
                    <label for="aisProductCropZoom"><span>Zoom</span><output data-product-crop-zoom-value for="aisProductCropZoom">100%</output></label>
                    <div class="ais-product-crop-zoom-row">
                        <button type="button" data-product-crop-zoom-out aria-label="Zoom out"><i class="bi bi-dash-lg" aria-hidden="true"></i></button>
                        <input id="aisProductCropZoom" type="range" min="1" max="3" step="0.01" value="1" data-product-crop-zoom aria-label="Zoom product image">
                        <button type="button" data-product-crop-zoom-in aria-label="Zoom in"><i class="bi bi-plus-lg" aria-hidden="true"></i></button>
                    </div>
                    <p class="ais-product-crop-error" data-product-crop-error role="status" aria-live="polite"></p>
                </aside>
            </div>
            <footer class="ais-product-crop-actions">
                <button type="button" class="ais-product-crop-reset" data-product-crop-reset>Reset</button>
                <div><button type="button" class="btn btn-outline-light btn-sm" data-product-crop-cancel>Cancel</button><button type="button" class="btn btn-primary btn-sm" data-product-crop-save><i class="bi bi-check2 me-1" aria-hidden="true"></i>Save Crop</button></div>
            </footer>
        </div>
    </dialog>
@endif

@push('scripts')
    <script src="{{ asset('js/ais-product-details.js') }}?v={{ filemtime(public_path('js/ais-product-details.js')) }}"></script>
@endpush
