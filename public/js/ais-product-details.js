(function () {
    'use strict';

    function startProductDetailsModal() {
        const modalElement = document.getElementById('aisProductDetailsModal');
        if (!modalElement || !window.bootstrap?.Modal) return;

        const modal = window.bootstrap.Modal.getOrCreateInstance(modalElement);
        const imageContainer = modalElement.querySelector('[data-product-image-container]');
        const imageFallback = modalElement.querySelector('[data-product-image-fallback]');
        const category = modalElement.querySelector('[data-product-category]');
        const name = modalElement.querySelector('[data-product-name]');
        const price = modalElement.querySelector('[data-product-price]');
        const availability = modalElement.querySelector('[data-product-availability]');
        const skuRow = modalElement.querySelector('[data-product-sku-row]');
        const sku = modalElement.querySelector('[data-product-sku]');
        const descriptionSection = modalElement.querySelector('[data-product-description-section]');
        const description = modalElement.querySelector('[data-product-description]');
        const editForm = modalElement.querySelector('[data-product-edit-form]');
        const viewMode = modalElement.querySelector('[data-product-view-mode]');
        const editMode = modalElement.querySelector('[data-product-edit-mode]');
        const managementActions = modalElement.querySelector('.ais-product-details-management-actions');
        const editActions = modalElement.querySelector('[data-product-edit-actions]');
        const enterEditButton = modalElement.querySelector('[data-product-enter-edit]');
        const cancelEditButton = modalElement.querySelector('[data-product-cancel-edit]');
        const saveEditButton = modalElement.querySelector('[data-product-save-edit]');
        const changeImageButton = modalElement.querySelector('[data-product-change-image]');
        const editImageButton = modalElement.querySelector('[data-product-edit-image]');
        const imageActions = modalElement.querySelector('[data-product-image-actions]');
        const imageInput = modalElement.querySelector('[data-product-image-input]');
        const cropDialog = document.querySelector('[data-product-crop-dialog]');
        const cropCanvas = cropDialog?.querySelector('[data-product-crop-canvas]');
        const cropZoom = cropDialog?.querySelector('[data-product-crop-zoom]');
        const cropZoomValue = cropDialog?.querySelector('[data-product-crop-zoom-value]');
        const cropError = cropDialog?.querySelector('[data-product-crop-error]');
        const cropSaveButton = cropDialog?.querySelector('[data-product-crop-save]');
        const cropAspectRatio = 4 / 5;
        const maxImageBytes = 5 * 1024 * 1024;
        const globalError = modalElement.querySelector('[data-product-edit-global-error]');
        let activeTrigger = null;
        let currentProduct = null;
        let isEditing = false;
        let transitionTimer = null;
        let previewObjectUrl = null;
        let pendingImageFile = null;
        let cropSource = null;
        let cropSourceObjectUrl = null;
        let cropSourceFile = null;
        let cropReturnFocus = null;
        let cropZoomLevel = 1;
        let cropOffsetX = 0;
        let cropOffsetY = 0;
        let cropDragging = false;
        let cropPointerX = 0;
        let cropPointerY = 0;

        function setImage(product) {
            imageContainer.querySelector('img')?.remove();
            imageFallback.hidden = true;

            if (!product.image_url) {
                imageFallback.hidden = false;
                return;
            }

            const image = document.createElement('img');
            image.alt = product.name ? `${product.name} product image` : 'Product image';
            image.loading = 'eager';
            image.src = product.image_url;
            image.addEventListener('error', function () {
                image.remove();
                imageFallback.hidden = false;
            }, { once: true });
            imageContainer.prepend(image);
        }

        function revokePreviewUrl() {
            if (previewObjectUrl) URL.revokeObjectURL(previewObjectUrl);
            previewObjectUrl = null;
        }

        function previewSelectedImage(file) {
            revokePreviewUrl();
            if (!file) return;
            previewObjectUrl = URL.createObjectURL(file);
            setImage({ ...currentProduct, image_url: previewObjectUrl });
        }

        function showImageError(message) {
            const error = editForm?.querySelector('[data-product-edit-error="image"]');
            if (!error) return;
            error.textContent = message;
            error.hidden = !message;
        }

        function validateImageFile(file) {
            const extension = (file.name.split('.').pop() || '').toLowerCase();
            const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
            if (!['jpg', 'jpeg', 'png', 'webp'].includes(extension) || (file.type && !allowedTypes.includes(file.type))) {
                return 'Choose a JPG, JPEG, PNG, or WEBP image.';
            }
            if (file.size > maxImageBytes) return 'Choose an image no larger than 5 MB.';
            return '';
        }

        function cropImageDimensions() {
            return {
                width: cropSource?.width || cropSource?.naturalWidth || 0,
                height: cropSource?.height || cropSource?.naturalHeight || 0,
            };
        }

        function cropCanvasSize() {
            const rect = cropCanvas?.getBoundingClientRect();
            return { width: rect?.width || 0, height: rect?.height || 0 };
        }

        function constrainCropPosition(size, scale) {
            const dimensions = cropImageDimensions();
            const extraX = Math.max(0, dimensions.width * scale - size.width);
            const extraY = Math.max(0, dimensions.height * scale - size.height);
            cropOffsetX = Math.min(extraX / 2, Math.max(-extraX / 2, cropOffsetX));
            cropOffsetY = Math.min(extraY / 2, Math.max(-extraY / 2, cropOffsetY));
        }

        function drawCropPreview() {
            if (!cropSource || !cropCanvas) return;
            const rect = cropCanvas.getBoundingClientRect();
            if (!rect.width || !rect.height) return;

            const pixelRatio = Math.min(window.devicePixelRatio || 1, 2);
            const backingWidth = Math.round(rect.width * pixelRatio);
            const backingHeight = Math.round(rect.height * pixelRatio);
            if (cropCanvas.width !== backingWidth || cropCanvas.height !== backingHeight) {
                cropCanvas.width = backingWidth;
                cropCanvas.height = backingHeight;
            }

            const dimensions = cropImageDimensions();
            const scale = Math.max(rect.width / dimensions.width, rect.height / dimensions.height) * cropZoomLevel;
            constrainCropPosition(rect, scale);
            const context = cropCanvas.getContext('2d');
            context.setTransform(pixelRatio, 0, 0, pixelRatio, 0, 0);
            context.clearRect(0, 0, rect.width, rect.height);
            context.imageSmoothingEnabled = true;
            context.imageSmoothingQuality = 'high';
            const left = (rect.width - dimensions.width * scale) / 2 + cropOffsetX;
            const top = (rect.height - dimensions.height * scale) / 2 + cropOffsetY;
            context.drawImage(cropSource, left, top, dimensions.width * scale, dimensions.height * scale);
            if (cropZoomValue) {
                cropZoomValue.value = `${Math.round(cropZoomLevel * 100)}%`;
                cropZoomValue.textContent = `${Math.round(cropZoomLevel * 100)}%`;
            }
        }

        async function loadCropSource(file) {
            if (window.createImageBitmap) {
                try { return await createImageBitmap(file, { imageOrientation: 'from-image' }); }
                catch (_) { /* Fall back to the browser image decoder, which also applies EXIF orientation. */ }
            }
            cropSourceObjectUrl = URL.createObjectURL(file);
            const image = new Image();
            image.src = cropSourceObjectUrl;
            await image.decode();
            return image;
        }

        function clearCropSource() {
            if (cropSource && typeof cropSource.close === 'function') cropSource.close();
            if (cropSourceObjectUrl) URL.revokeObjectURL(cropSourceObjectUrl);
            cropSource = null;
            cropSourceObjectUrl = null;
            cropSourceFile = null;
            cropZoomLevel = 1;
            cropOffsetX = 0;
            cropOffsetY = 0;
            cropDragging = false;
        }

        async function openCropEditor(file, returnFocus) {
            const validationMessage = validateImageFile(file);
            if (validationMessage) {
                showImageError(validationMessage);
                return;
            }
            if (!cropDialog || !cropCanvas) {
                showImageError('The image crop editor is unavailable in this browser.');
                return;
            }

            clearCropSource();
            if (cropError) cropError.textContent = '';
            showImageError('');
            cropSourceFile = file;
            cropReturnFocus = returnFocus;
            try {
                cropSource = await loadCropSource(file);
                const dimensions = cropImageDimensions();
                if (!dimensions.width || !dimensions.height) throw new Error('This image could not be opened. Choose another file.');
                cropZoomLevel = 1;
                cropOffsetX = 0;
                cropOffsetY = 0;
                if (cropZoom) cropZoom.value = '1';
                cropDialog.showModal();
                cropDialog.querySelector('[data-product-crop-close]')?.focus({ preventScroll: true });
                requestAnimationFrame(drawCropPreview);
            } catch (error) {
                clearCropSource();
                showImageError(error instanceof Error ? error.message : 'This image could not be opened. Choose another file.');
            }
        }

        async function currentImageAsFile() {
            if (pendingImageFile) return pendingImageFile;
            if (!currentProduct?.image_url) throw new Error('This product has no image yet. Use Change image to choose one.');
            const response = await fetch(currentProduct.image_url, { credentials: 'same-origin' });
            if (!response.ok) throw new Error('The current product image could not be loaded.');
            const blob = await response.blob();
            const mime = blob.type.toLowerCase();
            const extension = mime === 'image/png' ? 'png' : mime === 'image/webp' ? 'webp' : 'jpg';
            const type = ['image/jpeg', 'image/png', 'image/webp'].includes(mime) ? mime : 'image/jpeg';
            return new File([blob], `current-product-image.${extension}`, { type });
        }

        function canvasToBlob(canvas, type, quality) {
            return new Promise(resolve => canvas.toBlob(resolve, type, quality));
        }

        async function exportProductCrop() {
            const size = cropCanvasSize();
            const dimensions = cropImageDimensions();
            const scale = Math.max(size.width / dimensions.width, size.height / dimensions.height) * cropZoomLevel;
            constrainCropPosition(size, scale);
            const drawLeft = (size.width - dimensions.width * scale) / 2 + cropOffsetX;
            const drawTop = (size.height - dimensions.height * scale) / 2 + cropOffsetY;
            const sourceX = Math.max(0, Math.min(dimensions.width, -drawLeft / scale));
            const sourceY = Math.max(0, Math.min(dimensions.height, -drawTop / scale));
            const sourceWidth = Math.min(size.width / scale, dimensions.width - sourceX);
            const sourceHeight = Math.min(size.height / scale, dimensions.height - sourceY);
            const outputWidth = Math.max(1, Math.min(2000, Math.floor(Math.min(sourceWidth, sourceHeight * cropAspectRatio))));
            const outputHeight = Math.max(1, Math.round(outputWidth / cropAspectRatio));
            const output = document.createElement('canvas');
            output.width = outputWidth;
            output.height = outputHeight;
            const context = output.getContext('2d');
            context.imageSmoothingEnabled = true;
            context.imageSmoothingQuality = 'high';
            context.drawImage(cropSource, sourceX, sourceY, sourceWidth, sourceHeight, 0, 0, outputWidth, outputHeight);

            const preferredType = ['image/jpeg', 'image/png', 'image/webp'].includes(cropSourceFile?.type)
                ? cropSourceFile.type : 'image/jpeg';
            let blob = await canvasToBlob(output, preferredType, .94);
            if (!blob) throw new Error('The cropped image could not be prepared. Please try another image.');
            if (blob.size > maxImageBytes) blob = await canvasToBlob(output, 'image/webp', .9);
            if (!blob || blob.size > maxImageBytes) blob = await canvasToBlob(output, 'image/jpeg', .84);
            if (!blob || blob.size > maxImageBytes) throw new Error('The cropped image is larger than 5 MB. Zoom out or choose another image.');

            const extension = blob.type === 'image/png' ? 'png' : blob.type === 'image/webp' ? 'webp' : 'jpg';
            return new File([blob], `product-crop-${Date.now()}.${extension}`, { type: blob.type || 'image/jpeg', lastModified: Date.now() });
        }

        function closeCropEditor() {
            if (!cropDialog?.open || cropSaveButton?.disabled) return;
            cropDialog.close();
        }

        function showAgentActions(product) {
            const favouriteForm = modalElement.querySelector('[data-product-favourite-form]');
            const cartForm = modalElement.querySelector('[data-product-cart-form]');
            if (!favouriteForm || !cartForm) return;

            const productId = String(product.id);
            favouriteForm.action = modalElement.dataset.favouriteUrlTemplate.replace('__PRODUCT_ID__', encodeURIComponent(productId));
            favouriteForm.querySelector('[data-product-favourite-value]').value = product.is_favourite ? '0' : '1';

            const favouriteButton = favouriteForm.querySelector('[data-product-favourite-button]');
            const favouriteIcon = favouriteForm.querySelector('[data-product-favourite-icon]');
            const favouriteLabel = favouriteForm.querySelector('[data-product-favourite-label]');
            favouriteIcon.className = `bi ${product.is_favourite ? 'bi-heart-fill text-danger' : 'bi-heart'} me-1`;
            favouriteLabel.textContent = product.is_favourite ? 'Remove Favourite' : 'Favourite';
            favouriteButton.setAttribute('aria-label', product.is_favourite ? 'Remove from favourites' : 'Add to favourites');

            cartForm.querySelector('[data-product-cart-id]').value = productId;
            const quantity = cartForm.querySelector('[data-product-quantity]');
            const stock = Math.max(0, Number(product.stock) || 0);
            quantity.max = String(stock);
            quantity.value = stock > 0 ? '1' : '0';
            quantity.disabled = stock < 1;

            const addToCart = cartForm.querySelector('[data-product-add-to-cart]');
            addToCart.disabled = stock < 1 || product.status !== 'active';
            if (product.status !== 'active') addToCart.textContent = 'Unavailable';
            else if (stock < 1) addToCart.textContent = 'Out of Stock';
            else addToCart.innerHTML = '<i class="bi bi-cart-plus me-1" aria-hidden="true"></i> Add to Cart';
        }

        function showManagementActions(product) {
            const form = editForm;
            const inventoryLink = modalElement.querySelector('[data-product-inventory-link]');
            if (!form || !inventoryLink) return;

            form.action = modalElement.dataset.updateUrlTemplate.replace('__PRODUCT_ID__', encodeURIComponent(String(product.id)));
            const inventoryUrl = new URL(modalElement.dataset.inventoryUrl, window.location.origin);
            inventoryUrl.searchParams.set('search', product.sku || product.name);
            inventoryLink.href = inventoryUrl.toString();
        }

        function populateEditForm(product) {
            if (!editForm) return;
            ['sku', 'name', 'category', 'description', 'price', 'stock', 'status'].forEach(field => {
                const input = editForm.querySelector(`[data-product-edit-field="${field}"]`);
                if (input) input.value = product[field] ?? '';
            });
            imageInput.value = '';
            pendingImageFile = null;
            revokePreviewUrl();
            setImage(product);
            clearErrors();
        }

        function clearErrors() {
            editForm?.querySelectorAll('[data-product-edit-error]').forEach(element => {
                element.hidden = true;
                element.textContent = '';
            });
            editForm?.querySelectorAll('.is-invalid').forEach(element => {
                element.classList.remove('is-invalid');
                element.removeAttribute('aria-invalid');
                element.removeAttribute('aria-describedby');
            });
            if (globalError) {
                globalError.hidden = true;
                globalError.textContent = '';
            }
        }

        function showGlobalError(message) {
            if (!globalError) return;
            globalError.textContent = message;
            globalError.hidden = false;
        }

        function showValidationErrors(errors) {
            let firstInvalid = null;
            Object.entries(errors || {}).forEach(([field, messages]) => {
                const error = editForm.querySelector(`[data-product-edit-error="${CSS.escape(field)}"]`);
                const input = editForm.querySelector(`[name="${CSS.escape(field)}"]`);
                const message = Array.isArray(messages) ? messages[0] : String(messages);
                if (error) {
                    error.textContent = message;
                    error.hidden = false;
                    if (input) {
                        if (!error.id) error.id = `aisProductEdit${field.charAt(0).toUpperCase()}${field.slice(1)}Error`;
                        input.setAttribute('aria-describedby', error.id);
                    }
                } else {
                    showGlobalError(message);
                }
                if (input) {
                    input.classList.add('is-invalid');
                    input.setAttribute('aria-invalid', 'true');
                    firstInvalid ||= input;
                }
            });
            firstInvalid?.focus({ preventScroll: true });
        }

        function productFormValues() {
            if (!editForm) return '';
            return JSON.stringify(Array.from(editForm.querySelectorAll('input, select, textarea'))
                .filter(input => !['_token', '_method', 'image'].includes(input.name))
                .map(input => [input.name, input.value]));
        }

        function hasUnsavedChanges() {
            if (!isEditing || !editForm) return false;
            return productFormValues() !== editForm.dataset.initialValues || Boolean(pendingImageFile);
        }

        function transitionToEditMode(editing) {
            if (!editForm || isEditing === editing) return;
            clearTimeout(transitionTimer);
            isEditing = editing;
            const outgoing = editing ? viewMode : editMode;
            const incoming = editing ? editMode : viewMode;
            outgoing.classList.add('is-leaving');
            modalElement.setAttribute('aria-labelledby', editing ? 'aisProductEditHeading' : 'aisProductDetailsName');
            if (managementActions) managementActions.hidden = editing;
            if (editActions) editActions.hidden = !editing;
            if (imageActions) imageActions.hidden = !editing;

            transitionTimer = window.setTimeout(() => {
                outgoing.hidden = true;
                outgoing.classList.remove('is-leaving');
                incoming.hidden = false;
                incoming.classList.add('is-entering');
                requestAnimationFrame(() => requestAnimationFrame(() => incoming.classList.remove('is-entering')));
                const focusTarget = editing ? editForm.querySelector('[data-product-edit-field="sku"]') : name;
                focusTarget?.focus({ preventScroll: true });
            }, 180);
        }

        function resetEditMode() {
            if (!editForm || !currentProduct) return;
            populateEditForm(currentProduct);
            if (isEditing) transitionToEditMode(false);
        }

        function matchesCurrentFilter(product) {
            const params = new URLSearchParams(window.location.search);
            const search = (params.get('search') || '').trim().toLocaleLowerCase();
            const statusFilter = params.get('status') || '';
            const categoryFilter = params.get('category') || '';
            const stockFilter = params.get('stock') || '';
            const searchMatch = !search || [product.name, product.sku, product.category]
                .some(value => String(value || '').toLocaleLowerCase().includes(search));
            const statusMatch = !statusFilter || product.status === statusFilter;
            const categoryMatch = !categoryFilter || product.category === categoryFilter;
            const stockMatch = stockFilter === 'low'
                ? product.status === 'active' && Number(product.stock) <= 5
                : stockFilter === 'out' ? Number(product.stock) === 0 : true;
            return searchMatch && statusMatch && categoryMatch && stockMatch;
        }

        function updateProductCard(product) {
            document.querySelectorAll('[data-product-details-trigger]').forEach(trigger => {
                if (String(trigger.dataset.productId) !== String(product.id)) return;
                trigger.dataset.productDetails = JSON.stringify(product);
                const card = trigger.closest('[data-product-details-card]');
                trigger.setAttribute('aria-label', card
                    ? `Product card for ${product.name}. Press Enter or Space to view details.`
                    : `View details for ${product.name}`);
                if (card) {
                    if (!matchesCurrentFilter(product)) {
                        card.closest('.product-grid > [class*="col-"]')?.remove();
                        return;
                    }
                    const title = card.querySelector('.product-title');
                    const sku = card.querySelector('.product-sku');
                    const category = card.querySelector('.product-category-tag');
                    const status = card.querySelector('.product-card-overlay .status-pill');
                    const values = card.querySelectorAll('.product-fact .value');
                    if (title) { title.textContent = product.name; title.title = product.name; }
                    if (sku) sku.textContent = product.sku;
                    if (category) category.textContent = product.category || 'Uncategorised';
                    if (status) { status.className = `status-pill status-${product.status}`; status.textContent = product.status; }
                    if (values[0]) values[0].textContent = `RM ${Number(product.price).toFixed(2)}`;
                    if (values[1]) values[1].textContent = `${Number(product.stock).toLocaleString()} units`;
                    const stockFact = values[1]?.closest('.product-fact');
                    stockFact?.classList.toggle('low', Number(product.stock) <= 5);
                    const poster = card.querySelector('.product-poster-wrap');
                    if (poster) {
                        let image = poster.querySelector('img.product-image, img.product-card-image');
                        const fallback = poster.querySelector('.product-image-placeholder');
                        if (product.image_url) {
                            if (!image) {
                                image = document.createElement('img');
                                image.className = 'product-image product-card-image';
                                fallback?.replaceWith(image);
                            }
                            image.src = product.image_url;
                            image.alt = `${product.name} product image`;
                        } else if (image) {
                            const placeholder = document.createElement('div');
                            placeholder.className = 'product-image product-image-placeholder';
                            placeholder.setAttribute('role', 'img');
                            placeholder.setAttribute('aria-label', `No image uploaded for ${product.name}`);
                            placeholder.innerHTML = '<i class="bi bi-image" aria-hidden="true"></i><span>Product image required</span>';
                            image.replaceWith(placeholder);
                        }
                    }
                    return;
                }

                trigger.textContent = product.name;
                const row = trigger.closest('tr');
                if (!row) return;
                if (!matchesCurrentFilter(product)) { row.remove(); return; }
                const cells = row.querySelectorAll('td');
                if (cells[0]) {
                    const priceLabel = cells[0].querySelector('.muted');
                    if (priceLabel) priceLabel.textContent = `RM ${Number(product.price).toFixed(2)}`;
                }
                if (cells[1]) cells[1].textContent = product.sku;
                if (cells[2]) cells[2].textContent = product.category || '—';
                if (cells[3]) {
                    const stock = cells[3].querySelector('span');
                    if (stock) {
                        stock.textContent = Number(product.stock).toLocaleString();
                        stock.classList.toggle('text-warning', Number(product.stock) <= 5);
                    } else cells[3].textContent = Number(product.stock).toLocaleString();
                }
                if (cells[4]) {
                    const status = cells[4].querySelector('.status-pill');
                    if (status) { status.className = `status-pill status-${product.status}`; status.textContent = product.status; }
                }
            });
        }

        function populateModal(product) {
            currentProduct = { ...product };
            name.textContent = product.name || 'Product';
            price.textContent = `RM ${Number(product.price || 0).toFixed(2)}`;
            category.textContent = product.category || '';
            category.hidden = !product.category;
            setImage(product);

            const stock = Math.max(0, Number(product.stock) || 0);
            const isActive = product.status === 'active';
            availability.className = 'ais-product-details-availability';
            if (!isActive) {
                availability.textContent = `Inactive · ${stock.toLocaleString()} in stock`;
                availability.classList.add('is-unavailable');
            } else if (stock < 1) {
                availability.textContent = 'Out of stock';
                availability.classList.add('is-unavailable');
            } else {
                availability.textContent = `${stock.toLocaleString()} in stock`;
                availability.classList.add(stock <= 5 ? 'is-low' : 'is-available');
            }

            sku.textContent = product.sku || '';
            skuRow.hidden = !product.sku;
            description.textContent = product.description || '';
            descriptionSection.hidden = !product.description;

            if (modalElement.dataset.role === 'agent') showAgentActions(product);
            else {
                showManagementActions(product);
                populateEditForm(product);
                if (isEditing) transitionToEditMode(false);
            }
        }

        function openProductDetails(trigger) {
            let product;
            try {
                product = JSON.parse(trigger.dataset.productDetails || '{}');
            } catch (_) {
                return;
            }
            if (!product.id) return;

            activeTrigger = trigger;
            populateModal(product);
            modal.show(trigger);
        }

        document.addEventListener('click', function (event) {
            const target = event.target instanceof Element ? event.target : null;
            if (!target) return;

            const trigger = target.closest('[data-product-details-trigger]');
            if (!trigger) return;

            const card = target.closest('[data-product-details-card]');
            const action = target.closest('a, button, input, select, textarea, label, form, summary, [contenteditable="true"], [data-product-card-action]');
            if (card && action && action !== trigger) return;

            event.preventDefault();
            openProductDetails(trigger);
        });

        enterEditButton?.addEventListener('click', function () {
            populateEditForm(currentProduct);
            editForm.dataset.initialValues = productFormValues();
            transitionToEditMode(true);
        });

        cancelEditButton?.addEventListener('click', function () {
            if (hasUnsavedChanges() && !window.confirm('Discard unsaved changes?')) return;
            resetEditMode();
        });

        changeImageButton?.addEventListener('click', function () {
            imageInput?.click();
        });

        imageInput?.addEventListener('change', function () {
            const file = this.files?.[0];
            this.value = '';
            if (file) openCropEditor(file, changeImageButton);
        });

        editImageButton?.addEventListener('click', async function () {
            editImageButton.disabled = true;
            try {
                const file = await currentImageAsFile();
                await openCropEditor(file, editImageButton);
            } catch (error) {
                showImageError(error instanceof Error ? error.message : 'The current product image could not be loaded.');
            } finally {
                editImageButton.disabled = false;
            }
        });

        if (cropDialog && cropCanvas && cropZoom) {
            cropZoom.addEventListener('input', function () {
                cropZoomLevel = Number(cropZoom.value);
                drawCropPreview();
            });
            cropDialog.querySelector('[data-product-crop-zoom-out]')?.addEventListener('click', function () {
                cropZoomLevel = Math.max(1, cropZoomLevel - .1);
                cropZoom.value = String(cropZoomLevel);
                drawCropPreview();
            });
            cropDialog.querySelector('[data-product-crop-zoom-in]')?.addEventListener('click', function () {
                cropZoomLevel = Math.min(3, cropZoomLevel + .1);
                cropZoom.value = String(cropZoomLevel);
                drawCropPreview();
            });
            cropDialog.querySelector('[data-product-crop-reset]')?.addEventListener('click', function () {
                cropZoomLevel = 1;
                cropOffsetX = 0;
                cropOffsetY = 0;
                cropZoom.value = '1';
                if (cropError) cropError.textContent = '';
                drawCropPreview();
            });
            cropCanvas.addEventListener('pointerdown', function (event) {
                if (!cropSource || event.button !== 0) return;
                cropDragging = true;
                cropPointerX = event.clientX;
                cropPointerY = event.clientY;
                cropCanvas.setPointerCapture(event.pointerId);
            });
            cropCanvas.addEventListener('pointermove', function (event) {
                if (!cropDragging) return;
                cropOffsetX += event.clientX - cropPointerX;
                cropOffsetY += event.clientY - cropPointerY;
                cropPointerX = event.clientX;
                cropPointerY = event.clientY;
                drawCropPreview();
            });
            const endCropDrag = () => { cropDragging = false; };
            cropCanvas.addEventListener('pointerup', endCropDrag);
            cropCanvas.addEventListener('pointercancel', endCropDrag);

            cropDialog.querySelector('[data-product-crop-close]')?.addEventListener('click', closeCropEditor);
            cropDialog.querySelector('[data-product-crop-cancel]')?.addEventListener('click', closeCropEditor);
            cropDialog.addEventListener('click', function (event) {
                if (event.target === cropDialog) closeCropEditor();
            });
            cropDialog.addEventListener('cancel', function (event) {
                event.preventDefault();
                closeCropEditor();
            });
            cropDialog.addEventListener('close', function () {
                clearCropSource();
                if (modalElement.classList.contains('show')) cropReturnFocus?.focus({ preventScroll: true });
                cropReturnFocus = null;
            });
            document.addEventListener('keydown', function (event) {
                if (event.key !== 'Escape' || !cropDialog.open) return;
                event.preventDefault();
                event.stopImmediatePropagation();
                closeCropEditor();
            }, true);
            cropSaveButton?.addEventListener('click', async function () {
                if (!cropSource || cropSaveButton.disabled) return;
                const originalLabel = cropSaveButton.innerHTML;
                cropSaveButton.disabled = true;
                cropSaveButton.textContent = 'Preparing…';
                if (cropError) cropError.textContent = '';
                try {
                    const croppedFile = await exportProductCrop();
                    pendingImageFile = croppedFile;
                    imageInput.value = '';
                    previewSelectedImage(croppedFile);
                    showImageError('');
                    cropDialog.close();
                } catch (error) {
                    if (cropError) cropError.textContent = error instanceof Error ? error.message : 'The cropped image could not be prepared.';
                } finally {
                    cropSaveButton.disabled = false;
                    cropSaveButton.innerHTML = originalLabel;
                }
            });
        }

        saveEditButton?.addEventListener('click', async function () {
            if (!editForm || !editForm.reportValidity()) return;
            clearErrors();
            const originalLabel = saveEditButton.innerHTML;
            saveEditButton.disabled = true;
            saveEditButton.setAttribute('aria-busy', 'true');
            saveEditButton.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span> Saving';

            try {
                const formData = new FormData(editForm);
                if (pendingImageFile) formData.set('image', pendingImageFile);
                const response = await fetch(editForm.action, {
                    method: 'POST',
                    body: formData,
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                });
                const payload = await response.json();
                if (response.status === 422) {
                    showValidationErrors(payload.errors || {});
                    return;
                }
                if (!response.ok || !payload.product) throw new Error(payload.message || 'Unable to save changes. Please try again.');

                const updatedProduct = payload.product;
                updateProductCard(updatedProduct);
                populateModal(updatedProduct);
                editForm.dataset.initialValues = productFormValues();
                transitionToEditMode(false);
                document.dispatchEvent(new CustomEvent('ais:product-updated', { detail: { product: updatedProduct } }));
            } catch (error) {
                showGlobalError(error instanceof Error ? error.message : 'Unable to save changes. Please try again.');
            } finally {
                saveEditButton.disabled = false;
                saveEditButton.removeAttribute('aria-busy');
                saveEditButton.innerHTML = originalLabel;
            }
        });

        modalElement.addEventListener('hide.bs.modal', function (event) {
            if (!hasUnsavedChanges()) return;
            if (!window.confirm('Discard unsaved changes?')) {
                event.preventDefault();
                return;
            }
            resetEditMode();
        });

        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Enter' && event.key !== ' ') return;

            const card = event.target instanceof Element
                ? event.target.closest('[data-product-details-card]')
                : null;
            if (!card || event.target !== card) return;

            event.preventDefault();
            openProductDetails(card);
        });

        modalElement.addEventListener('shown.bs.modal', function () {
            modalElement.querySelector('.btn-close')?.focus({ preventScroll: true });
        });

        modalElement.addEventListener('hidden.bs.modal', function () {
            if (isEditing) resetEditMode();
            revokePreviewUrl();
            if (activeTrigger?.isConnected) activeTrigger.focus({ preventScroll: true });
            activeTrigger = null;
        });

        const legacyProductId = new URLSearchParams(window.location.search).get('product');
        if (legacyProductId) {
            const trigger = Array.from(document.querySelectorAll('[data-product-details-trigger]'))
                .find(item => item.dataset.productId === legacyProductId);
            if (trigger) {
                const url = new URL(window.location.href);
                url.searchParams.delete('product');
                window.history.replaceState({}, '', url.toString());
                trigger.click();
            }
        }
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', startProductDetailsModal, { once: true });
    else startProductDetailsModal();
})();
